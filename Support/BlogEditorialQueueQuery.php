<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire\Support;

use Illuminate\Contracts\Container\Container;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Studeo\Blog\Contracts\BlogAuthorContract;
use Studeo\Blog\Data\BlogAuthorData;
use Studeo\Blog\Data\BlogPostData;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Services\BlogFeaturedImageResolver;

/**
 * Queries all-author editorial queue posts with single-batch non-PII author attribution.
 */
final class BlogEditorialQueueQuery
{
    public function __construct(
        private readonly Container $container,
        private readonly BlogFeaturedImageResolver $featuredImages,
    ) {}

    /**
     * @return LengthAwarePaginator<int, BlogPostData>
     */
    public function paginate(string $state, int $perPage, int $page): LengthAwarePaginator
    {
        $paginator = $this->buildQuery($state)->paginate(perPage: $perPage, page: $page);
        /** @var Collection<int, BlogPost> $posts */
        $posts = collect($paginator->items());
        $authors = $this->resolveAuthors($posts);
        $mapped = $posts->map(fn (BlogPost $post): BlogPostData => $this->mapPostData($post, $authors));

        return new LengthAwarePaginator(
            $mapped,
            $paginator->total(),
            $paginator->perPage(),
            $paginator->currentPage(),
            ['path' => $paginator->path(), 'pageName' => $paginator->getPageName()],
        );
    }

    /**
     * @return Builder<BlogPost>
     */
    private function buildQuery(string $state): Builder
    {
        $query = BlogPost::query()->with(['category', 'tags', 'featuredImage']);

        return match ($state) {
            'draft' => $query->draft()->orderByDesc('updated_at')->orderByDesc('id'),
            'scheduled' => $query->scheduled()->orderBy('published_at')->orderByDesc('id'),
            'published' => $query->published()->orderByDesc('published_at')->orderByDesc('id'),
            default => $query->orderByDesc('updated_at')->orderByDesc('id'),
        };
    }

    /**
     * @param  Collection<int, BlogPost>  $posts
     * @return array<string, BlogAuthorData>
     */
    private function resolveAuthors(Collection $posts): array
    {
        /** @var list<string> $authorIds */
        $authorIds = array_values(array_unique($posts->pluck('author_id')->all()));

        if ($authorIds === []) {
            return [];
        }

        /** @var BlogAuthorContract $authors */
        $authors = $this->container->make(BlogAuthorContract::class);

        return $authors->resolveAuthors($authorIds);
    }

    /**
     * @param  array<string, BlogAuthorData>  $authors
     */
    private function mapPostData(BlogPost $post, array $authors): BlogPostData
    {
        $image = $this->featuredImages->resolve($post->featuredImage);

        return BlogPostData::fromModel(
            post: $post,
            bodyHtml: '',
            author: $authors[$post->author_id] ?? null,
            featuredImageUrl: $image['url'],
            featuredImageSrcset: $image['srcset'],
        );
    }
}
