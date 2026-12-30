# Prompts IA utilisés

**Modèle :** Claude Opus 5.6 (Anthropic)

## 29/12/2026
1. « je vais tenvoyer mes cours et mes tp et lenoncer de mon projet je veux quon commance step by step par les les truc faciles ensuite on avance »
   (avec les PDF des cours et des TP)
2. Lien du dépôt de l'énoncé, puis la description du sujet SignalVille (modules, profils, affectation).
   Résultat : `sql/signalville.sql`
3. « commencons a creer etape par etape cette app »
   Résultat : `bdd.php`, `entete.php`, `index.php`, `connexion.php`, `css/style.css`
4. « je ne veux pas des trucs avancees restons sur du simple »
   Résultat : `sql/signalville.sql` réécrit avec les commandes du TP7
5. « ecris direct dans mon projet dans wamp »
   Résultat : `traiterConnexion.php`, `deconnexion.php`, `citoyen.php`, `chef.php`, `agent.php`
6. « tas mis htmlspecialchars alors que le but est de laisser les failles xss »
   Résultat : `htmlspecialchars` retiré de `citoyen.php`, `chef.php` et `agent.php` (version vulnérable pour la démonstration)
7. « ou se situe la partie ajout des signalement », puis « donne les noms de fichiers que tu vas ajouter ou modifier »
8. « pout cette etape je veux que tu ecrive devant chaque bloc dinstuctions ajoutees un commentaire "debut de yakout " et fait le »
   Résultat : `formSignalement.php`, `addSignalement.php` et le dossier `upload/` créés ; `citoyen.php`, `index.php` et `css/style.css` modifiés
9. (Nawel) « je veux continuer à faire mon projet. du web. [...] Et je veux faire registration, la partie de registration. »
   Résultat : `inscription.php`, `traiterInscription.php`, liens dans `entete.php` et `connexion.php`, styles dans `css/style.css`
10. (Nawel) « Explique-moi étape par étape [...] à chaque modification, écris un commentaire Nawel. [...] Il faut respecter les cours. »
   Résultat : commentaires « Nawel » avec les numéros de slides ; `filter_var`, `mb_strlen`, `maxlength` et `flex-wrap` (hors cours) enlevés

## 30/12/2026
11. « jai remarque que les chefs dequipe ne pourront pas voir qui sont dans leurs equipes est ce un probleme », puis « mais si meme le membre doit se connecter »
   Résultat : un profil « membre » ajouté, puis retiré
12. « enlve ce point du membre on verra plus tard »
    Résultat : retour aux 3 profils (citoyen, chef, agent)
13. « cest quoi la page sun signalement avec commentaire », puis « Effectuez l'étape 2, puis arrêtez-vous : Page d'un signalement avec ses commentaires »
    Résultat : `signalement.php` et `addCommentaire.php` créés ; `citoyen.php`, `agent.php` et `css/style.css` modifiés (failles IDOR, XSS et CSRF laissées pour la démonstration)
14. « Effectuez l'étape 3, puis arrêtez-vous : Affecter une équipe (agent) »
    Résultat : `addIntervention.php` créé ; `signalement.php` et `agent.php` modifiés (équipe disponible, équipe occupée, module B en panne)
15. « Effectuez l'étape 4, puis arrêtez-vous : Bouton « Terminer » (chef) »
    Résultat : `terminerIntervention.php` créé ; `chef.php` modifié (intervention terminée, équipe disponible, signalement résolu)
16. « je veux que tu fasse comme ca rajoute laffectation dans une colonne » (avec une image de la colonne « Équipe »)
    Résultat : colonne « Équipe » dans `agent.php` ; `addIntervention.php` et `css/style.css` modifiés
17. « je veux que des que le chef finie une tache une notif senvoie au citoyen que son probleme est regler laisse lagent mais je veux rendre automatique pour laffectationdes equipes a un signalement [...] par priorites du premier arrivee premier servi selon les categories »
    Résultat : `affectationAuto.php`, `lireNotification.php` et `sql/ajout_notification.sql` créés ; `addSignalement.php`, `terminerIntervention.php`, `citoyen.php`, `chef.php`, `agent.php`, `css/style.css` et `sql/signalville.sql` modifiés
18. « je veux que le chef a chaque fois quil recoit une tache il recoit une notif »
    Résultat : `notification.php` et `mesNotifications.php` créés ; `affectationAuto.php`, `addIntervention.php`, `terminerIntervention.php`, `lireNotification.php`, `citoyen.php` et `chef.php` modifiés
19. « a quoi sertla recherche de signalement », puis « Effectuez l'étape 5, puis arrêtez-vous : Recherche de signalements »
    Résultat : recherche ajoutée dans `citoyen.php` (injection SQL laissée pour la démonstration) et dans `agent.php` (version protégée avec `prepare`) ; `css/style.css` modifié
20. « fait les 4 failles et ecrit un commentaire devant chaque que tu regle ce probleme »
    Résultat : copie du projet dans `signalville_securise` ; `csrf.php` et `demo/attaque_csrf.html` créés ; injection SQL, XSS, CSRF et IDOR corrigées, avec un commentaire « CORRECTION ... » devant chaque correction (`signalville` garde la version vulnérable)
21. « explique la prochaine etape en bref », puis « Effectuez l'étape 1, puis arrêtez-vous : Limiter les essais de connexion et protéger la session »
    Résultat : `session.php` et `sql/ajout_tentative.sql` créés ; 5 essais de connexion maximum en 15 minutes (`traiterConnexion.php`, `connexion.php`, `sql/signalville.sql`) ; déconnexion après 30 minutes et cookie protégé (toutes les pages)
22. « etape 8 » (services REST)
    Résultat : copie du projet dans `signalville_services` ; `service_a/` et `service_b/` créés, chacun avec son API et sa base ; `services.php`, `sql/comptes.sql` et `API.md` créés ; les pages du site demandent leurs données aux services
23. « Effectuez l'étape 1, puis arrêtez-vous : JWT et gestion des pannes »
    Résultat : `jwt.php` (site, service A et service B), `service_a/acces.php`, `service_b/acces.php`, `generer_secret.php`, `.gitignore` et `demo/test_jwt.php` créés ; chaque route des services vérifie le jeton (signature, expiration, audience) et le profil ; `API.md` mis à jour
24. « execute 2 et 3 et 4 » (livrables : README, carnet de securite, rapport)
    Résultat : `README.md`, `livrables/carnet_de_securite.md` (une fiche par faille, avec captures) et `livrables/rapport.md` créés ; captures d'écran des 4 attaques avant/après dans `livrables/captures`
