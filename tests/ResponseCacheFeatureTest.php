<?php

namespace Tests\Feature;

use Carbon\CarbonInterval;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Karabin\Fabriq\FabriqCoreServiceProvider;
use Karabin\Fabriq\Http\Cache\FabriqResponseHasher;
use Karabin\Fabriq\Http\Middleware\LocaleMiddleware;
use Karabin\Fabriq\Models\Block;
use Karabin\Fabriq\Models\BlockType;
use Karabin\Fabriq\Models\Image;
use Karabin\Fabriq\Models\Page;
use Karabin\Fabriq\Models\Slug;
use Karabin\Fabriq\Services\CacheWebhookBatcher;
use Karabin\Fabriq\Services\ResponseCacheInvalidator;
use Karabin\Fabriq\Services\ResponseCacheVersions;
use Karabin\Fabriq\Tests\AdminUserTestCase;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Spatie\ResponseCache\Attributes\Cache;
use Spatie\ResponseCache\Attributes\FlexibleCache;
use Spatie\ResponseCache\Hasher\DefaultHasher;
use Spatie\ResponseCache\Middlewares\CacheResponse;
use Spatie\ResponseCache\Middlewares\FlexibleCacheResponse;

class ResponseCacheFeatureTest extends AdminUserTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config([
            'fabriq.response_cache.enabled' => true,
            'fabriq.webhooks.enabled' => false,
            'responsecache.enabled' => true,
            'responsecache.cache.store' => 'array',
            'responsecache.cache.tag' => '',
            'responsecache.hasher' => FabriqResponseHasher::class,
        ]);
    }

    private function pageWithSlug(string $slug): Page
    {
        $page = Page::factory()->create();
        Slug::create([
            'model_id' => $page->id,
            'model_type' => $page->getMorphClass(),
            'source_string' => $slug,
            'source_key' => 'page_title',
            'locale' => 'sv',
        ]);

        return $page;
    }

    public function test_route_cache_varies_by_locale_and_query_and_invalidates_only_matching_tags(): void
    {
        config(['fabriq.response_cache.route_keys' => []]);
        $pages = 0;
        $articles = 0;
        Route::middleware([LocaleMiddleware::class, CacheResponse::for(CarbonInterval::hour(), 'fabriq_pages')])
            ->get('/response-test/pages/{slug}', function () use (&$pages) {
                return response()->json(['number' => ++$pages, 'locale' => app()->getLocale()]);
            });
        Route::middleware([LocaleMiddleware::class, CacheResponse::for(CarbonInterval::hour(), 'fabriq_articles')])
            ->get('/response-test/articles', function () use (&$articles) {
                return response()->json(['number' => ++$articles]);
            });

        $this->get('/response-test/pages/old-slug', ['X-LOCALE' => 'sv'])->assertJson(['number' => 1, 'locale' => 'sv']);
        $this->get('/response-test/pages/old-slug', ['X-LOCALE' => 'sv'])->assertJson(['number' => 1]);
        $this->get('/response-test/pages/old-slug', ['X-LOCALE' => 'en'])->assertJson(['number' => 2, 'locale' => 'en']);
        $this->get('/response-test/pages/old-slug?page=2', ['X-LOCALE' => 'sv'])->assertJson(['number' => 3]);
        $this->get('/response-test/articles', ['X-LOCALE' => 'sv'])->assertJson(['number' => 1]);

        app(CacheWebhookBatcher::class)->send(['fabriq_pages_slug_old-slug']);

        $this->get('/response-test/pages/old-slug', ['X-LOCALE' => 'sv'])->assertJson(['number' => 4]);
        $this->get('/response-test/pages/old-slug', ['X-LOCALE' => 'en'])->assertJson(['number' => 5]);
        $this->get('/response-test/pages/old-slug?page=2', ['X-LOCALE' => 'sv'])->assertJson(['number' => 6]);
        $this->get('/response-test/articles', ['X-LOCALE' => 'sv'])->assertJson(['number' => 1]);
    }

    public static function cacheModes(): array
    {
        return ['regular' => [false], 'flexible' => [true]];
    }

    #[DataProvider('cacheModes')]
    public function test_page_changes_invalidate_only_the_page_and_its_references(bool $flexible): void
    {
        $pages = [];
        for ($i = 1; $i <= 5; $i++) {
            $pages[$i] = $this->pageWithSlug("page-{$i}");
        }

        $visits = [];
        $middleware = $flexible
            ? FlexibleCacheResponse::for(3600, 60, 'fabriq_pages')
            : CacheResponse::for(3600, 'fabriq_pages');
        Route::middleware($middleware)->get('/response-test/selective/{slug}', function (string $slug) use (&$visits) {
            $visits[$slug] = ($visits[$slug] ?? 0) + 1;

            return response()->json(['number' => $visits[$slug]]);
        });

        for ($i = 1; $i <= 5; $i++) {
            $this->get("/response-test/selective/page-{$i}")->assertJson(['number' => 1]);
            $this->get("/response-test/selective/page-{$i}")->assertJson(['number' => 1]);
        }

        $pages[1]->name = 'Updated page';
        $pages[1]->save();

        $this->get('/response-test/selective/page-1')->assertJson(['number' => 2]);
        for ($i = 2; $i <= 5; $i++) {
            $this->get("/response-test/selective/page-{$i}")->assertJson(['number' => 1]);
        }

        Block::factory()->create([
            'model_id' => $pages[2]->id,
            'model_type' => $pages[2]->getMorphClass(),
            'content' => ['button' => ['linkType' => 'internal', 'page_id' => $pages[1]->id]],
        ]);
        $this->get('/response-test/selective/page-2')->assertJson(['number' => 2]);

        $pages[1]->name = 'Updated again';
        $pages[1]->save();

        $this->get('/response-test/selective/page-1')->assertJson(['number' => 3]);
        $this->get('/response-test/selective/page-2')->assertJson(['number' => 3]);
        for ($i = 3; $i <= 5; $i++) {
            $this->get("/response-test/selective/page-{$i}")->assertJson(['number' => 1]);
        }
    }

    public function test_slug_change_invalidates_old_and_new_slug_but_not_other_pages(): void
    {
        $page = $this->pageWithSlug('old-page');
        $visits = [];
        Route::middleware(CacheResponse::for(3600, 'fabriq_pages'))
            ->get('/response-test/rename/{slug}', function (string $slug) use (&$visits) {
                $visits[$slug] = ($visits[$slug] ?? 0) + 1;

                return response()->json(['number' => $visits[$slug]]);
            });

        foreach (['old-page', 'new-page', 'other-page'] as $slug) {
            $this->get("/response-test/rename/{$slug}")->assertJson(['number' => 1]);
        }
        $slug = $page->slugs()->firstOrFail();
        $slug->source_string = 'new-page';
        $slug->save();
        $this->assertSame('new-page', $slug->slug);

        $this->get('/response-test/rename/old-page')->assertJson(['number' => 2]);
        $this->get('/response-test/rename/new-page')->assertJson(['number' => 2]);
        $this->get('/response-test/rename/other-page')->assertJson(['number' => 1]);
    }

    public function test_custom_page_route_parameter_uses_the_configured_webhook_key(): void
    {
        config(['fabriq.response_cache.route_keys' => [
            'fabriq_pages' => ['parameter' => 'pageSlug'],
        ]]);
        $count = 0;
        Route::middleware(CacheResponse::for(3600, 'fabriq_pages'))
            ->get('/response-test/custom/{pageSlug}', function () use (&$count) {
                return response()->json(['number' => ++$count]);
            });

        $this->get('/response-test/custom/about')->assertJson(['number' => 1]);
        $this->get('/response-test/custom/about')->assertJson(['number' => 1]);
        app(CacheWebhookBatcher::class)->send(['fabriq_pages_slug_about']);
        $this->get('/response-test/custom/about')->assertJson(['number' => 2]);
    }

    public function test_page_key_uses_the_original_parameter_after_route_binding(): void
    {
        Route::bind('slug', fn (string $slug) => (object) ['slug' => $slug]);
        $count = 0;
        Route::middleware([SubstituteBindings::class, CacheResponse::for(3600, 'fabriq_pages')])
            ->get('/response-test/bound/{slug}', function () use (&$count) {
                return response()->json(['number' => ++$count]);
            });

        $this->get('/response-test/bound/about')->assertJson(['number' => 1]);
        $this->get('/response-test/bound/about')->assertJson(['number' => 1]);
        app(CacheWebhookBatcher::class)->send(['fabriq_pages_slug_about']);
        $this->get('/response-test/bound/about')->assertJson(['number' => 2]);
    }

    public function test_custom_route_tag_can_share_the_page_wide_dependency(): void
    {
        config(['fabriq.response_cache.route_keys.custom_page' => [
            'parameter' => 'pageSlug',
            'prefix' => 'fabriq_pages_slug_',
            'shared' => 'fabriq_pages',
        ]]);
        $count = 0;
        Route::middleware(CacheResponse::for(3600, 'custom_page'))
            ->get('/response-test/custom-tag/{pageSlug}', function () use (&$count) {
                return response()->json(['number' => ++$count]);
            });

        $this->get('/response-test/custom-tag/about')->assertJson(['number' => 1]);
        app(CacheWebhookBatcher::class)->send(['fabriq_pages_slug_about']);
        $this->get('/response-test/custom-tag/about')->assertJson(['number' => 2]);
        app(CacheWebhookBatcher::class)->send(['fabriq_pages']);
        $this->get('/response-test/custom-tag/about')->assertJson(['number' => 3]);
    }

    public function test_page_route_requires_its_configured_parameter(): void
    {
        Route::middleware(CacheResponse::for(3600, 'fabriq_pages'))
            ->get('/response-test/missing-parameter', fn () => response('page'));

        $this->withoutExceptionHandling();
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('requires route parameter [slug]');
        $this->get('/response-test/missing-parameter');
    }

    public function test_invalid_page_route_key_mapping_is_not_silently_ignored(): void
    {
        config(['fabriq.response_cache.route_keys.fabriq_pages' => null]);
        Route::middleware(CacheResponse::for(3600, 'fabriq_pages'))
            ->get('/response-test/invalid-mapping/{slug}', fn () => response('page'));

        $this->withoutExceptionHandling();
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Invalid response cache route key mapping');
        $this->get('/response-test/invalid-mapping/about');
    }

    public function test_shared_page_key_invalidates_all_page_responses(): void
    {
        $visits = [];
        Route::middleware(CacheResponse::for(3600, 'fabriq_pages'))
            ->get('/response-test/shared/{slug}', function (string $slug) use (&$visits) {
                $visits[$slug] = ($visits[$slug] ?? 0) + 1;

                return response()->json(['number' => $visits[$slug]]);
            });

        $this->get('/response-test/shared/one')->assertJson(['number' => 1]);
        $this->get('/response-test/shared/two')->assertJson(['number' => 1]);
        app(CacheWebhookBatcher::class)->send(['fabriq_pages']);
        $this->get('/response-test/shared/one')->assertJson(['number' => 2]);
        $this->get('/response-test/shared/two')->assertJson(['number' => 2]);
    }

    public function test_menu_and_global_changes_invalidate_dependent_pages(): void
    {
        $dependent = 0;
        $independent = 0;
        Route::middleware(CacheResponse::for(3600, ['fabriq_pages', 'fabriq_menu_main', 'fabriq_globals_handle_footer']))
            ->get('/response-test/dependent/{slug}', function () use (&$dependent) {
                return response()->json(['number' => ++$dependent]);
            });
        Route::middleware(CacheResponse::for(3600, 'fabriq_pages'))
            ->get('/response-test/independent/{slug}', function () use (&$independent) {
                return response()->json(['number' => ++$independent]);
            });

        $this->get('/response-test/dependent/about')->assertJson(['number' => 1]);
        $this->get('/response-test/independent/about')->assertJson(['number' => 1]);
        app(CacheWebhookBatcher::class)->send(['fabriq_menu_main', 'fabriq_globals_handle_footer']);

        $this->get('/response-test/dependent/about')->assertJson(['number' => 2]);
        $this->get('/response-test/independent/about')->assertJson(['number' => 1]);
    }

    public function test_referenced_image_changes_invalidate_page_without_webhooks(): void
    {
        $page = $this->pageWithSlug('image-reference');
        $image = Image::factory()->create();
        $type = BlockType::factory()->create();
        Block::factory()->create([
            'model_id' => $page->id,
            'model_type' => $page->getMorphClass(),
            'block_type_id' => $type->id,
            'content' => ['image' => $image->id],
        ]);

        $visits = [];
        Route::middleware(CacheResponse::for(3600, 'fabriq_pages'))
            ->get('/response-test/image/{slug}', function (string $slug) use (&$visits) {
                $visits[$slug] = ($visits[$slug] ?? 0) + 1;

                return response()->json(['number' => $visits[$slug]]);
            });

        $this->get('/response-test/image/image-reference')->assertJson(['number' => 1]);
        $this->get('/response-test/image/unrelated')->assertJson(['number' => 1]);
        $image->update(['alt_text' => 'Changed']);

        $this->get('/response-test/image/image-reference')->assertJson(['number' => 2]);
        $this->get('/response-test/image/unrelated')->assertJson(['number' => 1]);
    }

    public function test_unpublishing_a_page_invalidates_cached_pages(): void
    {
        $page = $this->pageWithSlug('unpublished-page');
        $page->published = true;
        $page->save();
        $versions = app(ResponseCacheVersions::class);
        $before = $versions->snapshot(['fabriq_pages_slug_unpublished-page']);

        $page->published = false;
        $page->save();

        $this->assertNotSame($before, $versions->snapshot(['fabriq_pages_slug_unpublished-page']));
    }

    public function test_deleting_a_page_invalidates_cached_pages_without_webhooks(): void
    {
        $page = $this->pageWithSlug('deleted-page');
        $versions = app(ResponseCacheVersions::class);
        $before = $versions->snapshot(['fabriq_pages_slug_deleted-page']);

        $page->delete();

        $this->assertNotSame($before, $versions->snapshot(['fabriq_pages_slug_deleted-page']));
    }

    public function test_response_cache_rejects_stores_without_tag_support(): void
    {
        config(['responsecache.cache.store' => 'file']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('requires a cache store that supports tags');
        app(ResponseCacheVersions::class)->snapshot(['fabriq_pages']);
    }

    public function test_invalidation_waits_for_commit_and_is_discarded_on_rollback(): void
    {
        $versions = app(ResponseCacheVersions::class);
        $before = $versions->snapshot(['fabriq_pages_slug_old']);

        DB::beginTransaction();
        app(ResponseCacheInvalidator::class)->invalidate(['fabriq_pages_slug_old']);
        $this->assertSame($before, $versions->snapshot(['fabriq_pages_slug_old']));
        DB::rollBack();
        $this->assertSame($before, $versions->snapshot(['fabriq_pages_slug_old']));

        DB::beginTransaction();
        app(ResponseCacheInvalidator::class)->invalidate(['fabriq_pages_slug_old']);
        $this->assertSame($before, $versions->snapshot(['fabriq_pages_slug_old']));
        DB::commit();
        $this->assertNotSame($before, $versions->snapshot(['fabriq_pages_slug_old']));
    }

    public function test_in_flight_response_cannot_repopulate_the_invalidated_version(): void
    {
        $count = 0;
        Route::middleware(CacheResponse::for(3600, 'fabriq_pages'))
            ->get('/response-test/race/{slug}', function () use (&$count) {
                if (++$count === 1) {
                    app(ResponseCacheInvalidator::class)->invalidate(['fabriq_pages_slug_race']);

                    return response('old');
                }

                return response('new');
            });

        $this->get('/response-test/race/race')->assertSeeText('old');
        $this->get('/response-test/race/race')->assertSeeText('new');
        $this->get('/response-test/race/race')->assertSeeText('new');
        $this->assertSame(2, $count);
    }

    public function test_flexible_cache_uses_tags_and_protects_in_flight_writes(): void
    {
        $count = 0;
        Route::middleware(FlexibleCacheResponse::for(3600, 60, 'fabriq_pages'))
            ->get('/response-test/flexible/{slug}', function () use (&$count) {
                if (++$count === 1) {
                    app(ResponseCacheInvalidator::class)->invalidate(['fabriq_pages_slug_race']);
                }

                return response()->json(['number' => $count]);
            });

        $this->get('/response-test/flexible/race')->assertJson(['number' => 1]);
        $this->get('/response-test/flexible/race')->assertJson(['number' => 2]);
        $this->get('/response-test/flexible/race')->assertJson(['number' => 2]);
        app(CacheWebhookBatcher::class)->send(['fabriq_pages_slug_race']);
        $this->get('/response-test/flexible/race')->assertJson(['number' => 3]);
    }

    public function test_flexible_cache_serves_stale_response_and_refreshes(): void
    {
        $count = 0;
        Route::middleware(FlexibleCacheResponse::for(10, 30, 'fabriq_pages'))
            ->get('/response-test/stale/{slug}', function () use (&$count) {
                return response()->json(['number' => ++$count]);
            });

        $this->get('/response-test/stale/stale')->assertJson(['number' => 1]);
        $this->travel(11)->seconds();
        $this->get('/response-test/stale/stale')->assertJson(['number' => 1]);
        app(DeferredCallbackCollection::class)->invoke();
        $this->get('/response-test/stale/stale')->assertJson(['number' => 2]);
        $this->travelBack();
    }

    public function test_invalidating_during_a_flexible_refresh_does_not_restore_stale_data(): void
    {
        $count = 0;
        Route::middleware(FlexibleCacheResponse::for(10, 30, 'fabriq_pages'))
            ->get('/response-test/refresh-race/{slug}', function () use (&$count) {
                if (++$count === 2) {
                    app(ResponseCacheInvalidator::class)->invalidate(['fabriq_pages_slug_refresh']);
                }

                return response()->json(['number' => $count]);
            });

        $this->get('/response-test/refresh-race/refresh')->assertJson(['number' => 1]);
        $this->travel(11)->seconds();
        $this->get('/response-test/refresh-race/refresh')->assertJson(['number' => 1]);
        app(DeferredCallbackCollection::class)->invoke();
        $this->get('/response-test/refresh-race/refresh')->assertJson(['number' => 3]);
        $this->travelBack();
    }

    public function test_aliased_route_group_middleware_keeps_tag_versions(): void
    {
        app('router')->aliasMiddleware('test-response-cache', CacheResponse::class);
        $argument = explode(':', CacheResponse::for(3600, 'fabriq_pages'), 2)[1];
        $count = 0;
        Route::middleware('test-response-cache:'.$argument)->group(function () use (&$count) {
            Route::get('/response-test/alias/{slug}', function () use (&$count) {
                if (++$count === 1) {
                    app(ResponseCacheInvalidator::class)->invalidate(['fabriq_pages_slug_alias']);
                }

                return response()->json(['number' => $count]);
            });
        });

        $this->get('/response-test/alias/alias')->assertJson(['number' => 1]);
        $this->get('/response-test/alias/alias')->assertJson(['number' => 2]);
        $this->get('/response-test/alias/alias')->assertJson(['number' => 2]);
    }

    public function test_controller_attributes_override_route_tags_for_both_middleware_types(): void
    {
        ResponseCacheAttributeController::$calls = 0;
        Route::middleware(CacheResponse::for(3600, 'fabriq_articles'))
            ->get('/response-test/attribute/{slug}', [ResponseCacheAttributeController::class, 'normal']);
        $this->get('/response-test/attribute/attribute')->assertJson(['number' => 1]);
        $this->get('/response-test/attribute/attribute')->assertJson(['number' => 2]);
        $this->get('/response-test/attribute/attribute')->assertJson(['number' => 2]);

        ResponseCacheAttributeController::$calls = 0;
        Route::middleware(FlexibleCacheResponse::for(3600, 60, 'fabriq_articles'))
            ->get('/response-test/flexible-attribute/{slug}', [ResponseCacheAttributeController::class, 'flexible']);
        $this->get('/response-test/flexible-attribute/attribute')->assertJson(['number' => 1]);
        $this->get('/response-test/flexible-attribute/attribute')->assertJson(['number' => 2]);
        $this->get('/response-test/flexible-attribute/attribute')->assertJson(['number' => 2]);

        ResponseCacheAttributeController::$calls = 0;
        Route::middleware(CacheResponse::for(3600, 'fabriq_articles'))
            ->get('/response-test/flexible-attribute-on-cache/{slug}', [ResponseCacheAttributeController::class, 'flexible']);
        $this->get('/response-test/flexible-attribute-on-cache/attribute')->assertJson(['number' => 1]);
        $this->get('/response-test/flexible-attribute-on-cache/attribute')->assertJson(['number' => 2]);
        $this->get('/response-test/flexible-attribute-on-cache/attribute')->assertJson(['number' => 2]);
    }

    public function test_provider_merges_fabriq_response_cache_defaults(): void
    {
        config([
            'responsecache.hasher' => DefaultHasher::class,
            'responsecache.cache.store' => 'array',
        ]);
        (new FabriqCoreServiceProvider($this->app))->register();

        $this->assertSame(FabriqResponseHasher::class, config('responsecache.hasher'));
        $this->assertSame('array', config('responsecache.cache.store'));
    }
}

class ResponseCacheAttributeController
{
    public static int $calls = 0;

    #[Cache(lifetime: 3600, tags: ['fabriq_pages'])]
    public function normal()
    {
        return $this->respond();
    }

    #[FlexibleCache(lifetime: 3600, grace: 60, tags: ['fabriq_pages'])]
    public function flexible()
    {
        return $this->respond();
    }

    private function respond()
    {
        if (++self::$calls === 1) {
            app(ResponseCacheInvalidator::class)->invalidate(['fabriq_pages_slug_attribute']);
        }

        return response()->json(['number' => self::$calls]);
    }
}
