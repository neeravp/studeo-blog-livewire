<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Screens;
use Studeo\BlogLivewire\ScreenMap;

/**
 * Builds canonical Blog navigation links while gating optional links by ScreenMap and D-B09 abilities.
 */
final class BlogNavigation
{
    private const array OPTIONAL_KEYS = [
        'post.create' => 'write',
        'drafts' => 'drafts',
        'bookmarks' => 'bookmarks',
        'moderation' => 'moderation',
        'categories.manage' => 'categories',
        'tags.manage' => 'tags',
    ];

    public function __construct(
        private readonly ScreenMap $screens,
        private readonly Container $container,
        private readonly BlogNavigationAbilities $abilities,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function build(string $activeScreen, string $searchQuery = '', string $activeTab = 'rankings'): array
    {
        $actorId = $this->resolveActorId();
        $authenticated = $actorId !== null;
        $leaderboardUrl = Screens::pathFor('leaderboard');

        return [
            'active' => $activeScreen,
            'activeTab' => $activeTab,
            'authenticated' => $authenticated,
            'searchQuery' => $searchQuery,
            'indexUrl' => Screens::pathFor('index'),
            'searchUrl' => Screens::pathFor('search'),
            'leaderboardUrl' => $leaderboardUrl,
            'reputationUrl' => $authenticated ? BlogListingQuery::pageUrl($leaderboardUrl, ['tab' => 'reputation'], 1) : null,
            'optionalLinks' => $this->optionalLinks($actorId, $activeScreen),
            'capabilities' => $this->capabilities($actorId),
            'shell' => $this->resolveShellOptions(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveShellOptions(): array
    {
        return $this->container->make(BlogShellOptions::class)->resolve();
    }

    private function resolveActorId(): ?string
    {
        /** @var BlogActorResolver $actors */
        $actors = $this->container->make(BlogActorResolver::class);

        return $actors->resolveActorId();
    }

    /**
     * @return array<string, bool>
     */
    private function capabilities(?string $actorId): array
    {
        return [
            'canWritePost' => $this->abilities->canCreatePost($actorId),
            'canAccessDrafts' => $this->abilities->canAccessDrafts($actorId),
            'canAccessModeration' => $this->abilities->canAccessModeration($actorId),
            'canManageCategories' => $this->abilities->canManageCategories($actorId),
            'canManageTags' => $this->abilities->canManageTags($actorId),
        ];
    }

    /**
     * @return list<array{key: string, label: string, url: string, active: bool}>
     */
    private function optionalLinks(?string $actorId, string $activeScreen): array
    {
        if ($actorId === null) {
            return [];
        }

        $links = [];

        foreach (self::OPTIONAL_KEYS as $key => $translationKey) {
            $links = $this->appendOptionalLink($links, $key, $translationKey, $actorId, $activeScreen);
        }

        return $links;
    }

    /**
     * @param  list<array{key: string, label: string, url: string, active: bool}>  $links
     * @return list<array{key: string, label: string, url: string, active: bool}>
     */
    private function appendOptionalLink(array $links, string $key, string $translationKey, string $actorId, string $activeScreen): array
    {
        if ($this->shouldIncludeLink($key, $actorId)) {
            $links[] = [
                'key' => $key,
                'label' => (string) __("blog-livewire::blog.nav.{$translationKey}"),
                'url' => Screens::pathFor($key),
                'active' => $activeScreen === $key,
            ];
        }

        return $links;
    }

    private function shouldIncludeLink(string $key, string $actorId): bool
    {
        return $this->screens->provides($key) && $this->actorCanAccessLink($key, $actorId);
    }

    private function actorCanAccessLink(string $key, string $actorId): bool
    {
        return match ($key) {
            'post.create' => $this->abilities->canCreatePost($actorId),
            'drafts' => $this->abilities->canAccessDrafts($actorId),
            'moderation' => $this->abilities->canAccessModeration($actorId),
            'categories.manage' => $this->abilities->canManageCategories($actorId),
            'tags.manage' => $this->abilities->canManageTags($actorId),
            default => true,
        };
    }
}
