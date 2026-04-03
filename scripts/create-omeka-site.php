#!/usr/bin/env php
<?php

declare(strict_types=1);

use Omeka\Entity\User;

require '/var/www/html/bootstrap.php';

$options = getopt('', ['user-id:', 'slug:', 'title:', 'theme:']);
foreach (['user-id', 'slug', 'title', 'theme'] as $required) {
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

$user = $entityManager->find(User::class, (int) $options['user-id']);
if (!$user) {
    throw new RuntimeException('Unable to find requested Omeka user');
}
$auth->getStorage()->write($user);

$site = $api->create('sites', [
    'o:slug' => $options['slug'],
    'o:title' => $options['title'],
    'o:theme' => $options['theme'],
])->getContent();

printf("Created site %d with slug %s\n", $site->id(), $site->slug());
