<?php

namespace Fnp\Settings\Tests;

use Fnp\Settings\Attributes\UseSetting;
use Fnp\Settings\Enums\ESettingType;
use Fnp\Settings\Base\SettingsDefinition;
use Illuminate\Support\Facades\DB;
use Orchestra\Testbench\TestCase;

class SettingsInitTest extends TestCase
{
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../migrations');
    }

    /** @test */
    public function it_initializes_settings_in_database(): void
    {
        $this->assertDatabaseCount('settings', 0);

        InitTestSettingsDefinition::init();

        $this->assertDatabaseCount('settings', 2);
        $this->assertDatabaseHas('settings', [
            'key' => 'app.name',
            'type' => ESettingType::String->value,
            's' => 'Original App Name',
            'description' => 'Application Name',
        ]);
        $this->assertDatabaseHas('settings', [
            'key' => 'app.url',
            'type' => ESettingType::EncryptedString->value,
            'description' => 'Application URL',
        ]);

        $dbRow = DB::table('settings')->where('key', 'app.url')->first();
        $this->assertEquals('http://localhost', \Illuminate\Support\Facades\Crypt::decrypt(base64_decode($dbRow->e)));
    }

    /** @test */
    public function it_does_not_overwrite_existing_settings(): void
    {
        DB::table('settings')->insert([
            'key' => 'app.name',
            'type' => ESettingType::String->value,
            's' => 'Existing App Name',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        InitTestSettingsDefinition::init();

        $this->assertDatabaseCount('settings', 2);
        $this->assertDatabaseHas('settings', [
            'key' => 'app.name',
            's' => 'Existing App Name',
        ]);
    }

    /** @test */
    public function it_updates_description_for_existing_settings(): void
    {
        DB::table('settings')->insert([
            'key' => 'app.name',
            'type' => ESettingType::String->value,
            's' => 'Existing App Name',
            'description' => 'Old Description',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        InitTestSettingsDefinition::init();

        $this->assertDatabaseHas('settings', [
            'key' => 'app.name',
            's' => 'Existing App Name',
            'description' => 'Application Name',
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
        $app['config']->set('app.name', 'Original App Name');
        $app['config']->set('app.key', 'base64:zZ0+uKxV1g5L5G5g5H5J5K5L5M5N5O5P5Q5R5S5T5U5=');
    }
}

#[UseSetting(config: 'app.name', type: ESettingType::String, description: 'Application Name')]
#[UseSetting(config: 'app.url', type: ESettingType::EncryptedString, description: 'Application URL')]
class InitTestSettingsDefinition extends SettingsDefinition {}
