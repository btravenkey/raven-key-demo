<?php

declare(strict_types=1);

namespace RavenkeyBetaGate;

use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\Http\PhpEnvironment\Request as HttpRequest;
use Laminas\Http\PhpEnvironment\Response as HttpResponse;
use Laminas\Mvc\MvcEvent;
use Laminas\Session\Container;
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

    public function enforceBetaAccessGate(MvcEvent $event): void
    {
        $request = $event->getRequest();
        if (!$request instanceof HttpRequest) {
            return;
        }

        $routeMatch = $event->getRouteMatch();
        if (!$routeMatch) {
            return;
        }

        $routeName = (string) $routeMatch->getMatchedRouteName();
        if ($this->isExemptRoute($routeName)) {
            return;
        }

        $auth = $this->getServiceLocator()->get('Omeka\\AuthenticationService');
        if ($auth->hasIdentity()) {
            return;
        }

        $sessionStorage = Container::getDefaultManager()->getStorage();
        $sessionStorage->offsetSet('redirect_url', $request->getUriString());

        $response = $event->getResponse();
        if (!$response instanceof HttpResponse) {
            $response = new HttpResponse();
            $event->setResponse($response);
        }

        $response->setStatusCode(302);
        $response->getHeaders()->addHeaderLine('Location', '/login');
        $event->stopPropagation(true);
    }

    private function isExemptRoute(string $routeName): bool
    {
        if ($routeName === '') {
            return true;
        }

        foreach (['login', 'logout', 'forgot-password', 'create-password', 'install', 'migrate', 'maintenance'] as $prefix) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix . '/')) {
                return true;
            }
        }

        foreach (['api', 'api-local', 'api-context'] as $prefix) {
            if ($routeName === $prefix || str_starts_with($routeName, $prefix . '/')) {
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
}
