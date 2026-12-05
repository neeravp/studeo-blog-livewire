# Studeo Blog Livewire

Livewire 4 frontend integration for [studeo/blog](https://github.com/neeravp/studeo-blog) built with `studeo/blade-ui` and `studeo/seo`.

<!-- generated:contents -->
- [Status](#status)
- [Requirements](#requirements)
- [Installation](#installation)
- [Configuration and gallery](#configuration-and-gallery)
<!-- /generated:contents -->

## Status

Published for the maintainer's own use and offered as-is under the MIT license. The version line is `0.x`: a minor release may break, so pin `^0.1`. Issues and pull requests may go unanswered; forks are welcome. Security reports go through the private reporting route in [SECURITY.md](SECURITY.md).

## Requirements

- PHP `^8.4`
- Laravel `^13.0`
- Livewire `^4.4`
- `studeo/blog`, `studeo/blade-ui`, `studeo/seo`, `studeo/images`
- Tailwind CSS `^4.0` in the consuming application

## Installation

Install the package via Composer (mutually exclusive with `studeo/blog-inertia-vue`):

```bash
composer require studeo/blog-livewire:^0.1
```

Run the core Blog installer if not already configured, then run the non-destructive frontend guide command:

```bash
php artisan blog:install
php artisan blog-livewire:install
```

Optionally publish `config/blog-livewire.php`:

```bash
php artisan vendor:publish --tag=blog-livewire-config
```

Add the CSS and JS imports recommended by `blog-livewire:install` to your host Vite entries (`resources/css/app.css` and `resources/js/app.js`), bind `Studeo\Blog\Contracts\BlogAuthorizer` and `Studeo\Blog\Contracts\BlogAuthorContract` in your application service provider, and build assets with `npm run build`.

## Configuration and gallery

`config/blog-livewire.php` exposes `layout`, `middleware`, `login_route`, `sticky_nav` (honoring `--blog-nav-top`), `show_nav`, `show_brand`, `show_page_header`, `show_topic_bar`, `feed_layout` (`'list'` or `'editorial'`), and optional host view hooks (`hero_view`, `discovery_sidebar_view`, `post_sidebar_view`).

In `local` and `testing` environments, visit `/blog-livewire-gallery` to inspect canonical screen status (`Studeo\Blog\Screens`) and CSS token integration.
