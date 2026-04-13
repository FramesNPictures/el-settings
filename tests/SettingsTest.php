<?php

namespace Fnp\Settings\Tests;

use Fnp\Settings\Attributes\UseSetting;
use Fnp\Settings\Enums\ESettingType;
use Fnp\Settings\Base\SettingsDefinition;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use stdClass;

class SettingsTest extends TestCase
{
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../migrations');
    }

    protected function getEnvironmentSetUp($app): void
    {
        $app['config']->set('database.default', 'testbench');
        $app['config']->set('database.connections.testbench', [
            'driver'   => 'sqlite',
            'database' => ':memory:',
            'prefix'   => '',
        ]);
        $app['config']->set('cache.default', 'array');
        $app['config']->set('el-settings.table', 'settings');
        $app['config']->set('app.key', 'base64:zZ0+uKxV1g5L5G5g5H5J5K5L5M5N5O5P5Q5R5S5T5U5=');
    }

    // -------------------------------------------------------------------------
    // getTableName
    // -------------------------------------------------------------------------

    /** @test */
    public function it_returns_configured_table_name(): void
    {
        $this->assertEquals('settings', AllTypesSettingsDefinition::getTableName());
    }

    // -------------------------------------------------------------------------
    // getConfigValue
    // -------------------------------------------------------------------------

    /** @test */
    public function it_returns_config_value(): void
    {
        $this->app['config']->set('s.key', 'from-config');

        $this->assertEquals('from-config', AllTypesSettingsDefinition::getConfigValue('s.key'));
    }

    /** @test */
    public function it_returns_default_when_config_key_absent(): void
    {
        $this->assertEquals('fallback', AllTypesSettingsDefinition::getConfigValue('non.existent.key', 'fallback'));
    }

    // -------------------------------------------------------------------------
    // setCacheValue / getCacheValue
    // -------------------------------------------------------------------------

    /** @test */
    public function set_cache_value_returns_the_stored_value(): void
    {
        $returned = AllTypesSettingsDefinition::setCacheValue('s.key', 'hello');

        $this->assertEquals('hello', $returned);
    }

    /** @test */
    public function get_cache_value_returns_default_when_not_cached(): void
    {
        $this->assertEquals('default', AllTypesSettingsDefinition::getCacheValue('s.key', 'default'));
    }

    // -------------------------------------------------------------------------
    // getDBValue
    // -------------------------------------------------------------------------

    /** @test */
    public function get_db_value_returns_default_when_no_record_exists(): void
    {
        $this->assertNull(AllTypesSettingsDefinition::getDBValue('s.key'));
        $this->assertEquals('fallback', AllTypesSettingsDefinition::getDBValue('s.key', 'fallback'));
    }

    // -------------------------------------------------------------------------
    // get() fallback chain
    // -------------------------------------------------------------------------

    /** @test */
    public function get_reads_from_db_when_cache_is_empty(): void
    {
        DB::table('settings')->insert([
            'key'        => 's.key',
            'type'       => ESettingType::String->value,
            's'          => 'db-value',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertEquals('db-value', AllTypesSettingsDefinition::get('s.key'));
    }

    /** @test */
    public function get_reads_from_cache_before_db(): void
    {
        DB::table('settings')->insert([
            'key'        => 's.key',
            'type'       => ESettingType::String->value,
            's'          => 'db-value',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        AllTypesSettingsDefinition::setCacheValue('s.key', 'cache-value');

        $this->assertEquals('cache-value', AllTypesSettingsDefinition::get('s.key'));
    }

    /** @test */
    public function get_falls_back_to_config_when_not_in_cache_or_db(): void
    {
        $this->app['config']->set('s.key', 'config-value');

        $this->assertEquals('config-value', AllTypesSettingsDefinition::get('s.key'));
    }

    /** @test */
    public function get_returns_default_when_not_in_cache_db_or_config(): void
    {
        $this->assertEquals('my-default', AllTypesSettingsDefinition::get('s.key', 'my-default'));
    }

    // -------------------------------------------------------------------------
    // Undefined key exceptions
    // -------------------------------------------------------------------------

    /** @test */
    public function get_throws_exception_for_undefined_key(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AllTypesSettingsDefinition::get('not.defined');
    }

    /** @test */
    public function set_throws_exception_for_undefined_key(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AllTypesSettingsDefinition::set('not.defined', 'value');
    }

    /** @test */
    public function set_db_value_throws_exception_for_undefined_key(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AllTypesSettingsDefinition::setDBValue('not.defined', 'value');
    }

    // -------------------------------------------------------------------------
    // Type validation exceptions in setDBValue
    // -------------------------------------------------------------------------

    /** @test */
    public function set_db_value_throws_for_non_string_on_string_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AllTypesSettingsDefinition::setDBValue('s.key', 123);
    }

    /** @test */
    public function set_db_value_throws_for_non_numeric_on_number_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AllTypesSettingsDefinition::setDBValue('n.key', 'not-a-number');
    }

    /** @test */
    public function set_db_value_throws_for_non_array_on_array_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AllTypesSettingsDefinition::setDBValue('a.key', 'not-an-array');
    }

    /** @test */
    public function set_db_value_throws_for_non_object_on_object_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AllTypesSettingsDefinition::setDBValue('o.key', 'not-an-object');
    }

    /** @test */
    public function set_db_value_throws_for_non_string_on_encrypted_string_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        AllTypesSettingsDefinition::setDBValue('e.key', 999);
    }

    // -------------------------------------------------------------------------
    // Null values for each type
    // -------------------------------------------------------------------------

    /** @test */
    public function it_stores_and_retrieves_null_for_string_type(): void
    {
        AllTypesSettingsDefinition::set('s.key', null);
        $this->assertNull(AllTypesSettingsDefinition::get('s.key'));
        $this->assertDatabaseHas('settings', ['key' => 's.key', 's' => null]);
    }

    /** @test */
    public function it_stores_and_retrieves_null_for_number_type(): void
    {
        AllTypesSettingsDefinition::set('n.key', null);
        $this->assertNull(AllTypesSettingsDefinition::get('n.key'));
        $this->assertDatabaseHas('settings', ['key' => 'n.key', 'n' => null]);
    }

    /** @test */
    public function it_stores_and_retrieves_null_for_array_type(): void
    {
        AllTypesSettingsDefinition::set('a.key', null);
        $this->assertNull(AllTypesSettingsDefinition::get('a.key'));
        $this->assertDatabaseHas('settings', ['key' => 'a.key', 'e' => null]);
    }

    /** @test */
    public function it_stores_and_retrieves_null_for_object_type(): void
    {
        AllTypesSettingsDefinition::set('o.key', null);
        $this->assertNull(AllTypesSettingsDefinition::get('o.key'));
        $this->assertDatabaseHas('settings', ['key' => 'o.key', 'e' => null]);
    }

    /** @test */
    public function it_stores_and_retrieves_null_for_encrypted_string_type(): void
    {
        AllTypesSettingsDefinition::set('e.key', null);
        $this->assertNull(AllTypesSettingsDefinition::get('e.key'));
        $this->assertDatabaseHas('settings', ['key' => 'e.key', 's' => null]);
    }
}

#[UseSetting(config: 's.key', type: ESettingType::String)]
#[UseSetting(config: 'n.key', type: ESettingType::Number)]
#[UseSetting(config: 'a.key', type: ESettingType::Array)]
#[UseSetting(config: 'o.key', type: ESettingType::Object)]
#[UseSetting(config: 'e.key', type: ESettingType::EncryptedString)]
class AllTypesSettingsDefinition extends SettingsDefinition {}
