<?php

namespace App\Release\Controller;


use App\Account\Enum\UserRole;
use App\AppController;
use App\Release\Enum\Application;
use App\Release\Service\ReleaseService;
use App\Ssh\ExitCode;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
class ReleaseController extends AppController
{
    const string CSFR_RELEASE = "application_update_";
    const string CSFR_RELEASE_REFRESH = "application_refresh_";

    public function __construct(
        private readonly ReleaseService $releaseService,
    )
    {
    }

    #[IsGranted(UserRole::Admin->value)]
    #[Route("/application/update/{application}", name: "application_update", methods: "POST")]
    public function updateApplication(Request $request, string $application): Response
    {
        if (!$this->hasValidToken($request, self::CSFR_RELEASE . $application)) {
            return new JsonResponse('Invalid CSRF token', Response::HTTP_FORBIDDEN);
        }

        $exitCode = $this->releaseService->updateApplication($application);
        [$type, $message] = ExitCode::toFlash($exitCode);
        $this->addFlash($type, $message);

        return new JsonResponse("Update startet");
    }

    #[IsGranted(UserRole::Admin->value)]
    #[Route("/application-release/refresh/{application}", name: "application_release_refresh", methods: "POST")]
    public function refreshApplicationRelease(Request $request, string $application): Response
    {
        if (!$this->hasValidToken($request, self::CSFR_RELEASE_REFRESH . $application)) {
            return $this->redirectToRoute("dashboard");
        }
        $app = Application::tryFrom($application);
        if (!$app) {
            $this->addFlash("error", "Die Application konnte nicht zugeordnet werden");
            return $this->redirectToRoute("dashboard");
        }

        $success = $this->releaseService->refreshApplicationRelease($app);

        $this->addFlash($success ? "success" : "error", $success ? "Release wurde erfolgreich abgerufen" : "Release wurde nicht erfolgreich abgerufen");

        return $this->redirectToRoute("dashboard");
    }


}
