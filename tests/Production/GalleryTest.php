<?php

declare(strict_types=1);

use function Pest\Laravel\get;

it('does not register the gallery route in production environment', function (): void {
    get('/blog-livewire-gallery')->assertNotFound();
});
