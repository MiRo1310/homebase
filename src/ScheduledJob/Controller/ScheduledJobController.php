<?php

namespace App\ScheduledJob\Controller;

use App\Components\Datatable\TableState;
use App\Repository\ScheduledJob\ScheduledJobRepository;
use App\ScheduledJob\Table\ScheduledJobsTable;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ScheduledJobController extends AbstractController
{
    public function __construct(
        private readonly ScheduledJobRepository $scheduledJobRepository
    )
    {
    }

    #[Route('/scheduled-jobs', name: "scheduled_jobs")]
    public function scheduledJobs(Request $request): Response
    {
        $jobs = $this->scheduledJobRepository->findAll();

        return $this->render("scheduled_jobs/scheduled_jobs.html.twig", ["table" => new ScheduledJobsTable($jobs, TableState::fromRequest($request))]);
    }
}
