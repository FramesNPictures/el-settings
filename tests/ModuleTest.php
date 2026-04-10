<?php

namespace Fnp\Settings\Tests;

use Fnp\Settings\ElSettingsModule;
use Orchestra\Testbench\TestCase;

class ModuleTest extends TestCase
{
    /** @test */
    public function it_can_be_instantiated(): void
    {
        $module = new ElSettingsModule($this->app);
        $this->assertInstanceOf(ElSettingsModule::class, $module);
    }
}
