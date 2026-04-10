<?php

namespace Fnp\Settings\Tests;

use Fnp\Settings\Attributes\UseSetting;
use Fnp\Settings\Enums\ESettingType;
use Fnp\Settings\Helpers\Settings;
use Orchestra\Testbench\TestCase;

class SettingsCacheTest extends TestCase
{
    /** @test */
    public function it_sets_and_gets_cache_value(): void
    {
        CacheTestSettings::setCacheValue('app.name', 'Cached Name');

        $this->assertEquals('Cached Name', CacheTestSettings::getCacheValue('app.name'));
        $this->assertEquals('Cached Name', CacheTestSettings::get('app.name'));
    }
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('cache.default', 'array');
    }
}

#[UseSetting(config: 'app.name', type: ESettingType::String)]
class CacheTestSettings extends Settings {}
