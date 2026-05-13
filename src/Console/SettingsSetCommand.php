<?php

namespace Fnp\Settings\Console;

use Fnp\Settings\Enums\ESettingType;
use Fnp\Settings\Services\SettingsRegistry;
use Illuminate\Console\Command;
use InvalidArgumentException;

class SettingsSetCommand extends Command
{
    protected $signature = 'settings:set
        {key : Setting key}
        {value? : Value to set}
        {--class= : Fully qualified settings class name}
        {--file= : Path to a file whose contents will be used as the value}';

    protected $description = 'Set the value of a setting';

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

        $value = $this->argument('value');
        $file  = $this->option('file');

        if ($file !== null) {
            if ( ! file_exists($file)) {
                $this->error("File '{$file}' not found.");

                return self::FAILURE;
            }
            $value = file_get_contents($file);
        }

        if ($value === null) {
            $this->error('Provide a value as an argument or use --file to read from a file.');

            return self::FAILURE;
        }

        $value = $this->coerce($class, $key, $value);

        try {
            $class::set($key, $value);
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Setting '{$key}' updated.");

        return self::SUCCESS;
    }

    private function coerce(string $class, string $key, string $value): mixed
    {
        $definition = $class::getDefinition();

        if ( ! isset($definition[$key])) {
            return $value;
        }

        return match ($definition[$key]['type']) {
            ESettingType::Bool->value   => match (strtolower($value)) {
                'true', '1'  => true,
                'false', '0' => false,
                default      => $value,
            },
            ESettingType::Number->value => is_numeric($value) ? $value + 0 : $value,
            ESettingType::Array->value  => json_decode($value, true) ?? $value,
            default                     => $value,
        };
    }
}
