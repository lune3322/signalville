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

## Les jetons JWT

Chaque demande contient un jeton, sauf `GET /compteurs` :

```
Authorization: Bearer entête.contenu.signature
```

| Champ du contenu | Sens |
|---|---|
| `sub` | qui appelle : le numéro du compte, ou `service_a` / `service_b` |
| `prenom`, `profil` | citoyen, chef, agent ou service |
| `aud` | les services où ce jeton marche |
| `exp` | l'heure d'expiration, 5 minutes après la création |

| Qui | `aud` : où il a accès |
|---|---|
| citoyen | A seulement |
| chef | B seulement |
| agent | A et B |
| service A | B seulement |
| service B | A seulement |

À chaque demande, le service vérifie dans l'ordre : la **signature** (HS256, avec la clé secrète), l'**expiration**, l'**audience**, puis si le **profil** a droit à cette route. Le numéro de la personne vient toujours du jeton signé, jamais des paramètres : on ne peut pas se faire passer pour quelqu'un d'autre.

La clé est dans `secret.php`, qui n'est pas sur GitHub. Page de démonstration : `demo/test_jwt.php`.

## Codes d'état

| Code | Sens |
|---|---|
| 200 | la demande a réussi |
| 201 | la ligne est créée |
| 400 | il manque un champ, ou une valeur est fausse |
| 401 | pas de jeton, ou jeton faux ou expiré : on ne sait pas qui appelle |
| 403 | jeton correct, mais ce service ou cette route n'est pas pour ce profil |
| 404 | cette ligne ou cette route n'existe pas |
| 405 | cette méthode n'existe pas sur cette route |
| 409 | impossible dans l'état actuel (équipe occupée, déjà terminé...) |
| 500 | erreur dans le service |
| 503 | la base, ou l'autre service, ne répond pas |

## Service A : `http://localhost/signalville_services/service_a/api/`

| Méthode et route | Paramètres | Réponse | Erreurs | Qui a le droit |
|---|---|---|---|---|
| `GET /signalements` | `mot` (facultatif) | 200, la liste | | citoyen (les siens), agent (tous) |
| `GET /signalements/3` | | 200, un signalement | 404 | citoyen (les siens), agent (tous) |
| `POST /signalements` | `titre`, `description`, `categorie`, `adresse`, `photo` (facultatif) | 201, `id` | 400 | citoyen |
| `PUT /signalements/3` | `statut` : « En cours » ou « Résolu » | 200 | 400, 404 | **service B** |
| `GET /attente` | `categorie` | 200, le plus ancien signalement « Nouveau » | 404 : personne n'attend | **service B** |
| `POST /affectations` | `signalement_id`, `equipe_id` | 201, `resultat` : ok | 400, 404, 409, 503 : B ne répond pas | agent |
| `GET /commentaires` | `signalement_id` | 200, la liste | 404 | citoyen (ses signalements), agent |
| `POST /commentaires` | `contenu`, `signalement_id` | 201, `id` | 400, 404 | citoyen (ses signalements), agent |
| `GET /compteurs` | | 200, le nombre de signalements par statut | | tout le monde, sans jeton |
| `GET /notifications` | | 200, les siennes, pas encore vues | | citoyen |
| `PUT /notifications` | | 200, elles sont vues | | citoyen |

## Service B : `http://localhost/signalville_services/service_b/api/`

| Méthode et route | Paramètres | Réponse | Erreurs | Qui a le droit |
|---|---|---|---|---|
| `GET /equipes` | | 200, la liste | | chef (les siennes), agent (toutes) |
| `GET /interventions` | `signalement_id` (facultatif, pour l'agent) | 200, la liste | | chef (celles de ses équipes), agent (toutes) |
| `POST /interventions` | `signalement_id`, `titre`, `adresse`, `categorie`, `equipe_id` (facultatif : sans lui, B choisit l'équipe) | 201, `id` (200 si elle existe déjà) | 400, 404, 409 : équipe occupée | **service A** |
| `PUT /interventions/3` | `statut` : « Terminée » | 200, `resultat` : ok ou suivant | 400, 404, 409, 503 : A ne répond pas | chef (celles de ses équipes) |
| `GET /notifications` | | 200, les siennes, pas encore vues | | chef |
| `PUT /notifications` | | 200, elles sont vues | | chef |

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

## Installer

1. Dans la console MySQL, une seule fois :

```sql
source C:/wamp64/www/signalville_services/sql/comptes.sql
source C:/wamp64/www/signalville_services/service_a/sql/service_a.sql
source C:/wamp64/www/signalville_services/service_b/sql/service_b.sql
```

2. Créer la clé secrète, une seule fois : ouvrir `http://localhost/signalville_services/generer_secret.php`
3. Ouvrir `http://localhost/signalville_services/`
