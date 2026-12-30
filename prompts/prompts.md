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

## 30/12/2026
9. « jai remarque que les chefs dequipe ne pourront pas voir qui sont dans leurs equipes est ce un probleme », puis « mais si meme le membre doit se connecter »
   Résultat : un profil « membre » ajouté, puis retiré
10. « enlve ce point du membre on verra plus tard »
    Résultat : retour aux 3 profils (citoyen, chef, agent)
11. « cest quoi la page sun signalement avec commentaire », puis « Effectuez l'étape 2, puis arrêtez-vous : Page d'un signalement avec ses commentaires »
    Résultat : `signalement.php` et `addCommentaire.php` créés ; `citoyen.php`, `agent.php` et `css/style.css` modifiés (failles IDOR, XSS et CSRF laissées pour la démonstration)
