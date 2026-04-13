<?php

namespace Fnp\Settings\Base;

use Fnp\Settings\Attributes\UseSetting;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use ReflectionClass;

abstract class SettingsDefinition
{
    protected static array $definitions = [];

    /**
     * Returns the setting definitions for this class, parsed from {@see UseSetting} attributes.
     * Results are cached in a static array keyed by class name.
     *
     * @return array<string, array{config: string, type: string, description: string|null}>
     */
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

    /**
     * Returns true if the given key is declared in this class's setting definitions.
     */
    public static function hasDefinitionKey(string $key): bool
    {
        return array_key_exists($key, static::getDefinition());
    }

    /**
     * Returns the database table name used to persist settings, falling back to `settings`.
     */
    public static function getTableName(): string
    {
        return config('el-settings.table', 'settings');
    }

    /**
     * Seeds the database with all settings defined for this class.
     * New keys are inserted using their current config value; existing keys have their description refreshed.
     */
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

    /**
     * Persists a value directly to the database, encoding it according to its declared type.
     * Performs an upsert: updates the existing row or inserts a new one.
     *
     * @throws InvalidArgumentException if the key is not defined or the value type does not match.
     */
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
            case \Fnp\Settings\Enums\ESettingType::Bool->value:
                if ( ! is_bool($value) && ! is_null($value)) {
                    throw new InvalidArgumentException("Value for '{$key}' must be a boolean.");
                }
                $data['n'] = is_null($value) ? null : (int) $value;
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

    /**
     * Writes a setting value to both the database and the cache.
     *
     * @throws InvalidArgumentException if the key is not defined in this class.
     */
    public static function set(string $key, $value): void
    {
        if ( ! static::hasDefinitionKey($key)) {
            throw new InvalidArgumentException("Setting key '{$key}' is not defined in " . static::class);
        }

        static::setDBValue($key, $value);
        static::setCacheValue($key, $value);
    }

    /**
     * Returns the value for the given key from Laravel's config, or `$default` if absent.
     */
    public static function getConfigValue(string $key, mixed $default = null): mixed
    {
        return config($key, $default);
    }

    /**
     * Returns the cached value for the given key, or `$default` if not present in cache.
     */
    public static function getCacheValue(string $key, mixed $default = null): mixed
    {
        return cache('el-setting-' . $key, $default);
    }

    /**
     * Stores a value in the cache under the `el-setting-{key}` cache key and returns it.
     *
     * @param  int  $ttl  Cache TTL in minutes (default: 5).
     */
    public static function setCacheValue(string $key, mixed $value, int $ttl = 5): mixed
    {
        cache()->put('el-setting-' . $key, $value, $ttl);

        return $value;
    }

    /**
     * Reads and type-casts a setting value directly from the database.
     * Returns `$default` when no row is found for the key.
     */
    public static function getDBValue(string $key, mixed $default = null): mixed
    {
        $rec = DB::table(static::getTableName())->where('key', $key)->first();

        if ( ! $rec) {
            return value($default);
        }

        switch ($rec->type) {
            case \Fnp\Settings\Enums\ESettingType::String->value:
                return $rec->s;
            case \Fnp\Settings\Enums\ESettingType::Bool->value:
                return is_null($rec->n) ? null : (bool) $rec->n;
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

    /**
     * Retrieves a setting value using a cache-aside strategy:
     * cache → database → Laravel config (with `$default` as final fallback).
     * A cache miss at any layer is back-filled before returning.
     *
     * @throws InvalidArgumentException if the key is not defined in this class.
     */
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
