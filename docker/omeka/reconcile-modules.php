#!/usr/bin/env php
<?php

$dsn = getenv('OMEKA_DB_CONNECTION_URL');
if (!is_string($dsn) || $dsn === '') {
    fwrite(STDERR, "OMEKA_DB_CONNECTION_URL is not set\n");
    exit(0);
}

$ensureModulesRaw = trim((string) (getenv('OMEKA_ENSURE_MODULES') ?: 'RavenkeyAdminPortal'));
if ($ensureModulesRaw === '') {
    fwrite(STDERR, "no modules requested for reconciliation\n");
    exit(0);
}

$moduleIds = array_values(array_filter(array_map(
    static fn (string $value): string => trim($value),
    explode(',', $ensureModulesRaw)
), static fn (string $value): bool => $value !== ''));

if ($moduleIds === []) {
    fwrite(STDERR, "no valid module ids resolved\n");
    exit(0);
}

if (!preg_match('#^mysql://([^:]+):([^@]*)@([^/]+)/(.+)$#', $dsn, $matches)) {
    fwrite(STDERR, "could not parse OMEKA_DB_CONNECTION_URL\n");
    exit(1);
}

[$_, $user, $password, $hostPart, $dbName] = $matches;
$dbName = preg_replace('/\?.*$/', '', $dbName);
$host = $hostPart;
$port = 3306;
if (str_contains($hostPart, ':')) {
    [$host, $portValue] = explode(':', $hostPart, 2);
    $port = (int) $portValue;
    if ($port < 1) {
        $port = 3306;
    }
}

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
];

try {
    $pdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $dbName),
        $user,
        $password,
        $options
    );

    $upsert = $pdo->prepare(
        'INSERT INTO module (id, is_active, version) VALUES (:id, 1, :version)
         ON DUPLICATE KEY UPDATE is_active = VALUES(is_active), version = VALUES(version)'
    );

    $resolved = [];
    foreach ($moduleIds as $moduleId) {
        $moduleDir = '/var/www/html/modules/' . $moduleId;
        if (!is_dir($moduleDir)) {
            $resolved[] = ['id' => $moduleId, 'status' => 'missing_dir'];
            continue;
        }

        $version = '1.0.0';
        $moduleIni = $moduleDir . '/config/module.ini';
        if (is_file($moduleIni)) {
            $parsed = parse_ini_file($moduleIni);
            if (is_array($parsed) && !empty($parsed['version']) && is_string($parsed['version'])) {
                $version = trim($parsed['version']);
            }
        }

        $upsert->execute([
            'id' => $moduleId,
            'version' => $version,
        ]);
        $resolved[] = ['id' => $moduleId, 'status' => 'active', 'version' => $version];
    }

    echo json_encode([
        'ok' => true,
        'modules' => $resolved,
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
