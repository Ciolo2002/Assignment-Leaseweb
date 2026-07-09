<?php

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Bridge\Monolog\Attribute\WithMonologChannel;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\TerminateEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Records how long each API request took and how much memory it used. It runs
 * on kernel.terminate, after the response has been sent, so the measurement
 * never delays the client. It logs on the dedicated "timing" channel, which
 * monolog routes to stderr.
 */
#[WithMonologChannel('timing')]
final class RequestTimingListener
{
    public function __construct(private readonly LoggerInterface $logger)
    {
    }

    #[AsEventListener(event: KernelEvents::TERMINATE)]
    public function onKernelTerminate(TerminateEvent $event): void
    {
        $request = $event->getRequest();

        if (!str_starts_with($request->getPathInfo(), '/api/')) {
            return;
        }

        $startedAt = $request->server->get('REQUEST_TIME_FLOAT');

        if (!is_numeric($startedAt)) {
            return;
        }

        $this->logger->info('api request', [
            'method' => $request->getMethod(),
            'path' => $request->getPathInfo(),
            'status' => $event->getResponse()->getStatusCode(),
            'duration_ms' => round((microtime(true) - (float) $startedAt) * 1000, 1),
            'memory_mb' => round(memory_get_peak_usage(true) / 1048576, 1),
        ]);
    }
}
