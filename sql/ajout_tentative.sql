-- SignalVille : ajoute les essais de connexion rates a une base QUI EXISTE DEJA
-- A lancer UNE SEULE FOIS. Pour une nouvelle base, signalville.sql suffit.

USE signalville;

/* Les mots de passe faux : une ligne par essai rate. DATETIME = la date et l'heure */
CREATE TABLE tentative (id INT PRIMARY KEY AUTO_INCREMENT,
                        email VARCHAR(100),
                        date_tentative DATETIME);
