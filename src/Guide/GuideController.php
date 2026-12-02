<?php

namespace AltDesign\AltBlog\Guide;

use AltDesign\AltBlog\Support\BlogConfig;
use Illuminate\Contracts\View\View;
use Statamic\Facades\Site;
use Statamic\Facades\User;
use Statamic\Http\Controllers\CP\CpController;

class GuideController extends CpController
{
    public function __invoke(): View
    {
        $collection = BlogConfig::postsCollection();

        return view('alt-blog::guide.index', [
            'title' => __('Editor\'s guide'),
            'createUrl' => User::current()->can("create {$collection} entries")
                ? cp_route('collections.entries.create', [$collection, Site::selected()->handle()])
                : null,
            'helpUrl' => $this->webUrl(config('alt-blog.guide.help_url')),
            'supportUrl' => $this->webUrl(config('alt-blog.guide.support_url')),
        ]);
    }

    protected function webUrl(mixed $url): ?string
    {
        return is_string($url) && preg_match('#^(https?://|mailto:)#i', $url) ? $url : null;
    }
}
