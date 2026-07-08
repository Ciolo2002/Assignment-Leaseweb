<?php

namespace App\EventListener;

use App\Entity\User;
use App\Security\JwtTokenManager;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Keeps a logged-in session alive as long as the admin keeps using it.
 *
 * Whenever a request authenticated with a bearer token succeeds, we hand back
 * a freshly minted token through the X-New-Token header. The client swaps it
 * in, so the one-hour window only starts counting from the last activity.
 */
final class TokenRefreshListener
{
    public function __construct(
        private readonly Security $security,
        private readonly JwtTokenManager $tokenManager,
    ) {
    }

    #[AsEventListener(event: KernelEvents::RESPONSE)]
    public function onKernelResponse(ResponseEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $request = $event->getRequest();

        if (!str_starts_with((string) $request->headers->get('Authorization', ''), 'Bearer ')) {
            return;
        }

        $user = $this->security->getUser();

        if (!$user instanceof User) {
            return;
        }

        $event->getResponse()->headers->set('X-New-Token', $this->tokenManager->create($user));
    }
}
