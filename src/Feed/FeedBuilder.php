<?php

namespace AltDesign\AltBlog\Feed;

use AltDesign\AltBlog\Foundation\Content\BardBlocks;
use AltDesign\AltBlog\Support\BlogConfig;
use AltDesign\AltBlog\Support\Posts;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Statamic\Contracts\Assets\Asset;
use Statamic\Contracts\Entries\Entry as EntryContract;
use Statamic\Facades\URL;
use XMLWriter;

/**
 * Writes posts out as RSS 2.0, with the post body in content:encoded for feed readers and
 * email tools that send posts from a feed.
 */
class FeedBuilder
{
    /**
     * @param  Collection<int, EntryContract>  $posts
     */
    public function build(Collection $posts, string $title, string $siteUrl, string $feedUrl, ?string $description = null, ?string $language = null): string
    {
        $xml = new XMLWriter;
        $xml->openMemory();
        $xml->setIndent(true);
        $xml->startDocument('1.0', 'UTF-8');

        $xml->startElement('rss');
        $xml->writeAttribute('version', '2.0');
        $xml->writeAttribute('xmlns:atom', 'http://www.w3.org/2005/Atom');
        $xml->writeAttribute('xmlns:content', 'http://purl.org/rss/1.0/modules/content/');
        $xml->writeAttribute('xmlns:dc', 'http://purl.org/dc/elements/1.1/');

        $xml->startElement('channel');
        $xml->writeElement('title', $title);
        $xml->writeElement('link', $siteUrl);
        $xml->writeElement('description', $description ?: $title);

        if ($language) {
            $xml->writeElement('language', $language);
        }

        $xml->startElement('atom:link');
        $xml->writeAttribute('href', $feedUrl);
        $xml->writeAttribute('rel', 'self');
        $xml->writeAttribute('type', 'application/rss+xml');
        $xml->endElement();

        if ($latest = $posts->map(fn (EntryContract $post) => $post->date())->filter()->max()) {
            $xml->writeElement('lastBuildDate', $this->date($latest));
        }

        foreach ($posts as $post) {
            $this->item($xml, $post, $siteUrl);
        }

        $xml->endElement();
        $xml->endElement();
        $xml->endDocument();

        return $xml->outputMemory();
    }

    protected function item(XMLWriter $xml, EntryContract $post, string $siteUrl): void
    {
        $url = $post->absoluteUrl();

        if (! $url) {
            return;
        }

        $xml->startElement('item');
        $xml->writeElement('title', $this->clean((string) $post->value('title')));
        $xml->writeElement('link', $url);

        $xml->startElement('guid');
        $xml->writeAttribute('isPermaLink', 'true');
        $xml->text($url);
        $xml->endElement();

        if ($date = $post->date()) {
            $xml->writeElement('pubDate', $this->date($date));
        }

        foreach (Posts::authors($post) as $author) {
            $xml->writeElement('dc:creator', $this->clean((string) $author->value('title')));
        }

        foreach (Posts::categories($post) as $category) {
            $xml->writeElement('category', $this->clean((string) $category->title()));
        }

        if ($standfirst = $this->clean(strip_tags((string) $post->value(BlogConfig::STANDFIRST)))) {
            $xml->writeElement('description', $standfirst);
        }

        if ($content = $this->content($post, $siteUrl)) {
            $xml->startElement('content:encoded');
            $this->cdata($xml, $content);
            $xml->endElement();
        }

        $xml->endElement();
    }

    protected function content(EntryContract $post, string $siteUrl): string
    {
        $html = collect(BardBlocks::blocks($post->augmentedValue(BlogConfig::CONTENT)))
            ->map(fn (array $block) => match (BardBlocks::unwrap($block['type'] ?? null)) {
                'text' => BardBlocks::text($block),
                'image' => $this->image($block),
                default => '',
            })
            ->filter()
            ->implode("\n");

        $html = $this->clean($html);
        $html = $this->absoluteUrls($html, $siteUrl);

        if ($featured = Posts::featuredImage($post)) {
            $html = $this->imageTag($featured, $featured->get('alt'), null) . "\n" . $html;
        }

        return trim($html);
    }

    protected function image(array $block): string
    {
        $asset = BardBlocks::unwrap($block['image'] ?? null);

        if (is_array($asset)) {
            $asset = $asset[0] ?? null;
        }

        if (! $asset instanceof Asset) {
            return '';
        }

        $decorative = (bool) BardBlocks::unwrap($block['decorative'] ?? false);
        $alt = $decorative ? '' : (string) BardBlocks::unwrap($block['alt'] ?? '');

        return $this->imageTag($asset, $alt, (string) BardBlocks::unwrap($block['caption'] ?? ''));
    }

    protected function imageTag(Asset $asset, mixed $alt, ?string $caption): string
    {
        $src = URL::makeAbsolute($asset->url());
        $img = sprintf('<img src="%s" alt="%s">', e($src), e((string) $alt));

        if (! $caption) {
            return "<figure>{$img}</figure>";
        }

        return sprintf('<figure>%s<figcaption>%s</figcaption></figure>', $img, e($caption));
    }

    protected function absoluteUrls(string $html, string $siteUrl): string
    {
        $parts = parse_url($siteUrl);

        if (! isset($parts['scheme'], $parts['host'])) {
            return $html;
        }

        $origin = $parts['scheme'] . '://' . $parts['host'] . (isset($parts['port']) ? ':' . $parts['port'] : '');

        return preg_replace_callback(
            '/\s(href|src)=(["\'])(\/(?!\/)[^"\']*)\2/i',
            fn (array $match) => " {$match[1]}={$match[2]}{$origin}{$match[3]}{$match[2]}",
            $html,
        ) ?? $html;
    }

    protected function cdata(XMLWriter $xml, string $content): void
    {
        $xml->writeRaw('<![CDATA[' . str_replace(']]>', ']]]]><![CDATA[>', $content) . ']]>');
    }

    protected function clean(string $text): string
    {
        return preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}\x{10000}-\x{10FFFF}]/u', '', $text) ?? '';
    }

    protected function date(CarbonInterface $date): string
    {
        return $date->toRfc2822String();
    }
}
