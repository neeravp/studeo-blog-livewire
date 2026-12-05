<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Livewire;

use Illuminate\Contracts\View\Factory as ViewFactory;
use Illuminate\Contracts\View\View as ViewContract;
use Livewire\Attributes\On;
use Livewire\Component;
use Studeo\Blog\Actions\FlagBlogContentAction;
use Studeo\Blog\Contracts\BlogActorResolver;
use Studeo\Blog\Data\BlogFlagInput;
use Studeo\Blog\Enums\BlogFlagReason;
use Studeo\Blog\Exceptions\BlogException;
use Studeo\Blog\Rules\FlagRules;

/**
 * Accessible modal dialog for reporting blog posts or flat comments.
 */
final class FlagModal extends Component
{
    public bool $open = false;

    public string $targetType = 'post';

    public ?int $targetId = null;

    public string $reason = 'spam';

    public string $notes = '';

    public ?string $formError = null;

    #[On('blog-open-flag')]
    public function openFlag(string $targetType, int $targetId): void
    {
        $this->targetType = $targetType === 'comment' ? 'comment' : 'post';
        $this->targetId = $targetId;
        $this->reason = BlogFlagReason::Spam->value;
        $this->notes = '';
        $this->formError = null;
        $this->open = true;
    }

    public function closeFlag(): void
    {
        $this->open = false;
        $this->targetId = null;
        $this->notes = '';
        $this->formError = null;
    }

    public function submitFlag(): void
    {
        $this->formError = null;
        $this->validate($this->validationRules());

        try {
            app(FlagBlogContentAction::class)($this->buildInput());
            $this->closeFlag();
            $this->dispatch('blog-flash-status', message: (string) __('blog-livewire::blog.flag.submitted'));
            $this->dispatch('blog-post-mutated');
        } catch (BlogException $exception) {
            $this->formError = $exception->getMessage();
        }
    }

    public function render(): ViewContract
    {
        /** @var view-string $viewName */
        $viewName = 'blog-livewire::livewire.flag-modal';

        return app(ViewFactory::class)->make($viewName, [
            'reasons' => BlogFlagReason::labels(),
        ]);
    }

    private function buildInput(): BlogFlagInput
    {
        $trimmedNotes = trim($this->notes);

        return BlogFlagInput::fromValidated([
            'user_id' => $this->requireActorId(),
            'flaggable_type' => $this->targetType,
            'flaggable_id' => (int) $this->targetId,
            'reason' => $this->reason,
            'notes' => $trimmedNotes === '' ? null : $trimmedNotes,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validationRules(): array
    {
        $rules = FlagRules::rules();

        return [
            'targetType' => $rules['flaggable_type'],
            'targetId' => $rules['flaggable_id'],
            'reason' => $rules['reason'],
            'notes' => $rules['notes'],
        ];
    }

    private function requireActorId(): string
    {
        $actorId = app(BlogActorResolver::class)->resolveActorId();

        if ($actorId === null) {
            abort(401);
        }

        return $actorId;
    }
}
