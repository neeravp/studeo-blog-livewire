<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Models\BlogCategory;

/**
 * Evaluates authoring, editorial, moderation, and taxonomy abilities with fresh container resolution.
 */
final class BlogNavigationAbilities
{
    /** @var list<BlogAbility> */
    private const array DRAFT_ABILITIES = [
        BlogAbility::PostUpdate,
        BlogAbility::PostPublish,
    ];

    /** @var list<BlogAbility> */
    private const array MODERATION_ABILITIES = [
        BlogAbility::PostModerate,
        BlogAbility::CommentModerate,
        BlogAbility::UserSuspend,
    ];

    /** @var list<BlogAbility> */
    private const array CATEGORY_ABILITIES = [
        BlogAbility::CategoryCreate,
        BlogAbility::CategoryUpdate,
        BlogAbility::CategoryDelete,
        BlogAbility::CategoryPin,
        BlogAbility::CategoryEnable,
    ];

    /** @var list<BlogAbility> */
    private const array TAG_ABILITIES = [
        BlogAbility::TagCreate,
        BlogAbility::TagUpdate,
        BlogAbility::TagDelete,
    ];

    public function __construct(private readonly Container $container) {}

    public function canCreatePost(?string $actorId): bool
    {
        return $this->allowsGloballyOrInEnabledCategory($actorId, BlogAbility::PostCreate);
    }

    public function canPublishPost(?string $actorId): bool
    {
        return $this->allowsGloballyOrInEnabledCategory($actorId, BlogAbility::PostPublish);
    }

    public function canAccessDrafts(?string $actorId): bool
    {
        if ($this->canCreatePost($actorId) || $this->canPublishPost($actorId)) {
            return true;
        }

        return $this->allowsAny($actorId, self::DRAFT_ABILITIES);
    }

    public function canAccessModeration(?string $actorId): bool
    {
        return $this->allowsAny($actorId, self::MODERATION_ABILITIES);
    }

    public function canManageCategories(?string $actorId): bool
    {
        return $this->allowsAny($actorId, self::CATEGORY_ABILITIES);
    }

    public function canManageTags(?string $actorId): bool
    {
        return $this->allowsAny($actorId, self::TAG_ABILITIES);
    }

    public function allows(?string $actorId, BlogAbility $ability, int|string|null $subject = null): bool
    {
        if (! $this->hasViewer($actorId)) {
            return false;
        }

        return $this->authorizer()->allows(new BlogAuthorizationContext($actorId, $ability, $subject));
    }

    private function allowsGloballyOrInEnabledCategory(?string $actorId, BlogAbility $ability): bool
    {
        if (! $this->hasViewer($actorId)) {
            return false;
        }

        if ($this->allows($actorId, $ability)) {
            return true;
        }

        return $this->allowsInAnyEnabledCategory($actorId, $ability);
    }

    /**
     * @param  list<BlogAbility>  $abilities
     */
    private function allowsAny(?string $actorId, array $abilities): bool
    {
        return array_filter(
            $abilities,
            fn (BlogAbility $ability): bool => $this->allows($actorId, $ability),
        ) !== [];
    }

    private function allowsInAnyEnabledCategory(string $actorId, BlogAbility $ability): bool
    {
        $categoryIds = BlogCategory::query()
            ->enabled()
            ->pluck('id')
            ->map(static fn (mixed $id): int => (int) $id)
            ->all();

        return array_any(
            $categoryIds,
            fn (int $id): bool => $this->allows($actorId, $ability, $id),
        );
    }

    /**
     * @phpstan-assert-if-true non-empty-string $actorId
     */
    private function hasViewer(?string $actorId): bool
    {
        return $actorId !== null && trim($actorId) !== '';
    }

    private function authorizer(): BlogAuthorizer
    {
        /** @var BlogAuthorizer $authorizer */
        $authorizer = $this->container->make(BlogAuthorizer::class);

        return $authorizer;
    }
}
