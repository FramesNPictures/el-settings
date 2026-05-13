<?php

namespace Fnp\Settings\Console;

use Fnp\Settings\Services\SettingsRegistry;
use Illuminate\Console\Command;
use InvalidArgumentException;

class SettingsGetCommand extends Command
{
    protected $signature = 'settings:get
        {key : Setting key}
        {--class= : Fully qualified settings class name}';

    protected $description = 'Get the current value of a setting';

    public function handle(): int
    {
        $classOption = $this->option('class');
        $registry    = app(SettingsRegistry::class);
        $classes     = $registry->resolveSettingsClasses($classOption);

        if ($classes === null) {
            $this->error($classOption !== null
                ? "Class '{$classOption}' not found."
                : 'No settings classes are registered. Pass the class name as an argument or use ModuleSettingsClasses in your module.');

            return self::FAILURE;
        }

        $key   = $this->argument('key');
        $class = $registry->resolveClassForKey($classes, $key);

        if ($class === null) {
            $this->error("Key '{$key}' is not defined in any registered settings class.");

            return self::FAILURE;
        }

        try {
            $value = $class::get($key);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        if (is_null($value)) {
            $this->line("{$key} = null");
        } elseif (is_bool($value)) {
            $this->line("{$key} = " . ($value ? 'true' : 'false'));
        } elseif (is_array($value) || is_object($value)) {
            $this->line("{$key} =");
            $this->line(json_encode($value, JSON_PRETTY_PRINT));
        } else {
            $this->line("{$key} = {$value}");
        }

        return self::SUCCESS;
    }
}
