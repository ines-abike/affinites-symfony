<?php

namespace App\Command;

use App\Entity\Profil;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'app:charger-profils')]
class ChargerProfilsCommand extends Command
{
    public function __construct(private EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $donnees = [
            ['Lune29', '1998-05-12', 'Brest', 'Cinéma et randonnée.'],
            ['Pixel35', '1995-11-03', 'Rennes', 'Jeux et cuisine.'],
            ['Maree29', '2000-02-18', 'Brest', 'Musique et voile.'],
            ['Escapade', '1993-08-21', 'Quimper', 'Voyages et lecture.'],
            ['Korrigan', '1989-03-30', 'Quimper', 'Contes et balades.'],
            ['Galette', '2002-07-09', 'Rennes', 'Pâtisserie et concerts.'],
            ['Embrun', '1985-12-01', 'Brest', 'Plongée et photo.'],
            ['Ajonc', '1997-04-22', 'Rennes', 'Jardinage et théâtre.'],
            ['Cerf', '1991-09-14', 'Quimper', 'Vélo et bandes dessinées.'],
            ['Iroise', '2004-01-27', 'Brest', 'Surf et dessin.'],
        ];

        $repo = $this->em->getRepository(Profil::class);

        foreach ($donnees as [$pseudo, $date, $ville, $description]) {
            if ($repo->findOneBy(['pseudo' => $pseudo])) {
                continue;
            }
            $profil = (new Profil())
                ->setPseudo($pseudo)
                ->setDateNaissance(new \DateTimeImmutable($date))
                ->setVille($ville)
                ->setDescription($description);
            $this->em->persist($profil);
        }

        $this->em->flush();
        $output->writeln('Profils enregistrés.');

        return Command::SUCCESS;
    }
}