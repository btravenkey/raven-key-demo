#!/usr/bin/env php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
<?php

declare(strict_types=1);

$databaseIni = '/var/www/html/config/database.ini';
if (!is_readable($databaseIni)) {
    fwrite(STDERR, "database.ini not readable\n");
    exit(0);
}

$db = parse_ini_file($databaseIni);
if (!$db || empty($db['host']) || empty($db['dbname']) || empty($db['user'])) {
    fwrite(STDERR, "database.ini incomplete\n");
    exit(0);
}

$dsn = sprintf('mysql:host=%s;dbname=%s', $db['host'], $db['dbname']);
if (!empty($db['port'])) {
    $dsn .= ';port=' . $db['port'];
}

$siteId = (int) (getenv('OMEKA_PRIMARY_SITE_ID') ?: 0);
$siteSlug = trim((string) (getenv('OMEKA_PRIMARY_SITE_SLUG') ?: ''), '/');
$siteTheme = trim((string) (getenv('OMEKA_PRIMARY_SITE_THEME') ?: ''), '/');
$siteTitle = trim((string) (getenv('OMEKA_PRIMARY_SITE_TITLE') ?: ''));

if ($siteId <= 0 || $siteSlug === '' || $siteTheme === '') {
    fwrite(STDERR, "primary site settings not fully configured\n");
    exit(0);
}

try {
    $pdo = new PDO($dsn, (string) $db['user'], (string) ($db['password'] ?? ''), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);

    $stmt = $pdo->prepare('SELECT id, slug, theme, title FROM site WHERE id = :id');
    $stmt->execute(['id' => $siteId]);
    $site = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$site) {
        fwrite(STDERR, "site {$siteId} not found\n");
        exit(0);
    }

    $updates = [
        'slug' => $siteSlug,
        'theme' => $siteTheme,
    ];
    if ($siteTitle !== '') {
        $updates['title'] = $siteTitle;
    }

    $dirty = false;
    foreach ($updates as $column => $expected) {
        if ((string) ($site[$column] ?? '') !== $expected) {
            $dirty = true;
            $site[$column] = $expected;
        }
    }

    if ($dirty) {
        $sql = 'UPDATE site SET slug = :slug, theme = :theme'
            . ($siteTitle !== '' ? ', title = :title' : '')
            . ' WHERE id = :id';
        $update = $pdo->prepare($sql);
        $params = [
            'id' => $siteId,
            'slug' => $site['slug'],
            'theme' => $site['theme'],
        ];
        if ($siteTitle !== '') {
            $params['title'] = $site['title'];
        }
        $update->execute($params);
    }

    echo json_encode([
        'site_id' => $siteId,
        'slug' => $site['slug'],
        'theme' => $site['theme'],
        'title' => $site['title'] ?? null,
        'updated' => $dirty,
    ], JSON_UNESCAPED_SLASHES) . PHP_EOL;
} catch (Throwable $exception) {
    fwrite(STDERR, $exception->getMessage() . PHP_EOL);
    exit(1);
}
