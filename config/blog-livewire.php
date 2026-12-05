<?php

declare(strict_types=1);

return [
    /*
    | The Blade layout view wrapping every Studeo Blog Livewire screen.
    */
    'layout' => 'blog-livewire::layouts.app',

    /*
    | Route middleware applied to every Blog Livewire screen route.
    */
    'middleware' => ['web'],

    /*
    | Named route used to redirect unauthenticated visitors on gated screens.
    | When absent or empty, gated screens return HTTP 401 instead.
    */
    'login_route' => 'login',

    /*
    | Controls whether the package subnavigation header sticks to the top
    | (using --blog-nav-top) or flows normally inside a host layout.
    */
    'sticky_nav' => true,

    /*
    | Controls whether the package subnavigation bar renders at all.
    */
    'show_nav' => true,

    /*
    | Controls whether the package brand mark renders inside the subnavigation.
    | Host applications wrapping the blog in a hero header may set this to false.
    */
    'show_brand' => true,

    /*
    | Controls whether the default Blog index page header renders above the feed.
    */
    'show_page_header' => true,

    /*
    | Controls whether the non-sticky single-row category/topic pill bar renders.
    */
    'show_topic_bar' => true,

    /*
    | Feed card presentation mode on discovery screens: 'list' or 'editorial'.
    */
    'feed_layout' => 'list',

    /*
    | Optional Blade view name rendered above the Blog navigation shell.
    */
    'hero_view' => null,

    /*
    | Optional Blade view name rendered in the discovery sidebar.
    */
    'discovery_sidebar_view' => null,

    /*
    | Optional Blade view name rendered in the article detail sidebar.
    */
    'post_sidebar_view' => null,
];
