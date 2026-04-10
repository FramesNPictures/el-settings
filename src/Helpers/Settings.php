<?php

namespace Fnp\Settings\Helpers;

use Fnp\Settings\Attributes\UseSetting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use ReflectionClass;

abstract class Settings
{
    protected static array $definitions = [];

    public static function getDefinition(): array
    {
        $class = static::class;

        if ( ! isset(self::$definitions[$class])) {
            $reflection = new ReflectionClass($class);
            $attributes = $reflection->getAttributes(UseSetting::class);
            $definition = [];

            foreach ($attributes as $attribute) {
                /** @var UseSetting $instance */
                $instance = $attribute->newInstance();
                $definition[$instance->config] = [
                    'config' => $instance->config,
                    'type' => $instance->type->value,
                    'description' => $instance->description,
                ];
            }

            self::$definitions[$class] = $definition;
        }

        return self::$definitions[$class];
    }

    public static function hasDefinitionKey(string $key): bool
    {
        return array_key_exists($key, static::getDefinition());
    }

    public static function getTableName(): string
    {
        return config('el-settings.table', 'settings');
    }

    public static function init(): void
    {
        $definition = static::getDefinition();

        foreach ($definition as $key => $setting) {
            $exists = DB::table(static::getTableName())->where('key', $key)->exists();

            if ( ! $exists) {
                $value = static::getConfigValue($key);
                static::set($key, $value);
            } else {
                DB::table(static::getTableName())
                    ->where('key', $key)
                    ->update([
                        'description' => $setting['description'] ?? null,
                        'updated_at'  => now(),
                    ]);
            }
        }
    }

    public static function setDBValue(string $key, mixed $value): void
    {
        $definition = static::getDefinition();

        if ( ! isset($definition[$key])) {
            throw new InvalidArgumentException("Setting key '{$key}' is not defined in " . static::class);
        }

        $type = $definition[$key]['type'];
        $description = $definition[$key]['description'] ?? null;
        $data = [
            'key' => $key,
            'type' => $type,
            'description' => $description,
            'updated_at' => now(),
        ];

        switch ($type) {
            case \Fnp\Settings\Enums\ESettingType::String->value:
                if ( ! is_string($value) && ! is_null($value)) {
                    throw new InvalidArgumentException("Value for '{$key}' must be a string.");
                }
                $data['s'] = $value;
                break;
            case \Fnp\Settings\Enums\ESettingType::Number->value:
                if ( ! is_numeric($value) && ! is_null($value)) {
                    throw new InvalidArgumentException("Value for '{$key}' must be a number.");
                }
                $data['n'] = $value;
                break;
            case \Fnp\Settings\Enums\ESettingType::Array->value:
                if ( ! is_array($value) && ! is_null($value)) {
                    throw new InvalidArgumentException("Value for '{$key}' must be an array.");
                }
                $data['e'] = is_null($value) ? null : json_encode($value);
                break;
            case \Fnp\Settings\Enums\ESettingType::Object->value:
                if ( ! is_object($value) && ! is_null($value)) {
                    throw new InvalidArgumentException("Value for '{$key}' must be an object.");
                }
                $data['e'] = is_null($value) ? null : base64_encode(serialize($value));
                break;
            case \Fnp\Settings\Enums\ESettingType::EncryptedString->value:
                if ( ! is_string($value) && ! is_null($value)) {
                    throw new InvalidArgumentException("Value for '{$key}' must be a string.");
                }
                $data['e'] = is_null($value) ? null : base64_encode(\Illuminate\Support\Facades\Crypt::encrypt($value));
                break;
        }

        $table = static::getTableName();
        $exists = DB::table($table)->where('key', $key)->exists();

        if ($exists) {
            DB::table($table)->where('key', $key)->update($data);
        } else {
            $data['created_at'] = now();
            DB::table($table)->insert($data);
        }
    }

    public static function set(string $key, $value): void
    {
        if ( ! static::hasDefinitionKey($key)) {
            throw new InvalidArgumentException("Setting key '{$key}' is not defined in " . static::class);
        }

        static::setDBValue($key, $value);
        static::setCacheValue($key, $value);
    }

    public static function getConfigValue(string $key, mixed $default = null): mixed
    {
        return config($key, $default);
    }

    public static function getCacheValue(string $key, mixed $default = null): mixed
    {
        return cache('el-setting-' . $key, $default);
    }

    public static function setCacheValue(string $key, mixed $value, int $ttl = 5): mixed
    {
        cache()->put('el-setting-' . $key, $value, $ttl);

        return $value;
    }

    public static function getDBValue(string $key, mixed $default = null): mixed
    {
        $rec = DB::table(static::getTableName())->where('key', $key)->first();

        if ( ! $rec) {
            return value($default);
        }

        switch ($rec->type) {
            case \Fnp\Settings\Enums\ESettingType::String->value:
                return $rec->s;
            case \Fnp\Settings\Enums\ESettingType::Number->value:
                return is_null($rec->n) ? null : (int) $rec->n;
            case \Fnp\Settings\Enums\ESettingType::Array->value:
                return is_null($rec->e) ? null : json_decode($rec->e, true);
            case \Fnp\Settings\Enums\ESettingType::Object->value:
                return is_null($rec->e) ? null : unserialize(base64_decode($rec->e));
            case \Fnp\Settings\Enums\ESettingType::EncryptedString->value:
                return is_null($rec->e) ? null : \Illuminate\Support\Facades\Crypt::decrypt(base64_decode($rec->e));
            default:
                return $rec->s ?? $rec->value ?? null;
        }
    }

    public static function get(string $key, $default = null)
    {
        if ( ! static::hasDefinitionKey($key)) {
            throw new InvalidArgumentException("Setting key '{$key}' is not defined in " . static::class);
        }

        return static::getCacheValue($key, fn () => static::getDBValue($key, fn () => static::setCacheValue(
            key: $key,
            value: static::getConfigValue($key, $default)
        )));
    }

}
