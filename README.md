# Affinités - Projet Symfony

Binôme : Inès et Hugo

## Lancer le projet

À la racine du dépôt :

    docker-compose up -d --build
    docker exec -it symfony_app bash

Dans le conteneur :

    cd apptuteur
    composer install
    php bin/console doctrine:migrations:migrate
    php bin/console app:charger-profils

Le site est sur http://localhost:8000/profils (pas de route /) et phpMyAdmin sur http://localhost:8081.

## Routes du projet

| Nom | Méthode | Chemin |
|---|---|---|
| profil_index | GET | /profils |
| profil_show | GET | /profils/{id} |
| profil_nouveau | GET, POST | /profils/nouveau |
| profil_modifier | GET, POST | /profils/{id}/modifier |
| profil_decouvrir | GET | /decouvrir |
| coeur_envoyer | POST | /profils/{id}/coeur |
| coeur_mes_coeurs | GET | /mes-coeurs |
| coeur_retirer | POST | /coeurs/{id}/retirer |
| demo_connexion | GET | /demo/connexion |
| demo_choisir | POST | /demo/connexion/{id} |
| demo_deconnexion | POST | /demo/deconnexion |
| stats_index | GET | /statistiques |
| tuteur_index | GET | /tuteurs |
| tuteur_show | GET | /tuteurs/{id} |

Les autres routes (calcul, bonjour, app_form_...) viennent des TP précédents.

## Choix faits

- Pas de vraie authentification : le profil choisi sur /demo/connexion est gardé dans la session (profil_id).
- Envoyer et retirer un cœur se fait en POST avec un jeton CSRF.
- On ne peut pas s'envoyer un cœur à soi-même ni envoyer deux fois le même cœur (message warning).
- On ne peut retirer que ses propres cœurs, sinon erreur 403.
- La page Découvrir n'affiche ni son propre profil ni les profils à qui on a déjà envoyé un cœur.
- Les statistiques sont calculées avec le QueryBuilder dans ProfilRepository et CoeurRepository.

## Ce qui ne marche pas / pas fait

- Les liens Étudiants et Sujets du menu ne mènent nulle part. Par ailleurs, ces fonctionnalités concernent le TP4.