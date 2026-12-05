<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use RuntimeException;
use Studeo\BladeUi\BladeUiServiceProvider;
use Studeo\Blog\Blog;
use Studeo\Blog\BlogServiceProvider;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\BlogLivewire\BlogLivewireServiceProvider;
use Studeo\BlogLivewire\Tests\Support\TestDatabase;
use Studeo\Images\ImagesServiceProvider;
use Studeo\Seo\SeoServiceProvider;

abstract class TestCase extends Orchestra
{
    use RefreshDatabase;

    private string $hotFile = '';

    protected function setUp(): void
    {
        Blog::flushState();

        parent::setUp();

        $hotFile = tempnam(sys_get_temp_dir(), 'blog-livewire-hot');

        if ($hotFile === false) {
            throw new RuntimeException('Unable to create temporary Vite hot file.');
        }

        $this->hotFile = $hotFile;
        file_put_contents($this->hotFile, 'http://localhost:5173');
        Vite::useHotFile($this->hotFile);
    }

    protected function tearDown(): void
    {
        if ($this->hotFile !== '') {
            @unlink($this->hotFile);
        }

        parent::tearDown();

        Blog::flushState();
    }

    protected function getPackageProviders($app): array
    {
        return [
            LivewireServiceProvider::class,
            ImagesServiceProvider::class,
            SeoServiceProvider::class,
            BlogServiceProvider::class,
            BladeUiServiceProvider::class,
            BlogLivewireServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $connection = TestDatabase::connection();
        TestDatabase::assertSafe($connection['host'], $connection['database']);

        $app['config']->set('database.default', TestDatabase::driver());
        $app['config']->set('database.connections.'.TestDatabase::driver(), $connection);
        $app['config']->set('app.key', 'base64:'.base64_encode(random_bytes(32)));

        $app->bind(BlogAuthorizer::class, fn (): BlogAuthorizer => new class implements BlogAuthorizer
        {
            public function allows(BlogAuthorizationContext $context): bool
            {
                return true;
            }
        });
    }

    /**
     * @return array<string, mixed>
     */
    protected function migrateFreshUsing()
    {
        $options = [
            '--drop-views' => true,
        ];

        if (TestDatabase::driver() === 'pgsql') {
            $options['--drop-types'] = true;
        }

        return $options;
    }
}
