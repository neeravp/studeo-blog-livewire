# API

Public surface of `studeo/blog-livewire` under namespace `Studeo\BlogLivewire\`.

<!-- generated:contents -->
- [Public classes](#public-classes)
- [Commands](#commands)
- [Views and styling extension points](#views-and-styling-extension-points)
<!-- /generated:contents -->

## Public classes

| Class | Purpose |
| --- | --- |
| `Studeo\BlogLivewire\BlogLivewireServiceProvider` | Merges config, binds `ScreenMap`, registers child interactive Livewire components (`comment-section`, `flag-modal`), loads views/translations, registers screen routes, commands, `blog-livewire-config` publish tag, and `local`/`testing` gallery route. |
| `Studeo\BlogLivewire\ScreenComponents` | Canonical map of implemented `Studeo\Blog\Screens` keys to Livewire screen classes. |
| `Studeo\BlogLivewire\ScreenMap` | Validates provided screen keys against `Studeo\Blog\Screens::all()`. |
| `Studeo\BlogLivewire\ScreenRoutes` | Registers web routes for mapped screens static-before-parameterized with configured middleware and `EnsureBlogScreenAccess`. |
| `Studeo\BlogLivewire\Livewire\Screen` | Abstract base class for Blog Livewire screens carrying `ConfiguredLayout`, actor resolution helpers, flash helpers, and `screenSeo()` layout data forwarding. |
| `Studeo\BlogLivewire\Livewire\ConfiguredLayout` | Attribute resolving `blog-livewire.layout` at render time. |
| `Studeo\BlogLivewire\Livewire\IndexScreen` | Public Blog discovery index screen with sorting, pagination, categories, tags, and trending/popular sidebars. |
| `Studeo\BlogLivewire\Livewire\CategoryScreen` | Enabled category listing screen with sorting, pagination, and breadcrumb SEO metadata. |
| `Studeo\BlogLivewire\Livewire\TagScreen` | Tag listing screen with sorting, pagination, and breadcrumb SEO metadata. |
| `Studeo\BlogLivewire\Livewire\SearchScreen` | Public keyword search screen emitting `noindex, nofollow` with zero JSON-LD. |
| `Studeo\BlogLivewire\Livewire\PostShowScreen` | Public article detail screen with interactive votes/bookmarks/flag triggers, inline `PostPin`/`PostLock`/`PostEnable`/`PostPublish` controls, featured cover image, reading time, flat comments (`CommentSection`), `FlagModal`, `BlogPosting` + `BreadcrumbList` JSON-LD, `#comment-{id}` deep links, and fail-closed share dialog. |
| `Studeo\BlogLivewire\Livewire\PostCreateScreen` | Ability-gated (`BlogAbility::PostCreate`) article composer with permanent simple Markdown composer, featured cover and inline image uploads, and `BlogAbility::PostPublish`-gated immediate/scheduled publishing. |
| `Studeo\BlogLivewire\Livewire\PostEditScreen` | Non-public-aware article editing screen with `PostUpdate` metadata/cover editing, inline `PostPin`/`PostLock`/`PostEnable` controls, separate `PostPublish` publish/schedule/unpublish transitions, and two-step `PostDelete` removal. |
| `Studeo\BlogLivewire\Livewire\DraftsScreen` | Authenticated author drafts and `BlogAbility::PostPublish`-gated Editorial Queue (All Authors) workbench with state filters, single-batch author attribution, and quick publish/unpublish actions. |
| `Studeo\BlogLivewire\Livewire\BookmarksScreen` | Authenticated saved bookmarks screen across blog articles and `#comment-{id}` deep links with bookmark removal toggles. |
| `Studeo\BlogLivewire\Livewire\LeaderboardScreen` | Period-filtered contributor leaderboard with striped tables and authenticated inline My Reputation ledger tab. |
| `Studeo\BlogLivewire\Livewire\ModerationScreen` | Ability-scoped flat `post` / `comment` moderation queue (`ModerateBlogContentAction`) and `BlogAbility::UserSuspend`-gated active user suspensions emitting `noindex, nofollow`. |
| `Studeo\BlogLivewire\Livewire\CategoriesManageScreen` | Ability-gated category administration screen (`SaveBlogCategoryAction`, `PinBlogCategoryAction`, `ToggleBlogCategoryEnabledAction`, `DeleteBlogCategoryAction`) including disabled rows and emitting `noindex, nofollow`. |
| `Studeo\BlogLivewire\Livewire\TagsManageScreen` | Ability-gated paginated tag administration screen (`SaveBlogTagAction`, `DeleteBlogTagAction`) with article counts and emitting `noindex, nofollow`. |
| `Studeo\BlogLivewire\Livewire\CommentSection` | Livewire child component managing flat comment creation, inline editing, two-step deletion, votes, bookmarks, and flagging triggers. |
| `Studeo\BlogLivewire\Livewire\FlagModal` | Accessible modal dialog submitting `FlagBlogContentAction` reports for blog posts and flat comments. |
| `Studeo\BlogLivewire\Http\Middleware\EnsureBlogScreenAccess` | Enforces guest-read and authenticated screen gates with `login_route` redirect or HTTP `401` fallback. |
| `Studeo\BlogLivewire\Http\Middleware\RedirectRetiredBlogSlug` | Resolves retired public category, tag, and post slugs to permanent HTTP `301` canonical redirects. |
| `Studeo\BlogLivewire\Support\BlogListingQuery` | Normalizes discovery sort, flat comment sort (`oldest`, `newest`, `votes`), per-page, page, period, and tab parameters, and SEO query sets. |
| `Studeo\BlogLivewire\Support\BlogPagination` | Builds pagination metadata, compact page windows, and query-preserving page URLs. |
| `Studeo\BlogLivewire\Support\BlogNavigationAbilities` | Evaluates authoring, publishing, editorial queue, moderation, and taxonomy management abilities via `BlogAuthorizer`. |
| `Studeo\BlogLivewire\Support\BlogNavigation` | Builds navigation URLs and gates optional links by `ScreenMap::provides()` and actor abilities. |
| `Studeo\BlogLivewire\Support\BlogDisplayFormatter` | Formats non-PII `BlogAuthorData` displays, explicit or extracted excerpts, and timestamps. |
| `Studeo\BlogLivewire\Support\BlogTaxonomyPresenter` | Projects categories, tags, and post taxonomy links into scalar view arrays. |
| `Studeo\BlogLivewire\Support\BlogDiscoveryPresenter` | Projects post discovery DTOs into plain Livewire view arrays. |
| `Studeo\BlogLivewire\Support\BlogPostAbilities` | Evaluates post, flat-comment, draft-row, self-vote vs self-bookmark, and image-upload `BlogAbility` permissions with scalar IDs and locked-post guards. |
| `Studeo\BlogLivewire\Support\BlogPostPresenter` | Projects `BlogPostDetailData` and flat `BlogCommentData` DTOs into scalar Livewire/Blade view arrays. |
| `Studeo\BlogLivewire\Support\BlogSharePresenter` | Resolves and projects fail-closed `ShareCardData` payloads for blog posts and `#comment-{id}` deep links. |
| `Studeo\BlogLivewire\Support\BlogPostViewRecorder` | Records post views at most once per session on initial non-Livewire non-bot GET requests. |
| `Studeo\BlogLivewire\Support\BlogLeaderboardPresenter` | Projects leaderboard rankings and authenticated reputation ledger entries into plain view arrays. |
| `Studeo\BlogLivewire\Support\BlogComposerUploader` | Validates and stores composer inline and featured cover image uploads via `UploadBlogImageAction`. |
| `Studeo\BlogLivewire\Support\BlogPostFormCatalog` | Resolves ability-filtered category choices, tag suggestions, and editable post records across public and non-public states. |
| `Studeo\BlogLivewire\Support\BlogPostFormSupport` | Prepares edit metadata, sanitized Markdown previews, and non-public/store/update/destroy editorial redirects. |
| `Studeo\BlogLivewire\Support\BlogPostPayloadBuilder` | Validates post authoring forms and maps scalar Livewire properties into `BlogPostInput` DTOs. |
| `Studeo\BlogLivewire\Support\BlogEditorialQueueQuery` | Queries all-author editorial queue posts with single-batch non-PII `BlogAuthorContract::resolveAuthors()` attribution. |
| `Studeo\BlogLivewire\Support\BlogDraftsPresenter` | Normalizes draft states and fail-closed scopes and projects draft/queue rows with action permissions. |
| `Studeo\BlogLivewire\Support\BlogBookmarkPresenter` | Projects `GetUserBookmarksQuery` entries into scalar arrays with post and `#comment-{id}` deep links. |
| `Studeo\BlogLivewire\Support\BlogPostInteractionHandler` | Executes reaction toggles, post publishing/unpublishing transitions, and post deletion with clean error outcomes. |
| `Studeo\BlogLivewire\Support\BlogManagementAbilities` | Evaluates flat moderation queue types (`PostModerate`, `CommentModerate`), `UserSuspend`, category, and tag permissions via `BlogAuthorizer`. |
| `Studeo\BlogLivewire\Support\BlogModerationHandler` | Validates suspension inputs against `SuspensionRules` and executes `ModerateBlogContentAction`, `SuspendBlogUserAction`, and `UnsuspendBlogUserAction`. |
| `Studeo\BlogLivewire\Support\BlogModerationPresenter` | Projects moderation queue items, unresolved flag breakdowns, and active user suspensions into plain Livewire scalar arrays. |
| `Studeo\BlogLivewire\Support\BlogCategoryAdminHandler` | Validates category inputs against `CategoryRules` and unique constraints and executes save, pin, enable, and delete actions. |
| `Studeo\BlogLivewire\Support\BlogTagAdminHandler` | Validates tag inputs against `TagRules` and unique constraints and executes save and delete actions. |
| `Studeo\BlogLivewire\Support\BlogTaxonomyAdminPresenter` | Projects enabled/disabled categories and paginated tags with per-row ability flags into scalar Livewire arrays. |
| `Studeo\BlogLivewire\Support\BlogPostStateHandler` | Executes inline post Pin, Lock, and Enable toggles and computes non-public redirect targets from `post.show`. |
| `Studeo\BlogLivewire\Support\SeoHeadViewData` | Read-only view model preparing fail-closed SEO tags, CSP nonce, `BlogSeoService::serializeJsonLd()` output. |
| `Studeo\BlogLivewire\Install\HostAssets` | Read-only host asset inspector for Vite, CSS, JS, Tailwind CSS 4, and Alpine checks. |
| `Studeo\BlogLivewire\Install\HostFile` | Read-only descriptor checking required lines in a host asset file. |
| `Studeo\BlogLivewire\Console\InstallCommand` | Non-destructive `blog-livewire:install` Artisan setup guide. |
| `Studeo\BlogLivewire\Gallery\GalleryController` | Invokable controller for the `local`/`testing` `/blog-livewire-gallery` contract index. |

## Commands

<!-- generated:commands -->
| Command | Description |
| --- | --- |
| `blog-livewire:install` | Guide host application setup for the Livewire 4 frontend of studeo/blog. |
<!-- /generated:commands -->

## Views and styling extension points

- **Custom layout**: Set `config/blog-livewire.php` `'layout'` to your Blade layout component view (receives `$slot`, `$seo`, and `$title`).
- **Head SEO partial**: Custom layouts can include `<x-blog-livewire::seo-head :seo="$seo ?? null" :title="$title ?? null" />`.
- **CSS variables**: Override optional `--blog-*` CSS custom properties (`--blog-surface`, `--blog-surface-subtle`, `--blog-border`, `--blog-text`, `--blog-muted`, `--blog-accent`, `--blog-accent-foreground`, `--blog-danger`, `--blog-success`, `--blog-warning`, `--blog-radius-control`, `--blog-radius-container`, `--blog-font-mono`).
- **Translations**: Override language lines under `lang/vendor/blog-livewire/`.
