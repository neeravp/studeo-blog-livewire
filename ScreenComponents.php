<?php

declare(strict_types=1);

namespace Studeo\BlogLivewire;

use Studeo\BlogLivewire\Livewire\BookmarksScreen;
use Studeo\BlogLivewire\Livewire\CategoriesManageScreen;
use Studeo\BlogLivewire\Livewire\CategoryScreen;
use Studeo\BlogLivewire\Livewire\DraftsScreen;
use Studeo\BlogLivewire\Livewire\IndexScreen;
use Studeo\BlogLivewire\Livewire\LeaderboardScreen;
use Studeo\BlogLivewire\Livewire\ModerationScreen;
use Studeo\BlogLivewire\Livewire\PostCreateScreen;
use Studeo\BlogLivewire\Livewire\PostEditScreen;
use Studeo\BlogLivewire\Livewire\PostShowScreen;
use Studeo\BlogLivewire\Livewire\Screen;
use Studeo\BlogLivewire\Livewire\SearchScreen;
use Studeo\BlogLivewire\Livewire\TagScreen;
use Studeo\BlogLivewire\Livewire\TagsManageScreen;

/**
 * Canonical registry mapping Studeo\Blog\Screens keys to Livewire screen components.
 */
final class ScreenComponents
{
    /**
     * @var array<string, class-string<Screen>>
     */
    private const array COMPONENTS = [
        'index' => IndexScreen::class,
        'category' => CategoryScreen::class,
        'tag' => TagScreen::class,
        'search' => SearchScreen::class,
        'post.show' => PostShowScreen::class,
        'post.create' => PostCreateScreen::class,
        'post.edit' => PostEditScreen::class,
        'drafts' => DraftsScreen::class,
        'bookmarks' => BookmarksScreen::class,
        'leaderboard' => LeaderboardScreen::class,
        'moderation' => ModerationScreen::class,
        'categories.manage' => CategoriesManageScreen::class,
        'tags.manage' => TagsManageScreen::class,
    ];

    /**
     * @return array<string, class-string<Screen>>
     */
    public static function all(): array
    {
        return self::COMPONENTS;
    }
}
