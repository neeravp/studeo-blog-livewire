<?php

use App\Providers\AppServiceProvider;
use Livewire\LivewireServiceProvider;
use Studeo\BladeUi\BladeUiServiceProvider;
use Studeo\Blog\BlogServiceProvider;
use Studeo\BlogLivewire\BlogLivewireServiceProvider;
use Studeo\Images\ImagesServiceProvider;
use Studeo\Seo\SeoServiceProvider;

return [
    LivewireServiceProvider::class,
    ImagesServiceProvider::class,
    SeoServiceProvider::class,
    BlogServiceProvider::class,
    BladeUiServiceProvider::class,
    BlogLivewireServiceProvider::class,
    AppServiceProvider::class,
];
