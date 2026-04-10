<?php

namespace Fnp\Settings\Console\Concerns;

use Fnp\ElModule\Services\ElModuleService;
use Fnp\Settings\Services\SettingsRegistry;

trait ResolvesSettingsClass
{
    /**
     * Return all settings classes to operate on.
     *
     * When {class} is provided returns a single-element array containing that
     * class. Otherwise every class registered via ModuleSettingsClasses is
     * returned. Returns null on error.
     *
     * @return array<class-string>|null
     */
    protected function resolveSettingsClasses(): ?array
    {
        $class = $this->option('class');

        if ($class !== null) {
            if ( ! class_exists($class)) {
                $this->error("Class '{$class}' not found.");

                return null;
            }

            return [$class];
        }

        app(ElModuleService::class)->initOnDemand('SettingsClasses');

        $classes = app(SettingsRegistry::class)->getClasses();

        if (empty($classes)) {
            $this->error('No settings classes are registered. Pass the class name as an argument or use ModuleSettingsClasses in your module.');

            return null;
        }

        return $classes;
    }

    /**
     * Find the settings class that defines the given key.
     *
     * @param  array<class-string>  $classes
     */
    protected function resolveClassForKey(array $classes, string $key): ?string
    {
        foreach ($classes as $class) {
            if ($class::hasDefinitionKey($key)) {
                return $class;
            }
        }

        $this->error("Key '{$key}' is not defined in any registered settings class.");

        return null;
    }
}
