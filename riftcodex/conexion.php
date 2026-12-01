<?php
/*
 * Conexion portable:
 * - En produccion usa variables de entorno o config.production.php.
 * - En localhost conserva config.local.php para AppServ.
 * El dominio de la web no se escribe aqui; las rutas del sitio son relativas.
 */

function riftcodex_env_value(string $name): ?string
{
    $value = getenv($name);
    if ($value === false || trim((string) $value) === '') {
        return null;
    }

    return trim((string) $value);
}

function riftcodex_is_local_runtime(): bool
{
    if (PHP_SAPI === 'cli') {
        return true;
    }

    $requestHost = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
    $requestHost = preg_replace('/:\d+$/', '', $requestHost);

    return in_array($requestHost, ['', 'localhost', '127.0.0.1', '::1'], true);
}

$isLocalRuntime = riftcodex_is_local_runtime();
$databaseConfig = [];

$productionConfigPath = __DIR__ . '/config.production.php';
$localConfigPath = __DIR__ . '/config.local.php';

if ($isLocalRuntime && is_file($localConfigPath)) {
    $loadedConfig = require $localConfigPath;
    if (is_array($loadedConfig)) {
        $databaseConfig = $loadedConfig;
    }
} elseif (is_file($productionConfigPath)) {
    $loadedConfig = require $productionConfigPath;
    if (is_array($loadedConfig)) {
        $databaseConfig = $loadedConfig;
    }
}

$host = riftcodex_env_value('DB_HOST')
    ?? ($databaseConfig['host'] ?? $databaseConfig['DB_HOST'] ?? ($isLocalRuntime ? '127.0.0.1' : null));
$user = riftcodex_env_value('DB_USER')
    ?? ($databaseConfig['user'] ?? $databaseConfig['DB_USER'] ?? ($isLocalRuntime ? 'root' : null));
$password = riftcodex_env_value('DB_PASSWORD')
    ?? ($databaseConfig['password'] ?? $databaseConfig['DB_PASSWORD'] ?? ($isLocalRuntime ? '' : null));
$database = riftcodex_env_value('DB_NAME')
    ?? ($databaseConfig['database'] ?? $databaseConfig['DB_NAME'] ?? ($isLocalRuntime ? 'riftcodex_local' : null));
$port = (int) (
    riftcodex_env_value('DB_PORT')
    ?? ($databaseConfig['port'] ?? $databaseConfig['DB_PORT'] ?? 3306)
);

if ($host === null || $user === null || $password === null || $database === null) {
    error_log('Rift Codex: faltan las credenciales de base de datos de produccion.');
    http_response_code(503);
    die('El sitio aun no tiene configurada la base de datos del hosting.');
}

$conn = mysqli_init();
if (!$conn) {
    http_response_code(503);
    die('No fue posible iniciar la conexion con la base de datos.');
}

$conn->options(MYSQLI_OPT_CONNECT_TIMEOUT, 10);

if (!$conn->real_connect($host, $user, $password, $database, $port)) {
    error_log('Rift Codex MySQL: ' . mysqli_connect_error());
    http_response_code(503);
    die('No fue posible conectar con la base de datos. Revisa la configuracion del hosting.');
}

if (!$conn->set_charset('utf8mb4')) {
    error_log('Rift Codex MySQL charset: ' . $conn->error);
    http_response_code(503);
    die('No fue posible configurar la codificacion de la base de datos.');
}
?>
