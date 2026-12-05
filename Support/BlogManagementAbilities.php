<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Enums\BlogAbility;

/**
 * Evaluates flat moderation, user suspension, category, and tag management abilities with fresh container resolution.
 */
final class BlogManagementAbilities
{
    /** @var array<string, BlogAbility> */
    private const array QUEUE_ABILITIES = [
        'post' => BlogAbility::PostModerate,
        'comment' => BlogAbility::CommentModerate,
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

    /** @return list<string> */
    public function grantedQueueTypes(?string $actorId): array
    {
        $types = [];

        foreach (self::QUEUE_ABILITIES as $type => $ability) {
            $types = $this->appendTypeIfAllowed($types, $actorId, $type, $ability);
        }

        return $types;
    }

    /** @return list<string> */
    public function resolveRequestedQueueTypes(?string $actorId, ?string $requestedType): array
    {
        $granted = $this->grantedQueueTypes($actorId);
        $normalized = is_string($requestedType) ? strtolower(trim($requestedType)) : '';

        if ($normalized === '') {
            return $granted;
        }

        return in_array($normalized, $granted, true) ? [$normalized] : [];
    }

    public function canSuspend(?string $actorId): bool
    {
        return $this->allows($actorId, BlogAbility::UserSuspend);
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

    public function canModerateType(?string $actorId, string $contentType, ?int $subject = null): bool
    {
        $ability = self::QUEUE_ABILITIES[$contentType] ?? null;

        return $ability !== null && $this->allows($actorId, $ability, $subject);
    }

    public function canCreateCategory(?string $actorId): bool
    {
        return $this->allows($actorId, BlogAbility::CategoryCreate);
    }

    public function canCreateTag(?string $actorId): bool
    {
        return $this->allows($actorId, BlogAbility::TagCreate);
    }

    /** @return array{canUpdate: bool, canDelete: bool, canPin: bool, canEnable: bool} */
    public function categoryPermissions(?string $actorId, int $categoryId): array
    {
        return [
            'canUpdate' => $this->allows($actorId, BlogAbility::CategoryUpdate, $categoryId),
            'canDelete' => $this->allows($actorId, BlogAbility::CategoryDelete, $categoryId),
            'canPin' => $this->allows($actorId, BlogAbility::CategoryPin, $categoryId),
            'canEnable' => $this->allows($actorId, BlogAbility::CategoryEnable, $categoryId),
        ];
    }

    /** @return array{canUpdate: bool, canDelete: bool} */
    public function tagPermissions(?string $actorId, int $tagId): array
    {
        return [
            'canUpdate' => $this->allows($actorId, BlogAbility::TagUpdate, $tagId),
            'canDelete' => $this->allows($actorId, BlogAbility::TagDelete, $tagId),
        ];
    }

    public function ensureCanAccessModeration(string $actorId): void
    {
        if (! $this->canAccessModeration($actorId)) {
            abort(403);
        }
    }

    public function ensureCanManageCategories(string $actorId): void
    {
        if (! $this->canManageCategories($actorId)) {
            abort(403);
        }
    }

    public function ensureCanManageTags(string $actorId): void
    {
        if (! $this->canManageTags($actorId)) {
            abort(403);
        }
    }

    public function allows(?string $actorId, BlogAbility $ability, int|string|null $subject = null): bool
    {
        if (! $this->hasViewer($actorId)) {
            return false;
        }

        return $this->authorizer()->allows(new BlogAuthorizationContext($actorId, $ability, $subject));
    }

    /** @param list<BlogAbility> $abilities */
    private function allowsAny(?string $actorId, array $abilities): bool
    {
        return array_filter(
            $abilities,
            fn (BlogAbility $ability): bool => $this->allows($actorId, $ability),
        ) !== [];
    }

    /**
     * @param  list<string>  $types
     * @return list<string>
     */
    private function appendTypeIfAllowed(array $types, ?string $actorId, string $type, BlogAbility $ability): array
    {
        if ($this->allows($actorId, $ability)) {
            $types[] = $type;
        }

        return $types;
    }

    /** @phpstan-assert-if-true non-empty-string $actorId */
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
