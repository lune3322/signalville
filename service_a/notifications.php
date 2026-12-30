<?php
// Route /api/notifications : seulement pour le citoyen. Son numero est dans le jeton (sub)
autoriser($utilisateur, ["citoyen"]);

// GET /api/notifications : ses notifications pas encore vues
if ($methode == "GET") {
    $sql  = "SELECT * FROM notification WHERE utilisateur_id = :id AND lu = 0 ORDER BY id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $utilisateur["sub"]]);
    repondre(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

// PUT /api/notifications : elles sont vues (bouton "J'ai vu")
if ($methode == "PUT") {
    $sql  = "UPDATE notification SET lu = 1 WHERE utilisateur_id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $utilisateur["sub"]]);
    repondre(200, ["message" => "Notifications vues."]);
}
?>
