<?php

namespace App\EventListener;

use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Minimal CORS handling for the admin UI, which lives on a different subdomain
 * than the API. Preflight requests are answered directly; every other response
 * gets the matching headers when the Origin is on the allow list.
 */
final readonly class CorsListener
{
    public function __construct(
        #[Autowire('%env(CORS_ALLOW_ORIGIN)%')]
        private string $allowOriginPattern,
    ) {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 250)]
    public function onKernelRequest(RequestEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if ('OPTIONS' !== $request->getMethod()) {
            return;
        }

        $response = new Response('', Response::HTTP_NO_CONTENT);
        $this->applyHeaders($response, $request->headers->get('Origin'));
        $event->setResponse($response);
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $this->applyHeaders($event->getResponse(), $event->getRequest()->headers->get('Origin'));
    }

    private function applyHeaders(Response $response, ?string $origin): void
    {
        if (null === $origin || !$this->isAllowed($origin)) {
            return;
        }

        $headers = $response->headers;
        $headers->set('Access-Control-Allow-Origin', $origin);
        $headers->set('Access-Control-Allow-Methods', 'GET, POST, PUT, PATCH, DELETE, OPTIONS');
        $headers->set('Access-Control-Allow-Headers', 'Content-Type, Authorization');
        $headers->set('Access-Control-Expose-Headers', 'X-New-Token');
        $headers->set('Access-Control-Max-Age', '3600');

        $vary = $headers->get('Vary');
        $headers->set('Vary', $vary ? $vary . ', Origin' : 'Origin');
    }

    private function isAllowed(string $origin): bool
    {
        return '' !== $this->allowOriginPattern
            && 1 === preg_match('{' . $this->allowOriginPattern . '}i', $origin);
    }
}