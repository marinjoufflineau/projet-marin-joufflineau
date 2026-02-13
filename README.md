# Projet NoSQL — Application de bons plans

## Présentation générale

Ce projet consiste à développer une application web complète utilisant PHP et MongoDB afin de gérer des bons plans locaux.  
L’objectif est de mettre en œuvre une base de données NoSQL composée de plusieurs collections liées entre elles, avec une interface utilisateur permettant la consultation, l’ajout de contenu et une interface d’administration sécurisée.

L’application permet aux utilisateurs de consulter des bons plans, voter, commenter et interagir avec les contenus.  
Un administrateur peut gérer l’ensemble des données via une interface dédiée.

Ce projet répond aux consignes du module NoSQL en intégrant une base MongoDB comportant plusieurs collections, des relations entre documents, des opérations CRUD complètes, un système d’authentification, des tests unitaires et une organisation claire du code.

## Objectif du projet

L’objectif principal est de concevoir une application web complète permettant :

- la gestion de bons plans  
- l’utilisation d’une base MongoDB  
- la manipulation de plusieurs collections  
- la mise en place de relations entre documents  
- la création d’une interface d’administration  
- l’implémentation d’un système de commentaires et de votes  
- la réalisation de tests unitaires  

Ce projet vise à démontrer la maîtrise de MongoDB dans un contexte applicatif réel.

## Technologies utilisées

Le projet repose sur les technologies suivantes :

- PHP 8  
- MongoDB  
- Composer  
- PHPUnit  
- HTML / CSS  

MongoDB est utilisé comme base de données principale et permet de stocker l’ensemble des informations relatives aux utilisateurs, aux bons plans, aux commentaires et aux votes.

## Organisation du projet

Le projet est organisé de manière à séparer clairement la logique métier, l’accès aux données et l’interface utilisateur.

L’interface web est accessible via le dossier public.  
La logique applicative et l’accès à la base MongoDB sont regroupés dans le dossier source.  
Les tests unitaires sont placés dans un dossier dédié.

### Arborescence du projet

```
projet/
│
├── public/
│   ├── index.php
│   ├── bonplan.php
│   └── admin/
│       ├── index.php
│       ├── bons_plans.php
│       ├── categories.php
│       ├── lieux.php
│       ├── utilisateurs.php
│       ├── commentaires.php
│       └── votes.php
│
├── src/
│   ├── Config/
│   │   └── mongo.php
│   ├── Services/
│   │   └── Auth.php
│   └── Repositories/
│       ├── BonsPlansRepo.php
│       ├── CommentairesRepo.php
│       └── VotesRepo.php
│
├── tests/
│   ├── CommentaireTest.php
│   ├── VoteTest.php
│   └── UtilsTest.php
│
├── seed.php
├── composer.json
├── composer.lock
└── README.md
```

Cette organisation permet de maintenir un code propre, lisible et facilement maintenable.

## Installation du projet

Se placer dans le dossier racine du projet puis exécuter :

```bash
composer install
php seed.php
php -S localhost:8000 -t public
```

Ensuite ouvrir dans le navigateur :

http://localhost:8000

L’application est accessible en local.

## Base de données

MongoDB doit être lancé en local.

Adresse :

```
mongodb://localhost:27017
```

Nom de la base :

```
local_bon_plan
```

Collections utilisées :

- utilisateurs  
- bons_plans  
- categories  
- lieux  
- commentaires  
- votes  

Chaque collection contient des documents liés entre eux grâce à des identifiants ObjectId.

## Comptes de test

Compte administrateur  
Email : admin@local.test  
Mot de passe : admin  

Compte utilisateur  
Email : marin@local.test  
Mot de passe : marin  

L’administrateur a accès à l’interface de gestion complète.

## Fonctionnalités

### Utilisateur

- consulter les bons plans  
- voter positivement ou négativement  
- ajouter des commentaires  
- se connecter et se déconnecter  

### Administrateur

- créer des bons plans  
- modifier des bons plans  
- supprimer des bons plans  
- gérer les catégories  
- gérer les lieux  
- afficher les collections  
- superviser commentaires et votes  

## Tests unitaires

Le projet inclut des tests unitaires réalisés avec PHPUnit.

Pour lancer les tests :

```bash
vendor/bin/phpunit tests
```

Résultat attendu : exécution correcte de tous les tests.

## Sécurité

- mots de passe hashés  
- gestion des sessions  
- protection CSRF  
- validation des données  
- accès administrateur restreint  

Ces éléments garantissent un fonctionnement sécurisé.

## Auteur

Projet réalisé dans le cadre du module NoSQL.  
Application développée en PHP avec MongoDB pour démontrer l’utilisation d’une base de données NoSQL dans un projet complet.

## Conclusion

Ce projet démontre la mise en œuvre complète d’une application PHP utilisant MongoDB.  
Il couvre la gestion de données NoSQL, les relations entre collections, l’authentification, les tests unitaires et une interface d’administration.