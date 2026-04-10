<?php

namespace Fnp\Settings\Console;

use Fnp\Settings\Console\Concerns\ResolvesSettingsClass;
use Illuminate\Console\Command;
use InvalidArgumentException;

class SettingsGetCommand extends Command
{
    use ResolvesSettingsClass;

    protected $signature = 'settings:get
        {key : Setting key}
        {--class= : Fully qualified settings class name}';

    protected $description = 'Get the current value of a setting';

    public function handle(): int
    {
        $classes = $this->resolveSettingsClasses();

        if ($classes === null) {
            return self::FAILURE;
        }

        $key   = $this->argument('key');
        $class = $this->resolveClassForKey($classes, $key);

        if ($class === null) {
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
