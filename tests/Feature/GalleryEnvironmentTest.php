<?php

declare(strict_types=1);

use Studeo\Blog\Screens;

use function Pest\Laravel\get;

it('serves the gallery with all 13 canonical screens provided (zero planned) and noindex in testing', function (): void {
    $response = get('/blog-livewire-gallery')->assertOk();

    $response->assertSee('noindex, nofollow')
        ->assertSee('data-blog-token-probe', false)
        ->assertSee('odd:bg-(--blog-surface) even:bg-(--blog-surface-subtle)/60', false)
        ->assertSee('provided')
        ->assertDontSee('>planned<', false);

    foreach (array_keys(Screens::all()) as $key) {
        $response->assertSee('data-screen="'.$key.'"', false);
    }

    $response->assertSee('href="http://localhost/blog"', false)
        ->assertSee('href="http://localhost/blog/search"', false)
        ->assertSee('href="http://localhost/blog/leaderboard"', false)
        ->assertSee('href="http://localhost/blog/moderation"', false)
        ->assertSee('href="http://localhost/blog/manage/categories"', false)
        ->assertSee('href="http://localhost/blog/manage/tags"', false);
});
