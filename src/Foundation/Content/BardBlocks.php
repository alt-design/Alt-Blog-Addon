<?php

namespace AltDesign\AltBlog\Foundation\Content;

use AltDesign\AltBlog\Foundation\Accessibility\HeadingAnchors;
use Illuminate\Support\Collection;
use Statamic\Fields\Value;
use Statamic\Fields\Values;

/**
 * Reads a Bard field in whichever form a template hands it over: the Value, the augmented
 * list of blocks (each an array or a Values object), or plain HTML when it has no sets.
 */
class BardBlocks
{
    public static function unwrap(mixed $value): mixed
    {
        while ($value instanceof Value) {
            $value = $value->value();
        }

        return $value instanceof Collection ? $value->all() : $value;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function blocks(mixed $value): array
    {
        $value = self::unwrap($value);

        if (is_string($value)) {
            return $value === '' ? [] : [['type' => 'text', 'text' => $value]];
        }

        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter(array_map([self::class, 'block'], $value)));
    }

    /**
     * @return array<string, mixed>|null
     */
    public static function block(mixed $block): ?array
    {
        if ($block instanceof Values) {
            return $block->all();
        }

        return is_array($block) ? $block : null;
    }

    public static function isText(array $block): bool
    {
        return self::unwrap($block['type'] ?? null) === 'text';
    }

    public static function text(array $block): string
    {
        return (string) self::unwrap($block['text'] ?? '');
    }

    /**
     * Returns the field in the shape it arrived in, with ids on every H2 to H4.
     */
    public static function withHeadingIds(mixed $value, ?HeadingAnchors $anchors = null): mixed
    {
        $anchors ??= new HeadingAnchors;
        $unwrapped = self::unwrap($value);

        if (is_string($unwrapped)) {
            return $anchors->reserveExistingIds($unwrapped)->addIds($unwrapped);
        }

        if (! is_array($unwrapped)) {
            return $value;
        }

        foreach (self::blocks($unwrapped) as $block) {
            if (self::isText($block)) {
                $anchors->reserveExistingIds(self::text($block));
            }
        }

        return array_map(function (mixed $original) use ($anchors) {
            $block = self::block($original);

            if ($block === null || ! self::isText($block)) {
                return $original;
            }

            $block = [...$block, 'text' => $anchors->addIds(self::text($block))];

            return $original instanceof Values ? new Values($block) : $block;
        }, $unwrapped);
    }

    /**
     * @return list<array{id: string, text: string, level: int}>
     */
    public static function headings(mixed $value): array
    {
        $anchors = new HeadingAnchors;

        self::withHeadingIds($value, $anchors);

        return $anchors->headings();
    }
}
