<?php

require_once __DIR__ . '/Environment.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

class Database {

    private static $host     = "localhost";
    private static $port     = 3306;
    private static $db_name  = "";
    private static $username = "";
    private static $password = "";
    private static $charset  = "utf8mb4";

    private static $cachedConn = null;
    private static $connectionAttempted = false;
    private static $lastError = null;

    /**
    * Lấy kết nối PDO đến cơ sở dữ liệu MySQL
     * @return PDO|null
     */
    public static function getConnection() {
        if (self::$cachedConn !== null) {
            return self::$cachedConn;
        }

        if (self::$connectionAttempted) {
            return self::$cachedConn;
        }

        self::$connectionAttempted = true;

        $dbName   = EnvironmentConfig::get('DB_NAME');
        $username = EnvironmentConfig::get('DB_USERNAME');
        $password = EnvironmentConfig::get('DB_PASSWORD');
        $port     = (int)EnvironmentConfig::get('DB_PORT', '3306');

        self::$db_name = $dbName;
        self::$username = $username;
        self::$password = $password;
        self::$port = $port;

        if ($dbName === '' || $username === '' || $password === '') {
            self::$lastError = 'Database credentials are not configured.';
            error_log("[JobLink DB Connection failed] " . self::$lastError);
            return null;
        }

        // TỰ ĐỘNG ƯU TIÊN HOST CHÍNH XÁC ĐỂ KẾT NỐI TỨC THÌ
        $isWindows = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN');
        $configuredHost = EnvironmentConfig::get('DB_HOST');

        if ($configuredHost !== '') {
            $hostsToTry = [$configuredHost];
        } elseif ($isWindows) {
            $hostsToTry = ['103.97.126.29'];
        } else {
            $hostsToTry = ['localhost', '127.0.0.1', '103.97.126.29'];
        }

        // Giữ timeout đọc ngắn khi kết nối WAN từ Windows để phát hiện nhanh socket chết (tránh treo 21s)
        if ($isWindows && function_exists('ini_set')) {
            @ini_set('mysqlnd.net_read_timeout', '5');
        }

        foreach ($hostsToTry as $host) {
            self::$host = $host;
            $isLocalHost = ($host === 'localhost' || $host === '127.0.0.1');
            $dsn = "mysql:host={$host};port={$port};dbname={$dbName};charset=" . self::$charset;
            $usePersistent = (PHP_SAPI !== 'cli');
            $baseOptions = [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => true,
                PDO::ATTR_TIMEOUT            => 4,
                PDO::ATTR_PERSISTENT         => $usePersistent,
            ];
            if (!$isLocalHost && defined('PDO::MYSQL_ATTR_COMPRESS')) {
                $baseOptions[PDO::MYSQL_ATTR_COMPRESS] = true;
            }

            $stampFile = rtrim(sys_get_temp_dir(), '/\\') . DIRECTORY_SEPARATOR
                . 'joblink_db_alive_' . md5($host . ':' . $port . ':' . $dbName) . '.ts';
            $now = time();
            $lastAlive = ($usePersistent && !$isLocalHost && is_file($stampFile)) ? (int)@filemtime($stampFile) : 0;

            try {
                $conn = new PDO($dsn, $username, $password, $baseOptions);

                // Với kết nối persistent qua WAN: chỉ kiểm tra lại nếu đã nghỉ > 90s để tránh mất thêm 1 RTT khi đang thao tác liên tục
                if ($usePersistent && !$isLocalHost && $lastAlive > 0 && ($now - $lastAlive) > 90) {
                    try {
                        $conn->query('SELECT 1');
                    } catch (Throwable $pingEx) {
                        $conn = null;
                        $freshOptions = $baseOptions;
                        $freshOptions[PDO::ATTR_PERSISTENT] = false;
                        $conn = new PDO($dsn, $username, $password, $freshOptions);
                    }
                }

                if ($usePersistent && !$isLocalHost && ($now - $lastAlive) >= 15) {
                    @touch($stampFile);
                }

                self::$cachedConn = $conn;
                self::$lastError = null;
                return self::$cachedConn;
            } catch (Throwable $e) {
                if ($usePersistent) {
                    // Nếu kết nối persistent bị reset/chết -> tạo ngay kết nối mới không persistent
                    try {
                        $baseOptions[PDO::ATTR_PERSISTENT] = false;
                        $conn = new PDO($dsn, $username, $password, $baseOptions);
                        if (!$isLocalHost) {
                            @touch($stampFile);
                        }
                        self::$cachedConn = $conn;
                        self::$lastError = null;
                        return self::$cachedConn;
                    } catch (Throwable $e2) {
                        self::$lastError = $e2->getMessage();
                    }
                } else {
                    self::$lastError = $e->getMessage();
                }
            }
        }

        error_log("[JobLink DB Connection failed] " . self::$lastError);
        return null;
    }

    public static function getLastError() {
        return self::$lastError;
    }

    public static function getConfig() {
        return [
            'host'     => self::$host,
            'port'     => self::$port,
            'db_name'  => self::$db_name,
            'username' => self::$username,
            'password_configured' => self::$password !== ''
        ];
    }

    public function __call($name, $arguments) {
        if ($name === 'getConnection') {
            return self::getConnection();
        }
    }
}
