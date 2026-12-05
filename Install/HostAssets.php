<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Install;

use Illuminate\Filesystem\Filesystem;

/**
 * Inspects the host application's Vite, CSS, JS, and package manifests read-only without mutating files.
 */
final class HostAssets
{
    private const string CSS = 'resources/css/app.css';

    private const string JS = 'resources/js/app.js';

    private const int TAILWIND_MAJOR = 4;

    private const array VITE_CONFIGS = ['vite.config.js', 'vite.config.ts', 'vite.config.mjs', 'vite.config.mts'];

    private readonly string $basePath;

    public function __construct(
        private readonly Filesystem $files,
        ?string $basePath = null,
    ) {
        $this->basePath = $basePath ?? base_path();
    }

    /**
     * @return list<HostFile>
     */
    public function files(): array
    {
        return [
            new HostFile(self::CSS, 'stylesheet', $this->pathOf(self::CSS), [
                '@import "../../vendor/studeo/blade-ui/resources/css/studeo.css";',
                '@import "../../vendor/studeo/blog-livewire/resources/css/blog-livewire.css";',
                '@source "../../vendor/studeo/blade-ui/resources/views/components";',
                '@source "../../vendor/studeo/blog-livewire/resources/views";',
            ], $this->files),
            new HostFile(self::JS, 'script', $this->pathOf(self::JS), [
                "import '../../vendor/studeo/blade-ui/dist/studeo.js';",
                "import '../../vendor/studeo/blog-livewire/dist/blog-livewire.js';",
            ], $this->files),
        ];
    }

    public function entriesWarning(): ?string
    {
        foreach (self::VITE_CONFIGS as $name) {
            $path = $this->pathOf($name);

            if (! $this->files->isFile($path)) {
                continue;
            }

            return $this->viteConfigWarning($name, $this->files->get($path));
        }

        return 'No vite.config file was found: the default layout loads '.self::CSS.' and '.self::JS.' with @vite. If you bundle differently, set config/blog-livewire.php `layout` to a layout of your own.';
    }

    public function hasPackageFile(): bool
    {
        return $this->files->isFile($this->pathOf('package.json'));
    }

    public function tailwind(): ?string
    {
        $version = $this->declaredTailwindVersion();

        if ($version === null) {
            return 'Tailwind CSS 4 is not in package.json: the components of studeo/blade-ui and studeo/blog-livewire need it.';
        }

        if ((int) preg_replace('/^\D*(\d+).*$/', '$1', $version) < self::TAILWIND_MAJOR) {
            return "package.json asks for Tailwind CSS [{$version}]: studeo/blade-ui and studeo/blog-livewire need version 4.";
        }

        return null;
    }

    public function startsAlpine(): bool
    {
        $path = $this->pathOf(self::JS);

        return $this->files->isFile($path) && str_contains($this->files->get($path), 'Alpine.start(');
    }

    private function viteConfigWarning(string $name, string $config): ?string
    {
        if ($this->hasBothViteEntries($config)) {
            return null;
        }

        return "{$name} does not list ".self::CSS.' and '.self::JS.': the default layout loads them with @vite. Name your entries in your own layout and set `layout` in config/blog-livewire.php.';
    }

    private function hasBothViteEntries(string $config): bool
    {
        return str_contains($config, self::CSS) && str_contains($config, self::JS);
    }

    private function declaredTailwindVersion(): ?string
    {
        if (! $this->hasPackageFile()) {
            return null;
        }

        $package = json_decode($this->files->get($this->pathOf('package.json')), true);

        if (! is_array($package)) {
            return null;
        }

        $version = $package['devDependencies']['tailwindcss'] ?? $package['dependencies']['tailwindcss'] ?? null;

        return is_string($version) ? $version : null;
    }

    private function pathOf(string $relative): string
    {
        return $this->basePath.'/'.$relative;
    }
}
