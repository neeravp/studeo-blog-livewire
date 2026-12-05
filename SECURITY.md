# Security

Please report suspected security vulnerabilities privately to the package maintainer before public disclosure.

## Security boundaries

- **Host-owned authentication & authorization**: `studeo/blog-livewire` delegates caller identity to `Studeo\Blog\Contracts\BlogActorResolver` and action/data permissions to `Studeo\Blog\Contracts\BlogAuthorizer`.
- **Fail-closed screen access**: Auth-only screens (and read screens when `blog.guest_access.allow_reading` is `false`) reject guests cleanly via configured `login_route` redirect or HTTP `401`.
- **XSS-safe SEO & JSON-LD**: `<x-blog-livewire::seo-head />` delegates JSON-LD serialization to `Studeo\Blog\Services\BlogSeoService::serializeJsonLd()` and suppresses canonical URLs, social tags, and JSON-LD whenever `$seo->isPublic` is `false`.
- **CSP compatibility**: `blog-livewire::layouts.app` and `<x-blog-livewire::seo-head />` attach `Vite::cspNonce()` to inline `<style>` and JSON-LD `<script>` tags, and `dist/blog-livewire.js` avoids inline script expressions.
- **Non-destructive installer & environment gating**: `blog-livewire:install` refuses `production` and never overwrites host files; `/blog-livewire-gallery` is registered strictly in `local` and `testing` environments.
