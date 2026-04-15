#!/usr/bin/env php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
<?php

declare(strict_types=1);

use Omeka\Entity\User;
use Omeka\Job\DispatchStrategy\Synchronous;

require '/var/www/html/bootstrap.php';

$options = getopt('', ['user-id:', 'site-id:']);
foreach (['user-id', 'site-id'] as $required) {
    if (!isset($options[$required]) || $options[$required] === '') {
        fwrite(STDERR, "Missing required option --{$required}\n");
        exit(1);
    }
}

$application = Omeka\Mvc\Application::init(require OMEKA_PATH . '/application/config/application.config.php');
$services = $application->getServiceManager();
$entityManager = $services->get('Omeka\EntityManager');
$auth = $services->get('Omeka\AuthenticationService');
$api = $services->get('Omeka\ApiManager');
$dispatcher = $services->get('Omeka\Job\Dispatcher');
$strategy = $services->get(Synchronous::class);

$user = $entityManager->find(User::class, (int) $options['user-id']);
if (!$user) {
    throw new RuntimeException('Unable to find requested Omeka user');
}
$auth->getStorage()->write($user);

$siteId = (int) $options['site-id'];
$query = ['is_public' => 1];

$api->update('sites', $siteId, [
    'o:item_pool' => $query,
    'o:assign_new_items' => true,
], [], ['isPartial' => true]);

$dispatcher->dispatch('Omeka\\Job\\UpdateSiteItems', [
    'sites' => [$siteId => $query],
    'action' => 'replace',
], $strategy);

echo "Updated site {$siteId} resources\n";
