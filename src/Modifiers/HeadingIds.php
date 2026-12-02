<?php

namespace AltDesign\AltBlog\Modifiers;

use AltDesign\AltBlog\Foundation\Content\BardBlocks;
use Statamic\Modifiers\Modifier;

/**
 * Adds an id to every H2 to H4 in a Bard field, matching the ids the toc tag lists.
 * {{ content | heading_ids }}...{{ /content }} or {{ text | heading_ids }}
 */
class HeadingIds extends Modifier
{
    public function index($value, $params, $context)
    {
        return BardBlocks::withHeadingIds($value);
    }
}
