<?php

namespace Fnp\Settings;

use Fnp\ElModule\ElModule;
use Fnp\ElModule\Features\ModuleConfigMerge;
use Fnp\ElModule\Features\ModuleConsoleCommands;
use Fnp\ElModule\Features\ModuleMigrations;
use Fnp\ElModule\Features\ModuleSingletons;
use Fnp\Settings\Console\SettingsCleanCommand;
use Fnp\Settings\Console\SettingsGetCommand;
use Fnp\Settings\Console\SettingsInitCommand;
use Fnp\Settings\Console\SettingsSetCommand;
use Fnp\Settings\Services\SettingsRegistry;

class ElSettingsModule extends ElModule
{
    use ModuleConfigMerge;
    use ModuleMigrations;
    use ModuleConsoleCommands;
    use ModuleSingletons;

    public function defineConfigMergeFiles(): array
    {
        return [
            'el-settings' => __DIR__ . '/../config/el-settings.php',
        ];
    }

    public function defineMigrationFolders(): array
    {
        return [__DIR__ . '/../migrations'];
    }

    public function defineConsoleCommands(): array
    {
        return [
            SettingsGetCommand::class,
            SettingsSetCommand::class,
            SettingsInitCommand::class,
            SettingsCleanCommand::class,
        ];
    }

    public function defineSingletons(): array
    {
        return [
            SettingsRegistry::class => SettingsRegistry::class,
        ];
    }
}
