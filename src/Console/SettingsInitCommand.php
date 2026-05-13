<?php

namespace Fnp\Settings\Console;

use Fnp\Settings\Services\SettingsRegistry;
use Illuminate\Console\Command;

class SettingsInitCommand extends Command
{
    protected $signature = 'settings:init
        {--class= : Fully qualified settings class name (omit to init all registered classes)}';

    protected $description = 'Initialize settings from config and sync descriptions for existing entries';

    public function handle(): int
    {
        $classOption = $this->option('class');
        $classes     = app(SettingsRegistry::class)->resolveSettingsClasses($classOption);

        if ($classes === null) {
            $this->error($classOption !== null
                ? "Class '{$classOption}' not found."
                : 'No settings classes are registered. Pass the class name as an argument or use ModuleSettingsClasses in your module.');

            return self::FAILURE;
        }

        $code = self::SUCCESS;

        foreach ($classes as $class) {
            $class::init();
            $this->info("Settings initialized for '{$class}'.");
        }

        return $code;
    }
}
