-- SignalVille : ajoute les notifications a une base QUI EXISTE DEJA
-- A lancer UNE SEULE FOIS. Pour une nouvelle base, signalville.sql suffit.

USE signalville;

/* Les notifications du citoyen et du chef. lu = 0 (pas encore vue) ou 1 (vue) */
CREATE TABLE notification (id INT PRIMARY KEY AUTO_INCREMENT,
                           message VARCHAR(255),
                           date_creation DATE,
                           lu INT,
                           utilisateur_id INT,
                           signalement_id INT);
