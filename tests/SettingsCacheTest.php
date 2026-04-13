<?php

namespace Fnp\Settings\Tests;

use Fnp\Settings\Attributes\UseSetting;
use Fnp\Settings\Enums\ESettingType;
use Fnp\Settings\Base\SettingsDefinition;
use Orchestra\Testbench\TestCase;

class SettingsCacheTest extends TestCase
{
    /** @test */
    public function it_sets_and_gets_cache_value(): void
    {
        CacheTestSettingsDefinition::setCacheValue('app.name', 'Cached Name');

        $this->assertEquals('Cached Name', CacheTestSettingsDefinition::getCacheValue('app.name'));
        $this->assertEquals('Cached Name', CacheTestSettingsDefinition::get('app.name'));
    }
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('cache.default', 'array');
    }
}

#[UseSetting(config: 'app.name', type: ESettingType::String)]
class CacheTestSettingsDefinition extends SettingsDefinition {}
