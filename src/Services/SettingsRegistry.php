<?php

namespace Fnp\Settings\Services;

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
}
