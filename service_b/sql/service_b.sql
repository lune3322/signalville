-- SERVICE B : a lancer UNE SEULE FOIS pour creer sa base

SET NAMES utf8mb4;                                    -- pour les accents
CREATE DATABASE signalville_b CHARACTER SET utf8mb4;  -- pour les accents
USE signalville_b;

/* Les equipes. etat = Disponible ou Occupée.
   chef_id est le numero du compte : la table des comptes n'est pas dans cette base */
CREATE TABLE equipe (id INT PRIMARY KEY AUTO_INCREMENT,
                     nom VARCHAR(50),
                     specialite VARCHAR(20),
                     etat VARCHAR(20),
                     chef_id INT);

/* Les interventions. statut = En cours ou Terminée. Le titre et l'adresse sont envoyes
   par le service A et copies ici : l'equipe sait ou aller, meme si A est en panne */
CREATE TABLE intervention (id INT PRIMARY KEY AUTO_INCREMENT,
                           signalement_id INT,
                           titre VARCHAR(100),
                           adresse VARCHAR(150),
                           equipe_id INT,
                           statut VARCHAR(20),
                           date_debut DATE,
                           date_fin DATE);

/* Les notifications du chef. lu = 0 (pas encore vue) ou 1 (vue) */
CREATE TABLE notification (id INT PRIMARY KEY AUTO_INCREMENT,
                           message VARCHAR(255),
                           date_creation DATE,
                           lu INT,
                           utilisateur_id INT,
                           signalement_id INT);

/* Donnees fictives */
INSERT INTO equipe VALUES(1, 'Équipe Voirie', 'voirie', 'Disponible', 3);
INSERT INTO equipe VALUES(2, 'Équipe Éclairage', 'eclairage', 'Occupée', 3);
INSERT INTO equipe VALUES(3, 'Équipe Eau', 'eau', 'Disponible', 4);
INSERT INTO equipe VALUES(4, 'Équipe Propreté', 'proprete', 'Disponible', 4);

INSERT INTO intervention VALUES(1, 2, 'Lampadaire cassé', '5 avenue du Parc', 2, 'En cours', '2026-12-27', NULL);
INSERT INTO intervention VALUES(2, 4, 'Poubelles pleines', '20 rue de l''École', 4, 'Terminée', '2026-12-20', '2026-12-20');
