<?php
namespace App\Controller;
use App\Repository\CoeurRepository;
use App\Entity\Profil;
use App\Repository\ProfilRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class ProfilController extends AbstractController
{
    // Liste des profils actifs, filtrable par ville et pseudo (GET : la recherche reste dans l’URL)
    #[Route('/profils', name: 'profil_index', methods: ['GET'])]
    public function index(Request $request, ProfilRepository $repo): Response
    {
        $ville = trim($request->query->getString('ville'));
        $pseudo = trim($request->query->getString('pseudo'));

        return $this->render('profil/index.html.twig', [
            'profils' => $repo->rechercher($ville, $pseudo),
            'ville' => $ville,
            'pseudo' => $pseudo,
        ]);
    }


    // Fiche d’un profil, avec l’état de la relation avec le profil courant
    // Le match n’est pas stocké : il existe quand les deux cœurs existent
    #[Route('/profils/{id<\d+>}', name: 'profil_show', methods: ['GET'])]
    public function show(int $id, Request $request, ProfilRepository $repo, CoeurRepository $coeurs): Response
    {
        $profil = $repo->find($id) ?? throw $this->createNotFoundException('Profil introuvable');
        $moi = $this->profilCourant($request, $repo);
        $envoye = $moi && $coeurs->findOneBy(['emetteur' => $moi, 'destinataire' => $profil]);
        $recu = $moi && $coeurs->findOneBy(['emetteur' => $profil, 'destinataire' => $moi]);

        return $this->render('profil/show.html.twig', [
            'profil' => $profil,
            'moi' => $moi,
            'envoye' => $envoye,
            'recu' => $recu,
            'match' => $envoye && $recu,
        ]);
    }


    // Création d’un profil
    #[Route('/profils/nouveau', name: 'profil_nouveau', methods: ['GET', 'POST'])]
    public function nouveau(Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        return $this->formulaire(new Profil(), 'Nouveau profil', 'profil_nouveau', [], 'profil_nouveau', $request, $repo, $em);
    }

    // Modification : le jeton CSRF est propre à chaque profil
    #[Route('/profils/{id<\d+>}/modifier', name: 'profil_modifier', methods: ['GET', 'POST'])]
    public function modifier(int $id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $profil = $repo->find($id) ?? throw $this->createNotFoundException('Profil introuvable');

        return $this->formulaire($profil, 'Modifier le profil', 'profil_modifier', ['id' => $id], 'profil_modifier_' . $id, $request, $repo, $em);
    }


    // Profils actifs à qui je n’ai pas encore envoyé de cœur
    #[Route('/decouvrir', name: 'profil_decouvrir', methods: ['GET'])]
    public function decouvrir(Request $request, ProfilRepository $repo, CoeurRepository $coeurs): Response
    {
        $moi = $this->profilCourant($request, $repo);
        if (!$moi) {
            return $this->redirectToRoute('demo_connexion');
        }

        $ville = trim($request->query->get('ville', ''));
        $saisieMin = trim($request->query->get('ageMin', ''));
        $saisieMax = trim($request->query->get('ageMax', ''));
        $ageMin = ctype_digit($saisieMin) ? (int) $saisieMin : null;
        $ageMax = ctype_digit($saisieMax) ? (int) $saisieMax : null;

        $erreur = null;
        $resultats = [];

        if ($ageMin !== null && $ageMax !== null && $ageMin > $ageMax) {
            $erreur = "L'âge minimum dépasse l'âge maximum.";
        } else {
            $exclus = [$moi->getId()];
            foreach ($coeurs->findBy(['emetteur' => $moi]) as $coeur) {
                $exclus[] = $coeur->getDestinataire()->getId();
            }
            $resultats = $repo->decouvrir($exclus, $ville, $ageMin, $ageMax);
        }

        return $this->render('profil/decouvrir.html.twig', [
            'profils' => $resultats,
            'erreur' => $erreur,
            'ville' => $ville,
            'ageMin' => $saisieMin,
            'ageMax' => $saisieMax,
        ]);
    }

    // Logique commune à la création et à la modification
    // Validation côté serveur : les attributs HTML peuvent être contournés
    // Après succès, on redirige pour qu’un rechargement ne renvoie pas le formulaire
    private function formulaire(Profil $profil, string $titre, string $action, array $parametres, string $token_id, Request $request, ProfilRepository $repo, EntityManagerInterface $em): Response
    {
        $erreurs = [];
        $valeurs = $profil->getId() ? [
            'pseudo' => $profil->getPseudo(),
            'dateNaissance' => $profil->getDateNaissance()->format('Y-m-d'),
            'ville' => $profil->getVille(),
            'description' => $profil->getDescription(),
        ] : [];

        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid($token_id, $request->request->getString('_token'))) {
                throw $this->createAccessDeniedException('Jeton CSRF invalide');
            }

            foreach (['pseudo', 'dateNaissance', 'ville', 'description'] as $champ) {
                $valeurs[$champ] = trim($request->request->getString($champ));
            }

            if ($valeurs['pseudo'] === '' || mb_strlen($valeurs['pseudo']) > 50) {
                $erreurs[] = 'Pseudo obligatoire (50 caractères maximum).';
            }
            if ($valeurs['ville'] === '' || mb_strlen($valeurs['ville']) > 100) {
                $erreurs[] = 'Ville obligatoire (100 caractères maximum).';
            }
            if ($valeurs['description'] === '') {
                $erreurs[] = 'Présentation obligatoire.';
            }

            $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $valeurs['dateNaissance']);
            if (!$date || $date->format('Y-m-d') !== $valeurs['dateNaissance']) {
                $erreurs[] = 'Date de naissance invalide.';
            } elseif ($date > new \DateTimeImmutable('today -18 years')) {
                $erreurs[] = 'Il faut avoir au moins 18 ans.';
            }

            $existant = $repo->findOneBy(['pseudo' => $valeurs['pseudo']]);
            if ($existant && $existant->getId() !== $profil->getId()) {
                $erreurs[] = 'Ce pseudo est déjà pris.';
            }

            if (!$erreurs) {
                $profil->setPseudo($valeurs['pseudo'])
                    ->setDateNaissance($date)
                    ->setVille($valeurs['ville'])
                    ->setDescription($valeurs['description']);
                $em->persist($profil);
                $em->flush();
                $this->addFlash('success', 'Profil enregistré.');

                return $this->redirectToRoute('profil_show', ['id' => $profil->getId()]);
            }
        }

        return $this->render('profil/formulaire.html.twig', compact('titre', 'action', 'parametres', 'token_id', 'valeurs', 'erreurs'));
    }


    // On relit le profil en base pour écarter un profil supprimé ou désactivé
    private function profilCourant(Request $request, ProfilRepository $repo): ?Profil
    {
        $id = $request->getSession()->get('profil_id');
        $profil = $id ? $repo->find($id) : null;

        return ($profil && $profil->isActif()) ? $profil : null;
    }

}

