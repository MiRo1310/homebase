<?php

namespace App;

use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

class AppCommand
{
    public function finish(bool $success, OutputInterface $output, string $successMessage): int
    {
        if ($success) {
            $output->writeln($successMessage);
            return Command::SUCCESS;
        }
        return Command::FAILURE;
    }
}
