<?php

namespace Karabin\Fabriq\Http\Cache;

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;
use Karabin\Fabriq\Services\ResponseCacheVersions;
use RuntimeException;
use Spatie\ResponseCache\Attributes\Cache;
use Spatie\ResponseCache\Attributes\FlexibleCache;
use Spatie\ResponseCache\Attributes\NoCache;
use Spatie\ResponseCache\Configuration\CacheConfiguration;
use Spatie\ResponseCache\Configuration\FlexibleCacheConfiguration;
use Spatie\ResponseCache\Hasher\DefaultHasher;
use Spatie\ResponseCache\Middlewares\CacheResponse;
use Spatie\ResponseCache\Middlewares\FlexibleCacheResponse;
use Spatie\ResponseCache\Support\AttributeReader;

class FabriqResponseHasher extends DefaultHasher
{
    public const DEFAULT_ROUTE_KEYS = [
        'fabriq_pages' => [
            'parameter' => 'slug',
            'prefix' => 'fabriq_pages_slug_',
        ],
    ];

    protected function getCacheNameSuffix(Request $request): string
    {
        if (! config('fabriq.response_cache.enabled')) {
            return parent::getCacheNameSuffix($request);
        }

        if (! $request->attributes->has('fabriq.response_cache.versions')) {
            $keys = $this->dependencyKeys($request, $this->routeTags($request));
            $request->attributes->set('fabriq.response_cache.versions', $keys === []
                ? []
                : app(ResponseCacheVersions::class)->snapshot($keys));
            $request->attributes->set('fabriq.response_cache.locale', app()->getLocale());
        }

        return hash('xxh128', json_encode([
            parent::getCacheNameSuffix($request),
            $request->attributes->get('fabriq.response_cache.locale'),
            $request->attributes->get('fabriq.response_cache.versions'),
        ], JSON_THROW_ON_ERROR));
    }

    private function routeTags(Request $request): array
    {
        $route = $request->route();
        if (! $route instanceof Route) {
            return [];
        }

        $action = $route->getAction('controller');
        $attribute = is_string($action)
            ? AttributeReader::getFirstAttribute($action, [Cache::class, FlexibleCache::class, NoCache::class])
            : null;
        if ($attribute instanceof NoCache) {
            return [];
        }

        $tags = [];
        foreach (app(Router::class)->gatherRouteMiddleware($route) as $middleware) {
            if (! is_string($middleware)) {
                continue;
            }
            [$class, $encoded] = array_pad(explode(':', $middleware, 2), 2, null);
            if ($class !== CacheResponse::class && $class !== FlexibleCacheResponse::class) {
                continue;
            }

            if ($attribute instanceof FlexibleCache || ($class === CacheResponse::class && $attribute instanceof Cache)) {
                $tags = [...$tags, ...$attribute->tags];

                continue;
            }
            if ($encoded === null) {
                continue;
            }

            // Spatie's route middleware serializes its configuration in the middleware argument.
            $decoded = base64_decode($encoded, true);
            $config = $decoded === false ? false : @unserialize($decoded, [
                'allowed_classes' => [CacheConfiguration::class, FlexibleCacheConfiguration::class],
            ]);
            if (($class === CacheResponse::class && ! $config instanceof CacheConfiguration)
                || ($class === FlexibleCacheResponse::class && ! $config instanceof FlexibleCacheConfiguration)) {
                throw new RuntimeException('Invalid response cache route configuration.');
            }
            $tags = [...$tags, ...$config->tags];
        }

        foreach ($tags as $tag) {
            if (! is_string($tag) || $tag === '') {
                throw new RuntimeException('Response cache tags must be non-empty strings.');
            }
        }

        return array_values(array_unique($tags));
    }

    private function dependencyKeys(Request $request, array $tags): array
    {
        $route = $request->route();
        if (! $route instanceof Route) {
            return $tags;
        }

        $mappings = array_replace_recursive(
            self::DEFAULT_ROUTE_KEYS,
            config('fabriq.response_cache.route_keys', []),
        );
        $keys = $tags;
        foreach ($tags as $tag) {
            if (! array_key_exists($tag, $mappings)) {
                continue;
            }

            $mapping = $mappings[$tag];
            if (! is_array($mapping)
                || ! is_string($mapping['parameter'] ?? null)
                || $mapping['parameter'] === ''
                || ! is_string($mapping['prefix'] ?? null)
                || $mapping['prefix'] === ''
                || (isset($mapping['shared']) && (! is_string($mapping['shared']) || $mapping['shared'] === ''))) {
                throw new RuntimeException("Invalid response cache route key mapping for [{$tag}].");
            }

            $value = $route->originalParameter($mapping['parameter']);
            if (! is_string($value) || $value === '') {
                throw new RuntimeException("Response cache tag [{$tag}] requires route parameter [{$mapping['parameter']}].");
            }

            if (isset($mapping['shared'])) {
                $keys[] = $mapping['shared'];
            }
            $keys[] = $mapping['prefix'].$value;
        }

        return array_values(array_unique($keys));
    }
}
