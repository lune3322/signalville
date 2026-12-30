<?php
// Affectation automatique : premier arrive, premier servi, dans chaque categorie.
// Cette fonction est appelee a 2 moments :
//   - addSignalement.php       : un nouveau signalement arrive
//   - terminerIntervention.php : une equipe redevient libre
// Elle renvoie true si une equipe est partie, sinon false.

// require_once : comme require, mais le fichier est charge une seule fois
require_once "notification.php";

function affecterAutomatiquement($pdo, $categorie)
{
    try {
        // 1. MODULE B : une equipe libre de cette specialite
        $sql = "SELECT id, nom, chef_id FROM equipe
                WHERE specialite = :categorie AND etat = 'Disponible'
                ORDER BY id LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["categorie" => $categorie]);
        $equipe = $stmt->fetch(PDO::FETCH_ASSOC);

        // 2. MODULE A : le plus ancien signalement qui attend dans cette categorie
        // ORDER BY id : le plus petit id est arrive en premier. LIMIT 1 : on en prend un seul
        $sql = "SELECT id, titre FROM signalement
                WHERE categorie = :categorie AND statut = 'Nouveau'
                ORDER BY id LIMIT 1";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["categorie" => $categorie]);
        $signalement = $stmt->fetch(PDO::FETCH_ASSOC);

        // Pas d'equipe libre, ou personne n'attend : rien a faire
        if (!$equipe || !$signalement) {
            return false;
        }

        // 3. MODULE B : creer l'intervention, l'equipe devient occupee
        $sql = "INSERT INTO intervention (signalement_id, equipe_id, statut, date_debut)
                VALUES (:signalement_id, :equipe_id, 'En cours', CURDATE())";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["signalement_id" => $signalement["id"], "equipe_id" => $equipe["id"]]);

        $sql  = "UPDATE equipe SET etat = 'Occupée' WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["id" => $equipe["id"]]);

        // 4. MODULE A : le module B a reussi, donc le signalement passe "En cours"
        $sql  = "UPDATE signalement SET statut = 'En cours' WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["id" => $signalement["id"]]);

        // 5. Prevenir le chef de cette equipe
        $message = "Nouvelle tâche pour " . $equipe["nom"] . " : « " . $signalement["titre"] . " ».";
        envoyerNotification($pdo, $equipe["chef_id"], $message, $signalement["id"]);

        return true;

    } catch (PDOException $e) {
        // Module en panne : le signalement reste "Nouveau", l'agent pourra l'affecter a la main
        return false;
    }
}
?>
