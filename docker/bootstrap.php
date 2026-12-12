<?php

declare(strict_types=1);

$appDir = '/var/www/html';
$dbconfigFile = $appDir . '/other/dbconfig.php';
$dbconfigTemplate = '/usr/local/lib/ranksystem/dbconfig.default.php';
$defaultLogsPath = $appDir . '/logs/';

function out(string $message): void
{
    fwrite(STDOUT, 'ranksystem: ' . $message . PHP_EOL);
}

function warn(string $message): void
{
    fwrite(STDERR, 'ranksystem: ' . $message . PHP_EOL);
}

function readDatabaseConfig(string $path): ?array
{
    if (!is_file($path)) {
        return null;
    }

    $db = null;
    include $path;

    return is_array($db) ? $db : null;
}

function writeDatabaseConfig(string $path, array $config): bool
{
    $content = "<?php\n\$db = " . var_export($config, true) . ";\n";

    return @file_put_contents($path, $content) !== false;
}

function probeDatabase(array $db): array
{
    $result = [
        'connected' => false,
        'installed' => false,
        'logs_path' => null,
    ];

    if (!isset($db['type']) || $db['type'] === 'type') {
        return $result;
    }

    try {
        $dsn = $db['type'] . ':host=' . $db['host'] . ';dbname=' . $db['dbname'] . ';charset=utf8mb4';
        $pdo = new PDO($dsn, $db['user'], $db['pass'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]);
        $result['connected'] = true;
    } catch (Throwable $exception) {
        return $result;
    }

    try {
        $statement = $pdo->query("SELECT `value` FROM `cfg_params` WHERE `param` = 'version_current_using' LIMIT 1");
        $result['installed'] = $statement->fetchColumn() !== false;
    } catch (Throwable $exception) {
        return $result;
    }

    if (!$result['installed']) {
        return $result;
    }

    try {
        $statement = $pdo->query("SELECT `value` FROM `cfg_params` WHERE `param` = 'logs_path' LIMIT 1");
        $configuredLogsPath = $statement->fetchColumn();
        if (is_string($configuredLogsPath) && $configuredLogsPath !== '') {
            $result['logs_path'] = $configuredLogsPath;
        }
    } catch (Throwable $exception) {
    }

    return $result;
}

$environmentDb = null;
$dbHost = getenv('DB_HOST');
if ($dbHost !== false && $dbHost !== '') {
    $environmentDb = [
        'type' => getenv('DB_TYPE') ?: 'mysql',
        'host' => $dbHost,
        'user' => getenv('DB_USER') ?: '',
        'pass' => getenv('DB_PASSWORD') ?: '',
        'dbname' => getenv('DB_NAME') ?: 'ts3_ranksystem',
    ];
}

$configuredDb = readDatabaseConfig($dbconfigFile);
$probeDb = $environmentDb ?? $configuredDb;
$state = $probeDb !== null
    ? probeDatabase($probeDb)
    : ['connected' => false, 'installed' => false, 'logs_path' => null];

if ($state['connected'] && !$state['installed']) {
    if (!@copy($dbconfigTemplate, $dbconfigFile)) {
        warn('could not reset other/dbconfig.php to the installer template');
    }
} elseif ($environmentDb !== null) {
    if (writeDatabaseConfig($dbconfigFile, $environmentDb)) {
        out('database configuration generated from environment');
    } else {
        warn('could not write other/dbconfig.php; check container permissions');
    }
}

if (is_file($dbconfigFile)) {
    @chown($dbconfigFile, 'www-data');
    @chgrp($dbconfigFile, 'www-data');
    @chmod($dbconfigFile, 0640);
}

$installed = $state['installed'];
$logsPath = $state['logs_path'] ?? $defaultLogsPath;

$logsPath = rtrim($logsPath, '/\\') . DIRECTORY_SEPARATOR;
if (!is_dir($logsPath)) {
    @mkdir($logsPath, 0755, true);
}
@chown($logsPath, 'www-data');
@chgrp($logsPath, 'www-data');

foreach (array_unique([$logsPath . 'pid', $defaultLogsPath . 'pid']) as $pidFile) {
    if (is_file($pidFile)) {
        @unlink($pidFile);
    }
}

$installer = $appDir . '/install.php';
$installerMarker = $defaultLogsPath . '.docker-installed';

if ($installed) {
    @touch($installerMarker);
}

if (
    is_file($installer)
    && ($installed || (!$state['connected'] && is_file($installerMarker)))
    && getenv('RS_KEEP_INSTALLER') !== '1'
) {
    if (@unlink($installer)) {
        out('installer removed because the database is already initialized');
    } else {
        warn('could not remove install.php; set RS_KEEP_INSTALLER=1 to silence this warning');
    }
}

if ($installed) {
    out('database ready');
} elseif (is_file($installer)) {
    out('open http://<host>/install.php to complete the first-time setup');
} else {
    warn('database is not initialized and install.php is unavailable');
}
