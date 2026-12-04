<?php

namespace Karabin\Fabriq\ContentGetters;

class LivePageContentContext
{
    private static int $depth = 0;

    /** @param callable(): mixed $callback */
    public static function run(callable $callback): mixed
    {
        self::$depth++;

        try {
            return $callback();
        } finally {
            self::$depth--;
        }
    }

    public static function apply(ContentOptions $options): ContentOptions
    {
        if (self::$depth === 0) {
            return $options;
        }

        $options->registerGetters([
            'image' => LivePageImageGetter::class,
            'main_image' => LivePageImageGetter::class,
            'meta_og_image' => LivePageImageGetter::class,
            'logo_image' => LivePageImageGetter::class,
        ]);

        $overrides = config('fabriq.live_page_getters', []);
        if (is_array($overrides) && $overrides !== []) {
            $options->registerGetters($overrides);
        }

        return $options;
    }
}
