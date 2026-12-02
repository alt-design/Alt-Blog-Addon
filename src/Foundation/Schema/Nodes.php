<?php

namespace AltDesign\AltBlog\Foundation\Schema;

use Statamic\Facades\URL;

/**
 * Builders for the schema.org nodes any kit needs. Empty values are dropped by the graph.
 */
class Nodes
{
    public static function id(string $url, string $fragment): string
    {
        return rtrim($url, '/') . '/#' . $fragment;
    }

    public static function organization(string $homeUrl, string $name, ?string $logoUrl = null): array
    {
        return [
            '@type' => 'Organization',
            '@id' => self::id($homeUrl, 'organization'),
            'name' => $name,
            'url' => $homeUrl,
            'logo' => $logoUrl ? ['@type' => 'ImageObject', 'url' => $logoUrl] : null,
        ];
    }

    public static function webSite(string $homeUrl, string $name, ?string $description = null, ?string $language = null): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => self::id($homeUrl, 'website'),
            'name' => $name,
            'url' => $homeUrl,
            'description' => $description,
            'inLanguage' => $language,
            'publisher' => ['@id' => self::id($homeUrl, 'organization')],
        ];
    }

    /**
     * @param  list<string>  $sameAs
     */
    public static function person(string $name, ?string $url = null, array $extra = [], array $sameAs = []): array
    {
        return [
            '@type' => 'Person',
            '@id' => $url ? self::id($url, 'person') : null,
            'name' => $name,
            'url' => $url,
            ...$extra,
            'sameAs' => array_values(array_filter($sameAs, [self::class, 'isWebUrl'])),
        ];
    }

    /**
     * @param  list<array{name: string, url: string}>  $trail
     */
    public static function breadcrumbList(string $pageUrl, array $trail): ?array
    {
        $trail = array_values(array_filter($trail));

        if ($pageUrl === '' || count($trail) < 2) {
            return null;
        }

        $items = [];

        foreach (array_values($trail) as $index => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => $crumb['url'],
            ];
        }

        return [
            '@type' => 'BreadcrumbList',
            '@id' => self::id($pageUrl, 'breadcrumb'),
            'itemListElement' => $items,
        ];
    }

    public static function isWebUrl(mixed $url): bool
    {
        return is_string($url)
            && filter_var($url, FILTER_VALIDATE_URL) !== false
            && in_array(parse_url($url, PHP_URL_SCHEME), ['http', 'https'], true);
    }

    public static function absolute(?string $url): ?string
    {
        return $url ? URL::makeAbsolute($url) : null;
    }
}
