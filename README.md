# SignalVille

Mini-projet Web, 3e année ingénieur informatique, spécialité sécurité, USTHB. Groupe 6.

**SignalVille est un site où les citoyens signalent les problèmes de leur ville, et où la commune envoie une équipe pour les réparer.**

## Problématique

Un citoyen qui voit un nid-de-poule, un lampadaire cassé ou une fuite d'eau ne sait pas toujours à qui le dire, ni si le problème sera réparé. Avec SignalVille, il déclare le problème en ligne et suit son avancement : **Nouveau**, **En cours**, puis **Résolu**.

## L'équipe

| Nom et prénom | Compte GitHub | Travail réalisé |
|---|---|---|
| _à compléter_ | `lune3322` | _à compléter_ |
| Nawel _(nom à compléter)_ | `nawel8-12` | Inscription d'un citoyen, _à compléter_ |
| _à compléter_ | `lix2aa` | _à compléter_ |
| _à compléter_ | _à compléter_ | _à compléter_ |
| _à compléter_ | _à compléter_ | _à compléter_ |
| _à compléter_ | _à compléter_ | _à compléter_ |

## Les deux modules

| Module | Gère | A besoin de l'autre pour |
|---|---|---|
| **A** : signalements | les signalements, les commentaires | envoyer une équipe : sans B, un signalement n'est jamais réparé |
| **B** : interventions | les équipes, les interventions | savoir où aller : sans A, une équipe n'a rien à faire |

**L'opération commune est l'affectation.** A demande à B d'envoyer une équipe pour un signalement. Elle est automatique : dans chaque catégorie, le premier signalement arrivé est le premier servi. L'agent peut aussi choisir une équipe à la main.

| Cas | Ce qui se passe |
|---|---|
| Équipe disponible | l'intervention est créée, l'équipe devient « Occupée », le signalement passe « En cours » |
| Équipe occupée | la demande est refusée, rien ne change |
| Module B en panne | un message d'erreur s'affiche, le signalement reste « Nouveau » |

## Les profils et leurs droits

| Droit | Citoyen (A) | Chef d'équipe (B) | Agent communal (A et B) |
|---|---|---|---|
| Déclarer un problème | oui | non | non |
| Voir les signalements | les siens | non | tous |
| Commenter un signalement | les siens | non | tous |
| Affecter une équipe | non | non | oui |
| Voir les équipes et les interventions | non | les siennes | toutes |
| Terminer une intervention | non | les siennes | non |
| Recevoir des notifications | problème réglé | nouvelle tâche | non |

À l'inscription, un compte est toujours créé avec le profil citoyen.

## Les entités

| Entité | Module | Champs principaux |
|---|---|---|
| `signalement` | A | titre, description, catégorie, adresse, photo, statut, citoyen |
| `commentaire` | A | contenu, date, signalement, auteur |
| `equipe` | B | nom, spécialité, état, chef |
| `intervention` | B | signalement, équipe, statut, dates de début et de fin |
| `notification` | A et B | message, vue ou non, destinataire |
| `utilisateur` | comptes | nom, prénom, email, mot de passe haché, profil |
| `tentative` | comptes | email, date de l'essai de connexion raté |

## Les architectures

Le dépôt contient trois versions, une par branche :

| Branche | Architecture | À quoi elle sert |
|---|---|---|
| `main` | monolithique, **volontairement vulnérable** | montrer les attaques. Ne jamais la mettre en ligne |
| `securise` | monolithique, corrigée | montrer que les mêmes attaques échouent |
| `services` | distribuée : deux services REST | la version finale |

**Version monolithique** : une seule application PHP et une seule base.

```
navigateur ──> pages PHP (modules A et B) ──> base signalville
```

**Version distribuée** : le site garde les comptes et l'affichage. Chaque service a sa propre base et ne lit jamais celle de l'autre.

```
navigateur ──> site (base signalville_comptes)
                 ├── JWT ──> service A (base signalville_a)
                 │              ▲ │
                 │              │ ▼  JWT
                 └── JWT ──> service B (base signalville_b)
```

Toutes les routes, leurs paramètres et leurs codes d'état sont décrits dans [API.md](API.md).

## Technologies

- HTML et CSS pour l'interface, sans framework.
- PHP 8.5 et MySQL 9.7, avec WampServer (Apache 2.4).
- PDO pour parler à la base, curl pour les appels entre services.
- JWT écrit par nous-mêmes avec `hash_hmac` (HS256), sans bibliothèque : voir `jwt.php`.
- Assistant IA : Claude Opus 5.6. Les prompts utilisés sont dans [prompts/prompts.md](prompts/prompts.md).

## Principaux risques et protections

| Risque | Protection |
|---|---|
| Injection SQL | requêtes préparées avec PDO |
| XSS | `htmlspecialchars` à l'affichage |
| CSRF | un jeton secret dans chaque formulaire |
| IDOR et contrôle d'accès | vérification du profil et du propriétaire, dans le site et dans les services |
| Vol de la base des comptes | mots de passe hachés avec `password_hash` |
| Essais de mots de passe en série | 5 essais ratés maximum en 15 minutes par email |
| Vol de session | cookie `HttpOnly` et `SameSite`, nouvel identifiant à la connexion, déconnexion après 30 minutes sans activité |
| Faux appels aux services | JWT : signature, expiration et audience vérifiées |

Le détail des quatre failles (attaque, analyse, correction et vérification) est dans le carnet de sécurité, dossier `livrables`.

## Installation

Il faut WampServer démarré (icône verte), avec PHP 8 et MySQL.

### 1. Récupérer les trois versions

```
git clone -b main https://github.com/lune3322/signalville.git C:/wamp64/www/signalville
git clone -b securise https://github.com/lune3322/signalville.git C:/wamp64/www/signalville_securise
git clone -b services https://github.com/lune3322/signalville.git C:/wamp64/www/signalville_services
```

Les noms des dossiers sont importants : les adresses des services les utilisent.

### 2. Créer les bases

Dans la console MySQL, **une seule fois** :

```sql
source C:/wamp64/www/signalville_securise/sql/signalville.sql
source C:/wamp64/www/signalville_services/sql/comptes.sql
source C:/wamp64/www/signalville_services/service_a/sql/service_a.sql
source C:/wamp64/www/signalville_services/service_b/sql/service_b.sql
```

La première base sert aux deux versions monolithiques, les trois autres à la version distribuée. Les scripts utilisent l'utilisateur `root` sans mot de passe, comme WampServer. Sinon, changez les fichiers `bdd.php`.

### 3. Créer la clé des jetons JWT

Ouvrez **une seule fois** `http://localhost/signalville_services/generer_secret.php`. La clé est différente sur chaque ordinateur et ne va jamais sur GitHub.

### 4. Ouvrir le site

| Version | Adresse |
|---|---|
| Vulnérable | `http://localhost/signalville/` |
| Sécurisée | `http://localhost/signalville_securise/` |
| Distribuée | `http://localhost/signalville_services/` |

## Comptes de test

Toutes les données sont fictives. Le mot de passe de tous les comptes est `Test1234`.

| Email | Profil | Particularité |
|---|---|---|
| `citoyen1@signalville.test` | citoyen | signalements n° 1 et 2 |
| `citoyen2@signalville.test` | citoyen | signalements n° 3 et 4 |
| `chef1@signalville.test` | chef d'équipe | équipes Voirie et Éclairage |
| `chef2@signalville.test` | chef d'équipe | équipes Eau et Propreté |
| `agent@signalville.test` | agent communal | voit tout |

## Démonstrations

| Page | Ce qu'elle montre |
|---|---|
| `http://localhost/signalville_securise/demo/attaque_csrf.html` | l'attaque CSRF contre la version vulnérable, puis contre la version corrigée |
| `http://localhost/signalville_services/demo/test_jwt.php` | 13 jetons, bons et faux, et la réponse des services |

Pour simuler une panne, renommez le dossier `service_a` ou `service_b`, puis remettez son nom.

Les attaques sont faites seulement sur notre propre application, en local.
