#!/usr/bin/env bash
set -euo pipefail

WP_CONTAINER="${WP_CONTAINER:-ravenkey-wordpress-dev}"
WP_PATH="${WP_PATH:-/var/www/html}"
REMOTE_SCRIPT="/tmp/ravenkey-rest-contracts.php"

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

function rk_assert(bool $condition, string $message, array $context = []): void {
    if (!$condition) {
        rk_fail($message, $context);
    }
}

function rk_dispatch(string $method, string $route, array $params = [], array $headers = []): array {
    $request = new WP_REST_Request($method, $route);
    foreach ($params as $key => $value) {
        if ($value === null) {
            continue;
        }
        $request->set_param($key, $value);
    }
    foreach ($headers as $name => $value) {
        $request->set_header($name, (string) $value);
    }

    $response = rest_do_request($request);
    if ($response instanceof WP_Error) {
        $response = rest_convert_error_to_response($response);
    }
    if (!($response instanceof WP_HTTP_Response)) {
        rk_fail('Unexpected REST response type.', ['route' => $route, 'type' => get_debug_type($response)]);
    }

    return [$response->get_status(), $response->get_data()];
}

function rk_error_code($payload): string {
    return is_array($payload) ? (string) ($payload['code'] ?? '') : '';
}

function rk_route_fragment_exists(array $routes, string $fragment): bool {
    foreach (array_keys($routes) as $route) {
        if (strpos((string) $route, $fragment) !== false) {
            return true;
        }
    }
    return false;
}

function rk_first_omeka_id(string $resource): int {
    $internal = trim((string) getenv('OMEKA_INTERNAL_URL'));
    if ($internal === '') {
        $internal = 'http://omeka';
    }
    $url = rtrim($internal, '/') . '/api/' . ltrim($resource, '/') . '?per_page=1';
    $response = wp_remote_get($url, ['timeout' => 10]);
    if (is_wp_error($response)) {
        return 0;
    }

    $status = (int) wp_remote_retrieve_response_code($response);
    if ($status < 200 || $status >= 300) {
        return 0;
    }

    $decoded = json_decode((string) wp_remote_retrieve_body($response), true);
    if (!is_array($decoded) || !isset($decoded[0]) || !is_array($decoded[0])) {
        return 0;
    }

    return max(0, (int) ($decoded[0]['o:id'] ?? 0));
}

$routes = rest_get_server()->get_routes();
$requiredRouteFragments = [
    '/ravenkey/v1/search',
    '/ravenkey/v1/mobile-login',
    '/ravenkey/v1/mobile-session',
    '/ravenkey/v1/mobile-request-access',
    '/ravenkey/v1/mobile-publish',
    '/ravenkey/v1/mobile-review-items',
    '/ravenkey/v1/staff/archive-item-sets',
    '/ravenkey/v1/staff/archive-items',
    '/ravenkey/v1/staff/archive-item-identifier-preview',
    '/ravenkey/v1/staff/archive-resource-templates',
    '/ravenkey/v1/staff/archive-resource-classes',
    '/ravenkey/v1/purge-cache',
];
foreach ($requiredRouteFragments as $fragment) {
    rk_assert(
        rk_route_fragment_exists($routes, $fragment),
        'Missing required REST route.',
        ['fragment' => $fragment]
    );
}

[$searchStatus, $searchData] = rk_dispatch('GET', '/ravenkey/v1/search', [
    'q' => 'Nulato',
    'scope' => 'archive',
    'limit' => 10,
]);
rk_assert($searchStatus === 200, 'Search endpoint did not return HTTP 200.', ['status' => $searchStatus, 'data' => $searchData]);
rk_assert(is_array($searchData), 'Search endpoint returned invalid payload shape.', ['data' => $searchData]);
rk_assert(array_key_exists('results', $searchData) && is_array($searchData['results']), 'Search payload missing results array.', ['data' => $searchData]);
rk_assert(array_key_exists('total', $searchData), 'Search payload missing total field.', ['data' => $searchData]);

[$mobileLoginMissingStatus, $mobileLoginMissingData] = rk_dispatch('POST', '/ravenkey/v1/mobile-login', []);
rk_assert($mobileLoginMissingStatus === 400, 'Mobile login missing-credentials status changed.', ['status' => $mobileLoginMissingStatus, 'data' => $mobileLoginMissingData]);
rk_assert(rk_error_code($mobileLoginMissingData) === 'rab_mobile_missing_credentials', 'Mobile login missing-credentials code changed.', ['data' => $mobileLoginMissingData]);

[$mobileSessionNoTokenStatus, $mobileSessionNoTokenData] = rk_dispatch('GET', '/ravenkey/v1/mobile-session', []);
rk_assert($mobileSessionNoTokenStatus === 401, 'Mobile session no-token status changed.', ['status' => $mobileSessionNoTokenStatus, 'data' => $mobileSessionNoTokenData]);
rk_assert(rk_error_code($mobileSessionNoTokenData) === 'rab_mobile_missing_token', 'Mobile session no-token code changed.', ['data' => $mobileSessionNoTokenData]);

[$mobileRequestMissingStatus, $mobileRequestMissingData] = rk_dispatch('POST', '/ravenkey/v1/mobile-request-access', []);
rk_assert($mobileRequestMissingStatus === 400, 'Mobile request-access missing-fields status changed.', ['status' => $mobileRequestMissingStatus, 'data' => $mobileRequestMissingData]);
rk_assert(rk_error_code($mobileRequestMissingData) === 'rab_mobile_missing_request_fields', 'Mobile request-access missing-fields code changed.', ['data' => $mobileRequestMissingData]);

$itemId = rk_first_omeka_id('items');
$itemSetId = rk_first_omeka_id('item_sets');
$detailChecks = [];
if ($itemId > 0) {
    [$itemDetailStatus, $itemDetailData] = rk_dispatch('GET', '/ravenkey/v1/archive-item/' . $itemId, []);
    rk_assert($itemDetailStatus === 200, 'Archive item detail endpoint failed.', ['status' => $itemDetailStatus, 'item_id' => $itemId, 'data' => $itemDetailData]);
    rk_assert(is_array($itemDetailData) && (int) ($itemDetailData['id'] ?? 0) === $itemId, 'Archive item detail payload ID mismatch.', ['item_id' => $itemId, 'data' => $itemDetailData]);
    $detailChecks['item_detail'] = 'verified';
} else {
    $detailChecks['item_detail'] = 'skipped_no_item_id';
}

if ($itemSetId > 0) {
    [$itemSetDetailStatus, $itemSetDetailData] = rk_dispatch('GET', '/ravenkey/v1/archive-item-set/' . $itemSetId, []);
    rk_assert($itemSetDetailStatus === 200, 'Archive item-set detail endpoint failed.', ['status' => $itemSetDetailStatus, 'item_set_id' => $itemSetId, 'data' => $itemSetDetailData]);
    rk_assert(is_array($itemSetDetailData) && (int) ($itemSetDetailData['id'] ?? 0) === $itemSetId, 'Archive item-set detail payload ID mismatch.', ['item_set_id' => $itemSetId, 'data' => $itemSetDetailData]);
    $detailChecks['item_set_detail'] = 'verified';
} else {
    $detailChecks['item_set_detail'] = 'skipped_no_item_set_id';
}

wp_set_current_user(0);
[$staffAnonStatus, $staffAnonData] = rk_dispatch('GET', '/ravenkey/v1/staff/archive-item-sets', []);
rk_assert(
    in_array($staffAnonStatus, [401, 403], true),
    'Staff endpoint should reject anonymous requests.',
    ['status' => $staffAnonStatus, 'data' => $staffAnonData]
);

$adminIds = get_users([
    'role' => 'administrator',
    'number' => 1,
    'fields' => 'ID',
]);
rk_assert(is_array($adminIds) && !empty($adminIds), 'No administrator user available for REST contract test.');
wp_set_current_user((int) $adminIds[0]);

[$staffSetListStatus, $staffSetListData] = rk_dispatch('GET', '/ravenkey/v1/staff/archive-item-sets', []);
rk_assert($staffSetListStatus === 200, 'Staff item-set list endpoint failed.', ['status' => $staffSetListStatus, 'data' => $staffSetListData]);
rk_assert(is_array($staffSetListData) && isset($staffSetListData['item_sets']) && is_array($staffSetListData['item_sets']), 'Staff item-set list payload contract changed.', ['data' => $staffSetListData]);

[$staffTemplatesStatus, $staffTemplatesData] = rk_dispatch('GET', '/ravenkey/v1/staff/archive-resource-templates', []);
rk_assert($staffTemplatesStatus === 200, 'Staff resource-template endpoint failed.', ['status' => $staffTemplatesStatus, 'data' => $staffTemplatesData]);
rk_assert(is_array($staffTemplatesData) && isset($staffTemplatesData['resource_templates']) && is_array($staffTemplatesData['resource_templates']), 'Staff resource-template payload contract changed.', ['data' => $staffTemplatesData]);

[$staffClassesStatus, $staffClassesData] = rk_dispatch('GET', '/ravenkey/v1/staff/archive-resource-classes', []);
rk_assert($staffClassesStatus === 200, 'Staff resource-class endpoint failed.', ['status' => $staffClassesStatus, 'data' => $staffClassesData]);
rk_assert(is_array($staffClassesData) && isset($staffClassesData['resource_classes']) && is_array($staffClassesData['resource_classes']), 'Staff resource-class payload contract changed.', ['data' => $staffClassesData]);

[$staffSetValidationStatus, $staffSetValidationData] = rk_dispatch('POST', '/ravenkey/v1/staff/archive-item-sets', []);
rk_assert($staffSetValidationStatus === 400, 'Staff create item-set validation status changed.', ['status' => $staffSetValidationStatus, 'data' => $staffSetValidationData]);
rk_assert(rk_error_code($staffSetValidationData) === 'rab_staff_item_set_title_required', 'Staff create item-set validation code changed.', ['data' => $staffSetValidationData]);

[$staffItemValidationStatus, $staffItemValidationData] = rk_dispatch('POST', '/ravenkey/v1/staff/archive-items', []);
rk_assert($staffItemValidationStatus === 400, 'Staff create item validation status changed.', ['status' => $staffItemValidationStatus, 'data' => $staffItemValidationData]);
rk_assert(rk_error_code($staffItemValidationData) === 'rab_staff_item_title_required', 'Staff create item validation code changed.', ['data' => $staffItemValidationData]);

[$identifierPreviewStatus, $identifierPreviewData] = rk_dispatch('GET', '/ravenkey/v1/staff/archive-item-identifier-preview', [
    'type' => 'Photograph',
    'community' => 'Nulato',
]);
rk_assert($identifierPreviewStatus === 200, 'Staff identifier preview status changed.', ['status' => $identifierPreviewStatus, 'data' => $identifierPreviewData]);
rk_assert(is_array($identifierPreviewData), 'Staff identifier preview payload changed.', ['data' => $identifierPreviewData]);
$identifierPreviewValue = trim((string) ($identifierPreviewData['identifier'] ?? ''));
rk_assert($identifierPreviewValue !== '', 'Staff identifier preview missing identifier value.', ['data' => $identifierPreviewData]);
rk_assert(strpos($identifierPreviewValue, 'RKI-IMG-') === 0, 'Staff identifier preview prefix mismatch for Photograph type.', ['identifier' => $identifierPreviewValue]);

[$purgeStatus, $purgeData] = rk_dispatch('POST', '/ravenkey/v1/purge-cache', []);
rk_assert($purgeStatus === 200, 'Purge-cache endpoint failed for admin.', ['status' => $purgeStatus, 'data' => $purgeData]);
rk_assert(is_array($purgeData) && !empty($purgeData['purged']), 'Purge-cache response contract changed.', ['data' => $purgeData]);

$summary = [
    'ok' => true,
    'route_count' => count($requiredRouteFragments),
    'search' => ['status' => $searchStatus, 'result_count' => count($searchData['results'])],
    'mobile' => [
        'login_missing_credentials' => $mobileLoginMissingStatus,
        'session_missing_token' => $mobileSessionNoTokenStatus,
        'request_access_missing_fields' => $mobileRequestMissingStatus,
    ],
    'staff' => [
        'anonymous_status' => $staffAnonStatus,
        'item_sets' => count($staffSetListData['item_sets']),
        'resource_templates' => count($staffTemplatesData['resource_templates']),
        'resource_classes' => count($staffClassesData['resource_classes']),
    ],
    'detail_checks' => $detailChecks,
    'purge_cache_status' => $purgeStatus,
];

$encodedSummary = wp_json_encode($summary, JSON_UNESCAPED_SLASHES);
if (defined('WP_CLI') && WP_CLI) {
    \WP_CLI::success($encodedSummary ?: 'REST contract verification passed.');
} else {
    echo ($encodedSummary ?: 'REST contract verification passed.') . PHP_EOL;
}
PHP

set +e
output="$(docker exec "$WP_CONTAINER" wp eval-file "$REMOTE_SCRIPT" --allow-root --path="$WP_PATH" 2>&1)"
status=$?
set -e

docker exec "$WP_CONTAINER" rm -f "$REMOTE_SCRIPT" >/dev/null 2>&1 || true

printf '%s\n' "$output"
exit $status
