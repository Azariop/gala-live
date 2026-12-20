<?php

namespace App\Command;

use App\Entity\Cagnotte;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(
    name: 'app:init-gala',
    description: 'Crée les comptes Admin / Collecteur et une première cagnotte active.',
)]
class InitGalaCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $em,
        private UserPasswordHasherInterface $passwordHasher,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $userRepo = $this->em->getRepository(User::class);

        if (!$userRepo->findOneBy(['username' => 'admin'])) {
            $admin = (new User())
                ->setUsername('admin')
                ->setNom('Administrateur')
                ->setRoles(['ROLE_ADMIN']);
            $admin->setPassword($this->passwordHasher->hashPassword($admin, 'admin'));
            $this->em->persist($admin);
            $output->writeln('<info>Admin créé : admin / admin</info>');
        }

        if (!$userRepo->findOneBy(['username' => 'collecteur'])) {
            $collecteur = (new User())
                ->setUsername('collecteur')
                ->setNom('Collecteur Salle')
                ->setRoles(['ROLE_COLLECTEUR']);
            $collecteur->setPassword($this->passwordHasher->hashPassword($collecteur, 'collecteur'));
            $this->em->persist($collecteur);
            $output->writeln('<info>Collecteur créé : collecteur / collecteur</info>');
        }

        $cagnotteRepo = $this->em->getRepository(Cagnotte::class);
        if (count($cagnotteRepo->findAll()) === 0) {
            $cagnotte = (new Cagnotte())
                ->setNom('Gala Association Espoir')
                ->setDescription('Projet de centre culturel et cultuel de Saint-Marcel-lès-Valence')
                ->setObjectif(20000)
                ->setStyleGraphique('arc')
                ->setAfficherTopDonateurs(true)
                ->setEstActive(true);
            $this->em->persist($cagnotte);
            $output->writeln('<info>Cagnotte par défaut créée : Gala Association Espoir (20 000 €)</info>');
        }

        $this->em->flush();
        return Command::SUCCESS;
    }
}