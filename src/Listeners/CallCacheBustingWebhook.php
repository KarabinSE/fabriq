<?php

namespace Karabin\Fabriq\Listeners;

use Karabin\Fabriq\Events\ContentUpdated;
use Karabin\Fabriq\Fabriq;
use Karabin\Fabriq\Services\CacheBuster;
use Karabin\Fabriq\Services\CacheWebhookBatcher;
use Karabin\Fabriq\Services\ResponseCacheInvalidator;

class CallCacheBustingWebhook
{
    /**
     * Create the event listener.
     *
     * @return void
     */
    public function __construct()
    {
        //
    }

    /**
     * Handle the event.
     *
     * @param  object  $event
     * @return void
     */
    public function handle($event)
    {

        $model = $event->model;

        if (! app(CacheWebhookBatcher::class)->enabled()) {
            return;
        }

        $keysToForget = (new CacheBuster)->getCacheKeys($model);

        // Preserve webhook behavior for drafts while invalidating cached public responses.
        if ($event instanceof ContentUpdated && Fabriq::getFqnModel('page') === get_class($model) && ! $model->published) {
            app(ResponseCacheInvalidator::class)->invalidate($keysToForget->toArray());

            return;
        }

        if (! $keysToForget->count()) {
            return;
        }

        app(CacheWebhookBatcher::class)->send($keysToForget->toArray());
    }
}
