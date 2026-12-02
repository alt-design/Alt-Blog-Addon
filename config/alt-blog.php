<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content handles
    |--------------------------------------------------------------------------
    |
    | The collections, taxonomies and globals the blog is built from. These
    | match the blog starter kit, so a site built from it needs no changes.
    |
    */

    'collections' => [
        'posts' => 'posts',
        'authors' => 'authors',
    ],

    'taxonomies' => [
        'categories' => 'categories',
        'tags' => 'tags',
    ],

    'globals' => [
        'settings' => 'blog_settings',
        'brand' => 'brand',
    ],

    /*
    |--------------------------------------------------------------------------
    | Feed
    |--------------------------------------------------------------------------
    |
    | The RSS feed of the latest posts. Set the path to null to turn it off.
    | A null title uses the site's name.
    |
    */

    'feed' => [
        'path' => 'feed',
        'title' => null,
        'limit' => 20,
    ],

    /*
    |--------------------------------------------------------------------------
    | Editor's guide
    |--------------------------------------------------------------------------
    |
    | Links shown at the end of the editor's guide in the control panel, for
    | whoever looks after the site. Leave them empty and no help block shows.
    |
    */

    'guide' => [
        'help_url' => null,
        'support_url' => null,
    ],

];
