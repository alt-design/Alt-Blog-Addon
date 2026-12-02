<?php

namespace AltDesign\AltBlog\Foundation\Accessibility;

use Illuminate\Support\Str;

/**
 * Gives H2 to H4 headings ids and lists them. One instance covers one document, so
 * repeated headings across several blocks of the same field get unique ids.
 */
class HeadingAnchors
{
    protected const PATTERN = '/<h([2-4])(\s[^>]*)?>(.*?)<\/h\1>/is';

    protected const MAX_ID_LENGTH = 80;

    /** @var array<string, true> */
    protected array $used = [];

    /** @var list<array{id: string, text: string, level: int}> */
    protected array $headings = [];

    /**
     * Holds back the ids editors set by hand, so a generated id never repeats one further on.
     */
    public function reserveExistingIds(string $html): static
    {
        preg_match_all(self::PATTERN, $html, $matches);

        foreach ($matches[2] as $attributes) {
            if (($id = $this->existingId($attributes)) !== null) {
                $this->used[$id] = true;
            }
        }

        return $this;
    }

    public function addIds(string $html): string
    {
        return preg_replace_callback(self::PATTERN, function (array $match): string {
            [, $level, $attributes, $inner] = $match + [2 => '', 3 => ''];

            $existingId = $this->existingId($attributes);
            $text = $this->plainText($inner);
            $id = $existingId ?? $this->uniqueId($text);

            $this->used[$id] = true;
            $this->headings[] = ['id' => $id, 'text' => $text, 'level' => (int) $level];

            if ($existingId !== null) {
                return $match[0];
            }

            return "<h{$level} id=\"{$id}\"{$attributes}>{$inner}</h{$level}>";
        }, $html) ?? $html;
    }

    /**
     * @return list<array{id: string, text: string, level: int}>
     */
    public function headings(): array
    {
        return $this->headings;
    }

    protected function existingId(string $attributes): ?string
    {
        if (preg_match('/\sid\s*=\s*(["\'])(.*?)\1/i', $attributes, $match) && $match[2] !== '') {
            return $match[2];
        }

        return null;
    }

    protected function plainText(string $html): string
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5);

        return trim(preg_replace('/\s+/u', ' ', $text) ?? $text);
    }

    protected function uniqueId(string $text): string
    {
        $base = rtrim(Str::limit(Str::slug($text), self::MAX_ID_LENGTH, ''), '-') ?: 'section';
        $id = $base;
        $suffix = 2;

        while (isset($this->used[$id])) {
            $id = "{$base}-{$suffix}";
            $suffix++;
        }

        return $id;
    }
}
