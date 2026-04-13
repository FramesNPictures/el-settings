<?php

namespace Fnp\Settings\Tests;

use Fnp\Settings\Attributes\UseSetting;
use Fnp\Settings\ElSettingsModule;
use Fnp\Settings\Enums\ESettingType;
use Fnp\Settings\Base\SettingsDefinition;
use Fnp\Settings\Services\SettingsRegistry;
use Orchestra\Testbench\TestCase;

class SettingsCommandsTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [ElSettingsModule::class];
    }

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

    private function registerClass(string $class): void
    {
        $this->app->make(SettingsRegistry::class)->register($class);
    }

    // -------------------------------------------------------------------------
    // settings:get
    // -------------------------------------------------------------------------

    /** @test */
    public function get_outputs_string_value(): void
    {
        CmdSettingsDefinition::set('cmd.string', 'Hello World');

        $this->artisan('settings:get', ['key' => 'cmd.string', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain('cmd.string = Hello World')
            ->assertSuccessful();
    }

    /** @test */
    public function get_outputs_number_value(): void
    {
        CmdSettingsDefinition::set('cmd.number', 42);

        $this->artisan('settings:get', ['key' => 'cmd.number', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain('cmd.number = 42')
            ->assertSuccessful();
    }

    /** @test */
    public function get_outputs_bool_true_value(): void
    {
        CmdSettingsDefinition::set('cmd.bool', true);

        $this->artisan('settings:get', ['key' => 'cmd.bool', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain('cmd.bool = true')
            ->assertSuccessful();
    }

    /** @test */
    public function get_outputs_bool_false_value(): void
    {
        CmdSettingsDefinition::set('cmd.bool', false);

        $this->artisan('settings:get', ['key' => 'cmd.bool', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain('cmd.bool = false')
            ->assertSuccessful();
    }

    /** @test */
    public function get_outputs_array_value_as_json(): void
    {
        CmdSettingsDefinition::set('cmd.array', ['x' => 1]);

        $this->artisan('settings:get', ['key' => 'cmd.array', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain('cmd.array =')
            ->expectsOutputToContain('"x": 1')
            ->assertSuccessful();
    }

    /** @test */
    public function get_outputs_null_value(): void
    {
        CmdSettingsDefinition::set('cmd.string', null);

        $this->artisan('settings:get', ['key' => 'cmd.string', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain('cmd.string = null')
            ->assertSuccessful();
    }

    /** @test */
    public function get_resolves_class_from_registry(): void
    {
        $this->registerClass(CmdSettingsDefinition::class);
        CmdSettingsDefinition::set('cmd.string', 'from-registry');

        $this->artisan('settings:get', ['key' => 'cmd.string'])
            ->expectsOutputToContain('cmd.string = from-registry')
            ->assertSuccessful();
    }

    /** @test */
    public function get_fails_when_class_not_found(): void
    {
        $this->artisan('settings:get', ['key' => 'cmd.string', '--class' => 'NonExistent\\Settings'])
            ->expectsOutputToContain("Class 'NonExistent\\Settings' not found.")
            ->assertFailed();
    }

    /** @test */
    public function get_fails_when_key_not_defined(): void
    {
        $this->artisan('settings:get', ['key' => 'not.defined', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain("Key 'not.defined' is not defined in any registered settings class.")
            ->assertFailed();
    }

    /** @test */
    public function get_fails_when_no_classes_registered_and_no_option(): void
    {
        $this->artisan('settings:get', ['key' => 'cmd.string'])
            ->expectsOutputToContain('No settings classes are registered.')
            ->assertFailed();
    }

    // -------------------------------------------------------------------------
    // settings:set
    // -------------------------------------------------------------------------

    /** @test */
    public function set_stores_string_value(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.string', 'value' => 'New Value', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain("Setting 'cmd.string' updated.")
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.string', 's' => 'New Value']);
    }

    /** @test */
    public function set_coerces_string_to_number(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.number', 'value' => '99', '--class' => CmdSettingsDefinition::class])
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.number', 'n' => 99]);
    }

    /** @test */
    public function set_coerces_true_string_to_bool(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.bool', 'value' => 'true', '--class' => CmdSettingsDefinition::class])
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.bool', 'n' => 1]);
    }

    /** @test */
    public function set_coerces_false_string_to_bool(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.bool', 'value' => 'false', '--class' => CmdSettingsDefinition::class])
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.bool', 'n' => 0]);
    }

    /** @test */
    public function set_fails_on_invalid_bool_value(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.bool', 'value' => 'yes', '--class' => CmdSettingsDefinition::class])
            ->assertFailed();
    }

    /** @test */
    public function set_decodes_json_string_for_array_type(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.array', 'value' => '{"a":1}', '--class' => CmdSettingsDefinition::class])
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.array', 'e' => json_encode(['a' => 1])]);
    }

    /** @test */
    public function set_resolves_class_from_registry(): void
    {
        $this->registerClass(CmdSettingsDefinition::class);

        $this->artisan('settings:set', ['key' => 'cmd.string', 'value' => 'via-registry'])
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.string', 's' => 'via-registry']);
    }

    /** @test */
    public function set_reads_value_from_file(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'el_settings_');
        file_put_contents($file, 'from-file');

        $this->artisan('settings:set', ['key' => 'cmd.string', '--class' => CmdSettingsDefinition::class, '--file' => $file])
            ->assertSuccessful();

        unlink($file);

        $this->assertDatabaseHas('settings', ['key' => 'cmd.string', 's' => 'from-file']);
    }

    /** @test */
    public function set_fails_when_file_not_found(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.string', '--class' => CmdSettingsDefinition::class, '--file' => '/no/such/file.txt'])
            ->expectsOutputToContain("File '/no/such/file.txt' not found.")
            ->assertFailed();
    }

    /** @test */
    public function set_fails_when_no_value_and_no_file(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.string', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain('Provide a value as an argument or use --file to read from a file.')
            ->assertFailed();
    }

    /** @test */
    public function set_fails_when_class_not_found(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.string', 'value' => 'x', '--class' => 'NonExistent\\Settings'])
            ->expectsOutputToContain("Class 'NonExistent\\Settings' not found.")
            ->assertFailed();
    }

    /** @test */
    public function set_fails_when_key_not_defined(): void
    {
        $this->artisan('settings:set', ['key' => 'not.defined', 'value' => 'x', '--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain("Key 'not.defined' is not defined in any registered settings class.")
            ->assertFailed();
    }

    /** @test */
    public function set_fails_on_type_mismatch(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.number', 'value' => 'not-a-number', '--class' => CmdSettingsDefinition::class])
            ->assertFailed();
    }

    /** @test */
    public function set_fails_when_no_classes_registered_and_no_option(): void
    {
        $this->artisan('settings:set', ['key' => 'cmd.string', 'value' => 'x'])
            ->expectsOutputToContain('No settings classes are registered.')
            ->assertFailed();
    }

    // -------------------------------------------------------------------------
    // settings:init
    // -------------------------------------------------------------------------

    /** @test */
    public function init_initializes_settings_with_class_option(): void
    {
        $this->app['config']->set('cmd.string', 'initial');

        $this->artisan('settings:init', ['--class' => CmdSettingsDefinition::class])
            ->expectsOutputToContain("Settings initialized for '" . CmdSettingsDefinition::class . "'.")
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.string', 's' => 'initial']);
    }

    /** @test */
    public function init_initializes_all_registered_classes(): void
    {
        $this->registerClass(CmdSettingsDefinition::class);
        $this->registerClass(CmdSettingsDefinition2::class);
        $this->app['config']->set('cmd.string', 'initial');
        $this->app['config']->set('cmd2.string', 'initial2');

        $this->artisan('settings:init')
            ->expectsOutputToContain("Settings initialized for '" . CmdSettingsDefinition::class . "'.")
            ->expectsOutputToContain("Settings initialized for '" . CmdSettingsDefinition2::class . "'.")
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.string']);
        $this->assertDatabaseHas('settings', ['key' => 'cmd2.string']);
    }

    /** @test */
    public function init_fails_when_class_not_found(): void
    {
        $this->artisan('settings:init', ['--class' => 'NonExistent\\Settings'])
            ->expectsOutputToContain("Class 'NonExistent\\Settings' not found.")
            ->assertFailed();
    }

    /** @test */
    public function init_fails_when_no_classes_registered_and_no_option(): void
    {
        $this->artisan('settings:init')
            ->expectsOutputToContain('No settings classes are registered.')
            ->assertFailed();
    }

    // -------------------------------------------------------------------------
    // settings:clean
    // -------------------------------------------------------------------------

    /** @test */
    public function clean_resets_values_to_config_defaults(): void
    {
        $this->app['config']->set('cmd.string', 'default-value');
        CmdSettingsDefinition::set('cmd.string', 'custom-value');
        $this->assertDatabaseHas('settings', ['key' => 'cmd.string', 's' => 'custom-value']);

        $this->artisan('settings:clean', ['--class' => CmdSettingsDefinition::class, '--force' => true])
            ->expectsOutputToContain("Settings reset to defaults for '" . CmdSettingsDefinition::class . "'.")
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.string', 's' => 'default-value']);
    }

    /** @test */
    public function clean_resets_all_registered_classes(): void
    {
        $this->registerClass(CmdSettingsDefinition::class);
        $this->registerClass(CmdSettingsDefinition2::class);
        $this->app['config']->set('cmd.string', 'def1');
        $this->app['config']->set('cmd2.string', 'def2');
        CmdSettingsDefinition::set('cmd.string', 'custom1');
        CmdSettingsDefinition2::set('cmd2.string', 'custom2');

        $this->artisan('settings:clean', ['--force' => true])
            ->expectsOutputToContain("Settings reset to defaults for '" . CmdSettingsDefinition::class . "'.")
            ->expectsOutputToContain("Settings reset to defaults for '" . CmdSettingsDefinition2::class . "'.")
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.string', 's' => 'def1']);
        $this->assertDatabaseHas('settings', ['key' => 'cmd2.string', 's' => 'def2']);
    }

    /** @test */
    public function clean_aborts_when_confirmation_declined(): void
    {
        $this->app['config']->set('cmd.string', 'default-value');
        CmdSettingsDefinition::set('cmd.string', 'custom-value');

        $this->artisan('settings:clean', ['--class' => CmdSettingsDefinition::class])
            ->expectsConfirmation('This will reset all settings to their config defaults. Continue?', 'no')
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.string', 's' => 'custom-value']);
    }

    /** @test */
    public function clean_proceeds_when_confirmation_accepted(): void
    {
        $this->app['config']->set('cmd.string', 'default-value');
        CmdSettingsDefinition::set('cmd.string', 'custom-value');

        $this->artisan('settings:clean', ['--class' => CmdSettingsDefinition::class])
            ->expectsConfirmation('This will reset all settings to their config defaults. Continue?', 'yes')
            ->assertSuccessful();

        $this->assertDatabaseHas('settings', ['key' => 'cmd.string', 's' => 'default-value']);
    }

    /** @test */
    public function clean_fails_when_class_not_found(): void
    {
        $this->artisan('settings:clean', ['--class' => 'NonExistent\\Settings', '--force' => true])
            ->expectsOutputToContain("Class 'NonExistent\\Settings' not found.")
            ->assertFailed();
    }

    /** @test */
    public function clean_fails_when_no_classes_registered_and_no_option(): void
    {
        $this->artisan('settings:clean', ['--force' => true])
            ->expectsOutputToContain('No settings classes are registered.')
            ->assertFailed();
    }
}

#[UseSetting(config: 'cmd.string', type: ESettingType::String, description: 'String setting')]
#[UseSetting(config: 'cmd.number', type: ESettingType::Number, description: 'Number setting')]
#[UseSetting(config: 'cmd.array',  type: ESettingType::Array,  description: 'Array setting')]
#[UseSetting(config: 'cmd.bool',   type: ESettingType::Bool,   description: 'Bool setting')]
class CmdSettingsDefinition extends SettingsDefinition {}

#[UseSetting(config: 'cmd2.string', type: ESettingType::String, description: 'Second string setting')]
class CmdSettingsDefinition2 extends SettingsDefinition {}
