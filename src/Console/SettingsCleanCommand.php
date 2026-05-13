<?php

namespace Fnp\Settings\Console;

use Fnp\Settings\Services\SettingsRegistry;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SettingsCleanCommand extends Command
{
    protected $signature = 'settings:clean
        {--class= : Fully qualified settings class name (omit to clean all registered classes)}
        {--force : Skip confirmation prompt}';

    protected $description = 'Truncate all setting values and reset them to config defaults';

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
