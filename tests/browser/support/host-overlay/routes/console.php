<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Studeo\Blog\Enums\BlogReactionType;
use Studeo\Blog\Enums\BlogSlugEntityType;
use Studeo\Blog\Models\BlogCategory;
use Studeo\Blog\Models\BlogComment;
use Studeo\Blog\Models\BlogPost;
use Studeo\Blog\Models\BlogReaction;
use Studeo\Blog\Models\BlogReputationLedger;
use Studeo\Blog\Models\BlogSlugRedirect;
use Studeo\Blog\Models\BlogTag;

Artisan::command('blog:harness-seed', function (): void {
    $announcements = BlogCategory::factory()->pinned()->create([
        'name' => 'Announcements',
        'slug' => 'announcements',
        'description' => 'Official releases, roadmaps, and editorial updates.',
        'order' => 1,
    ]);
    $engineering = BlogCategory::factory()->create([
        'name' => 'Engineering',
        'slug' => 'engineering',
        'description' => 'Routing, Eloquent, queues, and architecture.',
        'order' => 2,
    ]);
    $guides = BlogCategory::factory()->create([
        'name' => 'Guides',
        'slug' => 'guides',
        'description' => 'Pest, dual databases, and Playwright end-to-end checks.',
        'order' => 3,
    ]);
    $hiddenCategory = BlogCategory::factory()->disabled()->create([
        'name' => 'Hidden Category',
        'slug' => 'hidden-category',
    ]);

    $laravelTag = BlogTag::factory()->create(['name' => 'Laravel', 'slug' => 'laravel']);
    $livewireTag = BlogTag::factory()->create(['name' => 'Livewire', 'slug' => 'livewire']);
    $postgresTag = BlogTag::factory()->create(['name' => 'PostgreSQL', 'slug' => 'postgresql']);
    $playwrightTag = BlogTag::factory()->create(['name' => 'Playwright', 'slug' => 'playwright']);

    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Category->value,
        'entity_id' => $engineering->id,
        'old_slug' => 'old-engineering',
    ]);
    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Category->value,
        'entity_id' => $hiddenCategory->id,
        'old_slug' => 'old-hidden',
    ]);
    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Tag->value,
        'entity_id' => $laravelTag->id,
        'old_slug' => 'old-laravel',
    ]);

    $pinned = BlogPost::factory()->pinned()->create([
        'category_id' => $announcements->id,
        'author_id' => 'user-ada',
        'title' => 'Dual Database Testing Architecture',
        'slug' => 'dual-database-testing-architecture',
        'excerpt' => 'Configure PostgreSQL and MySQL test suites cleanly with isolated databases.',
        'body' => "Configure PostgreSQL and MySQL test suites cleanly with ++isolated databases++.\n\n| Engine | Config File |\n| --- | --- |\n| PostgreSQL | phpunit.xml.dist |\n| MySQL | phpunit.mysql.xml.dist |\n\n<script>window.__xss = true;</script>\n\n".implode(' ', array_fill(0, 260, 'database')),
        'views_count' => 340,
        'likes_count' => 28,
        'bookmarks_count' => 4,
        'comments_count' => 3,
        'published_at' => Carbon::now()->subHours(2),
    ]);
    BlogComment::factory()->create([
        'post_id' => $pinned->id,
        'author_id' => 'user-grace',
        'body' => 'Ensure test database names always end in _test with ++explicit++ guards.',
        'likes_count' => 2,
        'created_at' => Carbon::now()->subMinutes(150),
    ]);
    $commentB = BlogComment::factory()->create([
        'post_id' => $pinned->id,
        'author_id' => 'user-linus',
        'body' => 'Run both suites sequentially with stdin closed.',
        'likes_count' => 15,
        'created_at' => Carbon::now()->subMinutes(90),
    ]);
    BlogComment::factory()->create([
        'post_id' => $pinned->id,
        'author_id' => 'user-ada',
        'body' => 'Verify ++inline underline++ rendering without scripts <script>window.__xss = true;</script>.',
        'likes_count' => 5,
        'created_at' => Carbon::now()->subMinutes(30),
    ]);
    BlogComment::factory()->pending()->create([
        'post_id' => $pinned->id,
        'author_id' => 'user-linus',
        'body' => 'Pending comment should remain hidden',
    ]);
    BlogReaction::factory()->create([
        'user_id' => 'user-grace',
        'reactable_type' => 'post',
        'reactable_id' => $pinned->id,
        'scope' => 'vote',
        'type' => BlogReactionType::Like,
    ]);
    BlogReaction::factory()->bookmark()->create([
        'user_id' => 'user-grace',
        'reactable_type' => 'post',
        'reactable_id' => $pinned->id,
    ]);
    BlogReaction::factory()->create([
        'user_id' => 'user-grace',
        'reactable_type' => 'comment',
        'reactable_id' => $commentB->id,
        'scope' => 'vote',
        'type' => BlogReactionType::Like,
    ]);
    $pinned->tags()->sync([$laravelTag->id, $postgresTag->id]);

    $quantum = BlogPost::factory()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-grace',
        'title' => 'QuantumIndexer architecture for fast discovery',
        'slug' => 'quantum-indexer-architecture',
        'excerpt' => null,
        'body' => 'Using QuantumIndexer patterns keeps paginated queries responsive.',
        'views_count' => 210,
        'likes_count' => 95,
        'comments_count' => 1,
        'published_at' => Carbon::now()->subHours(5),
    ]);
    BlogComment::factory()->create([
        'post_id' => $quantum->id,
        'author_id' => 'user-ada',
        'body' => 'Eager-loading categories and tags prevents N+1 bottlenecks.',
    ]);
    $quantum->tags()->sync([$livewireTag->id, $laravelTag->id]);

    $discussed = BlogPost::factory()->create([
        'category_id' => $guides->id,
        'author_id' => 'user-linus',
        'title' => 'Most Discussed Migration Notes',
        'slug' => 'most-discussed-migration-notes',
        'excerpt' => null,
        'body' => 'How should composite index names stay under 64 bytes on MySQL?',
        'views_count' => 64,
        'likes_count' => 5,
        'comments_count' => 18,
        'published_at' => Carbon::now()->subHours(8),
    ]);
    $discussed->tags()->sync([$playwrightTag->id, $postgresTag->id]);

    for ($i = 4; $i <= 24; $i++) {
        $post = BlogPost::factory()->create([
            'category_id' => $i % 2 === 0 ? $engineering->id : $guides->id,
            'author_id' => $i % 3 === 0 ? 'user-linus' : 'user-ada',
            'title' => sprintf('Sample Blog Article %02d', $i),
            'slug' => sprintf('sample-blog-article-%02d', $i),
            'views_count' => 50 - $i,
            'likes_count' => 25 - $i,
            'comments_count' => 0,
            'published_at' => Carbon::now()->subHours(10 + $i),
        ]);
        $post->tags()->sync([$laravelTag->id]);
    }

    $draftPost = BlogPost::factory()->draft()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-ada',
        'title' => 'Unpublished Draft Post',
        'slug' => 'unpublished-draft-post',
    ]);
    BlogPost::factory()->scheduled()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-ada',
        'title' => 'Future Scheduled Post',
        'slug' => 'future-scheduled-post',
    ]);
    $disabledPost = BlogPost::factory()->disabled()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-linus',
        'title' => 'Disabled Hidden Post',
        'slug' => 'disabled-hidden-post',
    ]);
    BlogPost::factory()->pending()->create([
        'category_id' => $engineering->id,
        'author_id' => 'user-linus',
        'title' => 'Pending Moderation Post',
        'slug' => 'pending-moderation-post',
    ]);
    BlogPost::factory()->create([
        'category_id' => $hiddenCategory->id,
        'author_id' => 'user-linus',
        'title' => 'Post In Hidden Category',
        'slug' => 'post-in-hidden-category',
    ]);

    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Post->value,
        'entity_id' => $pinned->id,
        'old_slug' => 'old-dual-db-testing',
    ]);
    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Post->value,
        'entity_id' => $disabledPost->id,
        'old_slug' => 'old-disabled-post',
    ]);
    BlogSlugRedirect::factory()->create([
        'entity_type' => BlogSlugEntityType::Post->value,
        'entity_id' => $draftPost->id,
        'old_slug' => 'old-draft-post',
    ]);

    BlogReputationLedger::factory()->create([
        'user_id' => 'user-ada',
        'actor_id' => 'user-grace',
        'points' => 50,
        'action' => 'post_published',
        'created_at' => Carbon::now()->subDays(2),
    ]);
    BlogReputationLedger::factory()->create([
        'user_id' => 'user-ada',
        'actor_id' => null,
        'points' => 10,
        'action' => 'comment_approved',
        'created_at' => Carbon::now()->subDays(3),
    ]);
    BlogReputationLedger::factory()->create([
        'user_id' => 'user-grace',
        'actor_id' => null,
        'points' => 60,
        'action' => 'post_published',
        'created_at' => Carbon::now()->subDays(12),
    ]);
    BlogReputationLedger::factory()->create([
        'user_id' => 'user-linus',
        'actor_id' => null,
        'points' => 150,
        'action' => 'post_published',
        'created_at' => Carbon::now()->subDays(45),
    ]);
});
