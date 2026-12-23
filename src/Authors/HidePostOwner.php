<?php

namespace AltDesign\AltBlog\Authors;

use AltDesign\AltBlog\Support\BlogConfig;
use Statamic\Events\EntryBlueprintFound;

/**
 * Keeps a post's hidden owner field hidden for everyone.
 *
 * Statamic changes the field from hidden to read only for users who cannot edit other
 * authors' posts, but keeps its conditions, so a condition that is never met hides it.
 * The field has to stay on the blueprint, as Statamic's "other authors" permissions need it.
 */
class HidePostOwner
{
    public const NEVER = ['alt_blog_never' => 'equals true'];

    public function handle(EntryBlueprintFound $event): void
    {
        $blueprint = $event->blueprint;

        if ($blueprint->namespace() !== 'collections.' . BlogConfig::postsCollection()) {
            return;
        }

        if ($blueprint->field(BlogConfig::POST_OWNER)?->visibility() !== 'hidden') {
            return;
        }

        $blueprint->ensureFieldHasConfig(BlogConfig::POST_OWNER, [
            'if' => self::NEVER,
            'always_save' => true,
        ]);
    }
}
