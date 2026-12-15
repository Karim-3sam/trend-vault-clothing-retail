<?php

if (!function_exists('db_config')) {
    function db_config(): array
    {
        // Env vars (set in Vercel project settings) take priority; the defaults match a local XAMPP/MAMP setup.
        return [
            'host'     => getenv('DB_HOST') ?: 'localhost',
            'user'     => getenv('DB_USER') ?: 'root',
            'password' => getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : '',
            'name'     => getenv('DB_NAME') ?: 'clothing_retail_db',
            'port'     => (int)(getenv('DB_PORT') ?: 3306),
            'ssl'      => in_array(strtolower((string)getenv('DB_SSL')), ['1', 'true', 'yes', 'on'], true),
        ];
    }

    function db_connect(): mysqli
    {
        $config = db_config();
        mysqli_report(MYSQLI_REPORT_OFF);

        $connection = mysqli_init();
        $flags = 0;
        if ($config['ssl']) {
            $caBundle = null;
            foreach (['/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/certs/ca-certificates.crt', '/etc/ssl/cert.pem'] as $candidate) {
                if (is_readable($candidate)) {
                    $caBundle = $candidate;
                    break;
                }
            }
            $connection->ssl_set(null, null, $caBundle, null, null);
            $flags = MYSQLI_CLIENT_SSL;
        }

        $connected = @$connection->real_connect(
            $config['host'],
            $config['user'],
            $config['password'],
            $config['name'],
            $config['port'],
            null,
            $flags
        );

        if (!$connected) {
            error_log('Database connection failed: ' . mysqli_connect_error());
            http_response_code(500);
            die('Database connection failed. Check the DB_* environment variables.');
        }

        $connection->set_charset('utf8mb4');
        return $connection;
    }
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    $conn = db_connect();
}
