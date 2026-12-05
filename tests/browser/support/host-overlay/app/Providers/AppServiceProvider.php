<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Contracts\BlogAuthorContract;
use Studeo\Blog\Contracts\BlogAuthorizationContext;
use Studeo\Blog\Contracts\BlogAuthorizer;
use Studeo\Blog\Data\BlogAuthorData;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Models\BlogComment;
use Studeo\Blog\Models\BlogPost;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        config(['blog-livewire.layout' => 'components.layouts.harness']);

        $this->app->bind(BlogAuthorizer::class, fn (): BlogAuthorizer => new class implements BlogAuthorizer
        {
            public function allows(BlogAuthorizationContext $context): bool
            {
                if (app()->bound('session') && ! app()->runningInConsole()) {
                    $allowed = session()->get('harness_allowed_abilities');
                    if (is_array($allowed)) {
                        return in_array($context->ability->value, $allowed, true);
                    }

                    $denied = session()->get('harness_denied_abilities');
                    if (is_array($denied) && in_array($context->ability->value, $denied, true)) {
                        return false;
                    }
                }

                if ($context->actorId === 'user-reader') {
                    return false;
                }

                if ($context->actorId === 'user-contrib') {
                    return match ($context->ability) {
                        BlogAbility::PostCreate,
                        BlogAbility::CommentCreate,
                        BlogAbility::PostReact,
                        BlogAbility::CommentReact,
                        BlogAbility::PostFlag,
                        BlogAbility::CommentFlag => true,
                        BlogAbility::PostUpdate,
                        BlogAbility::PostDelete => $context->subject === null || (is_numeric($context->subject) && BlogPost::query()->whereKey((int) $context->subject)->where('author_id', 'user-contrib')->exists()),
                        BlogAbility::CommentUpdate,
                        BlogAbility::CommentDelete => $context->subject === null || (is_numeric($context->subject) && BlogComment::query()->whereKey((int) $context->subject)->where('author_id', 'user-contrib')->exists()),
                        default => false,
                    };
                }

                if ($context->actorId === 'user-reviewer') {
                    return match ($context->ability) {
                        BlogAbility::CommentCreate,
                        BlogAbility::PostReact,
                        BlogAbility::CommentReact,
                        BlogAbility::PostFlag,
                        BlogAbility::CommentFlag => true,
                        BlogAbility::CommentUpdate,
                        BlogAbility::CommentDelete => $context->subject === null || (is_numeric($context->subject) && BlogComment::query()->whereKey((int) $context->subject)->where('author_id', 'user-reviewer')->exists()),
                        default => false,
                    };
                }

                return true;
            }
        });

        $this->app->bind(BlogActorResolver::class, fn (): BlogActorResolver => new class implements BlogActorResolver
        {
            public function resolveActorId(): ?string
            {
                if (! app()->bound('session') || app()->runningInConsole()) {
                    return null;
                }

                $actorId = session()->get('harness_actor_id');

                return is_string($actorId) && $actorId !== '' ? $actorId : null;
            }
        });

        $this->app->bind(BlogAuthorContract::class, fn (): BlogAuthorContract => new class implements BlogAuthorContract
        {
            /** @var array<string, BlogAuthorData> */
            private array $authors;

            public function __construct()
            {
                $this->authors = [
                    'user-ada' => new BlogAuthorData('user-ada', 'Ada Lovelace', 'adalovelace', null),
                    'user-grace' => new BlogAuthorData('user-grace', 'Grace Hopper', 'ghopper', null),
                    'user-linus' => new BlogAuthorData('user-linus', 'Linus Torvalds', 'ltorvalds', null),
                    'user-contrib' => new BlogAuthorData('user-contrib', 'Clara Contributor', 'ccontrib', null),
                    'user-editor' => new BlogAuthorData('user-editor', 'Evelyn Editor', 'eeditor', null),
                    'user-reviewer' => new BlogAuthorData('user-reviewer', 'Sam Reviewer', 'sreviewer', null),
                    'user-reader' => new BlogAuthorData('user-reader', 'Regular Reader', 'reader', null),
                ];
            }

            public function resolveAuthor(string $authorId): ?BlogAuthorData
            {
                return $this->authors[$authorId] ?? null;
            }

            public function resolveAuthors(array $authorIds): array
            {
                $resolved = [];

                foreach ($authorIds as $id) {
                    if (isset($this->authors[$id])) {
                        $resolved[$id] = $this->authors[$id];
                    }
                }

                return $resolved;
            }
        });
    }
}
