<?php

namespace AltDesign\AltBlog\Support;

use Statamic\Facades\GlobalSet;
use Statamic\Facades\Site;

/**
 * The handles the addon reads, from config/alt-blog.php, and the field handles from the
 * kit's blueprints, which are the contract between the kit and the addon.
 */
class BlogConfig
{
    public const STANDFIRST = 'standfirst';

    public const FEATURED_IMAGE = 'featured_image';

    public const CONTENT = 'content';

    public const AUTHORS = 'authors';

    public const POST_OWNER = 'author';

    public const CATEGORIES = 'categories';

    public const TAGS = 'tags';

    public const RELATED = 'related';

    public const AUTHOR_USER = 'user';

    public const AUTHOR_ROLE = 'role';

    public const AUTHOR_PHOTO = 'photo';

    public const AUTHOR_LINKS = 'links';

    public const AUTHOR_BIO = 'bio';

    public const TERM_DESCRIPTION = 'description';

    public const SITE_DESCRIPTION = 'site_description';

    public static function postsCollection(): string
    {
        return config('alt-blog.collections.posts', 'posts');
    }

    public static function authorsCollection(): string
    {
        return config('alt-blog.collections.authors', 'authors');
    }

    public static function categoriesTaxonomy(): string
    {
        return config('alt-blog.taxonomies.categories', 'categories');
    }

    public static function tagsTaxonomy(): string
    {
        return config('alt-blog.taxonomies.tags', 'tags');
    }

    public static function setting(string $key, mixed $default = null): mixed
    {
        return self::globalValue(config('alt-blog.globals.settings', 'blog_settings'), $key) ?? $default;
    }

    public static function brand(string $key): mixed
    {
        return self::globalValue(config('alt-blog.globals.brand', 'brand'), $key);
    }

    public static function integerSetting(string $key, int $default): int
    {
        $value = self::setting($key);

        return is_numeric($value) ? (int) $value : $default;
    }

    protected static function globalValue(string $handle, string $key): mixed
    {
        $variables = GlobalSet::findByHandle($handle)?->in(Site::current()->handle());

        return $variables?->augmentedValue($key)->value();
    }
}
