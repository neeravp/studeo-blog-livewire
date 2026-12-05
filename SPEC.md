# Specification

Observable behaviour of `studeo/blog-livewire`.

## Screens

Screen routes are registered from `Studeo\BlogLivewire\ScreenComponents` via `Studeo\BlogLivewire\ScreenMap` and `Studeo\BlogLivewire\ScreenRoutes`, consuming `Studeo\Blog\Screens` for canonical names, paths, prefixes, and access requirements. Static screen routes register before parameterized routes, and `post.show` constrains `{post}` so `/blog/posts/create` never collides with `post.show`.

<!-- generated:screens -->
| Screen | Component | Status |
| --- | --- | --- |
| `index` | `IndexScreen` | provided |
| `category` | `CategoryScreen` | provided |
| `tag` | `TagScreen` | provided |
| `search` | `SearchScreen` | provided |
| `post.show` | `PostShowScreen` | provided |
| `leaderboard` | `LeaderboardScreen` | provided |
| `post.create` | `PostCreateScreen` | provided |
| `post.edit` | `PostEditScreen` | provided |
| `drafts` | `DraftsScreen` | provided |
| `bookmarks` | `BookmarksScreen` | provided |
| `moderation` | `ModerationScreen` | provided |
| `categories.manage` | `CategoriesManageScreen` | provided |
| `tags.manage` | `TagsManageScreen` | provided |
<!-- /generated:screens -->

## Access control

`Studeo\BlogLivewire\Http\Middleware\EnsureBlogScreenAccess` runs on every registered screen route together with configured `blog-livewire.middleware`:

- Authenticated actors (`BlogActorResolver::resolveActorId() !== null`) proceed to the screen (subject to action-level `BlogAuthorizer` rules).
- Guests proceed only when `Studeo\Blog\Screens::allowsGuest($key)` is `true` (which honors `blog.guest_access.allow_reading`).
- Denied guests redirect to `route(config('blog-livewire.login_route'))` when that route exists, or abort cleanly with HTTP `401`.

## Public discovery and leaderboard screens

- **`index`** (`GET /blog`): Displays publicly visible posts (`GetPublishedBlogPostsQuery`) with sorting (`latest`, `oldest`, `popular`, `most_commented`), configurable page size (`per_page`), pagination, enabled category directory (`GetBlogCategoriesQuery`), single-row non-sticky topic/category pill bar (when `show_topic_bar` is enabled), popular tags (`GetBlogTagsQuery`), reading-time badges, explicit or extracted excerpts, non-PII author displays, optional `editorial` magazine layout (featured lead story plus responsive two-column grid) or `list` layout via `feed_layout`, and trending/popular sidebars (`GetTrendingBlogPostsQuery`, `GetPopularBlogPostsQuery`, plus optional `discovery_sidebar_view`) with `BlogSeoService::forIndex()` metadata.
- **`category`** (`GET /blog/categories/{category}`): Resolves enabled categories or redirects retired public slugs (`301`) via `RedirectRetiredBlogSlug` running strictly after `EnsureBlogScreenAccess`, returning `404` for disabled or missing targets and emitting `BlogSeoService::forCategory()` metadata (`BreadcrumbList` JSON-LD).
- **`tag`** (`GET /blog/tags/{tag}`): Resolves tags or redirects retired slugs (`301`) post-auth, returning `404` when missing and emitting `BlogSeoService::forTag()` metadata.
- **`search`** (`GET /blog/search`): Handles blank and keyword searches via `SearchBlogPostsQuery`, preserves `q` across pagination, and emits `noindex, nofollow` with zero JSON-LD (`BlogSeoService::forSearch()`).
- **`post.show`** (`GET /blog/posts/{post}`): Resolves publicly visible articles (`GetBlogPostBySlugQuery`, returning `404` on drafts, scheduled posts, disabled/non-active posts, or disabled categories), redirects retired public post slugs (`301`) via `RedirectRetiredBlogSlug` strictly after `EnsureBlogScreenAccess`, records session-deduplicated views on initial non-Livewire non-bot GET requests (`BlogPostViewRecorder`), renders a full-width editorial reading layout with featured cover images, explicit excerpts, reading-time badges, sanitized `.studeo-blog-prose` (including `++underlined++` and striped GFM tables), non-PII author cards, related articles (`GetRelatedBlogPostsQuery`, plus optional `post_sidebar_view`), live `BlogAbility::PostUpdate`-gated Edit links, inline `PostPin`/`PostLock`/`PostEnable`-gated Pin/Lock/Enable and `PostPublish`-gated Unpublish controls (where Lock keeps Unlock usable while closing comments, and Disable or Unpublish redirects via the non-public cascade `post.edit` -> `drafts` -> `index` with a flash banner), horizontal SVG icon engagement and utility action bars (`aria-label` + tooltip + copied feedback) for interactive post/comment votes (`like`/`dislike`, hiding self-voting and enforcing `SelfReactionNotAllowedException`), bookmarks, inline flat comment create/edit/two-step delete (`CommentSection`, respecting `is_locked` and surfacing `PendingModeration` notices), content reporting (`FlagModal` for `'post'` and `'comment'`, redirecting quarantined posts to `index`), flat active comments sorted by `oldest`, `newest`, or `votes`, `#comment-{id}` deep links with `?comment={id}` highlighting, fail-closed `ShareCardData` dialogs, and `BlogSeoService::forPost()` metadata (`BlogPosting` + `BreadcrumbList` JSON-LD, failing closed to `noindex, nofollow` with `Article` fallback title when `blog.guest_access.allow_reading = false`).
- **`leaderboard`** (`GET /blog/leaderboard`): Switches between `all_time`, `month`, and `week` rankings (`GetBlogLeaderboardQuery`) using striped data tables and non-PII `BlogAuthorData` metadata (`BlogSeoService::forLeaderboard()`), and renders an inline striped `"My Reputation"` ledger tab (`GetUserReputationHistoryQuery`) strictly when authenticated (guests requesting `?tab=reputation` fail closed to `rankings`).
- **Host-embedded shell & CSS tokens**: `<x-blog-livewire::shell>` supports configurable sticky positioning (`sticky_nav`, `--blog-nav-top`), subnavigation visibility (`show_nav`, `show_brand`), index page header suppression (`show_page_header`), non-sticky topic bar (`show_topic_bar`), editorial feed mode (`feed_layout`), and fail-safe host view hooks (`hero_view`, `discovery_sidebar_view`, `post_sidebar_view`).
- **Navigation ability gating**: Top navigation hides authoring (`post.create`), editorial (`drafts`), moderation (`moderation`), and taxonomy (`categories.manage`, `tags.manage`) links when the resolved actor lacks the corresponding `BlogAbility` grants or when the screen is not registered in `ScreenMap`.

## Authoring, drafts workbench, and bookmarks screens

- **`post.create`** (`GET /blog/posts/create`): Enforces `BlogAbility::PostCreate` on load (`403` when denied, evaluated globally or across enabled categories), provides category selection, title, optional custom slug and excerpt, tag suggestions + comma-separated input, featured cover upload/preview/clear (`UploadBlogImageAction`), a permanent simple Markdown composer (`Write`/`Preview` via `CommonMarkBlogMarkdownRenderer`, toolbar snippets for headings, emphasis, `++underline++`, lists, code, links, striped GFM tables, and inline image upload/drag-and-drop). Publish Now and Schedule controls render and authorize strictly when `BlogAbility::PostPublish` is granted; contributors without `PostPublish` see only **Save Draft**. Store transitions redirect to `post.show` when publicly visible, `drafts` with pending moderation notice on `PendingModeration`, or `post.edit` for saved drafts/scheduled posts.
- **`post.edit`** (`GET /blog/posts/{post}/edit`): Resolves both public and non-public posts (draft, scheduled, pending, flagged, spam, disabled, disabled category) without `publiclyVisible()`, returning `404` when missing and `403` when `BlogAbility::PostUpdate` is denied (`is_locked` restricts comments only, never post editing). Supports metadata/tag/body updates, nullable featured cover removal (`featuredImageId = null`), inline `PostPin`/`PostLock`/`PostEnable` toggles keeping the editor in `post.edit`, separate `BlogAbility::PostPublish`-gated Publish Now / Schedule-Reschedule (`PublishBlogPostAction`) and Unpublish (`UnpublishBlogPostAction`) actions, and `BlogAbility::PostDelete`-gated two-step deletion (`DeleteBlogPostAction` -> `Screens::then('post.edit', 'destroy')`).
- **`drafts`** (`GET /blog/drafts`): Requires at least one of `PostCreate`, `PostUpdate`, or `PostPublish` (`403` for ordinary readers), defaults to `state=draft` with `draft`, `scheduled`, `published`, and `all` filter tabs and striped rows (`data-blog-drafts-table`). Contributors without `PostPublish` see only their own posts (`GetAuthorPostsQuery`), with `?scope=all` failing closed to `'mine'`. Publishers holding `PostPublish` gain the `"My Posts"` / `"Editorial Queue (All Authors)"` scope toggle displaying all authors' posts with single-batch `BlogAuthorContract::resolveAuthors()` non-PII attribution while preserving original contributor `author_id` and `post_published` reputation awards on publication.
- **`bookmarks`** (`GET /blog/bookmarks`): Displays paginated saved posts and `#comment-{id}` comment bookmarks (`GetUserBookmarksQuery`) with one-click remove controls (`ToggleBlogReactionAction`). All authoring, drafts, and bookmarks screens emit strict `noindex, nofollow` metadata with zero JSON-LD.

## Moderation and taxonomy management screens

- **`moderation`** (`GET /blog/moderation`): Requires at least one of `PostModerate`, `CommentModerate`, or `UserSuspend` (`403` when denied) and emits strict `noindex, nofollow` with zero JSON-LD. Flat `post` and `comment` moderation queue items (`GetPendingModerationQueueQuery`) are strictly scoped to the actor's granted `PostModerate` and `CommentModerate` abilities (`UserSuspend`-only actors or unauthorized `?type=` filters always receive an empty queue rather than passing `null`). Inspectors view unresolved flag breakdowns and transition items via `ModerateBlogContentAction` across `active`, `pending_moderation`, `flagged`, and `spam`. The active suspensions tab (`GetActiveSuspensionsQuery`, `SuspendBlogUserAction` validated via `SuspensionRules` with future/null expiry, and `UnsuspendBlogUserAction`) renders strictly when `BlogAbility::UserSuspend` is granted using striped `<table>` rows.
- **`categories.manage`** (`GET /blog/manage/categories`): Requires at least one of `CategoryCreate`, `CategoryUpdate`, `CategoryDelete`, `CategoryPin`, or `CategoryEnable` (`403` when denied) and emits strict `noindex, nofollow` with zero JSON-LD. Displays all categories including disabled rows via `GetBlogCategoriesQuery(includeDisabled: true)` in a striped `<table>` with `CategoryRules`-validated create/edit (`SaveBlogCategoryAction`), per-row Pin (`PinBlogCategoryAction`), Enable/Disable (`ToggleBlogCategoryEnabledAction`), and two-step Delete (`DeleteBlogCategoryAction`).
- **`tags.manage`** (`GET /blog/manage/tags`): Requires at least one of `TagCreate`, `TagUpdate`, or `TagDelete` (`403` when denied) and emits strict `noindex, nofollow` with zero JSON-LD. Displays paginated tags with article counts in a striped `<table>` (`GetBlogTagsQuery`), supporting `TagRules`-validated create/edit (`SaveBlogTagAction`) and two-step Delete (`DeleteBlogTagAction`).

## SEO head and layout

`blog-livewire::layouts.app` delegates head rendering to `<x-blog-livewire::seo-head />` (`Studeo\BlogLivewire\Support\SeoHeadViewData`) and includes `@vite(['resources/css/app.css', 'resources/js/app.js'])`, `#nprogress` bar styling via `--blog-accent`, `@persist('toasts') <x-studeo::toast-region />`, `@livewireStyles`, and `@livewireScripts`.

- When `SeoMetaData::$isPublic` is `true`, `<x-blog-livewire::seo-head />` renders `<title>`, meta description, `<meta name="robots">`, `<link rel="canonical">`, Open Graph tags, Twitter Card tags, and `<script type="application/ld+json">` from `BlogSeoService::serializeJsonLd()` (attaching `Vite::cspNonce()` when present).
- When `SeoMetaData` is `null` or `$isPublic` is `false`, `<x-blog-livewire::seo-head />` emits `noindex, nofollow` and omits canonical links, social metadata, and JSON-LD.

## Installer and gallery

- `blog-livewire:install` refuses `production` with a failing exit code, never overwrites existing host files, optionally publishes `blog-livewire-config`, inspects host assets via `Studeo\BlogLivewire\Install\HostAssets`, and reports CSS, JS, Tailwind CSS 4, Alpine, CSP, and core binding guidance.
- `/blog-livewire-gallery` (`blog-livewire-gallery.index`) is registered strictly in `local` and `testing` environments (returning `404` in `production`), emits `noindex, nofollow`, and renders all canonical screens from `Studeo\Blog\Screens`.

## Configuration

`Studeo\BlogLivewire\BlogLivewireServiceProvider` merges `config/blog-livewire.php` and registers the `blog-livewire-config` publish tag.

<!-- generated:config-keys -->
| Config Key | Type | Default |
| --- | --- | --- |
| `layout` | `string` | `'blog-livewire::layouts.app'` |
| `middleware` | `array` | `['web']` |
| `login_route` | `string` | `'login'` |
| `sticky_nav` | `bool` | `true` |
| `show_nav` | `bool` | `true` |
| `show_brand` | `bool` | `true` |
| `show_page_header` | `bool` | `true` |
| `show_topic_bar` | `bool` | `true` |
| `feed_layout` | `string` | `'list'` |
| `hero_view` | `null` | `null` |
| `discovery_sidebar_view` | `null` | `null` |
| `post_sidebar_view` | `null` | `null` |
<!-- /generated:config-keys -->
