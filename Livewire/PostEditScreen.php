<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\WithFileUploads;
use Studeo\Blog\Actions\UpdateBlogPostAction;
use Studeo\Blog\Data\BlogPostInput;
use Studeo\Blog\Enums\BlogAbility;
use Studeo\Blog\Exceptions\BlogException;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\BlogLivewire\Support\BlogPostAbilities;
use Studeo\BlogLivewire\Support\BlogPostFormSupport;
use Studeo\BlogLivewire\Support\BlogPostInteractionHandler;
use Studeo\BlogLivewire\Support\BlogPostPayloadBuilder;
use Studeo\BlogLivewire\Support\BlogPostStateHandler;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Authenticated screen for editing posts, managing cover images, publishing/scheduling, unpublishing, and deletion.
 */
final class PostEditScreen extends Screen
{
    use InteractsWithPostComposer;
    use WithFileUploads;

    public string $postSlug = '';

    public int|string $categoryId = '';

    public string $title = '';

    public ?string $slug = null;

    public ?string $excerpt = null;

    public string $body = '';

    public string $scheduledAt = '';

    public function mount(string $post): void
    {
        $this->postSlug = $post;
        $actorId = $this->requireActorId();
        $forms = app(BlogPostFormSupport::class);
        $model = $forms->resolveEditablePost($post, $actorId);
        $this->fill(app(BlogPostPayloadBuilder::class)->editFormState($model, $forms->presentEditMeta($model, $actorId)));
    }

    public function save(): void
    {
        $actorId = $this->requireActorId();
        $builder = app(BlogPostPayloadBuilder::class);
        $this->prepareValidation($builder);
        $forms = app(BlogPostFormSupport::class);
        $model = $forms->resolveEditablePost($this->postSlug, $actorId);
        $input = $builder->fromUpdateForm($model, $this->only([
            'categoryId', 'title', 'body', 'slug', 'excerpt', 'featuredImageId', 'selectedTags', 'tagsInput',
        ]));
        $this->updateAndRedirect($model, $input, $actorId, $forms);
    }

    public function publishNow(): void
    {
        $actorId = $this->requireActorId();
        $model = app(BlogPostFormSupport::class)->resolveEditablePost($this->postSlug, $actorId, BlogAbility::PostPublish);
        $this->applyOutcome(app(BlogPostInteractionHandler::class)->publishPost($model, $actorId));
    }

    public function schedulePost(): void
    {
        $actorId = $this->requireActorId();
        $this->validate(app(BlogPostPayloadBuilder::class)->scheduleRules());
        $model = app(BlogPostFormSupport::class)->resolveEditablePost($this->postSlug, $actorId, BlogAbility::PostPublish);
        $this->applyOutcome(app(BlogPostInteractionHandler::class)->publishPost($model, $actorId, $this->scheduledAt));
    }

    public function unpublishPost(): void
    {
        $actorId = $this->requireActorId();
        $model = app(BlogPostFormSupport::class)->resolveEditablePost($this->postSlug, $actorId, BlogAbility::PostPublish);
        $this->applyOutcome(app(BlogPostInteractionHandler::class)->unpublishPost($model, $actorId, 'post.edit'));
    }

    public function toggleState(string $control): void
    {
        $actorId = $this->requireActorId();
        $model = app(BlogPostFormSupport::class)->resolveEditablePost($this->postSlug, $actorId, $this->abilityForControl($control));
        $result = app(BlogPostStateHandler::class)->toggle($model, $control, $actorId, 'post.edit');

        if ($result['error'] !== null) {
            $this->formError = $result['error'];

            return;
        }

        if ($result['flash'] !== null) {
            $this->flashStatus($result['flash']);
        }
    }

    public function deletePost(): void
    {
        $actorId = $this->requireActorId();
        $model = app(BlogPostFormSupport::class)->resolveEditablePost($this->postSlug, $actorId, BlogAbility::PostDelete);
        $this->applyOutcome(app(BlogPostInteractionHandler::class)->deletePost($model, $actorId, 'post.edit'));
    }

    private function abilityForControl(string $control): BlogAbility
    {
        return match ($control) {
            'pin' => BlogAbility::PostPin,
            'lock' => BlogAbility::PostLock,
            'enable' => BlogAbility::PostEnable,
            default => BlogAbility::PostUpdate,
        };
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.post-edit-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.edit.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forScreen('post.edit', ['post' => $this->postSlug], title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $forms = app(BlogPostFormSupport::class);
        $model = $forms->resolveEditablePost($this->postSlug, $actorId);

        return [
            'navigation' => app(BlogNavigation::class)->build('post.edit'),
            'post' => $forms->presentEditMeta($model, $actorId),
            'categories' => $forms->categories($actorId, $model->category),
            'tagSuggestions' => $forms->tagSuggestions(),
            'previewHtml' => $this->composerTab === 'preview' ? $forms->renderPreview($this->body) : '',
            'canUploadImages' => app(BlogPostAbilities::class)->canUploadImages($actorId),
        ];
    }

    private function prepareValidation(BlogPostPayloadBuilder $builder): void
    {
        $this->formError = null;
        $this->slug = $builder->nullableText($this->slug);
        $this->excerpt = $builder->nullableText($this->excerpt);
        $this->validate($builder->editRules());
    }

    private function updateAndRedirect(BlogPost $model, BlogPostInput $input, string $actorId, BlogPostFormSupport $forms): void
    {
        try {
            $updated = app(UpdateBlogPostAction::class)($model, $input, $actorId);
            $this->postSlug = $updated->slug;
            $outcome = $forms->redirectAfterUpdate($updated);
            $this->flashStatus($outcome['flash']);
            $this->redirect($outcome['url']);
        } catch (BlogException $exception) {
            $this->formError = $exception->getMessage();
        }
    }

    /** @param array{redirect: ?string, flash: ?string, error: ?string} $result */
    private function applyOutcome(array $result): void
    {
        if ($result['redirect'] !== null) {
            $this->flashStatus($result['flash']);
            $this->redirect($result['redirect']);

            return;
        }

        $this->formError = $result['error'];
    }
}
