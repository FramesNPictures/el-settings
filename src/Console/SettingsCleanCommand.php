<?php

namespace Fnp\Settings\Console;

use Fnp\Settings\Console\Concerns\ResolvesSettingsClass;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SettingsCleanCommand extends Command
{
    use ResolvesSettingsClass;

    protected $signature = 'settings:clean
        {--class= : Fully qualified settings class name (omit to clean all registered classes)}
        {--force : Skip confirmation prompt}';

    protected $description = 'Truncate all setting values and reset them to config defaults';

    public function handle(): int
    {
        $classes = $this->resolveSettingsClasses();

        if ($classes === null) {
            return self::FAILURE;
        }

        if ( ! $this->option('force') && ! $this->confirm('This will reset all settings to their config defaults. Continue?')) {
            return self::SUCCESS;
        }

        foreach ($classes as $class) {
            $keys = array_keys($class::getDefinition());

            if ( ! empty($keys)) {
                DB::table($class::getTableName())->whereIn('key', $keys)->delete();
            }

            $class::init();
            $this->info("Settings reset to defaults for '{$class}'.");
        }

        return self::SUCCESS;
    }
}
