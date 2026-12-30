<?php
// Cette fonction enregistre une notification pour un utilisateur (citoyen ou chef).
// lu = 0 : la notification n'est pas encore vue
function envoyerNotification($pdo, $utilisateur_id, $message, $signalement_id)
{
    // try / catch : une notification ratee ne doit pas bloquer le reste
    try {
        $sql = "INSERT INTO notification (message, date_creation, lu, utilisateur_id, signalement_id)
                VALUES (:message, CURDATE(), 0, :utilisateur_id, :signalement_id)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            "message"        => $message,
            "utilisateur_id" => $utilisateur_id,
            "signalement_id" => $signalement_id
        ]);
    } catch (PDOException $e) {
        // Rien a faire : l'utilisateur verra quand meme le changement dans son tableau
    }
}
?>
