<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Validation\ValidationException;
use Studeo\Blog\Actions\ModerateBlogContentAction;
use Studeo\Blog\Actions\SuspendBlogUserAction;
use Studeo\Blog\Actions\UnsuspendBlogUserAction;
use Studeo\Blog\Enums\BlogContentStatus;
use Studeo\Blog\Exceptions\BlogException;
use Studeo\Blog\Models\BlogComment;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Rules\SuspensionRules;

/**
 * Executes flat post/comment moderation transitions and user suspension actions via fresh container bindings.
 */
final class BlogModerationHandler
{
    public function __construct(
        private readonly Container $container,
        private readonly ValidationFactory $validator,
    ) {}

    public function moderate(string $contentType, int $contentId, string $statusValue, string $actorId): ?string
    {
        $status = BlogContentStatus::tryFrom($statusValue);
        $target = $this->resolveTarget($contentType, $contentId);

        if ($this->isInvalidModerationTarget($status, $target)) {
            return (string) __('blog-livewire::blog.moderation.target_not_found');
        }

        /** @var BlogContentStatus $status */
        /** @var BlogPost|BlogComment $target */
        return $this->runModerate($target, $status, $actorId);
    }

    public function suspendValidated(string $userId, string $reason, string $until, string $actorId): ?string
    {
        $validated = $this->validateSuspensionInput($userId, $reason, $until);
        $resolvedUntil = is_string($validated['suspendedUntil'] ?? null) ? $validated['suspendedUntil'] : null;

        return $this->suspend(
            (string) $validated['suspendUserId'],
            (string) $validated['suspendReason'],
            $resolvedUntil,
            $actorId,
        );
    }

    public function suspend(string $userId, string $reason, ?string $until, string $actorId): ?string
    {
        /** @var SuspendBlogUserAction $action */
        $action = $this->container->make(SuspendBlogUserAction::class);

        try {
            $action($userId, $reason, $actorId, $until);

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    public function unsuspend(string $userId, string $actorId): ?string
    {
        /** @var UnsuspendBlogUserAction $action */
        $action = $this->container->make(UnsuspendBlogUserAction::class);

        try {
            $action($userId, $actorId);

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    private function runModerate(BlogPost|BlogComment $target, BlogContentStatus $status, string $actorId): ?string
    {
        /** @var ModerateBlogContentAction $action */
        $action = $this->container->make(ModerateBlogContentAction::class);

        try {
            $action($target, $status, $actorId);

            return null;
        } catch (BlogException $exception) {
            return $exception->getMessage();
        }
    }

    private function resolveTarget(string $contentType, int $contentId): BlogPost|BlogComment|null
    {
        return match ($contentType) {
            'post' => BlogPost::query()->find($contentId),
            'comment' => BlogComment::query()->find($contentId),
            default => null,
        };
    }

    private function isInvalidModerationTarget(?BlogContentStatus $status, BlogPost|BlogComment|null $target): bool
    {
        return $status === null || $target === null;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateSuspensionInput(string $userId, string $reason, string $until): array
    {
        $rules = SuspensionRules::rules();
        $trimmedUntil = trim($until);
        $payload = [
            'suspendUserId' => trim($userId),
            'suspendReason' => trim($reason),
            'suspendedUntil' => $trimmedUntil === '' ? null : $trimmedUntil,
        ];
        $validator = $this->validator->make($payload, [
            'suspendUserId' => $rules['user_id'],
            'suspendReason' => $rules['reason'],
            'suspendedUntil' => [...$rules['suspended_until'], 'after:now'],
        ]);

        if ($validator->fails()) {
            throw new ValidationException($validator);
        }

        /** @var array<string, mixed> $validated */
        $validated = $validator->validated();

        return $validated;
    }
}
