<?php

namespace Fnp\Settings\Features;

use Fnp\Settings\Services\SettingsRegistry;

trait ModuleSettingsClasses
{
    /**
     * Return an array of Settings class names to register.
     *
     * @return array<class-string>
     */
    abstract public function defineSettingsClasses(): array;

    public function initSettingsClassesOnDemand(): void
    {
        app(SettingsRegistry::class)->register(...$this->defineSettingsClasses());
    }
}
