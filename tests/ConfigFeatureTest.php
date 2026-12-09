<?php

namespace Tests\Feature;

use Karabin\Fabriq\FabriqCoreServiceProvider;
use Karabin\Fabriq\Tests\AdminUserTestCase;

class ConfigFeatureTest extends AdminUserTestCase
{
    public function testGetConfigData()
    {
        // Arrange
        $this->withoutExceptionHandling();

        // Act
        $response = $this->json('GET', '/config');

        // Assert
        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'modules' => [],
                'supported_locales' => [],
            ],
        ]);
    }

    public function testResponseCacheUsesFabriqCacheStore()
    {
        config([
            'fabriq.response_cache.enabled' => true,
            'fabriq.response_cache.cache.store' => 'array',
        ]);

        (new FabriqCoreServiceProvider($this->app))->register();

        $this->assertSame('array', config('responsecache.cache.store'));
    }
}
