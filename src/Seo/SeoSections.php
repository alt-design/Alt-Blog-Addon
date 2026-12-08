<?php

namespace AltDesign\AltBlog\Seo;

use AltDesign\AltBlog\Foundation\Images\SocialImage;
use AltDesign\AltBlog\Support\BlogConfig;
use AltDesign\AltBlog\Support\Posts;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Contracts\Taxonomies\Term as TermContract;
use Statamic\Modifiers\Modify;
use Statamic\View\Cascade;
use Throwable;

/**
 * Fills alt-seo's template sections before a page renders: a description from the standfirst,
 * category description or author bio, the cropped featured image for link previews on posts,
 * and noindex on tag pages with too few posts to be worth listing. Each one gives way to the
 * editor's own value on the Search and sharing tab. A template that writes the same section
 * itself still wins, because it renders later.
 */
class SeoSections
{
    public const DESCRIPTION_SECTION = 'alt_seo_description';

    public const SOCIAL_DESCRIPTION_SECTIONS = ['alt_seo_og_description', 'alt_seo_twitter_description'];

    public const SOCIAL_IMAGE_SECTIONS = ['alt_seo_og_image', 'alt_seo_twitter_image'];

    public const ROBOTS_SECTION = 'alt_seo_robots';

    protected const DESCRIPTION_LENGTH = 160;

    protected const DEFAULT_TAG_THRESHOLD = 3;

    public function __invoke(Cascade $cascade): void
    {
        $content = $cascade->content();

        try {
            $this->description($cascade, $content);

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

    protected function description(Cascade $cascade, mixed $content): void
    {
        if (! $summary = $this->summary($content)) {
            return;
        }

        if (! $content->get('alt_seo_meta_description')) {
            $cascade->sections()->put(self::DESCRIPTION_SECTION, $summary);
        }

        if (! $content->get('alt_seo_social_description')) {
            foreach (self::SOCIAL_DESCRIPTION_SECTIONS as $section) {
                $cascade->sections()->put($section, $summary);
            }
        }
    }

    /**
     * The page's own summary as plain text, escaped for an attribute, since alt-seo prints a
     * section as it is.
     */
    protected function summary(mixed $content): ?string
    {
        $text = match (true) {
            Posts::isPost($content) => $content->get(BlogConfig::STANDFIRST),
            Posts::isAuthor($content) => Modify::value($content->get(BlogConfig::AUTHOR_BIO))->bardText()->fetch(),
            $content instanceof TermContract && $this->isBlogTerm($content) => $content->get(BlogConfig::TERM_DESCRIPTION),
            default => null,
        };

        $text = is_string($text) ? Str::squish(strip_tags($text)) : '';

        return $text === '' ? null : e(Str::limit($text, self::DESCRIPTION_LENGTH, '…', preserveWords: true));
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

    protected function isBlogTerm(TermContract $term): bool
    {
        return $this->isTag($term) || $term->taxonomyHandle() === BlogConfig::categoriesTaxonomy();
    }
}
