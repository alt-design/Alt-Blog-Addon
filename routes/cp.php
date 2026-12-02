<?php

use AltDesign\AltBlog\Guide\GuideController;
use Illuminate\Support\Facades\Route;

Route::get('blog/guide', GuideController::class)->name('alt-blog.guide');
