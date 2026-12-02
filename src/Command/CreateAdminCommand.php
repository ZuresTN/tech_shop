<?php

namespace App\Command;

use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[AsCommand(name: 'app:create-admin', description: 'Crée un compte administrateur ou promeut un compte existant.')]
class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly UserRepository $userRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Adresse e-mail de l\'administrateur');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = mb_strtolower(trim($input->getArgument('email')));

        $user = $this->userRepository->findOneBy(['email' => $email]);
        if ($user) {
            $user->setRoles(['ROLE_ADMIN']);
            $this->entityManager->flush();
            $io->success(sprintf('Le compte %s est maintenant administrateur.', $email));

            return Command::SUCCESS;
        }

        // Le mot de passe est demandé de façon masquée pour ne pas apparaître dans l'historique du terminal.
        $password = $io->askHidden('Mot de passe (8 caractères minimum)');
        if (null === $password || mb_strlen($password) < 8) {
            $io->error('Le mot de passe doit contenir au moins 8 caractères.');

            return Command::FAILURE;
        }

        $user = (new User())
            ->setEmail($email)
            ->setFirstName('Admin')
            ->setLastName('TechStore')
            ->setRoles(['ROLE_ADMIN']);
        $user->setPassword($this->passwordHasher->hashPassword($user, $password));

        $errors = $this->validator->validate($user);
        if (\count($errors) > 0) {
            $io->error((string) $errors);

            return Command::FAILURE;
        }

        $this->entityManager->persist($user);
        $this->entityManager->flush();
        $io->success(sprintf('Administrateur %s créé.', $email));

        return Command::SUCCESS;
    }
}
