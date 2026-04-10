<?php

namespace Fnp\Settings\Console;

use Fnp\Settings\Console\Concerns\ResolvesSettingsClass;
use Illuminate\Console\Command;

class SettingsInitCommand extends Command
{
    use ResolvesSettingsClass;

    protected $signature = 'settings:init
        {--class= : Fully qualified settings class name (omit to init all registered classes)}';

    protected $description = 'Initialize settings from config and sync descriptions for existing entries';

    public function handle(): int
    {
        $classes = $this->resolveSettingsClasses();

        if ($classes === null) {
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
