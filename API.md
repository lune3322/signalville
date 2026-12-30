# Les API REST de SignalVille

```
navigateur ──> site (pages PHP, base signalville_comptes)
                 ├──> service A (base signalville_a) : signalements, commentaires
                 │        ▲ │
                 │        │ ▼   A et B se parlent seulement par leurs API
                 └──> service B (base signalville_b) : équipes, interventions
```

- Les données sont envoyées et reçues en **JSON**.
- En cas d'erreur, la réponse contient un message : `{"erreur": "..."}`.
- Délai maximal : 3 secondes entre A et B, 10 secondes entre le site et un service.

## Codes d'état

| Code | Sens |
|---|---|
| 200 | la demande a réussi |
| 201 | la ligne est créée |
| 400 | il manque un champ, ou une valeur est fausse |
| 404 | cette ligne ou cette route n'existe pas |
| 405 | cette méthode n'existe pas sur cette route |
| 409 | impossible dans l'état actuel (équipe occupée, déjà terminé...) |
| 500 | erreur dans le service |
| 503 | la base, ou l'autre service, ne répond pas |

## Service A : `http://localhost/signalville_services/service_a/api/`

| Méthode et route | Paramètres | Réponse | Erreurs | Appelée par |
|---|---|---|---|---|
| `GET /signalements` | `citoyen_id`, `mot` (facultatifs) | 200, la liste | | site |
| `GET /signalements/3` | | 200, un signalement | 404 | site |
| `POST /signalements` | `titre`, `description`, `categorie`, `adresse`, `citoyen_id`, `photo` (facultatif) | 201, `id` | 400 | site |
| `PUT /signalements/3` | `statut` : « En cours » ou « Résolu » | 200 | 400, 404 | **service B** |
| `GET /attente` | `categorie` | 200, le plus ancien signalement « Nouveau » | 404 : personne n'attend | **service B** |
| `POST /affectations` | `signalement_id`, `equipe_id` | 201, `resultat` : ok | 400, 404, 409, 503 : B ne répond pas | site |
| `GET /commentaires` | `signalement_id` | 200, la liste | | site |
| `POST /commentaires` | `contenu`, `signalement_id`, `auteur_id`, `auteur_prenom`, `auteur_profil` | 201, `id` | 400 | site |
| `GET /compteurs` | | 200, le nombre de signalements par statut | | site |
| `GET /notifications` | `utilisateur_id` | 200, celles du citoyen, pas encore vues | | site |
| `PUT /notifications` | `utilisateur_id` | 200, elles sont vues | | site |

## Service B : `http://localhost/signalville_services/service_b/api/`

| Méthode et route | Paramètres | Réponse | Erreurs | Appelée par |
|---|---|---|---|---|
| `GET /equipes` | `chef_id` (facultatif) | 200, la liste | | site |
| `GET /interventions` | `chef_id` ou `signalement_id` (facultatifs) | 200, la liste | | site |
| `POST /interventions` | `signalement_id`, `titre`, `adresse`, `categorie`, `equipe_id` (facultatif : sans lui, B choisit l'équipe) | 201, `id` (200 si elle existe déjà) | 400, 404, 409 : équipe occupée | **service A** |
| `PUT /interventions/3` | `statut` : « Terminée », `chef_id` | 200, `resultat` : ok ou suivant | 400, 404, 409, 503 : A ne répond pas | site |
| `GET /notifications` | `utilisateur_id` | 200, celles du chef, pas encore vues | | site |
| `PUT /notifications` | `utilisateur_id` | 200, elles sont vues | | site |

## Ce que A et B s'échangent

- **A envoie à B** le numéro, le titre, l'adresse et la catégorie du signalement : juste ce qu'il faut pour aller réparer. Il n'envoie ni la description, ni la photo, ni le citoyen.
- **B répond à A** seulement si une équipe est partie (201), occupée (409) ou introuvable (404).

## En cas de panne

Règle : chaque service demande d'abord à l'autre, et ne change ses propres données qu'en dernier.

| Panne | Ce qui se passe |
|---|---|
| B ne répond pas, l'agent affecte une équipe | message d'erreur, le signalement reste « Nouveau » |
| B ne répond pas, un citoyen déclare un problème | le signalement est enregistré et il attend |
| A ne répond pas, le chef termine une intervention | message d'erreur, l'intervention reste « En cours » |
| B a créé l'intervention, mais sa réponse arrive trop tard | le signalement reste « Nouveau » ; si on recommence, B renvoie la même intervention, il n'y en a pas deux |

## Pas encore fait

Les services ne vérifient pas encore **qui** les appelle : c'est l'étape suivante, avec les jetons JWT.

## Installer

Dans la console MySQL, une seule fois :

```sql
source C:/wamp64/www/signalville_services/sql/comptes.sql
source C:/wamp64/www/signalville_services/service_a/sql/service_a.sql
source C:/wamp64/www/signalville_services/service_b/sql/service_b.sql
```

Puis ouvrir `http://localhost/signalville_services/`.
