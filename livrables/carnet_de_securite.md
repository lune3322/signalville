# Carnet de sécurité — SignalVille

Groupe 6, USTHB. Une fiche par vulnérabilité : risque, démonstration, analyse, correction, vérification, références.

Les attaques sont faites uniquement sur notre propre application, en local. Deux versions servent aux démonstrations :

- **vulnérable** : `http://localhost/signalville/` (branche `main`)
- **corrigée** : `http://localhost/signalville_securise/` (branche `securise`)

Dans la version corrigée, chaque correction est précédée d'un commentaire `CORRECTION ...` dans le code. Les captures sont dans le dossier `captures`.

---

## Fiche 1 — Injection SQL

**Risque et contexte.** La barre de recherche de l'espace citoyen (`citoyen.php`) cherche un mot dans les signalements. Dans la version vulnérable, le mot tapé est collé directement dans la requête SQL :

```php
$sql = "SELECT * FROM signalement
        WHERE citoyen_id = $id AND CONCAT(titre, ' ', adresse) LIKE '%$mot%'";
$stmt = $pdo->query($sql);
```

Un attaquant peut donc écrire du SQL dans le champ et le faire exécuter par la base.

**Démonstration.** Connecté en `citoyen1`, on cherche :

```
' OR 1=1 #
```

La condition `1=1` est toujours vraie et `#` met la fin de la requête en commentaire : citoyen1 voit alors les signalements de **tous** les citoyens, pas seulement les siens.

Pire, avec une requête `UNION`, on lit une autre table :

```
zzz' UNION SELECT id, email, '', profil, mot_de_passe, '', '', '', '' FROM utilisateur #
```

Le tableau affiche alors les **emails et les mots de passe hachés de tous les comptes** (capture `01_injection_sql_vulnerable.jpg`). Les hachages peuvent ensuite être attaqués hors ligne. La même technique permet aussi de modifier la base (`UPDATE`, `DROP`).

**Analyse.** L'erreur est de construire une requête en collant une donnée de l'utilisateur dedans. La base ne fait plus la différence entre la requête prévue et le texte ajouté : le texte devient des instructions.

**Solution.** On utilise une requête préparée : la structure de la requête est envoyée d'abord avec un trou `:mot`, puis la valeur est donnée séparément. Elle reste alors une simple donnée.

```php
// CORRECTION INJECTION SQL
$sql  = "SELECT * FROM signalement
         WHERE citoyen_id = :id AND CONCAT(titre, ' ', adresse) LIKE :mot";
$stmt = $pdo->prepare($sql);
$stmt->execute(["id" => $_SESSION["id"], "mot" => "%" . $mot . "%"]);
```

**Vérification.** Sur la version corrigée, la même recherche `' OR 1=1 #` renvoie « Aucun signalement trouvé » : le texte est cherché tel quel, il n'y a pas de signalement qui le contient (capture `04_injection_sql_corrigee.jpg`). L'attaque `UNION` ne renvoie rien non plus.

**Référence.** OWASP Top 10 : A03:2021 – Injection.

---

## Fiche 2 — Cross-Site Scripting (XSS)

**Risque et contexte.** Un citoyen peut écrire un commentaire sur un signalement. Dans la version vulnérable, ce commentaire est réaffiché tel quel :

```php
<p class="texte"><?php echo $row["contenu"]; ?></p>
```

Si le commentaire contient du code HTML ou JavaScript, le navigateur l'exécute chez toutes les personnes qui lisent la page (XSS stocké).

**Démonstration.** On poste comme commentaire :

```html
<mark>PIRATE</mark><script>document.body.style.border='6px solid red'</script>
```

À l'affichage, le mot « PIRATE » apparaît surligné en jaune et le script s'exécute : le `<mark>` et le `<script>` ont été interprétés comme du code, pas montrés comme du texte (capture `03_xss_vulnerable.jpg`). Un vrai attaquant mettrait un script qui vole le cookie de session ou agit à la place de la victime.

**Analyse.** Le texte tapé par l'utilisateur est inséré dans la page sans transformation. Les caractères `<` et `>` gardent leur sens de balises HTML.

**Solution.** On transforme ces caractères avec `htmlspecialchars` avant de les afficher : `<` devient `&lt;`, `>` devient `&gt;`. Le navigateur les montre alors comme du texte. On l'applique partout où une donnée tapée est affichée (titre, description, adresse, prénom, commentaire, message de notification).

```php
// CORRECTION XSS
<p class="texte"><?php echo htmlspecialchars($row["contenu"]); ?></p>
```

**Vérification.** Sur la version corrigée, le même commentaire s'affiche en toutes lettres `<mark>PIRATE</mark> <script>...</script>` : rien ne s'exécute (capture `05_xss_corrigee.jpg`).

**Référence.** OWASP Top 10 : A03:2021 – Injection (Cross-Site Scripting).

---

## Fiche 3 — Cross-Site Request Forgery (CSRF)

**Risque et contexte.** Quand un citoyen est connecté, son navigateur envoie son cookie de session à chaque demande à SignalVille. Dans la version vulnérable, le formulaire de commentaire n'a aucune preuve que la demande vient bien du site. Un autre site peut donc envoyer ce formulaire à la place de l'utilisateur connecté.

**Démonstration.** La page `demo/attaque_csrf.html` joue le rôle du site d'un pirate (capture `07_csrf_page_pirate.jpg`). Elle affiche un bouton « Recevoir mon cadeau », mais derrière se cache un formulaire qui poste un commentaire vers SignalVille. Si la victime, connectée dans un autre onglet, clique sur le bouton, un commentaire est publié **en son nom**, sans qu'elle l'ait voulu. Contre la version vulnérable, le commentaire est bien enregistré.

**Analyse.** Le serveur accepte n'importe quelle demande qui arrive avec un cookie de session valide, même si elle n'a pas été lancée depuis une page du site.

**Solution.** On ajoute un jeton secret, différent pour chaque session, dans un champ caché de chaque formulaire. Le serveur vérifie ce jeton avant d'agir. Un autre site ne connaît pas le jeton, donc sa demande est refusée. On ajoute aussi `SameSite=Lax` sur le cookie (voir fiche 4).

```php
// CORRECTION CSRF (csrf.php)
function verifierJeton() {
    if (!isset($_SESSION["jeton"]) || !isset($_POST["jeton"])
        || !hash_equals($_SESSION["jeton"], $_POST["jeton"])) {
        http_response_code(403);
        echo "Demande refusée : le jeton de sécurité est absent ou faux.";
        exit;
    }
}
```

Le jeton est vérifié dans les cinq actions : déclarer, commenter, affecter, terminer et marquer les notifications vues.

**Vérification.** Sur la version corrigée, le même bouton du pirate renvoie « Demande refusée : le jeton de sécurité est absent ou faux. Rien n'a été changé. » (403), et aucun commentaire n'est enregistré (capture `08_csrf_corrigee.jpg`).

**Référence.** OWASP Top 10 : A01:2021 – Broken Access Control (CSRF).

---

## Fiche 4 — Contrôle d'accès défaillant (IDOR)

**Risque et contexte.** Un signalement s'ouvre par son numéro dans l'adresse : `signalement.php?id=3`. Dans la version vulnérable, la page ne vérifie pas que le signalement appartient au citoyen connecté.

**Démonstration.** Connecté en `citoyen1` (qui possède les signalements 1 et 2), on change l'adresse en `signalement.php?id=3`. La page affiche « Fuite d'eau », qui appartient à `citoyen2` (capture `02_idor_vulnerable.jpg`). En changeant le numéro, un citoyen lit les signalements des autres. Le même défaut sur `addCommentaire.php` permet de commenter le signalement d'autrui.

**Analyse.** L'application vérifie que l'utilisateur est connecté, mais pas qu'il a le droit d'accéder à **cet objet précis**. C'est une référence directe à un objet non sécurisée (IDOR).

**Solution.** Après avoir chargé le signalement, on vérifie son propriétaire : un citoyen n'a accès qu'à ses propres signalements, l'agent les voit tous. Sinon, on fait comme si le signalement n'existait pas.

```php
// CORRECTION IDOR
if ($signalement && $_SESSION["profil"] == "citoyen"
    && $signalement["citoyen_id"] != $_SESSION["id"]) {
    $signalement = false; // traité comme inexistant
}
```

Dans la version distribuée, cette vérification est faite par le **service** lui-même (`service_a/acces.php`), à partir du numéro contenu dans le jeton JWT signé : même en appelant l'API directement, on ne peut pas tricher.

**Vérification.** Sur la version corrigée, `citoyen1` qui demande `signalement.php?id=3` est renvoyé vers son propre espace et ne voit que ses signalements 1 et 2 (capture `06_idor_corrigee.jpg`). La tentative de commenter le signalement 3 est refusée de la même façon.

**Référence.** OWASP Top 10 : A01:2021 – Broken Access Control (IDOR).

---

## Protections complémentaires (phase 2)

Au-delà des quatre failles, l'énoncé demande trois protections de base.

**Hachage des mots de passe.** À l'inscription, le mot de passe est haché avec `password_hash` (bcrypt) ; à la connexion, `password_verify` compare sans jamais déchiffrer. La base ne contient donc aucun mot de passe en clair : c'est pour cela que l'attaque `UNION` de la fiche 1 n'expose que des hachages, pas les vrais mots de passe.

**Limitation des essais de connexion.** Chaque essai raté est noté dans la table `tentative` (email, date). Au-delà de 5 essais ratés en 15 minutes pour un email, la connexion est refusée, même avec le bon mot de passe. On compte dans la base et non dans la session, pour qu'effacer ses cookies ne remette pas le compteur à zéro. Limite connue : quelqu'un peut bloquer volontairement le compte d'un autre ; c'est pourquoi le blocage ne dure que 15 minutes.

**Protection des sessions.** Le cookie de session est `HttpOnly` (illisible en JavaScript, donc à l'abri d'un vol par XSS) et `SameSite=Lax` (non envoyé depuis un autre site, ce qui renforce la protection CSRF). L'identifiant de session est régénéré à la connexion (`session_regenerate_id`), et la session expire après 30 minutes sans activité.

**Référence.** OWASP Top 10 : A07:2021 – Identification and Authentication Failures.

---

## Sécurité de la phase 3 (JWT)

Dans la version distribuée, le site et les deux services sont séparés. Pour qu'un service sache **qui** l'appelle, chaque demande porte un jeton JWT signé.

À chaque demande, le service vérifie dans l'ordre : la **signature** (HMAC-SHA256 avec une clé secrète commune), l'**expiration** (jeton valable 5 minutes), l'**audience** (le jeton d'un citoyen ne marche que sur le service A), puis le **profil** (a-t-il le droit d'utiliser cette route ?). Le numéro de la personne vient toujours du jeton signé, jamais d'un paramètre : on ne peut pas se faire passer pour quelqu'un d'autre.

La page `demo/test_jwt.php` lance 13 essais (jeton absent, signature modifiée, clé différente, « alg none », jeton expiré, mauvaise audience, mauvais profil, accès au signalement d'autrui) : tous sont refusés avec le bon code (401 ou 403), et les bons jetons sont acceptés (capture `09_jwt_test.jpg`).

Limite connue : le site et les deux services partagent la même clé secrète. Si l'un est compromis, il peut fabriquer des jetons pour les autres. Une amélioration serait une clé par service, avec signature asymétrique (RS256).

**Référence.** OWASP Top 10 : A01:2021 – Broken Access Control ; A02:2021 – Cryptographic Failures.
