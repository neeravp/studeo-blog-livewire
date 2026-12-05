<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Livewire\WithFileUploads;
use Studeo\Blog\Actions\CreateBlogPostAction;
use Studeo\Blog\Data\BlogPostInput;
use Studeo\Blog\Exceptions\BlogException;
use Studeo\Blog\Services\BlogSeoService;
use Studeo\BlogLivewire\Support\BlogNavigation;
use Studeo\BlogLivewire\Support\BlogNavigationAbilities;
use Studeo\BlogLivewire\Support\BlogPostAbilities;
use Studeo\BlogLivewire\Support\BlogPostFormSupport;
use Studeo\BlogLivewire\Support\BlogPostPayloadBuilder;
use Studeo\Seo\Data\SeoMetaData;

/**
 * Ability-gated screen for authoring, scheduling, or publishing new blog articles with cover and inline images.
 */
final class PostCreateScreen extends Screen
{
    use InteractsWithPostComposer;
    use WithFileUploads;

    public int|string $categoryId = '';

    public string $title = '';

    public ?string $slug = null;

    public ?string $excerpt = null;

    public string $body = '';

    public string $publishMode = 'draft';

    public string $publishedAt = '';

    public function mount(): void
    {
        $this->ensureCanCreatePost($this->requireActorId());
    }

    public function save(): void
    {
        $actorId = $this->requireActorId();
        $builder = app(BlogPostPayloadBuilder::class);
        $this->prepareValidation($builder);
        $canPublish = $this->authorizePublishMode($actorId);
        $input = $builder->fromCreateForm($actorId, $canPublish, $this->only([
            'categoryId', 'title', 'body', 'slug', 'excerpt', 'featuredImageId', 'publishMode', 'publishedAt', 'selectedTags', 'tagsInput',
        ]));
        $this->createAndRedirect($input, $actorId);
    }

    protected function screenView(): string
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.post-create-screen';

        return $viewName;
    }

    protected function screenTitle(): string
    {
        return (string) __('blog-livewire::blog.create.title');
    }

    protected function screenSeo(): SeoMetaData
    {
        return app(BlogSeoService::class)->forScreen('post.create', title: $this->screenTitle());
    }

    /**
     * @return array<string, mixed>
     */
    protected function screenData(): array
    {
        $actorId = $this->requireActorId();
        $this->ensureCanCreatePost($actorId);
        $forms = app(BlogPostFormSupport::class);

        return [
            'navigation' => app(BlogNavigation::class)->build('post.create'),
            'categories' => $forms->categories($actorId),
            'tagSuggestions' => $forms->tagSuggestions(),
            'previewHtml' => $this->composerTab === 'preview' ? $forms->renderPreview($this->body) : '',
            'canUploadImages' => app(BlogPostAbilities::class)->canUploadImages($actorId),
            'canPublish' => app(BlogNavigationAbilities::class)->canPublishPost($actorId),
        ];
    }

    private function ensureCanCreatePost(string $actorId): void
    {
        if (! app(BlogNavigationAbilities::class)->canCreatePost($actorId)) {
            abort(403);
        }
    }

    private function prepareValidation(BlogPostPayloadBuilder $builder): void
    {
        $this->formError = null;
        $this->slug = $builder->nullableText($this->slug);
        $this->excerpt = $builder->nullableText($this->excerpt);
        $this->validate($builder->createRules($this->publishMode));
    }

    private function authorizePublishMode(string $actorId): bool
    {
        $canPublish = app(BlogNavigationAbilities::class)->canPublishPost($actorId);

        if ($this->rejectsPublishMode($canPublish)) {
            abort(403);
        }

        return $canPublish;
    }

    private function rejectsPublishMode(bool $canPublish): bool
    {
        return $this->publishMode !== 'draft' && ! $canPublish;
    }

    private function createAndRedirect(BlogPostInput $input, string $actorId): void
    {
        try {
            $post = app(CreateBlogPostAction::class)($input);
            $outcome = app(BlogPostFormSupport::class)->redirectAfterStore($post, $actorId);
            $this->flashStatus($outcome['flash']);
            $this->redirect($outcome['url']);
        } catch (BlogException $exception) {
            $this->formError = $exception->getMessage();
        }
    }
}
