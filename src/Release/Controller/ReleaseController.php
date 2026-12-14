<?php

namespace App\Release\Controller;


use App\Account\Enum\UserRole;
use App\Release\Service\ReleaseService;
use App\Ssh\ExitCode;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Attribute\AsController;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[AsController]
class ReleaseController extends AbstractController
{
    public function __construct(
        private readonly ReleaseService $releaseService,
    )
    {
    }

    #[IsGranted(UserRole::Admin->value)]
    #[Route("/application/update/{application}", name: "application_update", methods: "POST")]
    public function updateApplication(string $application): JsonResponse
    {
        $exitCode = $this->releaseService->updateApplication($application);
        [$type, $message] = ExitCode::toFlash($exitCode);
        $this->addFlash($type, $message);

        return new JsonResponse("Update startet");
    }

}
