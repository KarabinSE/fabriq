<?php

namespace Karabin\Fabriq\Services;

use Illuminate\Cache\Repository;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use RuntimeException;

class ResponseCacheVersions
{
    public function store(): Repository
    {
        $store = Cache::store(config('responsecache.cache.store'));

        if (! $store instanceof Repository || ! $store->supportsTags()) {
            throw new RuntimeException('Fabriq response caching requires a cache store that supports tags.');
        }

        if (config('responsecache.cache.tag')) {
            throw new RuntimeException('Fabriq response caching requires responsecache.cache.tag to be empty.');
        }

        return $store;
    }

    public function snapshot(array $tags): array
    {
        $store = $this->store();
        $versions = [];
        foreach ($tags as $tag) {
            $key = $this->key($tag);
            $version = $store->get($key);
            if ($version === null) {
                $store->add($key, (string) Str::uuid());
                $version = $store->get($key);
            }
            if (! is_string($version) || $version === '') {
                throw new RuntimeException("Unable to read response cache version for tag [{$tag}].");
            }
            $versions[$tag] = $version;
        }

        return $versions;
    }

    public function advance(string $tag): void
    {
        if (! $this->store()->forever($this->key($tag), (string) Str::uuid())) {
            throw new RuntimeException("Unable to advance response cache version for tag [{$tag}].");
        }
    }

    private function key(string $tag): string
    {
        return 'fabriq-response-cache-version:'.hash('sha256', $tag);
    }
}
