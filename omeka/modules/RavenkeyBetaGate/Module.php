<?php

declare(strict_types=1);

namespace RavenkeyBetaGate;

use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\Http\PhpEnvironment\Request as HttpRequest;
use Laminas\Http\PhpEnvironment\Response as HttpResponse;
use Laminas\Mvc\MvcEvent;
use Omeka\Module\AbstractModule;

class Module extends AbstractModule
{
    public function getConfig()
    {
        return include __DIR__ . '/config/module.config.php';
    }

    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {
        if ($this->isBetaLockEnabled()) {
            $this->getServiceLocator()
            ->get('Application')
            ->getEventManager()
            ->attach(MvcEvent::EVENT_ROUTE, [$this, 'enforceBetaAccessGate'], 1000);
        }
    }

    public function enforceBetaAccessGate(MvcEvent $event): ?HttpResponse
    {
        $request = $event->getRequest();
        if (!$request instanceof HttpRequest) {
            return null;
        }

        try {
            $auth = $this->getServiceLocator()->get('Omeka\\AuthenticationService');
            if ($auth->hasIdentity()) {
                return null;
            }

            $path = $request->getUri()->getPath() ?: '/';
            if ($this->isExemptPath($path)) {
                return null;
            }

            $requestedUri = $this->buildRequestedUri($request, $path);

            // Root path has no durable public content in Ravenkey BETA.
            // We still gate it, but skip session redirect persistence to avoid route/session edge cases.
            if ($path === '/') {
                $response = $this->redirectToLogin($event, $requestedUri, false);
                return $response;
            }

            $response = $this->redirectToLogin($event, $requestedUri, true);
            return $response;
        } catch (\Throwable $e) {
            $this->logGateException($e, $request);
            return $this->redirectToLogin($event, '/login', false);
        }
    }

    private function redirectToLogin(MvcEvent $event, string $uriString, bool $persistRedirect): HttpResponse
    {
        if ($persistRedirect) {
            try {
                if (session_status() !== PHP_SESSION_ACTIVE) {
                    @session_start();
                }
                if (session_status() === PHP_SESSION_ACTIVE) {
                    $_SESSION['redirect_url'] = $uriString;
                }
            } catch (\Throwable $e) {
                // Login gate should never fatally fail because redirect session storage is unavailable.
            }
        }

        $response = $event->getResponse();
        if (!$response instanceof HttpResponse) {
            $response = new HttpResponse();
            $event->setResponse($response);
        }

        $response->setStatusCode(302);
        $response->getHeaders()->addHeaderLine('Location', '/login');
        $event->setResponse($response);
        $event->setResult($response);
        $event->stopPropagation(true);
        return $response;
    }

    private function isExemptPath(string $path): bool
    {
        $normalized = '/' . ltrim($path, '/');
        foreach ([
            '/login',
            '/logout',
            '/forgot-password',
            '/create-password',
            '/install',
            '/migrate',
            '/maintenance',
            '/api',
            '/api-local',
            '/api-context',
            '/admin',
            '/application/asset',
            '/modules',
            '/themes',
            '/files',
        ] as $prefix) {
            if ($normalized === $prefix || str_starts_with($normalized, $prefix . '/')) {
                return true;
            }
        }

        return false;
    }

    private function isBetaLockEnabled(): bool
    {
        return $this->envFlagEnabled('RAVENKEY_BETA_LOCK_ENABLED', false);
    }

    private function envFlagEnabled(string $name, bool $default = false): bool
    {
        $raw = getenv($name);
        if ($raw === false) {
            return $default;
        }

        $value = strtolower(trim((string) $raw));
        if ($value === '') {
            return $default;
        }

        return in_array($value, ['1', 'true', 'yes', 'on'], true);
    }

    private function buildRequestedUri(HttpRequest $request, string $path): string
    {
        $query = (string) ($request->getUri()->getQuery() ?? '');
        if ($query === '') {
            return $path;
        }

        return $path . '?' . $query;
    }

    private function logGateException(\Throwable $e, HttpRequest $request): void
    {
        $line = sprintf(
            "[%s] %s at %s:%d uri=%s\n",
            gmdate('c'),
            $e->getMessage(),
            $e->getFile(),
            $e->getLine(),
            (string) $request->getUriString()
        );
        @error_log('[RavenkeyBetaGate] ' . trim($line));
        @file_put_contents('/tmp/ravenkey-beta-gate-errors.log', $line, FILE_APPEND);
    }
}
