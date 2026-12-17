<?php

namespace App\Account\Command;


use App\Account\Enum\UserRole;
use App\Account\Service\UserService;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand("app:user")]
class UserCommand
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UserService            $userService
    )
    {
    }

    #[AsCommand('add', description: 'Adds a user')]
    public function adduser(
        OutputInterface                $output,
        #[Argument('Email')] string    $email,
        #[Argument('Password')] string $password,
        #[Argument(
            description: 'Rolle des Nutzers. Erlaubt: ROLE_USER, ROLE_ADMIN (Admin bekommt ROLE_USER automatisch dazu)',
            suggestedValues: ['ROLE_USER', 'ROLE_ADMIN'],
        )] string                      $role = UserRole::User->value,
    ): int
    {
        try {
            $output->writeln("User will be created");
            $user = new User($email);
            $user->setRoles($this->handleRoles($role));
            $this->userService->setPassword($user, $password);
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $output->writeln("User successfully created");
            return Command::SUCCESS;
        } catch (\Exception $e) {
            $output->writeln('<error>' . $e->getMessage() . '</error>');
            return Command::FAILURE;
        }
    }

    /**
     * @param string $role
     * @return array<string>
     */
    private function handleRoles(string $role): array
    {
        if ($role === UserRole::Admin->value) {
            return [UserRole::Admin->value, UserRole::User->value];
        }
        return [UserRole::User->value];
    }
}
