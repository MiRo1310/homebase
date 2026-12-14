<?php

namespace App\Release\Controller;


use App\Account\Enum\UserRole;
use App\Release\Service\ReleaseService;
use App\Ssh\ExitCode;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Webmozart\Assert\Assert;

#[AsController]
class ReleaseController extends AbstractController
{
    const string CSFR_RELEASE = "application_update_";

    public function __construct(
        private readonly ReleaseService $releaseService,
    )
    {
    }

    #[IsGranted(UserRole::Admin->value)]
    #[Route("/application/update/{application}", name: "application_update", methods: "POST")]
    public function updateApplication(Request $request, string $application): JsonResponse
    {
        $token = $request->headers->get('X-CSRF-Token');
        Assert::string($token);
        if (!$this->isCsrfTokenValid(self::CSFR_RELEASE . $application, $token)) {
            return new JsonResponse('Invalid CSRF token', Response::HTTP_FORBIDDEN);
        }

        $exitCode = $this->releaseService->updateApplication($application);
        [$type, $message] = ExitCode::toFlash($exitCode);
        $this->addFlash($type, $message);

        return new JsonResponse("Update startet");
    }

}
