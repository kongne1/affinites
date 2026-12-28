<?php

namespace App\Command;

use App\Entity\Profil;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:charger-profils',
    description: 'Charge des profils de démonstration dans la base de données',
)]
class ChargerProfilsCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $donnees = [
        ['Lune29',   '1998-05-12', 'Brest',   'Cinéma et randonnée.'],
        ['Pixel35',  '1995-11-03', 'Rennes',  'Jeux et cuisine.'],
        ['Maree29',  '2000-02-18', 'Brest',   'Musique et voile.'],
        ['Escapade', '1993-08-21', 'Quimper', 'Voyages et lecture.'],
        ['Brume29',  '2003-04-09', 'Brest',   'Photographie côtière et café.'],
        ['Galette35','1991-12-14', 'Rennes',  'Concert rock et vélo.'],
        ['Korrigan', '1988-07-30', 'Quimper', 'Théâtre, poterie et balades.'],
        ['Phare29',  '1997-09-25', 'Brest',   'Natation et roman policier.'],
        ['Vilaine35','2001-01-17', 'Rennes',  'Escalade et cuisine asiatique.'],
        ['Odet29',   '1996-06-05', 'Quimper', 'Aviron, jazz et séries.'],
    ];

        $repo = $this->em->getRepository(Profil::class);

        foreach ($donnees as [$pseudo, $date, $ville, $description]) {
            if ($repo->findOneBy(["pseudo" => $pseudo])) {
                continue;
            }
            $profil = new Profil();
            $profil->setPseudo($pseudo);
            $profil->setDateNaissance(new \DateTimeImmutable($date));
            $profil->setVille($ville);
            $profil->setDescription($description);
            $this->em->persist($profil);
        }

        $this->em->flush();
        $output->writeln("Profils enregistrés.");

        return Command::SUCCESS;
    }
}