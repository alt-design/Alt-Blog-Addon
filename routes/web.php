<?php

use AltDesign\AltBlog\Feed\FeedController;
use Illuminate\Support\Facades\Route;

if ($path = config('alt-blog.feed.path')) {
    Route::get($path, FeedController::class)->name('alt-blog.feed');
}
