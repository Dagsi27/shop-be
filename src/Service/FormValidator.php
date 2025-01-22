<?php

namespace App\Service;

use FOS\RestBundle\View\View;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Response;
use FOS\RestBundle\View\ViewHandlerInterface;

class FormValidator
{
    public static function validateForm(FormInterface $form, ViewHandlerInterface $viewHandler): ?Response {
        if ($form->isSubmitted() && !$form->isValid()) {
            $view = View::create($form, Response::HTTP_BAD_REQUEST);
            return $viewHandler->handle($view);
        }
        return null;
    }
}