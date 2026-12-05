<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Studeo\BlogLivewire\Gallery\GalleryController;

Route::middleware('web')
    ->get('blog-livewire-gallery', GalleryController::class)
    ->name('blog-livewire-gallery.index');
