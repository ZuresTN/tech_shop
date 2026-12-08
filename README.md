# TechStore

Boutique en ligne d'accessoires informatiques — projet Symfony du module « Développement des applications sécurisées » (TEK UP University).

Équipe : Iheb Mahfoudh, Baha Eddine Mafhoudh, Mouhamed Yassine Ferjeni.

Le cahier des charges se trouve dans `Cahier_des_charges_TechStore.pdf`.

## Technologies utilisées

- **Langage :** PHP 8.2+
- **Framework :** Symfony 7.4 (FrameworkBundle, SecurityBundle, Form, Validator, TwigBundle, AssetMapper, RateLimiter)
- **ORM & Base de données :** Doctrine ORM 3.8, Doctrine Migrations 3.7, MySQL / MariaDB
- **Interface utilisateur :** Twig, Bootstrap 5
- **Tests automatisés :** PHPUnit 11.5 (`WebTestCase` / `BrowserKit`)

## Prérequis

- PHP 8.2 ou plus récent, avec l'extension `pdo_mysql` (fourni par XAMPP ou WAMP)
- [Composer](https://getcomposer.org/download/)
- MySQL ou MariaDB (fourni par XAMPP ou WAMP)

## Installation

```bash
composer install
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

La connexion par défaut est celle de XAMPP (`root` sans mot de passe, base `techstore`). Pour une autre configuration, créer un fichier `.env.local` (non versionné) :

```dotenv
DATABASE_URL="mysql://utilisateur:motdepasse@127.0.0.1:3306/techstore?serverVersion=10.4.32-MariaDB&charset=utf8mb4"
```

## Lancement

```bash
php -S 127.0.0.1:8000 -t public router.php
```

Puis ouvrir http://127.0.0.1:8000. Avec la Symfony CLI, `symfony serve` fonctionne aussi.

## Compte administrateur

```bash
php bin/console app:create-admin admin@techstore.tn
```

La commande demande un mot de passe et crée le compte. Si l'adresse correspond à un compte existant, celui-ci devient administrateur.

## Données de démonstration

```bash
php bin/console app:load-demo-data
```

Ajoute 3 catégories, 6 produits, un client et 3 commandes. La commande échoue sans ajouter de données si la base contient déjà des catégories ou des commandes.

## Tests

**Attention : les tests suppriment les données des tables de la base de test avant chaque test.** Configurez une base MySQL/MariaDB dédiée et jetable dans `.env.test.local`, jamais une base contenant des données à conserver. Doctrine ajoute le suffixe `_test` au nom de la base en environnement de test.

```bash
php bin/console doctrine:database:create --env=test
php bin/console doctrine:migrations:migrate --env=test --no-interaction
php bin/phpunit
```

## Structure

| Dossier | Contenu |
|---|---|
| `src/Entity` | Entités : `User`, `Address`, `Category`, `Product`, `CustomerOrder`, `OrderItem`, `DiscountCode` |
| `src/Controller` | Contrôleurs du site client ; `Admin/` pour le tableau de bord |
| `src/Form` | Formulaires |
| `src/Security` | Vérification des comptes désactivés |
| `src/Service` | Règles métier (changement de statut d'une commande) |
| `src/Command` | Commandes console : compte administrateur, données de démonstration |
| `templates` | Vues Twig (Bootstrap 5) |
| `migrations` | Migrations Doctrine |
| `tests` | Tests fonctionnels |

## Pages disponibles

| URL | Accès | Description |
|---|---|---|
| `/` | Tous | Accueil |
| `/inscription` | Visiteur | Création de compte |
| `/connexion` | Visiteur | Connexion |
| `/compte` | Client connecté | Profil |
| `/compte/adresses` | Client connecté | Adresses de livraison : ajout, modification, suppression |
| `/admin` | Administrateur | Tableau de bord |
| `/admin/categories` | Administrateur | Catégories : ajout, modification, suppression |
| `/admin/commandes` | Administrateur | Commandes : liste par statut, détail, changement de statut |

## Fonctionnalités principales

1. **Gestion des adresses de livraison (`/compte/adresses`) — Iheb Mahfoudh**
   - Affichage de la liste des adresses de livraison du client connecté.
   - Ajout, modification et suppression (protégée par jeton CSRF) d'une adresse de livraison.
   - Validation des champs (destinataire, rue, ville, code postal, téléphone).
   - Protection d'accès : un client ne peut ni consulter ni modifier ni supprimer l'adresse d'un autre client.
   - Accès rapide depuis l'espace client (`/compte`).

2. **Gestion des catégories (`/admin/categories`) — Baha Eddine Mafhoudh**
   - Affichage de toutes les catégories triées par ordre alphabétique avec nombre de produits associés.
   - Création et modification d'une catégorie avec validation d'unicité et de longueur.
   - Suppression protégée : interdiction de supprimer une catégorie contenant des produits, avec messages de notification (`success` / `error`).
   - Accès restreint aux administrateurs (`ROLE_ADMIN`).

3. **Gestion des commandes (`/admin/commandes`) — Mouhamed Yassine Ferjeni**
   - Liste des commandes clients et filtrage par statut (`pending`, `confirmed`, `shipped`, `delivered`, `cancelled`).
   - Consultation du détail complet d'une commande (client, adresse de livraison figée, lignes de commande, totaux).
   - Mise à jour du statut selon les transitions autorisées (`OrderStatusManager`).
   - Restitution automatique du stock des produits lors de l'annulation d'une commande dans une transaction verrouillée (`PESSIMISTIC_WRITE`), empêchant toute restitution multiple.
   - Accès restreint aux administrateurs (`ROLE_ADMIN`).

## Répartition des fonctionnalités et contributeurs

| Membre | Profil GitHub | Fonctionnalité | Route |
|---|---|---|---|
| **Iheb Mahfoudh** | [https://github.com/ZuresTN](https://github.com/ZuresTN) | Gestion des adresses de livraison du client et espace compte | `/compte/adresses` |
| **Baha Eddine Mafhoudh** | [https://github.com/SanKah07](https://github.com/SanKah07) | Gestion des catégories (administration) | `/admin/categories` |
| **Mouhamed Yassine Ferjeni** | [https://github.com/yassine-ferjani24](https://github.com/yassine-ferjani24) | Gestion des commandes et restitution du stock (administration) | `/admin/commandes` |

### Note sur l'historique Git

L'historique des commits de ce dépôt a été reconstruit à partir du projet local existant afin de refléter la répartition fonctionnelle et l'évolution incrémentale des fonctionnalités développées par chaque membre de l'équipe sur la période du 2 au 8 décembre 2026 (`Africa/Tunis`, `UTC+01:00`), tout en conservant les dates de commit (`CommitDate`) exactes au moment de la reconstruction.

## Sécurité

- Mots de passe hachés, connexion limitée à 5 échecs par minute, comptes désactivés refusés.
- Jeton CSRF sur les formulaires, la connexion, la déconnexion, les suppressions et les changements de statut.
- Accès aux données par Doctrine (requêtes paramétrées) et affichage échappé par Twig.
- Un client ne peut ni voir ni modifier les adresses d'un autre client ; `/admin` est réservé aux administrateurs.
