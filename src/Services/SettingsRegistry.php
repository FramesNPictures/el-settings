<?php

namespace Fnp\Settings\Services;

class SettingsRegistry
{
    private array $classes = [];

    public function register(string ...$classes): void
    {
        foreach ($classes as $class) {
            if ( ! in_array($class, $this->classes, true)) {
                $this->classes[] = $class;
            }
        }
    }

    public function getClasses(): array
    {
        return $this->classes;
    }
}
