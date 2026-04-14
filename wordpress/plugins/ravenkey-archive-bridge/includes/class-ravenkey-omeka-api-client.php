<?php
/**
 * Ravenkey Omeka API client.
 *
 * Centralizes Omeka request behavior so portal features can share one stable
 * integration path.
 */

if (!defined('ABSPATH')) {
    exit;
}

final class Ravenkey_Omeka_Api_Client {
    private array $options;
    private string $cacheGroup;

    public function __construct(array $options, string $cacheGroup) {
        $this->options = $options;
        $this->cacheGroup = $cacheGroup;
    }

    public function get(string $resource, array $params, string $keyIdentity = '', string $keyCredential = '', bool $useCache = true) {
        $requestBaseUrl = $this->get_request_base_url();
        if ($requestBaseUrl === '') {
            return new WP_Error('rab_missing_api_base', 'Archive API base URL is not configured.');
        }

        if ($keyIdentity !== '' && $keyCredential !== '') {
            $params['key_identity'] = $keyIdentity;
            $params['key_credential'] = $keyCredential;
        }

        $url = add_query_arg($params, rtrim($requestBaseUrl, '/') . '/api/' . ltrim($resource, '/'));
        $cacheKey = md5($url);
        if ($useCache) {
            $cached = get_transient($this->cacheGroup . '_' . $cacheKey);
            if (is_array($cached)) {
                return $cached;
            }
        }

        $response = wp_remote_get($url, [
            'timeout' => 15,
            'headers' => [
                'Accept' => 'application/json',
            ],
        ]);

        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);

        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            return new WP_Error('rab_api_error', 'Archive API request failed.', ['status' => $status, 'body' => $body]);
        }

        if ($useCache) {
            $ttl = max(60, (int) ($this->options['cache_ttl'] ?? 600));
            set_transient($this->cacheGroup . '_' . $cacheKey, $decoded, $ttl);
        }

        return $this->normalize_response_urls($decoded);
    }

    public function request_json(string $resource, string $method, array $payload, string $keyIdentity, string $keyCredential) {
        $requestBaseUrl = $this->get_request_base_url();
        if ($requestBaseUrl === '') {
            return new WP_Error('rab_missing_api_base', 'Archive API base URL is not configured.');
        }

        $url = add_query_arg([
            'key_identity' => $keyIdentity,
            'key_credential' => $keyCredential,
        ], rtrim($requestBaseUrl, '/') . '/api/' . ltrim($resource, '/'));

        $response = wp_remote_request($url, [
            'method' => $method,
            'timeout' => 30,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'application/json',
            ],
            'body' => wp_json_encode($payload),
        ]);

        return $this->decode_archive_response($response, $resource);
    }

    public function request_multipart(string $resource, array $payload, array $uploadFiles, string $keyIdentity, string $keyCredential) {
        $requestBaseUrl = $this->get_request_base_url();
        if ($requestBaseUrl === '') {
            return new WP_Error('rab_missing_api_base', 'Archive API base URL is not configured.');
        }

        $url = add_query_arg([
            'key_identity' => $keyIdentity,
            'key_credential' => $keyCredential,
        ], rtrim($requestBaseUrl, '/') . '/api/' . ltrim($resource, '/'));

        $boundary = 'RavenKeyBoundary' . wp_generate_password(16, false, false);
        $body = '';
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Disposition: form-data; name=\"data\"\r\n";
        $body .= "Content-Type: application/json; charset=UTF-8\r\n\r\n";
        $body .= wp_json_encode($payload) . "\r\n";

        $count = count($uploadFiles['name']);
        for ($index = 0; $index < $count; $index++) {
            if ((int) ($uploadFiles['error'][$index] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                continue;
            }
            $tmpName = (string) ($uploadFiles['tmp_name'][$index] ?? '');
            $fileName = sanitize_file_name((string) ($uploadFiles['name'][$index] ?? ('upload_' . $index)));
            $mimeType = (string) ($uploadFiles['type'][$index] ?? 'application/octet-stream');
            $contents = file_get_contents($tmpName);
            if ($contents === false) {
                return new WP_Error(
                    'rab_mobile_publish_file_read_failed',
                    sprintf('Could not read uploaded file %s.', $fileName),
                    ['status' => 500]
                );
            }

            $body .= "--{$boundary}\r\n";
            $body .= sprintf(
                "Content-Disposition: form-data; name=\"file[%d]\"; filename=\"%s\"\r\n",
                $index,
                $fileName
            );
            $body .= "Content-Type: {$mimeType}\r\n\r\n";
            $body .= $contents . "\r\n";
        }
        $body .= "--{$boundary}--\r\n";

        $response = wp_remote_request($url, [
            'method' => 'POST',
            'timeout' => 60,
            'headers' => [
                'Accept' => 'application/json',
                'Content-Type' => 'multipart/form-data; boundary=' . $boundary,
            ],
            'body' => $body,
        ]);

        return $this->decode_archive_response($response, $resource);
    }

    private function decode_archive_response($response, string $resource) {
        if (is_wp_error($response)) {
            return $response;
        }

        $status = wp_remote_retrieve_response_code($response);
        $body = wp_remote_retrieve_body($response);
        $decoded = json_decode($body, true);

        if ($status < 200 || $status >= 300 || !is_array($decoded)) {
            $message = $this->extract_archive_error_message($body);
            return new WP_Error(
                'rab_mobile_archive_error',
                $message !== ''
                    ? sprintf('Archive %s request failed: %s', $resource, $message)
                    : sprintf('Archive %s request failed.', $resource),
                ['status' => $status, 'body' => $body]
            );
        }

        return $this->normalize_response_urls($decoded);
    }

    private function get_request_base_url(): string {
        $internal = trim((string) ($this->options['api_internal_base_url'] ?? ''));
        if ($internal !== '') {
            return rtrim($internal, '/');
        }

        $public = trim((string) ($this->options['api_base_url'] ?? ''));
        return $public !== '' ? rtrim($public, '/') : '';
    }

    private function normalize_response_urls($value) {
        $internal = trim((string) ($this->options['api_internal_base_url'] ?? ''));
        $public = trim((string) ($this->options['api_base_url'] ?? ''));

        if ($internal === '' || $public === '' || rtrim($internal, '/') === rtrim($public, '/')) {
            return $value;
        }

        return $this->replace_url_prefix_recursive($value, rtrim($internal, '/'), rtrim($public, '/'));
    }

    private function replace_url_prefix_recursive($value, string $fromPrefix, string $toPrefix) {
        if (is_array($value)) {
            foreach ($value as $key => $nested) {
                $value[$key] = $this->replace_url_prefix_recursive($nested, $fromPrefix, $toPrefix);
            }
            return $value;
        }

        if (is_string($value) && str_starts_with($value, $fromPrefix)) {
            return $toPrefix . substr($value, strlen($fromPrefix));
        }

        return $value;
    }

    private function extract_archive_error_message(string $body): string {
        if ($body === '') {
            return '';
        }

        $decoded = json_decode($body, true);
        if (!is_array($decoded)) {
            return trim(wp_strip_all_tags($body));
        }

        $parts = [];
        foreach (['message', 'detail', 'title'] as $key) {
            if (!empty($decoded[$key]) && is_string($decoded[$key])) {
                $parts[] = trim($decoded[$key]);
            }
        }

        if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
            foreach ($decoded['errors'] as $field => $messages) {
                foreach ($this->flatten_archive_error_values($messages) as $message) {
                    if (trim($message) !== '') {
                        $parts[] = trim($field . ': ' . $message);
                    }
                }
            }
        }

        $parts = array_values(array_unique(array_filter($parts, static fn ($part): bool => $part !== '')));
        return implode(' | ', $parts);
    }

    private function flatten_archive_error_values($value): array {
        if (is_string($value)) {
            return [trim($value)];
        }
        if (!is_array($value)) {
            return [];
        }

        $messages = [];
        foreach ($value as $item) {
            if (is_string($item)) {
                $messages[] = trim($item);
                continue;
            }
            if (!is_array($item)) {
                continue;
            }

            foreach (['message', 'error', '@value'] as $key) {
                if (!empty($item[$key])) {
                    $messages = array_merge($messages, $this->flatten_archive_error_values($item[$key]));
                }
            }

            foreach ($item as $nestedValue) {
                if ($nestedValue !== $item) {
                    $messages = array_merge($messages, $this->flatten_archive_error_values($nestedValue));
                }
            }
        }

        return array_values(array_unique(array_filter($messages, static fn ($message): bool => $message !== '')));
    }
}
