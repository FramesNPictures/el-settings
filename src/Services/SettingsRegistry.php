<?php

namespace Fnp\Settings\Services;

use Fnp\ElModule\Services\ElModuleService;
use Fnp\Settings\Base\SettingsDefinition;

class SettingsRegistry
{
    private array $classes = [];

    /**
     * Registers one or more Settings class names.
     * Duplicate entries are silently ignored.
     *
     * @param  class-string<SettingsDefinition>  ...$classes
     */
    public function register(string ...$classes): void
    {
        foreach ($classes as $class) {
            if ( ! in_array($class, $this->classes, true)) {
                $this->classes[] = $class;
            }
        }
    }

    /**
     * Returns all registered Settings class names.
     *
     * @return class-string<SettingsDefinition>[]
     */
    public function getClasses(): array
    {
        return $this->classes;
    }

    /**
     * Return all settings classes to operate on.
     *
     * When $className is provided returns a single-element array if the class
     * exists, or null if not found. Otherwise every class registered via
     * ModuleSettingsClasses is returned, or null if none are registered.
     *
     * @return array<class-string>|null
     */
    public function resolveSettingsClasses(?string $className): ?array
    {
        if ($className !== null) {
            return class_exists($className) ? [$className] : null;
        }

        app(ElModuleService::class)->initOnDemand('SettingsClasses');
        $classes = $this->getClasses();

        return empty($classes) ? null : $classes;
    }

    /**
     * Find the settings class that defines the given key, or null if not found.
     *
     * @param  array<class-string>  $classes
     */
    public function resolveClassForKey(array $classes, string $key): ?string
    {
        foreach ($classes as $class) {
            if ($class::hasDefinitionKey($key)) {
                return $class;
            }
        }

        return null;
    }
}
