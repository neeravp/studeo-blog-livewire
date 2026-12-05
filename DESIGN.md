# Design

Architectural principles for `studeo/blog-livewire`.

## Boundary with core and host

- **Headless core preservation**: All domain logic, authorization checks (`Studeo\Blog\Contracts\BlogAuthorizer`), Markdown sanitization, slug redirects, and SEO metadata construction (`Studeo\Blog\Services\BlogSeoService`) remain in `studeo/blog`.
- **Scalar actor identity**: Routes resolve callers strictly through `Studeo\Blog\Contracts\BlogActorResolver` without importing host `User` or `App\*` models.
- **Canonical screen parity**: Paths, route names, prefixes, and guest/auth access rules are read directly from `Studeo\Blog\Screens` via `Studeo\BlogLivewire\ScreenMap` and `Studeo\BlogLivewire\ScreenRoutes`.
- **Single layout extension point**: Every Livewire screen extends `Studeo\BlogLivewire\Livewire\Screen` carrying `Studeo\BlogLivewire\Livewire\ConfiguredLayout`, allowing hosts to override `blog-livewire.layout` in one place.
- **Zero DTOs in Livewire state**: Livewire public component state holds only scalars and arrays (`no-dto-in-livewire-state`), projecting core `*Data` objects only at render time.
- **Non-destructive installation**: `blog-livewire:install` never overwrites existing host application files; `Studeo\BlogLivewire\Install\HostAssets` inspects host Vite, CSS, JS, and `package.json` read-only and prints missing snippets.
- **Fail-closed SEO head**: `<x-blog-livewire::seo-head />` renders canonical URLs and XSS-safe JSON-LD (`BlogSeoService::serializeJsonLd()`) only for public metadata (`$seo->isPublic === true`).
