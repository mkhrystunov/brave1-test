<?php

declare(strict_types=1);

namespace App\EventSubscriber;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::EXCEPTION => 'onKernelException'];
    }

    public function onKernelException(ExceptionEvent $exceptionEvent): void
    {
        $exception = $exceptionEvent->getThrowable();

        if ($exception instanceof HttpExceptionInterface) {
            $exceptionEvent->setResponse(new JsonResponse([
                'message' => $exception->getMessage() !== '' ? $exception->getMessage() : 'Request error',
            ], $exception->getStatusCode()));
            return;
        }

        $exceptionEvent->setResponse(new JsonResponse([
            'message' => 'Internal server error',
        ], Response::HTTP_INTERNAL_SERVER_ERROR));
    }
}
