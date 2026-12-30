# Rapport — SignalVille

Mini-projet Web : conception, sécurisation et déploiement. Groupe 6, USTHB, 3e année ingénieur, spécialité sécurité.

Ce rapport explique nos choix et nos difficultés. Il ne reprend pas le détail des fonctions, décrit dans le [README](../README.md), ni celui des failles, décrit dans le [carnet de sécurité](carnet_de_securite.md).

---

## 1. Le sujet

SignalVille est un site où les citoyens signalent les problèmes de leur ville (nid-de-poule, lampadaire, fuite d'eau), et où la commune envoie une équipe les réparer. Le citoyen suit l'avancement : Nouveau, En cours, Résolu.

Nous avons choisi ce sujet parce qu'il remplit naturellement les deux contraintes de l'énoncé :

- **Deux modules interdépendants.** Le module A gère les signalements, le module B les équipes et les interventions. Sans équipe (B), un signalement (A) n'est jamais réparé ; sans signalement, une équipe n'a rien à faire.
- **Une opération qui touche les deux modules.** L'affectation : A demande à B d'envoyer une équipe. Son comportement en cas d'échec est défini (équipe occupée, module en panne).

Les trois profils (citoyen, chef d'équipe, agent communal) ont des droits différents, détaillés dans le README.

## 2. Les choix d'architecture

### 2.1 Une application simple, au niveau du cours

Nous avons volontairement gardé un code simple, proche des TP : PHP et MySQL sans framework, PDO pour la base, pas de POO compliquée. Chaque concept un peu avancé (hachage, curl, JWT) est commenté comme « HORS COURS » dans le code, pour pouvoir l'expliquer à l'oral.

### 2.2 Le découpage en modules

Dès la phase 1, nous avons séparé clairement les fichiers du module A (signalements, commentaires) et du module B (équipes, interventions). Ce découpage a beaucoup facilité la phase 3 : passer aux services a surtout consisté à déplacer chaque groupe de fonctions dans son propre service.

### 2.3 L'affectation automatique

L'énoncé demandait au moins une opération commune. Nous l'avons rendue automatique : dès qu'un signalement arrive, si une équipe de sa catégorie est libre, elle part aussitôt. Dans chaque catégorie, c'est le premier arrivé, premier servi (`ORDER BY id`). L'agent garde la main pour les cas particuliers (catégorie « autre », qui n'a pas d'équipe) et peut affecter une équipe lui-même.

**Règle que nous avons suivie partout :** chaque module demande d'abord à l'autre, et ne change ses propres données qu'en dernier. Ainsi, si l'autre module échoue, rien n'est modifié à moitié.

## 3. La sécurisation (phase 2)

Nous avons d'abord écrit une version volontairement vulnérable, puis une version corrigée, gardée dans un dossier séparé (`signalville_securise`). Les deux partagent la même base, ce qui rend la démonstration parlante : un commentaire piégé s'exécute dans l'une et s'affiche comme du texte dans l'autre.

Le détail des quatre failles est dans le carnet. En résumé :

| Faille | Correction |
|---|---|
| Injection SQL | requêtes préparées (PDO) |
| XSS | `htmlspecialchars` à l'affichage |
| CSRF | jeton secret dans chaque formulaire |
| IDOR | vérification du propriétaire |

Nous avons aussi ajouté le hachage des mots de passe, la limitation des essais de connexion et la protection des sessions.

**Ce que nous avons appris :** la sécurité n'est pas une couche qu'on ajoute à la fin. Chaque faille vient d'une habitude de code (coller une variable dans une requête, afficher une donnée sans la transformer). Une fois la bonne habitude prise, le code corrigé n'est pas plus long que le code vulnérable.

## 4. Le passage au distribué (phase 3)

### 4.1 Le découpage

Nous avons transformé les deux modules en deux services REST indépendants, chacun avec sa propre base :

- `service_a` (base `signalville_a`) : signalements, commentaires ;
- `service_b` (base `signalville_b`) : équipes, interventions ;
- le site garde les comptes (base `signalville_comptes`) et l'affichage.

Chaque service suit la méthode du cours (chapitre 8) : un `.htaccess` qui réécrit les adresses, un routeur, puis un fichier par ressource. Les routes, leurs paramètres et leurs codes sont dans `API.md`.

### 4.2 La difficulté des données partagées

Le vrai problème du distribué a été : **une base ne peut plus faire de `JOIN` avec la table d'une autre base.** Par exemple, afficher un commentaire avec le prénom de son auteur : avant, un `JOIN` avec `utilisateur` suffisait. Maintenant, la table des comptes est dans une autre base.

Notre solution : au moment où on crée un commentaire, on **copie** le prénom et le profil de l'auteur dans la table `commentaire`. De même, le titre et l'adresse du signalement sont copiés dans l'`intervention`, pour que l'équipe sache où aller même si le service A est en panne. Chaque service envoie seulement à l'autre ce dont il a besoin : A envoie à B le titre, l'adresse et la catégorie, mais pas la description ni le citoyen.

### 4.3 Les pannes

Comme les services s'appellent par le réseau, l'un peut ne pas répondre. Nous avons fixé un délai maximal (3 secondes entre services, 10 secondes entre le site et un service) et géré chaque cas :

- **B en panne, l'agent affecte :** message d'erreur, le signalement reste « Nouveau ».
- **B en panne, un citoyen déclare :** le signalement est quand même enregistré et attend.
- **A en panne, le chef termine :** message d'erreur, l'intervention reste « En cours ».
- **B a créé l'intervention mais répond trop tard :** le signalement reste « Nouveau » ; si on recommence, B renvoie la même intervention, il n'y en a pas deux (le numéro du signalement sert de garde-fou).

Nous avons testé chacun de ces cas en arrêtant un service, en retirant sa base, et en le ralentissant volontairement.

### 4.4 L'authentification entre services (JWT)

Une fois les services séparés, n'importe qui pouvait appeler leur API sans être connecté. Nous avons ajouté des jetons JWT, écrits nous-mêmes avec `hash_hmac` (pas de bibliothèque), pour bien comprendre le mécanisme. Le détail est dans le carnet (section phase 3). L'essentiel : chaque service vérifie la signature, l'expiration, l'audience et le profil avant de répondre, et le numéro de la personne vient toujours du jeton signé.

## 5. Les difficultés rencontrées

- **Le travail à plusieurs sur Git.** Il a fallu s'habituer à `git fetch` avant de pousser, pour ne pas écraser le travail des autres, et à ce que chaque membre pousse sous son propre nom.
- **Les accents.** MySQL, les pages et les fichiers devaient tous être en UTF-8, sinon les « é » s'affichaient mal. Nous avons fixé `charset=utf8mb4` partout.
- **Le partage de données entre bases séparées** (section 4.2), qui nous a demandé de repenser ce que chaque service devait stocker.
- **Comprendre le JWT sans bibliothèque**, en particulier pourquoi on ne doit jamais faire confiance au champ `alg` du jeton.

## 6. Les limites et les améliorations

Nous connaissons les limites suivantes :

- Deux photos portant le même nom s'écrasent : il faudrait un nom unique par fichier.
- Quelqu'un peut bloquer volontairement le compte d'un autre en ratant 5 connexions ; c'est pourquoi le blocage est court (15 minutes).
- Le site et les services partagent une seule clé JWT ; une clé par service, avec signature asymétrique (RS256), serait plus sûre.
- Nous n'avons pas fait les bonus (déploiement Linux en HTTPS, OAuth, double authentification), faute de temps.

Améliorations possibles : noms de fichiers uniques, une clé par service, et le déploiement sur une machine Linux en HTTPS.

## 7. Répartition du travail et outils

La répartition précise par membre est dans le README. Chaque membre a participé au développement, aux tests et à la documentation.

Nous avons utilisé l'assistant IA **Claude Opus 5.6** pour nous aider à écrire et expliquer le code. Tous les prompts utilisés sont dans le dossier `prompts`, comme le demande l'énoncé. Nous avons relu et compris chaque partie, en particulier les parties hors cours.

## 8. Conclusion

SignalVille remplit les trois phases demandées : une application à deux modules interdépendants, sa sécurisation contre les quatre failles principales, et son passage à une architecture distribuée avec des services REST authentifiés par JWT. Le projet nous a surtout appris que la sécurité se pense dès la conception, et que passer au distribué oblige à repenser la façon dont les données sont partagées.
