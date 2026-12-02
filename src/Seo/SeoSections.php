<?php

namespace AltDesign\AltBlog\Seo;

use AltDesign\AltBlog\Foundation\Images\SocialImage;
use AltDesign\AltBlog\Support\BlogConfig;
use AltDesign\AltBlog\Support\Posts;
use Illuminate\Support\Facades\Log;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Contracts\Taxonomies\Term as TermContract;
use Statamic\View\Cascade;
use Throwable;

/**
 * Fills alt-seo's template sections before a page renders: the cropped featured image for
 * link previews on posts, and noindex on tag pages with too few posts to be worth listing.
 * A template that writes the same section itself still wins, because it renders later.
 */
class SeoSections
{
    public const SOCIAL_IMAGE_SECTIONS = ['alt_seo_og_image', 'alt_seo_twitter_image'];

    public const ROBOTS_SECTION = 'alt_seo_robots';

    protected const DEFAULT_TAG_THRESHOLD = 3;

    public function __invoke(Cascade $cascade): void
    {
        $content = $cascade->content();

        try {
            if (Posts::isPost($content)) {
                $this->socialImage($cascade, $content);
            }

            if ($content instanceof TermContract && $this->isTag($content)) {
                $this->thinTag($cascade, $content);
            }
        } catch (Throwable $exception) {
            Log::warning("Alt Blog could not set the search and sharing tags: {$exception->getMessage()}");
        }
    }

    protected function socialImage(Cascade $cascade, EntryContract $post): void
    {
        if ($post->get('alt_seo_social_image')) {
            return;
        }

        if (! $url = SocialImage::url(Posts::featuredImage($post))) {
            return;
        }

        foreach (self::SOCIAL_IMAGE_SECTIONS as $section) {
            $cascade->sections()->put($section, $url);
        }
    }

    protected function thinTag(Cascade $cascade, TermContract $term): void
    {
        $threshold = BlogConfig::integerSetting('tag_index_threshold', self::DEFAULT_TAG_THRESHOLD);

        if ($term->get('alt_seo_noindex')) {
            return;
        }

        $published = $term->queryEntries()
            ->where('collection', BlogConfig::postsCollection())
            ->where('site', $term->locale())
            ->whereStatus('published')
            ->count();

        if ($published >= $threshold) {
            return;
        }

        $follow = $term->get('alt_seo_nofollow') ? 'nofollow' : 'follow';

        $cascade->sections()->put(self::ROBOTS_SECTION, "noindex, {$follow}");
    }

    protected function isTag(TermContract $term): bool
    {
        return $term->taxonomyHandle() === BlogConfig::tagsTaxonomy();
    }
}
