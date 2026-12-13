<?php

namespace App\ScheduledJob\EventListener;

use App\ScheduledJob\Service\ScheduledJobService;
use Symfony\Component\Console\Messenger\RunCommandMessage;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Scheduler\Event\FailureEvent;
use Symfony\Component\Scheduler\Event\PostRunEvent;

class ScheduledJobEventListener
{
    public function __construct(private ScheduledJobService $scheduledJobService)
    {
    }

    #[AsEventListener]
    public function onPostRun(PostRunEvent $event): void
    {
        $this->scheduledJobService->updateJob($this->getNameFromEvent($event), true, "");
    }

    #[AsEventListener]
    public function onFailure(FailureEvent $event): void
    {
        $this->scheduledJobService->updateJob($this->getNameFromEvent($event), false, $event->getError()->getMessage());
    }

    private function getNameFromEvent(FailureEvent|PostRunEvent $event): string
    {
        $message = $event->getMessage();
        $name = $message::class;
        if ($message instanceof RunCommandMessage) {
            $name = $message->input;
        }
        return $name;
    }
}
