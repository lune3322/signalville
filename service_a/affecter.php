<?php
// L'operation commune : le service A demande au service B de creer une intervention

// Renvoie le code de la reponse de B : 201 (ou 200) si une equipe est partie
function demanderIntervention($pdo, $signalement, $equipe_id = null)
{
    // SERVICE B : on envoie seulement ce qu'il faut pour aller reparer (pas le citoyen, ni la description)
    $reponse = appeler("POST", SERVICE_B . "interventions", [
        "signalement_id" => $signalement["id"],
        "titre"          => $signalement["titre"],
        "adresse"        => $signalement["adresse"],
        "categorie"      => $signalement["categorie"],
        "equipe_id"      => $equipe_id // null : B choisit lui-meme une equipe de cette specialite
    ]);

    // SERVICE A : B a reussi, donc le signalement passe "En cours". Sinon il reste "Nouveau"
    if ($reponse["code"] == 201 || $reponse["code"] == 200) {
        $sql  = "UPDATE signalement SET statut = 'En cours' WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute(["id" => $signalement["id"]]);
    }
    return $reponse["code"];
}

// Le plus ancien signalement qui attend dans cette categorie (premier arrive, premier servi)
function plusAncien($pdo, $categorie)
{
    $sql = "SELECT id, titre, adresse, categorie FROM signalement
            WHERE categorie = :categorie AND statut = 'Nouveau'
            ORDER BY id LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(["categorie" => $categorie]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
