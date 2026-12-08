<?php

namespace Karabin\Fabriq\Services;

use Illuminate\Support\Facades\DB;

class ResponseCacheInvalidator
{
    public function invalidate(array $keys, array $tags = []): void
    {
        if (! config('fabriq.response_cache.enabled')) {
            return;
        }

        $affected = array_values(array_unique([...$keys, ...$tags]));
        if ($affected === []) {
            return;
        }

        $invalidate = function () use ($affected): void {
            $versions = app(ResponseCacheVersions::class);
            $versions->store();
            foreach ($affected as $key) {
                $versions->advance($key);
            }
        };

        if (DB::transactionLevel() > 0) {
            DB::afterCommit($invalidate);
        } else {
            $invalidate();
        }
    }
}
