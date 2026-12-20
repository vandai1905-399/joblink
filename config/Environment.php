<?php

class EnvironmentConfig {
    private static $values = null;

    public static function get($name, $default = '') {
        $value = getenv($name);
        if ($value !== false && trim($value) !== '') {
            return trim($value);
        }

        if (self::$values === null) {
            $envFile = dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env';
            self::$values = [];
            if (is_file($envFile)) {
                $values = parse_ini_file($envFile, false, INI_SCANNER_RAW);
                if ($values === false) {
                    throw new RuntimeException('Unable to parse the local .env file.');
                }
                self::$values = $values;
            }
        }

        return trim((string)(self::$values[$name] ?? $default));
    }
}
