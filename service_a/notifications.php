<?php
// Route /api/notifications

// GET /api/notifications?utilisateur_id=1 : ses notifications pas encore vues
if ($methode == "GET") {
    $sql  = "SELECT * FROM notification WHERE utilisateur_id = :id AND lu = 0 ORDER BY id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $_GET["utilisateur_id"] ?? 0]);
    repondre(200, $stmt->fetchAll(PDO::FETCH_ASSOC));
}

// PUT /api/notifications?utilisateur_id=1 : elles sont vues (bouton "J'ai vu")
if ($methode == "PUT") {
    $sql  = "UPDATE notification SET lu = 1 WHERE utilisateur_id = :id";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["id" => $_GET["utilisateur_id"] ?? 0]);
    repondre(200, ["message" => "Notifications vues."]);
}
?>
