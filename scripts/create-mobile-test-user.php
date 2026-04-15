<?php
/*
 * Copyright (c) 2026 RavenKey. All rights reserved.
 * Use of this source code is governed by the Business Source License 1.1
 * included in the LICENSE file at the root of this repository.
 * Author: RavenKey Engineering Team
 */
require "/var/www/html/wp-load.php";

$username = getenv('RK_TEST_USERNAME') ?: 'ravenkey_mobile_tester';
$email = getenv('RK_TEST_EMAIL') ?: 'mobile-tester@ravenkey.org';
$password = getenv('RK_TEST_PASSWORD') ?: 'ChangeMeNow123!';
$role = getenv('RK_TEST_ROLE') ?: 'editor';
$displayName = getenv('RK_TEST_DISPLAY_NAME') ?: 'RavenKey Mobile Tester';

$user = get_user_by('login', $username);
if (!$user) {
    $userId = wp_create_user($username, $password, $email);
    if (is_wp_error($userId)) {
        fwrite(STDERR, $userId->get_error_message() . PHP_EOL);
        exit(1);
    }
    $user = get_user_by('id', $userId);
}

wp_update_user([
    'ID' => $user->ID,
    'user_email' => $email,
    'display_name' => $displayName,
    'role' => $role,
]);
wp_set_password($password, $user->ID);

echo wp_json_encode([
    'id' => $user->ID,
    'username' => $username,
    'email' => $email,
    'role' => $role,
], JSON_PRETTY_PRINT) . PHP_EOL;
