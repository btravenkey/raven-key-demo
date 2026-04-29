<?php
/**
 * Ravenkey Omeka admin portal integration module.
 */

namespace RavenkeyAdminPortal;

use Laminas\EventManager\Event;
use Laminas\EventManager\SharedEventManagerInterface;
use Laminas\Mvc\MvcEvent;
use Omeka\Module\AbstractModule;

class Module extends AbstractModule
{
    public function onBootstrap(MvcEvent $event): void
    {
        $application = $event->getApplication();
        $application->getEventManager()->attach(MvcEvent::EVENT_RENDER, [$this, 'handleMvcRender'], -100);
    }

    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {
        $sharedEventManager->attach('*', 'view.layout', [$this, 'handleViewLayout']);
    }

    public function handleMvcRender(MvcEvent $event): void
    {
        $services = $event->getApplication()->getServiceManager();
        if (!is_object($services) || !$services->has('ViewRenderer')) {
            return;
        }

        $request = $event->getRequest();
        $requestUri = '';
        if (is_object($request) && method_exists($request, 'getUriString')) {
            $requestUri = (string) $request->getUriString();
        } else {
            $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        }
        if (!$this->isAdminSurface($requestUri)) {
            return;
        }

        $view = $services->get('ViewRenderer');
        $this->injectAssets($view);
    }

    public function handleViewLayout(Event $event): void
    {
        $view = $event->getTarget();
        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        if (!$this->isAdminSurface($requestUri)) {
            return;
        }

        $this->injectAssets($view);
    }

    private function isAdminSurface(string $requestUri): bool
    {
        if ($requestUri === '') {
            return false;
        }

        return strpos($requestUri, '/admin') !== false
            || strpos($requestUri, '/login') !== false
            || strpos($requestUri, '/forgot-password') !== false;
    }

    private function injectAssets($view): void
    {
        if (!is_object($view) || !method_exists($view, 'headLink') || !method_exists($view, 'assetUrl')) {
            return;
        }

        $portalHomeUrl = rtrim((string) (getenv('PORTAL_HOME_URL') ?: ''), '/');
        if ($portalHomeUrl !== '') {
            $view->headScript()->appendScript(
                sprintf(
                    'window.ravenkeyPortalHomeUrl=%s;',
                    json_encode($portalHomeUrl)
                )
            );
        }

        $view->headLink()->appendStylesheet($view->assetUrl('css/ravenkey-admin-portal.css', 'RavenkeyAdminPortal'));
        $view->headScript()->appendFile($view->assetUrl('js/ravenkey-admin-portal.js', 'RavenkeyAdminPortal'));
    }
}
