<?php

namespace App\Controller;

use App\Entity\Coeur;
use App\Entity\Profil;
use App\Repository\CoeurRepository;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class CoeurController extends AbstractController
{
    #[Route('/profils/{id<\d+>}/coeur', name: 'coeur_envoyer', methods: ['POST'])]
    public function envoyer(int $id, Request $request, ProfilRepository $profils, CoeurRepository $coeurs, EntityManagerInterface $em): Response
    {
        // jeton
        if (!$this->isCsrfTokenValid('coeur_envoyer_' . $id, $request->request->get('_token'))) {
            throw $this->createAccessDeniedException('Jeton CSRF invalide');
        }

        // qui envoie ?
        $moi = $this->profilCourant($request, $profils);
        if (!$moi) {
            $this->addFlash('warning', "Choisissez d'abord un profil.");
            return $this->redirectToRoute('demo_connexion');
        }

        // à qui ?
        $cible = $profils->find($id);
        if (!$cible || !$cible->isActif()) {
            throw $this->createNotFoundException('Profil introuvable');
        }

        // Gestion de l'envoi d'un cœur : refuser l'envoi à soi-même,
        if ($cible->getId() === $moi->getId()) {
            $this->addFlash('warning', 'Impossible de vous envoyer un cœur.');
        }

        // vérifier qu'un cœur n'a pas déjà été envoyé à ce destinataire,
        elseif ($coeurs->findOneBy(['emetteur' => $moi, 'destinataire' => $cible])) {
            $this->addFlash('warning', 'Cœur déjà envoyé.');
        } else {
            // créer le cœur en renseignant l'émetteur et le destinataire,
            $coeur = (new Coeur())->setEmetteur($moi)->setDestinataire($cible);

            // puis enregistrer les modifications avec persist() et flush().
            $em->persist($coeur);
            $em->flush();

            // Si le destinataire a déjà envoyé un cœur en retour, afficher
            // « C'est un match avec … ! », sinon afficher « Cœur envoyé ».
            $inverse = $coeurs->findOneBy(['emetteur' => $cible, 'destinataire' => $moi]);
            $this->addFlash('success', $inverse ? "C'est un match avec " . $cible->getPseudo() . ' !' : 'Cœur envoyé.');
        }

        // retour à la fiche
        return $this->redirectToRoute('profil_show', ['id' => $id]);
    }

    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }
}