<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Models\BlogPost;

/**
 * Evaluates post, flat-comment, draft-row, and image-upload abilities with scalar IDs via BlogAuthorizer.
 */
final class BlogPostAbilities
{
    /** @var array<string, BlogAbility> */
    private const array POST_ABILITIES = [
        'canUpdate' => BlogAbility::PostUpdate,
        'canDelete' => BlogAbility::PostDelete,
        'canPublish' => BlogAbility::PostPublish,
        'canPin' => BlogAbility::PostPin,
        'canLock' => BlogAbility::PostLock,
        'canEnable' => BlogAbility::PostEnable,
        'canReact' => BlogAbility::PostReact,
    ];

    /** @var array<string, BlogAbility> */
    private const array COMMENT_ABILITIES = [
        'canDelete' => BlogAbility::CommentDelete,
        'canReact' => BlogAbility::CommentReact,
    ];

    /** @var array<string, bool> */
    private const array EMPTY_POST_ABILITIES = [
        'canUpdate' => false,
        'canDelete' => false,
        'canPublish' => false,
        'canPin' => false,
        'canLock' => false,
        'canEnable' => false,
        'canReact' => false,
        'canVote' => false,
        'canBookmark' => false,
        'canFlag' => false,
        'canComment' => false,
    ];

    /** @var array<string, bool> */
    private const array EMPTY_COMMENT_ABILITIES = [
        'canUpdate' => false,
        'canDelete' => false,
        'canReact' => false,
        'canVote' => false,
        'canBookmark' => false,
        'canFlag' => false,
    ];

    public function __construct(private readonly Container $container) {}

    /**
     * @return array<string, bool>
     */
    public function forPost(?string $actorId, BlogPost $post): array
    {
        if (! $this->hasViewer($actorId)) {
            return self::EMPTY_POST_ABILITIES;
        }

        $authorizer = $this->authorizer();
        $abilities = $this->evaluateAbilityMap($authorizer, $actorId, $post->id, self::POST_ABILITIES);
        $abilities['canVote'] = $this->canVoteTarget($abilities['canReact'], $actorId, $post->author_id);
        $abilities['canBookmark'] = $abilities['canReact'];
        $abilities['canFlag'] = $this->allows($authorizer, $actorId, BlogAbility::PostFlag, $post->id);
        $abilities['canComment'] = $this->canCreateComment($authorizer, $actorId, $post);

        return $abilities;
    }

    /**
     * @return array<string, bool>
     */
    public function forComment(?string $actorId, ?int $commentId, bool $postLocked = false, ?string $authorId = null): array
    {
        if (! $this->hasCommentTarget($actorId, $commentId)) {
            return self::EMPTY_COMMENT_ABILITIES;
        }

        /** @var string $actorId */
        /** @var int $commentId */
        $authorizer = $this->authorizer();
        $mapped = $this->evaluateAbilityMap($authorizer, $actorId, $commentId, self::COMMENT_ABILITIES);

        return [
            'canUpdate' => $this->canUpdateComment($authorizer, $actorId, $commentId, $postLocked),
            ...$mapped,
            'canVote' => $this->canVoteTarget($mapped['canReact'], $actorId, $authorId),
            'canBookmark' => $mapped['canReact'],
            'canFlag' => $this->allows($authorizer, $actorId, BlogAbility::CommentFlag, $commentId),
        ];
    }

    /**
     * @return array{canUpdate: bool, canPublish: bool}
     */
    public function forDraftRow(?string $actorId, int $postId): array
    {
        if (! $this->hasViewer($actorId)) {
            return ['canUpdate' => false, 'canPublish' => false];
        }

        $authorizer = $this->authorizer();

        return [
            'canUpdate' => $this->allows($authorizer, $actorId, BlogAbility::PostUpdate, $postId),
            'canPublish' => $this->allows($authorizer, $actorId, BlogAbility::PostPublish, $postId),
        ];
    }

    public function canUploadImages(?string $actorId): bool
    {
        return $this->hasViewer($actorId) && $this->imagesEnabled() && $this->allowsAuthoring($actorId);
    }

    /**
     * @param  array<string, BlogAbility>  $map
     * @return array<string, bool>
     */
    private function evaluateAbilityMap(BlogAuthorizer $authorizer, string $actorId, int $subjectId, array $map): array
    {
        $resolved = [];

        foreach ($map as $key => $ability) {
            $resolved[$key] = $this->allows($authorizer, $actorId, $ability, $subjectId);
        }

        return $resolved;
    }

    private function canVoteTarget(bool $canReact, string $actorId, ?string $authorId): bool
    {
        return $canReact && ($authorId === null || $actorId !== $authorId);
    }

    private function canCreateComment(BlogAuthorizer $authorizer, string $actorId, BlogPost $post): bool
    {
        return ! $post->is_locked && $this->allows($authorizer, $actorId, BlogAbility::CommentCreate, $post->id);
    }

    private function canUpdateComment(BlogAuthorizer $authorizer, string $actorId, int $commentId, bool $postLocked): bool
    {
        return ! $postLocked && $this->allows($authorizer, $actorId, BlogAbility::CommentUpdate, $commentId);
    }

    private function allowsAuthoring(string $actorId): bool
    {
        $authorizer = $this->authorizer();

        return $this->allows($authorizer, $actorId, BlogAbility::PostCreate, null)
            || $this->allows($authorizer, $actorId, BlogAbility::PostUpdate, null);
    }

    private function imagesEnabled(): bool
    {
        return (bool) config('blog.images.enabled', true);
    }

    private function allows(BlogAuthorizer $authorizer, string $actorId, BlogAbility $ability, int|string|null $subjectId = null): bool
    {
        return $authorizer->allows(new BlogAuthorizationContext($actorId, $ability, $subjectId));
    }

    private function hasCommentTarget(?string $actorId, ?int $commentId): bool
    {
        return $this->hasViewer($actorId) && $commentId !== null && $commentId > 0;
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
