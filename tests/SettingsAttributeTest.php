<?php

namespace Fnp\Settings\Tests;

use Fnp\Settings\Attributes\UseSetting;
use Fnp\Settings\Enums\ESettingType;
use Fnp\Settings\Base\SettingsDefinition;
use Orchestra\Testbench\TestCase;

class SettingsAttributeTest extends TestCase
{
    /** @test */
    public function it_extracts_attributes_from_class_only(): void
    {
        $definition = TestSettingsDefinition::getDefinition();

        $this->assertArrayHasKey('app.name', $definition);
        $this->assertEquals(10, $definition['app.name']['type']);
        $this->assertEquals('Application Name', $definition['app.name']['description']);

        $this->assertArrayHasKey('app.url', $definition);
        $this->assertEquals(50, $definition['app.url']['type']);
        $this->assertEquals('Application URL', $definition['app.url']['description']);

        $this->assertArrayNotHasKey('app.debug', $definition);
    }

    /** @test */
    public function it_checks_if_key_exists(): void
    {
        $this->assertTrue(TestSettingsDefinition::hasDefinitionKey('app.name'));
        $this->assertTrue(TestSettingsDefinition::hasDefinitionKey('app.url'));
        $this->assertFalse(TestSettingsDefinition::hasDefinitionKey('app.debug'));
        $this->assertFalse(TestSettingsDefinition::hasDefinitionKey('non.existent'));
    }
}

#[UseSetting(config: 'app.name', type: ESettingType::String, description: 'Application Name')]
#[UseSetting(config: 'app.url', type: ESettingType::EncryptedString, description: 'Application URL')]
class TestSettingsDefinition extends SettingsDefinition
{
    public $url;

    #[UseSetting(config: 'app.debug', type: ESettingType::Number)]
    public $debug;
}
