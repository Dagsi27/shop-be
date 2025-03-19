<?php

namespace App\Exception;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[AsEventListener(event: 'kernel.exception', priority: 100)]
class ExceptionHandler
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $response = new Response();

        $errorMessage = 'Internal Server Error';
        $errorCode = Response::HTTP_INTERNAL_SERVER_ERROR;

        if ($exception instanceof NotFoundHttpException) {
            $errorMessage = 'Not Found';
            $errorCode = Response::HTTP_NOT_FOUND;
        } elseif ($exception instanceof HttpExceptionInterface) {
            $errorMessage = $exception->getMessage();
            $errorCode = $exception->getStatusCode();
        }

        $debugMessage = ($_ENV['APP_DEBUG'] === "1") ? $exception->getMessage() : null;

        $response->setContent(json_encode([
            'error' => $errorMessage,
            'message' => $debugMessage,
            'code' => $errorCode,
        ]));

        $response->setStatusCode($errorCode);

        $event->setResponse($response);
    }
}