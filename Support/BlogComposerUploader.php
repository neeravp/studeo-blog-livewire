<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Container\Container;
use Illuminate\Contracts\Validation\Factory as ValidationFactory;
use Illuminate\Http\UploadedFile;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Studeo\Blog\Actions\UploadBlogImageAction;
use Studeo\Blog\Exceptions\BlogImageException;
use Studeo\Blog\Exceptions\UserSuspendedException;
use Studeo\Blog\Rules\ImageRules;

/**
 * Validates and stores inline Markdown and featured cover image uploads via studeo/blog and studeo/images.
 */
final class BlogComposerUploader
{
    public function __construct(
        private readonly Container $container,
        private readonly ValidationFactory $validator,
    ) {}

    /**
     * @return array{ok: bool, id: ?int, url: ?string, srcset: ?string, markdown: ?string, error: ?string}
     */
    public function upload(mixed $file, ?string $actorId): array
    {
        if (! $this->hasActor($actorId)) {
            return $this->failure('Authentication is required to upload images.');
        }

        $validationError = $this->validateUpload($file);

        if ($validationError !== null) {
            return $this->failure($validationError);
        }

        /** @var UploadedFile $file */
        return $this->storeImage($file, $actorId);
    }

    private function validateUpload(mixed $file): ?string
    {
        $validator = $this->validator->make(['image' => $file], ImageRules::rules());

        if ($validator->fails()) {
            return (string) $validator->errors()->first('image');
        }

        return null;
    }

    /**
     * @return array{ok: bool, id: ?int, url: ?string, srcset: ?string, markdown: ?string, error: ?string}
     */
    private function storeImage(UploadedFile $file, string $actorId): array
    {
        try {
            /** @var UploadBlogImageAction $upload */
            $upload = $this->container->make(UploadBlogImageAction::class);
            $stored = $upload($this->resolveSource($file), $actorId);
            $this->cleanupTemporaryUpload($file);

            return [
                'ok' => true,
                'id' => $stored->id,
                'url' => $stored->url,
                'srcset' => $stored->srcset,
                'markdown' => "![image]({$stored->url})",
                'error' => null,
            ];
        } catch (AuthorizationException|BlogImageException|UserSuspendedException $exception) {
            $this->cleanupTemporaryUpload($file);

            return $this->failure($exception->getMessage());
        }
    }

    private function resolveSource(UploadedFile $file): UploadedFile|string
    {
        if ($file instanceof TemporaryUploadedFile) {
            return (string) $file->get();
        }

        return $file;
    }

    private function cleanupTemporaryUpload(UploadedFile $file): void
    {
        if ($file instanceof TemporaryUploadedFile) {
            $file->delete();
        }
    }

    /**
     * @phpstan-assert-if-true non-empty-string $actorId
     */
    private function hasActor(?string $actorId): bool
    {
        return $actorId !== null && trim($actorId) !== '';
    }

    /**
     * @return array{ok: false, id: null, url: null, srcset: null, markdown: null, error: string}
     */
    private function failure(string $message): array
    {
        return [
            'ok' => false,
            'id' => null,
            'url' => null,
            'srcset' => null,
            'markdown' => null,
            'error' => $message,
        ];
    }
}
