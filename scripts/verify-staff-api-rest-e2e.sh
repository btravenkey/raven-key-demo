#!/usr/bin/env bash
set -euo pipefail

WP_CONTAINER="${WP_CONTAINER:-ravenkey-wordpress-dev}"
WP_PATH="${WP_PATH:-/var/www/html}"
REMOTE_SCRIPT="/tmp/ravenkey-staff-rest-e2e.php"

docker exec -i "$WP_CONTAINER" sh -lc "cat > '$REMOTE_SCRIPT'" <<'PHP'
<?php
function rk_fail(string $message, array $context = []): void {
    $payload = ['ok' => false, 'message' => $message, 'context' => $context];
    $encoded = wp_json_encode($payload, JSON_UNESCAPED_SLASHES);
    if (defined('WP_CLI') && WP_CLI) {
        \WP_CLI::error($encoded ?: $message, false);
    }
    fwrite(STDERR, ($encoded ?: $message) . PHP_EOL);
    exit(1);
}

function rk_dispatch(string $method, string $route, array $params = []): array {
    $request = new WP_REST_Request($method, $route);
    foreach ($params as $key => $value) {
        if ($value === null) {
            continue;
        }
        $request->set_param($key, $value);
    }

    $response = rest_do_request($request);
    if (!($response instanceof WP_REST_Response)) {
        rk_fail('Unexpected REST response type.', ['route' => $route]);
    }

    return [$response->get_status(), $response->get_data()];
}

$adminIds = get_users([
    'role' => 'administrator',
    'number' => 1,
    'fields' => 'ID',
]);
if (!is_array($adminIds) || empty($adminIds)) {
    rk_fail('No administrator user available for staff REST E2E check.');
}
wp_set_current_user((int) $adminIds[0]);

[$itemSetStatus, $itemSetData] = rk_dispatch('GET', '/ravenkey/v1/staff/archive-item-sets');
if ($itemSetStatus !== 200 || !is_array($itemSetData) || !isset($itemSetData['item_sets']) || !is_array($itemSetData['item_sets'])) {
    rk_fail('Item-set list endpoint failed.', ['status' => $itemSetStatus, 'data' => $itemSetData]);
}
$itemSetCount = count($itemSetData['item_sets']);

[$templateStatus, $templateData] = rk_dispatch('GET', '/ravenkey/v1/staff/archive-resource-templates');
if ($templateStatus !== 200 || !is_array($templateData) || !isset($templateData['resource_templates']) || !is_array($templateData['resource_templates'])) {
    rk_fail('Resource-template endpoint failed.', ['status' => $templateStatus, 'data' => $templateData]);
}
$templateCount = count($templateData['resource_templates']);
if ($templateCount < 1) {
    rk_fail('Resource-template endpoint returned zero templates.');
}

[$classStatus, $classData] = rk_dispatch('GET', '/ravenkey/v1/staff/archive-resource-classes');
if ($classStatus !== 200 || !is_array($classData) || !isset($classData['resource_classes']) || !is_array($classData['resource_classes'])) {
    rk_fail('Resource-class endpoint failed.', ['status' => $classStatus, 'data' => $classData]);
}
$classCount = count($classData['resource_classes']);
if ($classCount < 1) {
    rk_fail('Resource-class endpoint returned zero classes.');
}

[$createSetValidationStatus, $createSetValidationData] = rk_dispatch(
    'POST',
    '/ravenkey/v1/staff/archive-item-sets',
    []
);
if ($createSetValidationStatus !== 400 || !is_array($createSetValidationData)) {
    rk_fail('Create-item-set validation contract changed unexpectedly.', ['status' => $createSetValidationStatus, 'data' => $createSetValidationData]);
}
if (($createSetValidationData['code'] ?? '') !== 'rab_staff_item_set_title_required') {
    rk_fail('Create-item-set validation code mismatch.', ['data' => $createSetValidationData]);
}

[$createItemValidationStatus, $createItemValidationData] = rk_dispatch(
    'POST',
    '/ravenkey/v1/staff/archive-items',
    []
);
if ($createItemValidationStatus !== 400 || !is_array($createItemValidationData)) {
    rk_fail('Create-item validation contract changed unexpectedly.', ['status' => $createItemValidationStatus, 'data' => $createItemValidationData]);
}
if (($createItemValidationData['code'] ?? '') !== 'rab_staff_item_title_required') {
    rk_fail('Create-item validation code mismatch.', ['data' => $createItemValidationData]);
}

[$createItemStatus, $createItemData] = rk_dispatch(
    'POST',
    '/ravenkey/v1/staff/archive-items',
    [
        'title' => 'E2E Item ' . gmdate('YmdHis'),
        'description' => 'Automated staff REST create-item check.',
        'type' => 'Photograph',
        'is_public' => 0,
    ]
);
if ($createItemStatus !== 200 || !is_array($createItemData) || !isset($createItemData['item']) || !is_array($createItemData['item'])) {
    rk_fail('Create-item endpoint failed for valid payload.', ['status' => $createItemStatus, 'data' => $createItemData]);
}
$createdItem = $createItemData['item'];
$createdItemId = (int) ($createdItem['id'] ?? 0);
$createdIdentifier = trim((string) ($createdItem['identifier'] ?? ''));
if ($createdItemId < 1) {
    rk_fail('Create-item response did not return a valid item id.', ['item' => $createdItem]);
}
if ($createdIdentifier === '') {
    rk_fail('Create-item response did not return an auto-populated identifier.', ['item' => $createdItem]);
}
if ($createdIdentifier !== (string) $createdItemId && strpos($createdIdentifier, 'RKI-') !== 0) {
    rk_fail('Create-item identifier format changed unexpectedly.', ['id' => $createdItemId, 'identifier' => $createdIdentifier]);
}
if (strpos($createdIdentifier, 'RKI-IMG-') !== 0) {
    rk_fail('Create-item structured identifier prefix mismatch for photograph type.', ['identifier' => $createdIdentifier]);
}
if (!preg_match('/^RKI-[A-Z]{3}-[A-Z0-9]{3}-[0-9]{14}-[0-9]{4}$/', $createdIdentifier)) {
    rk_fail('Create-item identifier structured format mismatch.', ['identifier' => $createdIdentifier]);
}

[$searchStatus, $searchData] = rk_dispatch('GET', '/ravenkey/v1/search', [
    'q' => 'Nulato',
    'scope' => 'archive',
    'limit' => 10,
]);
if ($searchStatus !== 200 || !is_array($searchData)) {
    rk_fail('Unified archive search endpoint failed.', ['status' => $searchStatus, 'data' => $searchData]);
}
$searchTotal = (int) ($searchData['total'] ?? 0);
if (!array_key_exists('results', $searchData) || !is_array($searchData['results'])) {
    rk_fail('Unified archive search endpoint returned an invalid payload.', ['data' => $searchData]);
}

$summary = [
    'ok' => true,
    'item_sets' => $itemSetCount,
    'resource_templates' => $templateCount,
    'resource_classes' => $classCount,
    'search_total' => $searchTotal,
    'create_item_set_validation_status' => $createSetValidationStatus,
    'create_item_validation_status' => $createItemValidationStatus,
    'created_item_id' => $createdItemId,
    'created_item_identifier' => $createdIdentifier,
];

$encodedSummary = wp_json_encode($summary, JSON_UNESCAPED_SLASHES);
if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::success($encodedSummary ?: 'Staff REST E2E passed.');
} else {
    echo ($encodedSummary ?: 'Staff REST E2E passed.') . PHP_EOL;
}
PHP

set +e
output="$(docker exec "$WP_CONTAINER" wp eval-file "$REMOTE_SCRIPT" --allow-root --path="$WP_PATH" 2>&1)"
status=$?
set -e

docker exec "$WP_CONTAINER" rm -f "$REMOTE_SCRIPT" >/dev/null 2>&1 || true

printf '%s\n' "$output"
exit $status
