<?php

namespace Fnp\Settings\Tests;

use Fnp\Settings\Attributes\UseSetting;
use Fnp\Settings\Enums\ESettingType;
use Fnp\Settings\Base\SettingsDefinition;
use Orchestra\Testbench\TestCase;

class SettingsSetDBValueTest extends TestCase
{
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../migrations');
    }

    /** @test */
    public function it_sets_db_value_directly(): void
    {
        $key = 'db.test.key';
        $value = 'direct value';

        $this->assertDatabaseCount('settings', 0);

        SetDBValueTestSettingsDefinition::setDBValue($key, $value);

        $this->assertDatabaseCount('settings', 1);
        $this->assertDatabaseHas('settings', [
            'key' => $key,
            's' => $value,
        ]);

        $newValue = 'updated direct value';
        SetDBValueTestSettingsDefinition::setDBValue($key, $newValue);

        $this->assertDatabaseCount('settings', 1);
        $this->assertDatabaseHas('settings', [
            'key' => $key,
            's' => $newValue,
        ]);
    }
    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testbench');
        $app['config']->set('database.connections.testbench', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
        $app['config']->set('el-settings.table', 'settings');
    }
}

#[UseSetting(config: 'db.test.key', type: ESettingType::String, description: 'DB Test Key')]
class SetDBValueTestSettingsDefinition extends SettingsDefinition {}
