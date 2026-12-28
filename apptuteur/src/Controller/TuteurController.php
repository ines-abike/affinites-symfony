<?php
namespace App\Controller;

use App\Service\TuteurProvider;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class TuteurController extends AbstractController
{
    #[Route('/tuteurs', name: 'tuteur_index', methods: ['GET'])]
    public function index(TuteurProvider $provider): Response
    {
        return $this->render('tuteur/index.html.twig', [
            'tuteurs' => $provider->findAll(),
        ]);
    }

#[Route('/tuteurs/{id<\d+>}', name: 'tuteur_show', methods: ['GET'])]
public function show(int $id, TuteurProvider $provider): Response
{
    $tuteur = $provider->find($id);
    if ($tuteur === null) {
        throw $this->createNotFoundException('Tuteur introuvable');
    }

    return $this->render('tuteur/show.html.twig', ['tuteur' => $tuteur]);
}
}

