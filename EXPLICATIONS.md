# SignalVille — Explications détaillées

Ce fichier explique, étape par étape et en détail, **tout ce qui a été fait pour la sécurité (phase 2) et pour l'architecture distribuée (phase 3)**. Il est écrit pour comprendre et pour pouvoir répondre aux questions à l'oral. Il reprend les choses depuis le début, avec des exemples concrets.

- Le **README** dit comment installer et utiliser le site.
- Le **carnet de sécurité** (dossier `livrables`) est le document officiel, court, une fiche par faille.
- **Ce fichier-ci** est plus long et plus pédagogique : il explique le *pourquoi* de chaque chose.

## Sommaire

1. [Les trois versions du projet](#1-les-trois-versions-du-projet)
2. [Phase 2 — Les 4 failles de sécurité](#2-phase-2--les-4-failles-de-sécurité)
   - [2.1 Injection SQL](#21-injection-sql)
   - [2.2 XSS](#22-xss-cross-site-scripting)
   - [2.3 CSRF](#23-csrf-cross-site-request-forgery)
   - [2.4 IDOR](#24-idor-contrôle-daccès-défaillant)
3. [Phase 2 — Les 3 protections de base](#3-phase-2--les-3-protections-de-base)
   - [3.1 Hachage des mots de passe](#31-hachage-des-mots-de-passe)
   - [3.2 Limitation des essais de connexion](#32-limitation-des-essais-de-connexion)
   - [3.3 Protection des sessions](#33-protection-des-sessions)
4. [Phase 3 — Pourquoi découper en services](#4-phase-3--pourquoi-découper-en-services)
5. [Phase 3 — Comment marche un service REST](#5-phase-3--comment-marche-un-service-rest)
6. [Phase 3 — Les données séparées](#6-phase-3--les-données-séparées)
7. [Phase 3 — L'opération commune (affectation)](#7-phase-3--lopération-commune-affectation)
8. [Phase 3 — La gestion des pannes](#8-phase-3--la-gestion-des-pannes)
9. [Phase 3 — Les jetons JWT](#9-phase-3--les-jetons-jwt)
10. [Récapitulatif des fichiers](#10-récapitulatif-des-fichiers)

---

## 1. Les trois versions du projet

Pour le TP, il y a **trois dossiers**, un par étape. Ils ont le même site de départ, mais pas le même niveau de sécurité.

| Dossier | Branche Git | Ce que c'est |
|---|---|---|
| `signalville` | `main` | version **volontairement vulnérable** (phase 1). Sert à montrer les attaques. |
| `signalville_securise` | `securise` | même site, mais **corrigé** (phase 2). Sert à montrer que les attaques échouent. |
| `signalville_services` | `services` | version **distribuée** en 2 services REST + JWT (phase 3). C'est la version finale. |

Garder la version vulnérable est demandé par l'énoncé : *« Une version volontairement vulnérable est conservée pour les démonstrations. »* Sans elle, on ne pourrait pas montrer la différence avant/après.

Dans le code de la version corrigée, **chaque correction est précédée d'un commentaire** qui commence par `CORRECTION`. Pour les retrouver toutes dans VS Code : **Ctrl + Maj + F**, puis cherche `CORRECTION`.

---

## 2. Phase 2 — Les 4 failles de sécurité

Pour chaque faille, l'énoncé demande 5 étapes : **identifier, démontrer, analyser, corriger, vérifier**. Je suis ce plan à chaque fois.

### 2.1 Injection SQL

**Le problème.** La recherche de signalements construit une requête SQL en **collant directement** le mot tapé par l'utilisateur dedans. Dans `citoyen.php` de la version vulnérable :

```php
// VERSION VULNERABLE
$id  = $_SESSION["id"];
$sql = "SELECT * FROM signalement
        WHERE citoyen_id = $id AND CONCAT(titre, ' ', adresse) LIKE '%$mot%'";
$stmt = $pdo->query($sql);
```

`$mot` vient de l'utilisateur. S'il contient du SQL, ce SQL part dans la requête.

**L'attaque.** Connecté en `citoyen1`, on cherche :

```
' OR 1=1 #
```

La requête devient alors :

```sql
SELECT * FROM signalement
WHERE citoyen_id = 1 AND CONCAT(titre, ' ', adresse) LIKE '%' OR 1=1 #%'
```

Décortiquons :
- Le `'` ferme la chaîne `'%` ouverte par le code.
- `OR 1=1` : comme `1=1` est **toujours vrai**, la condition entière devient vraie pour **toutes** les lignes.
- `#` met tout ce qui suit **en commentaire** (le reste de la requête est ignoré).

Résultat : citoyen1 voit les signalements de **tout le monde**, plus seulement les siens.

Pire, avec `UNION` (qui colle le résultat d'une deuxième requête) :

```
zzz' UNION SELECT id, email, '', profil, mot_de_passe, '', '', '', '' FROM utilisateur #
```

Le tableau affiche les **emails et les mots de passe hachés de tous les comptes** (capture `01_injection_sql_vulnerable.jpg`). Le `UNION` marche parce que la table `signalement` a 9 colonnes : on en remplit 9, en mettant l'email et le hachage aux colonnes qui sont affichées (titre et adresse).

**Pourquoi c'est grave.** On lit une autre table que celle prévue, et la même technique permet aussi de **modifier** la base (`UPDATE`, `DELETE`, `DROP`).

**L'analyse.** L'erreur, c'est de mélanger la **requête** (les instructions) et les **données** (ce que tape l'utilisateur). La base ne voit qu'un seul texte et ne sait plus où est la limite.

**La correction.** On utilise une **requête préparée** : on envoie d'abord la requête avec un trou nommé `:mot`, puis on donne la valeur séparément. La base sait alors que `:mot` est une donnée, jamais du code.

```php
// CORRECTION INJECTION SQL
$sql  = "SELECT * FROM signalement
         WHERE citoyen_id = :id AND CONCAT(titre, ' ', adresse) LIKE :mot";
$stmt = $pdo->prepare($sql);                              // la structure part d'abord
$stmt->execute(["id" => $_SESSION["id"], "mot" => "%" . $mot . "%"]); // la valeur après
```

Maintenant, si on tape `' OR 1=1 #`, la base cherche littéralement un signalement dont le titre contient le texte `' OR 1=1 #`. Il n'y en a pas : « Aucun signalement trouvé » (capture `04_injection_sql_corrigee.jpg`).

**À retenir pour l'oral :** *« `prepare` sépare la requête et la donnée. La donnée tapée reste un simple texte, elle ne peut jamais devenir du SQL. »* Toutes les autres pages du projet utilisaient déjà `prepare` : c'est pour ça que seule la recherche était vulnérable (on l'avait laissée exprès).

### 2.2 XSS (Cross-Site Scripting)

**Le problème.** Un commentaire écrit par un citoyen est **réaffiché tel quel** à tous ceux qui lisent la page. Version vulnérable :

```php
<p class="texte"><?php echo $row["contenu"]; ?></p>
```

Si le commentaire contient du HTML ou du JavaScript, le navigateur l'**exécute**.

**L'attaque.** On poste comme commentaire :

```html
<mark>PIRATE</mark><script>document.body.style.border='6px solid red'</script>
```

À l'affichage, « PIRATE » est surligné en jaune (le `<mark>` a été interprété) et le script s'exécute (capture `03_xss_vulnerable.jpg`). Un vrai attaquant mettrait un script qui **vole le cookie de session** ou agit à la place de la victime. Comme le commentaire est stocké en base, le script se déclenche chez **tous** les lecteurs : c'est du XSS « stocké », le plus dangereux.

**L'analyse.** Les caractères `<` et `>` gardent leur sens de balises HTML quand on les affiche directement. Le navigateur croit que c'est du code à exécuter.

**La correction.** On passe toute donnée tapée par `htmlspecialchars` avant de l'afficher. Cette fonction transforme les caractères spéciaux :
- `<` devient `&lt;`
- `>` devient `&gt;`
- `"` devient `&quot;`

Le navigateur affiche alors ces caractères comme du **texte**, sans les exécuter.

```php
// CORRECTION XSS
<p class="texte"><?php echo htmlspecialchars($row["contenu"]); ?></p>
```

On l'applique **partout** où une donnée tapée est affichée : titre, description, adresse, prénom, commentaire, message de notification, et le mot cherché.

**Vérification.** Le même commentaire s'affiche maintenant en toutes lettres `<mark>PIRATE</mark> <script>...` : rien ne s'exécute (capture `05_xss_corrigee.jpg`).

**À retenir :** *« `htmlspecialchars` transforme `<` et `>` en texte, donc un script ne peut plus s'exécuter. »*

### 2.3 CSRF (Cross-Site Request Forgery)

**Le problème.** Quand tu es connecté, ton navigateur envoie **automatiquement** ton cookie de session à SignalVille, à chaque demande. Le serveur, lui, accepte toute demande qui arrive avec un cookie valide — **même si elle vient d'un autre site**.

**L'attaque.** La page `demo/attaque_csrf.html` joue le rôle du site d'un pirate (capture `07_csrf_page_pirate.jpg`). Elle montre un bouton « Recevoir mon cadeau », mais derrière se cache un formulaire qui poste un commentaire vers SignalVille :

```html
<form action="http://localhost/signalville/addCommentaire.php" method="POST">
    <input type="hidden" name="signalement_id" value="1">
    <input type="hidden" name="contenu" value="Commentaire envoyé par le site du pirate">
    <button type="submit">Recevoir mon cadeau</button>
</form>
```

Si la victime, connectée dans un autre onglet, clique sur le bouton, son navigateur envoie le formulaire **avec son cookie** : un commentaire est publié en son nom, sans qu'elle l'ait voulu.

**L'analyse.** Le serveur n'a aucun moyen de savoir si la demande vient d'**une page de son site** ou d'ailleurs. Le cookie seul ne prouve pas l'origine.

**La correction.** On ajoute un **jeton secret**, différent pour chaque session, dans un champ caché de chaque formulaire. Le serveur vérifie ce jeton avant d'agir. Un autre site **ne connaît pas** ce jeton, donc sa demande est refusée. Le fichier `csrf.php` :

```php
// On fabrique le jeton (une fois par session)
function jetonCsrf() {
    if (!isset($_SESSION["jeton"])) {
        $_SESSION["jeton"] = bin2hex(random_bytes(32)); // 32 octets au hasard
    }
    return $_SESSION["jeton"];
}

// On le vérifie à chaque action
function verifierJeton() {
    if (!isset($_SESSION["jeton"]) || !isset($_POST["jeton"])
        || !hash_equals($_SESSION["jeton"], $_POST["jeton"])) {
        http_response_code(403); // interdit
        echo "Demande refusée : le jeton de sécurité est absent ou faux. Rien n'a été changé.";
        exit;
    }
}
```

Dans chaque formulaire, on ajoute :

```php
<input type="hidden" name="jeton" value="<?php echo jetonCsrf(); ?>">
```

Et au début de chaque page qui agit (déclarer, commenter, affecter, terminer, marquer vu), on appelle `verifierJeton()`.

Petits détails importants :
- `random_bytes(32)` donne un jeton impossible à deviner.
- `hash_equals` compare les deux jetons sans donner d'indice sur le temps de réponse (hors cours, mais c'est la bonne pratique).
- On ne met **pas** de jeton sur la connexion ni l'inscription : à ce moment-là, personne n'est encore connecté, il n'y a pas de session à protéger.

**Vérification.** Le même bouton du pirate renvoie « Demande refusée... Rien n'a été changé. » (403) et aucun commentaire n'est enregistré (capture `08_csrf_corrigee.jpg`).

**À retenir :** *« Un autre site ne connaît pas notre jeton secret, donc il ne peut pas envoyer une demande valide à notre place. »*

### 2.4 IDOR (contrôle d'accès défaillant)

**Le problème.** Un signalement s'ouvre par son numéro dans l'adresse : `signalement.php?id=3`. La version vulnérable vérifie que tu es **connecté**, mais pas que ce signalement est **le tien**.

**L'attaque.** Connecté en `citoyen1` (qui possède les signalements 1 et 2), on change l'adresse en `signalement.php?id=3`. La page affiche « Fuite d'eau », qui appartient à `citoyen2` (capture `02_idor_vulnerable.jpg`). En changeant juste le numéro, un citoyen lit les signalements des autres.

IDOR veut dire **I**nsecure **D**irect **O**bject **R**eference : une référence directe (le numéro) à un objet, sans contrôle.

**L'analyse.** On contrôle l'**authentification** (es-tu connecté ?) mais pas l'**autorisation** (as-tu le droit d'accéder à *cet* objet ?).

**La correction.** Après avoir chargé le signalement, on vérifie son propriétaire. Un citoyen n'a droit qu'aux siens ; l'agent les voit tous. Sinon, on fait **comme si le signalement n'existait pas** (on ne dit pas « interdit », pour ne pas révéler qu'il existe).

```php
// CORRECTION IDOR
if ($signalement && $_SESSION["profil"] == "citoyen"
    && $signalement["citoyen_id"] != $_SESSION["id"]) {
    $signalement = false; // traité comme inexistant -> on renvoie l'utilisateur chez lui
}
```

On met la même vérification sur `addCommentaire.php` (sinon on pourrait commenter le signalement d'autrui).

**Vérification.** `citoyen1` qui demande `signalement.php?id=3` est renvoyé vers son propre espace (capture `06_idor_corrigee.jpg`).

**À retenir :** *« Être connecté ne suffit pas : on vérifie aussi que l'objet demandé appartient bien à la personne. »* En phase 3, cette vérification est faite par le **service** lui-même, à partir du jeton JWT (voir section 9).

---

## 3. Phase 2 — Les 3 protections de base

L'énoncé demande aussi trois protections, en plus des 4 failles.

### 3.1 Hachage des mots de passe

Un mot de passe ne doit **jamais** être stocké en clair : si la base est volée, tous les comptes sont perdus.

- À l'**inscription** (`traiterInscription.php`), on hache avec `password_hash` (algorithme bcrypt) :
  ```php
  $hachage = password_hash($mot_de_passe, PASSWORD_DEFAULT);
  ```
- À la **connexion** (`traiterConnexion.php`), on compare avec `password_verify`, qui ne déchiffre jamais :
  ```php
  if (password_verify($mot_de_passe, $utilisateur["mot_de_passe"])) { ... }
  ```

C'est pour ça que l'attaque `UNION` de la section 2.1 n'expose que des **hachages** (`$2y$10$...`), pas les vrais mots de passe. Un hachage bcrypt est très lent à casser.

### 3.2 Limitation des essais de connexion

Sans limite, un pirate peut essayer des milliers de mots de passe (attaque « par force brute »).

Notre solution (`traiterConnexion.php`) : chaque essai raté est noté dans une table `tentative` (email + date). Avant de vérifier le mot de passe, on compte les essais ratés des 15 dernières minutes :

```php
$sql = "SELECT COUNT(*) AS total FROM tentative
        WHERE email = :email AND date_tentative > NOW() - INTERVAL 15 MINUTE";
// ... si total >= 5 -> connexion refusée, même avec le bon mot de passe
```

Points importants :
- On compte **dans la base**, pas dans la session. Sinon, il suffirait au pirate d'effacer ses cookies pour repartir à zéro.
- Quand la connexion **réussit**, on efface les essais ratés de cet email.
- **Limite connue :** quelqu'un peut bloquer volontairement le compte d'un autre en ratant 5 fois sa connexion. C'est pour ça que le blocage ne dure que 15 minutes. (Bon à dire à l'oral : on connaît la limite de notre solution.)

### 3.3 Protection des sessions

La session, c'est ce qui te garde connecté. Il faut la protéger de trois façons (fichier `session.php`, utilisé par toutes les pages à la place de `session_start()`) :

```php
session_name("SIGNALVILLE_SECURISE");
session_set_cookie_params(["httponly" => true, "samesite" => "Lax"]);
$duree = 30 * 60;                           // 30 minutes
ini_set("session.gc_maxlifetime", $duree);
session_start();
```

- **`httponly`** : le cookie de session devient **illisible en JavaScript**. Donc même un script XSS ne peut pas le voler.
- **`samesite = Lax`** : le navigateur **n'envoie pas** le cookie quand la demande vient d'un autre site. C'est une deuxième barrière contre le CSRF.
- **Déconnexion automatique** après 30 minutes sans activité : si tu laisses ton PC ouvert, personne ne peut continuer ta session.
- **`session_regenerate_id(true)`** à la connexion (dans `traiterConnexion.php`) : un nouvel identifiant de session est donné, ce qui empêche la « fixation de session ».

---

## 4. Phase 3 — Pourquoi découper en services

Jusqu'à la phase 2, tout était dans **une seule application** et **une seule base**. La phase 3 demande de couper en **deux services indépendants**, chacun avec sa propre base, qui se parlent par le réseau.

Pourquoi faire ça ? Dans la vraie vie, ça permet :
- de faire évoluer le module A sans toucher au module B ;
- de mettre les deux services sur des machines différentes ;
- de donner à chaque service seulement les données dont il a besoin.

On a donc maintenant **trois bases** :

| Base | Contenu | Utilisée par |
|---|---|---|
| `signalville_comptes` | les comptes (`utilisateur`, `tentative`) | le site |
| `signalville_a` | signalements, commentaires, notifications du citoyen | service A |
| `signalville_b` | équipes, interventions, notifications du chef | service B |

**Règle d'or :** un service ne lit **jamais** la base d'un autre. Si A a besoin d'une info de B, il la **demande** à B par son API. C'est le cœur de l'architecture distribuée.

Le schéma :

```
navigateur ──> site (pages PHP, base signalville_comptes)
                 ├── demande ──> service A (base signalville_a)
                 │                   ▲ │
                 │                   │ ▼   A et B se parlent par leurs API
                 └── demande ──> service B (base signalville_b)
```

---

## 5. Phase 3 — Comment marche un service REST

Un service REST, c'est un programme qui répond à des **adresses** (appelées *routes* ou *endpoints*), avec les méthodes HTTP du cours. On a suivi la méthode du chapitre 8 : un `.htaccess`, un routeur, puis un fichier par ressource.

### Les règles REST (du cours)

- Le nom de la route = la ressource, **au pluriel** : `/signalements`, `/equipes`.
- La méthode HTTP dit l'action :
  - `GET` = lire (SELECT)
  - `POST` = créer (INSERT)
  - `PUT` = modifier (UPDATE)
- Le code de réponse dit le résultat : `200` OK, `201` créé, `400` mauvaise demande, `404` introuvable, etc.
- Les données s'échangent en **JSON**.

### Comment une demande circule

Prenons `GET /service_a/api/signalements/3` (lire le signalement n° 3).

1. **`.htaccess`** reçoit l'adresse. Il a une règle de réécriture : toutes les adresses qui commencent par `/api/` sont envoyées vers `routeur.php`. Il bloque aussi l'accès direct aux autres fichiers (on ne peut pas ouvrir `bdd.php` ou un fichier `.sql` depuis le navigateur).

   ```apache
   RewriteRule ^api/ routeur.php [L]
   ```

2. **`routeur.php`** regarde l'adresse et la découpe. Après `/api/`, il lit la ressource (`signalements`) et le numéro (`3`) :

   ```php
   $morceaux  = explode("/", substr($chemin, strpos($chemin, "/api/") + 5));
   $ressource = $morceaux[0];                              // "signalements"
   $id        = isset($morceaux[1]) ? (int) $morceaux[1] : null; // 3
   $methode   = $_SERVER["REQUEST_METHOD"];               // "GET"
   $donnees   = json_decode(file_get_contents("php://input"), true) ?? []; // le JSON reçu
   ```

   Il vérifie que la ressource existe (sinon `404`), vérifie le jeton JWT (section 9), puis charge le fichier de la ressource : `require "signalements.php"`.

3. **`signalements.php`** traite la demande selon la méthode. Pour un `GET` avec un numéro :

   ```php
   if ($methode == "GET" && $id !== null) {
       autoriser($utilisateur, ["citoyen", "agent"]);
       repondre(200, chercherSignalement($pdo, $id, $utilisateur));
   }
   ```

4. **`repondre()`** (dans `outils.php`) renvoie le résultat en JSON avec son code, puis s'arrête :

   ```php
   function repondre($code, $donnees) {
       http_response_code($code);
       echo json_encode($donnees, JSON_UNESCAPED_UNICODE); // garde les accents
       exit;
   }
   ```

### Comment le site appelle un service

Le site (ou un service) utilise **curl** pour envoyer une requête HTTP, exactement comme le ferait un navigateur. C'est la fonction `appeler()` dans `services.php` :

```php
function appeler($methode, $url, $donnees = null) {
    $curl = curl_init($url);
    curl_setopt($curl, CURLOPT_CUSTOMREQUEST, $methode);  // GET, POST ou PUT
    curl_setopt($curl, CURLOPT_RETURNTRANSFER, true);     // récupère la réponse
    curl_setopt($curl, CURLOPT_TIMEOUT, 10);              // délai maximal 10 s
    // ... (ajoute le jeton JWT, voir section 9)
    $texte = curl_exec($curl);
    $code  = curl_getinfo($curl, CURLINFO_HTTP_CODE);
    return ["code" => $code, "donnees" => json_decode($texte, true)];
}
```

`curl` est **hors cours**, donc à bien comprendre pour l'oral : c'est juste PHP qui joue le rôle d'un navigateur pour appeler une autre adresse.

La documentation complète de toutes les routes est dans **`API.md`**.

---

## 6. Phase 3 — Les données séparées

C'est **la vraie difficulté** du distribué, et une bonne question d'oral.

Avant, afficher un commentaire avec le prénom de son auteur était facile : un `JOIN` entre `commentaire` et `utilisateur`. Mais maintenant, les commentaires sont dans la base du service A, et les comptes dans la base du site. **On ne peut plus faire de `JOIN` entre deux bases séparées.**

Notre solution : **copier** l'information utile au moment où on crée la ligne.

- Quand on crée un **commentaire**, on copie le prénom et le profil de l'auteur dedans :

  ```sql
  CREATE TABLE commentaire (... auteur_id INT, auteur_prenom VARCHAR(50), auteur_profil VARCHAR(20));
  ```

- Quand on crée une **intervention**, le service A envoie à B le titre et l'adresse du signalement, et B les copie dans l'intervention. Comme ça, l'équipe sait où aller **même si le service A est en panne**.

Et chaque service n'envoie à l'autre **que le nécessaire**. Quand A demande une équipe à B, il envoie le titre, l'adresse et la catégorie, mais **pas** la description ni le numéro du citoyen : B n'en a pas besoin pour réparer. C'est le principe *« A n'obtient de B que les données nécessaires »* de l'énoncé.

Cette copie de données s'appelle de la **dénormalisation** : on accepte de répéter un peu d'information pour que chaque service soit indépendant.

---

## 7. Phase 3 — L'opération commune (affectation)

C'est l'opération qui touche les deux modules. Elle a lieu à deux moments.

### Quand un citoyen déclare un problème

1. Le site appelle `POST /service_a/api/signalements` : le service A enregistre le signalement.
2. Le service A cherche tout de suite une équipe : il appelle `POST /service_b/api/interventions` (c'est A qui parle à B).
3. Si une équipe de la bonne catégorie est libre, B crée l'intervention, l'équipe devient « Occupée », et prévient son chef.
4. **Seulement si B a réussi**, A passe le signalement à « En cours ».

### Quand l'agent affecte une équipe à la main

Pareil, mais l'agent choisit l'équipe. Le site appelle `POST /service_a/api/affectations`, et A traduit la réponse de B en message pour la page (ok, occupée, déjà, panne).

### La règle de cohérence

**Chaque module demande d'abord à l'autre, et ne change ses propres données qu'en dernier.** Comme ça :
- Si B échoue, A n'a rien changé : le signalement reste « Nouveau ».
- Si A échoue (quand le chef termine), B n'a rien changé : l'intervention reste « En cours ».

C'est ce qui garde les deux bases **cohérentes** même quand quelque chose rate.

### Le premier arrivé, premier servi

Dans chaque catégorie, l'équipe part sur le **plus ancien** signalement qui attend. En SQL, c'est simplement :

```sql
SELECT ... WHERE categorie = :categorie AND statut = 'Nouveau' ORDER BY id LIMIT 1
```

`ORDER BY id` : le plus petit numéro est le plus ancien. `LIMIT 1` : on en prend un seul.

---

## 8. Phase 3 — La gestion des pannes

Comme les services se parlent par le réseau, l'un peut ne pas répondre. L'énoncé demande de gérer ça (délai maximal, message d'erreur, cohérence).

**Le délai maximal** (timeout) : 3 secondes entre services, 10 secondes entre le site et un service. Si le service ne répond pas dans ce temps, curl abandonne et on considère qu'il est en panne.

**Comment on détecte une panne.** Si le service ne répond pas, ou répond une page d'erreur d'Apache (pas du JSON), on met le code à 0 :

```php
$recu = json_decode($texte, true);
if ($recu === null) {   // pas du JSON = ce n'est pas le service qui a répondu
    $code = 0;
}
```

**Les cas gérés** (tous testés en arrêtant un service) :

| Panne | Ce qui se passe |
|---|---|
| B en panne, l'agent affecte | message d'erreur, le signalement reste « Nouveau » |
| B en panne, un citoyen déclare | le signalement est quand même enregistré, il attend |
| A en panne, le chef termine | message d'erreur, l'intervention reste « En cours » |
| B crée l'intervention mais répond trop tard | le signalement reste « Nouveau ». Si on recommence, B renvoie la **même** intervention (il n'y en a pas deux) |

Ce dernier cas est subtil : si A n'a pas reçu la réponse de B et redemande, B pourrait créer **deux** interventions. Pour l'éviter, B vérifie d'abord s'il existe déjà une intervention pour ce signalement, et si oui, renvoie la même. Le numéro du signalement sert de garde-fou.

---

## 9. Phase 3 — Les jetons JWT

Une fois les services séparés, **n'importe qui** pouvait appeler leur API sans être connecté. Il fallait un moyen pour qu'un service sache **qui** l'appelle. C'est le rôle du JWT (**J**SON **W**eb **T**oken).

### Ce qu'est un JWT

C'est un jeton en **trois parties** séparées par des points :

```
entête . contenu . signature
```

- L'**entête** dit l'algorithme (`HS256`).
- Le **contenu** dit qui tu es : ton numéro (`sub`), ton prénom, ton profil, les services autorisés (`aud`), et l'heure d'expiration (`exp`).
- La **signature** est calculée à partir de l'entête, du contenu **et d'une clé secrète**.

**Très important :** tout le monde peut **lire** le contenu d'un JWT (il n'est pas chiffré). Ce qu'on ne peut pas faire sans la clé, c'est le **modifier** : la signature ne collerait plus. C'est pour ça qu'on **ne met jamais de mot de passe** dans un JWT.

Tu peux voir ça en vrai sur la page `demo/test_jwt.php` : elle affiche un jeton et son contenu lisible.

### Comment on fabrique le jeton (`jwt.php`)

```php
function signer($texte) {
    return base64url(hash_hmac("sha256", $texte, SECRET, true)); // SECRET = la clé
}

function creerJwt($id, $prenom, $profil, $audience, $duree = 300) {
    $entete  = ["alg" => "HS256", "typ" => "JWT"];
    $contenu = ["sub" => $id, "prenom" => $prenom, "profil" => $profil,
                "aud" => $audience, "exp" => time() + $duree]; // valable 5 minutes
    $texte = base64url(json_encode($entete)) . "." . base64url(json_encode($contenu));
    return $texte . "." . signer($texte);
}
```

### Les 4 vérifications d'un service (`acces.php`)

Quand un service reçoit une demande, il vérifie le jeton **dans cet ordre** :

1. **La signature.** Le service recalcule la signature avec sa clé. Si quelqu'un a modifié le contenu (par exemple pour se dire « agent »), la signature ne colle plus → `401`.

   ```php
   if (!hash_equals(signer($morceaux[0] . "." . $morceaux[1]), $morceaux[2])) {
       repondre(401, ["erreur" => "La signature du jeton est fausse."]);
   }
   ```

   Astuce de sécurité : on utilise **toujours** HS256, sans regarder ce que dit l'entête. Sinon, un pirate pourrait y écrire « alg: none » (pas de signature) pour passer. C'est une attaque JWT classique, et on s'en protège.

2. **L'expiration.** Un jeton volé ne sert plus après 5 minutes.

   ```php
   if ($contenu["exp"] < time()) {
       repondre(401, ["erreur" => "Le jeton a expiré."]);
   }
   ```

3. **L'audience (`aud`).** Le jeton d'un citoyen est fait pour le service A seulement. Si on l'envoie au service B, B le refuse → `403`.

   ```php
   if (!in_array($service, $contenu["aud"], true)) {
       repondre(403, ["erreur" => "Ce jeton n'est pas fait pour ce service."]);
   }
   ```

4. **Le profil (droit sur la route).** Même avec un bon jeton, le profil doit avoir le droit d'utiliser cette route précise. Un citoyen ne peut pas affecter une équipe.

   ```php
   function autoriser($utilisateur, $profils) {
       if (!in_array($utilisateur["profil"], $profils, true)) {
           repondre(403, ["erreur" => "Votre profil n'a pas le droit de faire cette demande."]);
       }
   }
   ```

### Les audiences (qui a accès à quoi)

| Qui | Audience (`aud`) |
|---|---|
| citoyen | A seulement |
| chef | B seulement |
| agent | A et B |
| service A | B seulement |
| service B | A seulement |

### Comment le jeton voyage

- **Du site vers un service :** quand tu es connecté, le site fabrique un jeton avec ton profil et l'ajoute à la demande, dans l'entête HTTP `Authorization: Bearer <jeton>` (`services.php`).
- **D'un service vers l'autre :** quand A appelle B, A fabrique son propre jeton avec le profil « service ». Comme ça, B sait que c'est le service A qui l'appelle, et pas un pirate (`outils.php`).

### Pourquoi l'IDOR ne marche plus, même sur l'API

En phase 3, le numéro de la personne vient **toujours du jeton signé**, jamais d'un paramètre de l'adresse. Donc on ne peut pas tricher en mettant `?citoyen_id=2` : le service ignore ce paramètre et utilise le `sub` du jeton. C'est le service `chercherSignalement()` qui vérifie le propriétaire :

```php
function chercherSignalement($pdo, $id, $utilisateur) {
    // ... charge le signalement ...
    if (!$signalement || ($utilisateur["profil"] == "citoyen"
        && $signalement["citoyen_id"] != $utilisateur["sub"])) {
        repondre(404, ["erreur" => "Ce signalement n'existe pas."]);
    }
    return $signalement;
}
```

### La clé secrète

La clé est dans `secret.php`, créé une seule fois par `generer_secret.php`. Ce fichier **n'est pas sur GitHub** (il est dans `.gitignore`) : avec lui, on pourrait fabriquer de faux jetons. Chaque ordinateur a sa propre clé.

**Limite connue :** le site et les deux services partagent la **même** clé. Si l'un est piraté, il peut fabriquer des jetons pour les autres. Une amélioration serait une clé par service, avec signature asymétrique (RS256).

### La preuve que tout marche

La page `demo/test_jwt.php` lance **13 essais** : jeton absent, signature modifiée, clé différente, « alg none », jeton expiré, mauvaise audience, mauvais profil, accès au signalement d'autrui. Tous sont refusés avec le bon code (401 ou 403), et les bons jetons sont acceptés (capture `09_jwt_test.jpg`).

---

## 10. Récapitulatif des fichiers

### Phase 2 (dossier `signalville_securise`)

| Fichier | Rôle |
|---|---|
| `csrf.php` | fabrique et vérifie le jeton anti-CSRF |
| `session.php` | démarre la session avec les protections (httponly, samesite, expiration) |
| `traiterConnexion.php` | hachage, limite des essais, régénération de session |
| `citoyen.php`, `signalement.php`, `addCommentaire.php` | corrections injection SQL, XSS, IDOR |
| `sql/ajout_tentative.sql` | la table des essais de connexion |
| `demo/attaque_csrf.html` | la fausse page du pirate pour la démo CSRF |

### Phase 3 (dossier `signalville_services`)

| Fichier | Rôle |
|---|---|
| `services.php` | le site appelle les services (`appeler()`), fabrique le jeton |
| `service_a/` | service A : signalements, commentaires. Routeur, `.htaccess`, un fichier par route |
| `service_b/` | service B : équipes, interventions |
| `jwt.php` | fabrique et signe les jetons (une copie par service + le site) |
| `service_*/acces.php` | vérifie le jeton (signature, expiration, audience) et le profil |
| `generer_secret.php` | crée la clé secrète (à ouvrir une fois) |
| `API.md` | la documentation de toutes les routes |
| `demo/test_jwt.php` | la page qui teste 13 jetons |

### Les livrables (dossier `livrables`)

| Fichier | Rôle |
|---|---|
| `carnet_de_securite.md` | une fiche par faille (document officiel) |
| `rapport.md` | choix d'architecture, difficultés, limites |
| `captures/` | les 9 captures d'écran avant/après |

---

*Document écrit pour comprendre le projet et préparer l'oral. Pour le détail officiel, voir le carnet de sécurité et le rapport dans le dossier `livrables`.*
