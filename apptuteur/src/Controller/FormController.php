<?php
// src/Controller/FormController.php
namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class FormController
{
    private const CIVILITES = ['M' => 'M.', 'Mme' => 'Mme'];

    private const SECTEURS = [
        'banque' => 'Banque / Assurance',
        'industrie' => 'Industrie',
        'sante' => 'Santé',
        'numerique' => 'Services numériques',
        'administration' => 'Administration',
    ];

    private const COMPETENCES = [
        'web' => 'Développement web',
        'java' => 'Java',
        'devops' => 'DevOps',
        'cyber' => 'Cybersécurité',
        'data' => 'Data / IA',
    ];

    private const LANGUES = [
        'fr' => 'Français',
        'en' => 'Anglais',
        'es' => 'Espagnol',
        'de' => 'Allemand',
        'br' => 'Breton',
    ];

    #[Route('/tuteur/nouveau', methods: ['GET'])]
    public function nouveau(): Response
    {
        return new Response($this->formulaire());
    }

    #[Route('/tuteur/enregistrer', methods: ['POST'])]
    public function enregistrer(Request $request): Response
    {
        $valeurs = [
            'nom' => $request->request->get('nom', ''),
            'prenom' => $request->request->get('prenom', ''),
            'email' => $request->request->get('email', ''),
            'civilite' => $request->request->get('civilite', ''),
            'secteur' => $request->request->get('secteur', ''),
            'competences' => $request->request->all('competences'),
            'langues' => $request->request->all('langues'),
            'max_stagiaires' => $request->request->get('max_stagiaires', ''),
            'disponibilite' => $request->request->get('disponibilite', ''),
            'commentaire' => $request->request->get('commentaire', ''),
        ];

        $erreurs = [];

        if (trim($valeurs['nom']) === '') {
            $erreurs[] = 'Le nom est obligatoire.';
        }
        if (trim($valeurs['prenom']) === '') {
            $erreurs[] = 'Le prénom est obligatoire.';
        }
        if (!filter_var($valeurs['email'], FILTER_VALIDATE_EMAIL)) {
            $erreurs[] = "L'adresse email est invalide.";
        }
        if (!array_key_exists($valeurs['civilite'], self::CIVILITES)) {
            $erreurs[] = 'La civilité est invalide.';
        }
        if (!array_key_exists($valeurs['secteur'], self::SECTEURS)) {
            $erreurs[] = 'Le secteur est invalide.';
        }
        if (count($valeurs['competences']) === 0) {
            $erreurs[] = 'Vous devez sélectionner au moins une compétence.';
        }
        foreach ($valeurs['competences'] as $c) {
            if (!array_key_exists($c, self::COMPETENCES)) {
                $erreurs[] = 'Une compétence sélectionnée est invalide.';
                break;
            }
        }
        foreach ($valeurs['langues'] as $l) {
            if (!array_key_exists($l, self::LANGUES)) {
                $erreurs[] = 'Une langue sélectionnée est invalide.';
                break;
            }
        }

        $nombre = filter_var($valeurs['max_stagiaires'], FILTER_VALIDATE_INT);
        if ($nombre === false || $nombre < 1 || $nombre > 5) {
            $erreurs[] = 'Le nombre de stagiaires doit être un entier compris entre 1 et 5.';
        }

        if ($erreurs) {
            return new Response($this->formulaire($valeurs, $erreurs));
        }

        return new Response($this->recapitulatif($valeurs));
    }

    // ---------------------------------------------------------------
    // Recherche de tuteurs
    // ---------------------------------------------------------------

    #[Route('/search_tuteur', methods: ['GET'])]
    public function rechercher(): Response
    {
        // Cases à cocher des compétences
        $cases = '';
        foreach (self::COMPETENCES as $code => $libelle) {
            $cases .= '<label class="choix">'
                . "<input type=\"checkbox\" name=\"competences[]\" value=\"$code\"> "
                . $libelle
                . '</label>';
        }

        // Liste à sélection multiple des langues
        $optionsLangues = '';
        foreach (self::LANGUES as $code => $libelle) {
            $optionsLangues .= "<option value=\"$code\">$libelle</option>";
        }

        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head>
          <meta charset="UTF-8">
          <meta name="viewport" content="width=device-width, initial-scale=1">
          <title>Recherche de tuteurs</title>
          <link rel="stylesheet" href="/css/style.css">
        </head>
        <body>
          <main>
            <h1>Rechercher un tuteur</h1>
            <form action="/verify" method="GET">
              <label class="champ">
                Nom :
                <input type="text" name="nom">
              </label>

              <fieldset>
                <legend>Domaines de compétence</legend>
                $cases
              </fieldset>

              <label class="champ">
                Langues parlées :
                <select name="langues[]" multiple size="5">$optionsLangues</select>
              </label>

              <button type="submit">Rechercher</button>
            </form>
          </main>
        </body>
        </html>
        HTML;

        return new Response($html);
    }

    #[Route('/verify', methods: ['GET'])]
    public function verify(Request $request): Response
    {
        $tuteurs = [
            [
                'nom' => 'Johnson',
                'prenom' => 'Paul',
                'competences' => ['java', 'devops'],
                'langues' => ['fr', 'en'],
            ],
            [
                'nom' => 'Walberg',
                'prenom' => 'Mark',
                'competences' => ['web', 'cyber'],
                'langues' => ['en'],
            ],
            [
                'nom' => 'Le Gall',
                'prenom' => 'Maëlle',
                'competences' => ['data', 'java', 'cyber'],
                'langues' => ['fr', 'br', 'en'],
            ],
        ];

        // 1) Récupération des critères
        $nom = trim($request->query->get('nom', ''));
        $competences = $request->query->all('competences');
        $langues = $request->query->all('langues');

        // 2) Filtrage : un tuteur doit passer les trois tests
        $resultats = [];
        foreach ($tuteurs as $tuteur) {
            // Nom : recherche partielle, insensible à la casse
            $okNom = $nom === '' || stripos($tuteur['nom'], $nom) !== false;

            // Toutes les compétences demandées doivent être présentes
            $okCompetences = array_diff($competences, $tuteur['competences']) === [];

            // Au moins une langue en commun, sauf si aucun filtre n'est renseigné
            $okLangues = $langues === []
                || array_intersect($langues, $tuteur['langues']) !== [];

            if ($okNom && $okCompetences && $okLangues) {
                $resultats[] = $tuteur;
            }
        }

        // 3) Affichage des résultats
        if ($resultats === []) {
            $contenu = '<p class="vide">Aucun tuteur ne correspond à votre recherche.</p>';
        } else {
            $lignes = '';
            foreach ($resultats as $tuteur) {
                $comp = implode(', ', array_map(
                    fn($c) => self::COMPETENCES[$c],
                    $tuteur['competences']
                ));
                $lang = implode(', ', array_map(
                    fn($l) => self::LANGUES[$l],
                    $tuteur['langues']
                ));

                $lignes .= '<tr>'
                    . '<td>' . $this->e($tuteur['prenom'] . ' ' . $tuteur['nom']) . '</td>'
                    . '<td>' . $this->e($comp) . '</td>'
                    . '<td>' . $this->e($lang) . '</td>'
                    . '</tr>';
            }

            $contenu = '<div class="tableau-wrap">'
                . '<table class="tableau">'
                . '<thead><tr><th>Tuteur</th><th>Compétences</th><th>Langues</th></tr></thead>'
                . '<tbody>' . $lignes . '</tbody>'
                . '</table>'
                . '</div>';
        }

        $html = <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head>
          <meta charset="UTF-8">
          <meta name="viewport" content="width=device-width, initial-scale=1">
          <title>Résultats</title>
          <link rel="stylesheet" href="/css/style.css">
        </head>
        <body>
          <main>
            <h1>Résultats de la recherche</h1>
            $contenu
            <p><a class="lien" href="/search_tuteur">Nouvelle recherche</a></p>
          </main>
        </body>
        </html>
        HTML;

        return new Response($html);
    }

    // ---------------------------------------------------------------
    // Méthodes privées
    // ---------------------------------------------------------------

    private function e(?string $texte): string
    {
        return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
    }

    private function formulaire(array $valeurs = [], array $erreurs = []): string
    {
        // Affichage des erreurs
        $htmlErreurs = '';
        if ($erreurs) {
            $htmlErreurs = '<div class="erreurs">'
                . '<strong>Des erreurs sont survenues :</strong><ul>';
            foreach ($erreurs as $erreur) {
                $htmlErreurs .= '<li>' . $this->e($erreur) . '</li>';
            }
            $htmlErreurs .= '</ul></div>';
        }

        // Valeurs des champs texte
        $nom = $this->e($valeurs['nom'] ?? '');
        $prenom = $this->e($valeurs['prenom'] ?? '');
        $email = $this->e($valeurs['email'] ?? '');

        // Boutons radio
        $radios = '';
        foreach (self::CIVILITES as $code => $libelle) {
            $checked = ($valeurs['civilite'] ?? '') === $code ? 'checked' : '';
            $radios .= "<label class=\"radio\">"
                . "<input type=\"radio\" name=\"civilite\" value=\"$code\" id=\"civ-$code\" $checked>"
                . "$libelle</label>";
        }

        // Liste déroulante des secteurs
        $options = '';
        foreach (self::SECTEURS as $code => $libelle) {
            $selected = ($valeurs['secteur'] ?? '') === $code ? 'selected' : '';
            $options .= "<option value=\"$code\" $selected>$libelle</option>";
        }

        // Cases à cocher des compétences
        $cases = '';
        foreach (self::COMPETENCES as $code => $libelle) {
            $checked = in_array($code, $valeurs['competences'] ?? [], true) ? 'checked' : '';
            $cases .= '<label class="choix">'
                . "<input type=\"checkbox\" name=\"competences[]\" value=\"$code\" $checked> "
                . $libelle
                . '</label>';
        }

        // Liste multiple des langues
        $optionsLangues = '';
        foreach (self::LANGUES as $code => $libelle) {
            $selected = in_array($code, $valeurs['langues'] ?? [], true) ? 'selected' : '';
            $optionsLangues .= "<option value=\"$code\" $selected>$libelle</option>";
        }

        $max = $this->e($valeurs['max_stagiaires'] ?? '');
        $dispo = $this->e($valeurs['disponibilite'] ?? '');
        $commentaire = $this->e($valeurs['commentaire'] ?? '');

        return <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head>
          <meta charset="UTF-8">
          <meta name="viewport" content="width=device-width, initial-scale=1">
          <title>Nouveau tuteur</title>
          <link rel="stylesheet" href="/css/style.css">
        </head>
        <body>
          <main>
            <h1>Inscription d'un tuteur</h1>
            $htmlErreurs

            <form action="/tuteur/enregistrer" method="post">
              <fieldset>
                <legend>Civilité</legend>
                <div class="radios">$radios</div>
              </fieldset>

              <label class="champ">
                Nom :
                <input type="text" name="nom" value="$nom">
              </label>

              <label class="champ">
                Prénom :
                <input type="text" name="prenom" value="$prenom">
              </label>

              <label class="champ">
                Email :
                <input type="email" name="email" value="$email">
              </label>

              <label class="champ">
                Secteur :
                <select name="secteur">
                  <option value="">Choisir un secteur</option>
                  $options
                </select>
              </label>

              <fieldset>
                <legend>Domaines de compétence</legend>
                $cases
              </fieldset>

              <label class="champ">
                Langues parlées :
                <select name="langues[]" multiple size="5">$optionsLangues</select>
              </label>

              <label class="champ">
                Nombre max. de stagiaires :
                <input type="number" name="max_stagiaires" min="1" max="5" value="$max">
              </label>

              <label class="champ">
                Disponible à partir du :
                <input type="date" name="disponibilite" value="$dispo">
              </label>

              <label class="champ">
                Commentaire :
                <textarea name="commentaire" rows="4" cols="40">$commentaire</textarea>
              </label>

              <button type="submit">Enregistrer</button>
            </form>
          </main>
        </body>
        </html>
        HTML;
    }

    private function recapitulatif(array $valeurs): string
    {
        $civilite = self::CIVILITES[$valeurs['civilite']];
        $secteur = self::SECTEURS[$valeurs['secteur']];

        $competences = implode(', ', array_map(
            fn($c) => self::COMPETENCES[$c],
            $valeurs['competences']
        ));
        $langues = implode(', ', array_map(
            fn($l) => self::LANGUES[$l],
            $valeurs['langues']
        ));

        // Champs facultatifs : un tiret si vide
        $langues = $langues !== '' ? $langues : '—';
        $dispo = $valeurs['disponibilite'] !== ''
            ? $this->e($valeurs['disponibilite'])
            : '—';
        $commentaire = $valeurs['commentaire'] !== ''
            ? nl2br($this->e($valeurs['commentaire']))
            : '—';

        $identite = $this->e(
            $civilite . ' ' . $valeurs['prenom'] . ' ' . mb_strtoupper($valeurs['nom'])
        );
        $email = $this->e($valeurs['email']);
        $secteur = $this->e($secteur);
        $competences = $this->e($competences);
        $langues = $this->e($langues);
        $max = (int) $valeurs['max_stagiaires'];

        return <<<HTML
        <!DOCTYPE html>
        <html lang="fr">
        <head>
          <meta charset="UTF-8">
          <meta name="viewport" content="width=device-width, initial-scale=1">
          <title>Tuteur enregistré</title>
          <link rel="stylesheet" href="/css/style.css">
        </head>
        <body>
          <main>
            <h1>Tuteur enregistré</h1>
            <div class="tableau-wrap">
              <table class="tableau recap">
                <tbody>
                  <tr><th>Identité</th><td>$identite</td></tr>
                  <tr><th>Email</th><td>$email</td></tr>
                  <tr><th>Secteur</th><td>$secteur</td></tr>
                  <tr><th>Compétences</th><td>$competences</td></tr>
                  <tr><th>Langues</th><td>$langues</td></tr>
                  <tr><th>Stagiaires max.</th><td>$max</td></tr>
                  <tr><th>Disponible dès le</th><td>$dispo</td></tr>
                  <tr><th>Commentaire</th><td>$commentaire</td></tr>
                </tbody>
              </table>
            </div>
            <p><a class="lien" href="/tuteur/nouveau">Nouveau tuteur</a></p>
          </main>
        </body>
        </html>
        HTML;
    }
}
