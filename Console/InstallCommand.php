<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Console;

use Illuminate\Console\Command;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Process\Exceptions\ProcessTimedOutException;
use Illuminate\Support\Facades\Process;
use Studeo\BlogLivewire\Install\HostAssets;
use Studeo\BlogLivewire\Install\HostFile;

use function Laravel\Prompts\confirm;

/**
 * Guides host setup for studeo/blog-livewire without modifying existing host application files.
 */
final class InstallCommand extends Command
{
    private const int NPM_TIMEOUT_SECONDS = 600;

    protected $signature = 'blog-livewire:install';

    protected $description = 'Guide host application setup for the Livewire 4 frontend of studeo/blog.';

    public function handle(HostAssets $assets, Filesystem $files): int
    {
        if ($this->laravel->environment('production')) {
            $this->error('blog-livewire:install does not run in the production environment.');

            return self::FAILURE;
        }

        $this->offerToPublishConfiguration($files);
        $this->guideAssets($assets);
        $this->explainCoreRequirements();
        $this->explainContentSecurityPolicy();

        $status = $this->offerNpmInstall($assets);

        $this->printNextSteps();

        return $status;
    }

    private function offerToPublishConfiguration(Filesystem $files): void
    {
        if (! $this->answersYes('Publish configuration (config/blog-livewire.php)?')) {
            return;
        }

        if ($files->isFile(config_path('blog-livewire.php'))) {
            $this->line('config/blog-livewire.php exists; it is not changed.');

            return;
        }

        $this->callSilently('vendor:publish', ['--tag' => 'blog-livewire-config']);
        $this->line('Published config/blog-livewire.php.');
    }

    private function guideAssets(HostAssets $assets): void
    {
        foreach ([$assets->tailwind(), $assets->entriesWarning()] as $warning) {
            if ($warning !== null) {
                $this->warn($warning);
            }
        }

        foreach ($assets->files() as $file) {
            $this->guideFile($file);
        }

        if ($assets->startsAlpine()) {
            $this->warn('resources/js/app.js starts Alpine: remove Alpine.start(), Livewire 4 starts its bundled Alpine automatically.');
        }
    }

    private function guideFile(HostFile $file): void
    {
        if ($file->complete()) {
            $this->line("{$file->path} has the required lines for studeo/blog-livewire.");

            return;
        }

        $this->warn($file->exists() ? "Add to {$file->path}:" : "{$file->path} was not found; add these lines to your {$file->entry} entry:");
        $this->printLines($file->missing());
    }

    private function explainCoreRequirements(): void
    {
        $this->line('Ensure core Blog setup and host bindings are configured:');
        $this->line('    php artisan blog:install');
        $this->line('    Bind Studeo\\Blog\\Contracts\\BlogAuthorizer and Studeo\\Blog\\Contracts\\BlogAuthorContract in your AppServiceProvider.');
    }

    private function explainContentSecurityPolicy(): void
    {
        $this->line('If the application sends a Content Security Policy:');
        $this->line('    call Vite::useCspNonce() in your CSP middleware;');
        $this->line('    set `csp_safe` to true in config/livewire.php;');
        $this->line('    attach the nonce to any custom inline styles or scripts.');
    }

    private function offerNpmInstall(HostAssets $assets): int
    {
        if (! $this->shouldRunNpmInstall($assets)) {
            return self::SUCCESS;
        }

        try {
            $result = Process::timeout(self::NPM_TIMEOUT_SECONDS)
                ->start(['npm', 'install'], fn (string $type, string $output) => $this->output->write($output))
                ->wait();
        } catch (ProcessTimedOutException) {
            $this->error('npm install timed out; run it manually.');

            return self::FAILURE;
        }

        if ($result->failed()) {
            $this->error('npm install failed; run it manually.');

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function shouldRunNpmInstall(HostAssets $assets): bool
    {
        return $assets->hasPackageFile() && $this->answersYes('Run `npm install` now?');
    }

    private function answersYes(string $label): bool
    {
        return $this->input->isInteractive() && confirm(label: $label, default: false);
    }

    /**
     * @param  list<string>  $lines
     */
    private function printLines(array $lines): void
    {
        foreach ($lines as $line) {
            $this->line("    {$line}");
        }
    }

    private function printNextSteps(): void
    {
        $this->line('Next: build assets (`npm run build`, or `npm run dev` during development).');

        if ($this->laravel->environment(['local', 'testing'])) {
            $this->line('Blog Livewire screen gallery: '.url('/blog-livewire-gallery'));
        }
    }
}
