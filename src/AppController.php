<?php

namespace App;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;

abstract class AppController extends AbstractController
{

    protected function hasValidToken(Request $request, string $csfrId): bool
    {
        $token = $request->headers->get('X-CSRF-Token') ?? $request->request->get('_token');

        if (!is_string($token) || !$this->isCsrfTokenValid($csfrId, $token)) {
            $this->addFlash("error", 'Sitzung abgelaufen, bitte Seite neu laden.');
            return false;
        }
        return true;
    }

}
