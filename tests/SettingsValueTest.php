<?php

namespace Fnp\Settings\Tests;

use Fnp\Settings\Attributes\UseSetting;
use Fnp\Settings\Enums\ESettingType;
use Fnp\Settings\Helpers\Settings;
use Illuminate\Support\Facades\Crypt;
use InvalidArgumentException;
use Orchestra\Testbench\TestCase;
use stdClass;

class SettingsValueTest extends TestCase
{
    protected function defineDatabaseMigrations(): void
    {
        $this->loadMigrationsFrom(__DIR__ . '/../migrations');
    }

    /** @test */
    public function it_sets_and_gets_string_value(): void
    {
        ValueTestSettings::set('test.string', 'Hello World');
        $this->assertEquals('Hello World', ValueTestSettings::get('test.string'));
        $this->assertDatabaseHas('settings', ['key' => 'test.string', 's' => 'Hello World']);
    }

    /** @test */
    public function it_sets_and_gets_number_value(): void
    {
        ValueTestSettings::set('test.number', 123);
        $this->assertEquals(123, ValueTestSettings::get('test.number'));
        $this->assertDatabaseHas('settings', ['key' => 'test.number', 'n' => 123]);
    }

    /** @test */
    public function it_sets_and_gets_array_value(): void
    {
        $data = ['a' => 1, 'b' => 2];
        ValueTestSettings::set('test.array', $data);
        $this->assertEquals($data, ValueTestSettings::get('test.array'));
        $this->assertDatabaseHas('settings', ['key' => 'test.array', 'e' => json_encode($data)]);
    }

    /** @test */
    public function it_sets_and_gets_encrypted_string_value(): void
    {
        $value = 'Secret Message';
        ValueTestSettings::set('test.encrypted', $value);
        $result = ValueTestSettings::get('test.encrypted');
        $this->assertEquals($value, $result);

        $dbRow = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'test.encrypted')->first();
        $this->assertEquals($value, Crypt::decrypt(base64_decode($dbRow->e)));
    }

    /** @test */
    public function it_sets_and_gets_object_value(): void
    {
        $obj = new stdClass();
        $obj->foo = 'bar';
        ValueTestSettings::set('test.object', $obj);
        $result = ValueTestSettings::get('test.object');
        $this->assertEquals($obj, $result);

        $dbRow = \Illuminate\Support\Facades\DB::table('settings')->where('key', 'test.object')->first();
        $this->assertEquals($obj, unserialize(base64_decode($dbRow->e)));
    }

    /** @test */
    public function it_throws_exception_on_invalid_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        ValueTestSettings::set('test.number', 'not a number');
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
        $app['config']->set('app.key', 'base64:zZ0+uKxV1g5L5G5g5H5J5K5L5M5N5O5P5Q5R5S5T5U5=');
    }
}

#[UseSetting(config: 'test.string', type: ESettingType::String)]
#[UseSetting(config: 'test.number', type: ESettingType::Number)]
#[UseSetting(config: 'test.array', type: ESettingType::Array)]
#[UseSetting(config: 'test.encrypted', type: ESettingType::EncryptedString)]
#[UseSetting(config: 'test.object', type: ESettingType::Object)]
class ValueTestSettings extends Settings {}
