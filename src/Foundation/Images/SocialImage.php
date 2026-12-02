<?php

namespace AltDesign\AltBlog\Foundation\Images;

use Illuminate\Support\Facades\Log;
use Statamic\Contracts\Assets\Asset;
use Statamic\Facades\Image;
use Statamic\Facades\URL;
use Throwable;

/**
 * The link preview crop of an image: 1200 by 630, around its focal point.
 */
class SocialImage
{
    public const WIDTH = 1200;

    public const HEIGHT = 630;

    protected const UNCROPPABLE_EXTENSIONS = ['svg', 'gif'];

    public static function url(mixed $asset): ?string
    {
        if (! $asset instanceof Asset || ! self::canCrop($asset)) {
            return null;
        }

        try {
            $url = Image::manipulate($asset)
                ->width(self::WIDTH)
                ->height(self::HEIGHT)
                ->fit('crop_focal')
                ->build();
        } catch (Throwable $exception) {
            Log::warning("Could not build a social image for [{$asset->id()}]: {$exception->getMessage()}");

            return null;
        }

        return URL::makeAbsolute($url);
    }

    public static function original(mixed $asset): ?string
    {
        if (! $asset instanceof Asset) {
            return null;
        }

        return URL::makeAbsolute($asset->url());
    }

    protected static function canCrop(Asset $asset): bool
    {
        return $asset->isImage()
            && ! in_array(strtolower($asset->extension()), self::UNCROPPABLE_EXTENSIONS, true);
    }
}
