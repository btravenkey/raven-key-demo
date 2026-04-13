#!/usr/bin/env php
<?php

declare(strict_types=1);

use Omeka\Entity\User;
use Omeka\Module\Manager;

require '/var/www/html/bootstrap.php';

$required = trim((string) (getenv('OMEKA_REQUIRED_MODULES') ?: 'RavenkeyIngestEnhancer,RavenkeyBetaGate'));
if ($required === '') {
    echo json_encode(['status' => 'no_required_modules']) . PHP_EOL;
    exit(0);
}

$requiredIds = array_values(array_filter(array_map('trim', explode(',', $required))));

$application = Omeka\Mvc\Application::init(require OMEKA_PATH . '/application/config/application.config.php');
$services = $application->getServiceManager();
$status = $services->get('Omeka\Status');
if (!$status->isInstalled()) {
    echo json_encode(['status' => 'omeka_not_installed']) . PHP_EOL;
    exit(0);
}

$entityManager = $services->get('Omeka\EntityManager');
$auth = $services->get('Omeka\AuthenticationService');
$admin = $entityManager->getRepository(User::class)->findOneBy([
    'role' => 'global_admin',
    'isActive' => true,
], ['id' => 'ASC']);

if (!$admin) {
    echo json_encode(['status' => 'no_global_admin_user']) . PHP_EOL;
    exit(0);
}
$auth->getStorage()->write($admin);

/** @var Manager $moduleManager */
$moduleManager = $services->get('Omeka\ModuleManager');
$results = [];

foreach ($requiredIds as $moduleId) {
    $module = $moduleManager->getModule($moduleId);
    if (!$module) {
        $results[] = [
            'module' => $moduleId,
            'status' => 'not_found_on_filesystem',
        ];
        continue;
    }

    $state = $module->getState();
    $result = [
        'module' => $moduleId,
        'initial_state' => $state,
        'action' => 'none',
    ];

    try {
        if ($state === Manager::STATE_NOT_INSTALLED) {
            $moduleManager->install($module);
            $result['action'] = 'install';
        } elseif ($state === Manager::STATE_NEEDS_UPGRADE) {
            $moduleManager->upgrade($module);
            $result['action'] = 'upgrade';
        } elseif ($state === Manager::STATE_NOT_ACTIVE) {
            $moduleManager->activate($module);
            $result['action'] = 'activate';
        }
    } catch (\Throwable $throwable) {
        $result['error'] = $throwable->getMessage();
    }

    $moduleAfter = $moduleManager->getModule($moduleId);
    $result['final_state'] = $moduleAfter ? $moduleAfter->getState() : 'unknown';
    $results[] = $result;
}

echo json_encode(['results' => $results], JSON_UNESCAPED_SLASHES) . PHP_EOL;
