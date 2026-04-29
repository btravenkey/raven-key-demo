<?php
/**
 * RavenKey LLC Omeka admin portal integration module.
 */

use Laminas\EventManager\Event;
use Laminas\EventManager\SharedEventManagerInterface;
use Omeka\Module\AbstractModule;

class Module extends AbstractModule
{
    public function attachListeners(SharedEventManagerInterface $sharedEventManager): void
    {
        $sharedEventManager->attach('*', 'view.layout', [$this, 'handleViewLayout']);
    }

    public function handleViewLayout(Event $event): void
    {
        $view = $event->getTarget();
        if (!is_object($view) || !method_exists($view, 'headLink') || !method_exists($view, 'assetUrl')) {
            return;
        }

        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $isAdminSurface = strpos($requestUri, '/admin') !== false
            || strpos($requestUri, '/login') !== false
            || strpos($requestUri, '/forgot-password') !== false;
        if ($requestUri === '' || !$isAdminSurface) {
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
