<?php

namespace AltDesign\AltBlog\Foundation\Schema;

/**
 * Collects schema.org nodes into one JSON-LD @graph and renders the script tag.
 */
class Graph
{
    /** @var list<array<string, mixed>> */
    protected array $nodes = [];

    public function add(?array $node): static
    {
        $node = $node === null ? [] : self::withoutEmptyValues($node);

        if (count($node) > 1) {
            $this->nodes[] = $node;
        }

        return $this;
    }

    public function isEmpty(): bool
    {
        return $this->nodes === [];
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function nodes(): array
    {
        return $this->nodes;
    }

    public function toJson(): string
    {
        return json_encode(
            ['@context' => 'https://schema.org', '@graph' => $this->nodes],
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR,
        );
    }

    public function toScript(): string
    {
        if ($this->isEmpty()) {
            return '';
        }

        return '<script type="application/ld+json">' . $this->toJson() . '</script>';
    }

    public static function withoutEmptyValues(array $node): array
    {
        $cleaned = [];

        foreach ($node as $key => $value) {
            if (is_array($value)) {
                $value = self::withoutEmptyValues($value);
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            $cleaned[$key] = $value;
        }

        return array_is_list($node) ? array_values($cleaned) : $cleaned;
    }
}
