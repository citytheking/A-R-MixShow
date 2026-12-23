<?php
// Fail-closed environment configuration loader for database and mail credentials.
// Do not add hardcoded fallback values here.
function appEnvRequired(string $name): string
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        error_log('Missing required environment variable: ' . $name);
        if (!headers_sent()) {
            http_response_code(500);
        }
        exit('Server configuration unavailable.');
    }
    return $value;
}

function appDbConfig(): array
{
    return [
        'host' => appEnvRequired('MIXSHOW_DB_HOST'),
        'name' => appEnvRequired('MIXSHOW_DB_NAME'),
        'user' => appEnvRequired('MIXSHOW_DB_USER'),
        'pass' => appEnvRequired('MIXSHOW_DB_PASS'),
    ];
}

function appPdo(array $options = [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]): PDO
{
    $db = appDbConfig();
    return new PDO(
        'mysql:host=' . $db['host'] . ';dbname=' . $db['name'] . ';charset=utf8mb4',
        $db['user'],
        $db['pass'],
        $options
    );
}
