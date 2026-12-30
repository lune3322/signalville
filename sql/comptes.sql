-- LE SITE : a lancer UNE SEULE FOIS pour creer la base des comptes
-- (les signalements sont dans la base du service A, les equipes dans celle du service B)

SET NAMES utf8mb4;                                          -- pour les accents
CREATE DATABASE signalville_comptes CHARACTER SET utf8mb4;  -- pour les accents
USE signalville_comptes;

/* Les comptes. profil = citoyen, chef ou agent */
CREATE TABLE utilisateur (id INT PRIMARY KEY AUTO_INCREMENT,
                          nom VARCHAR(50),
                          prenom VARCHAR(50),
                          email VARCHAR(100),
                          mot_de_passe VARCHAR(255),
                          profil VARCHAR(20));

/* Les mots de passe faux : une ligne par essai rate. DATETIME = la date et l'heure */
CREATE TABLE tentative (id INT PRIMARY KEY AUTO_INCREMENT,
                        email VARCHAR(100),
                        date_tentative DATETIME);

/* Donnees fictives. Mot de passe de tous les comptes : Test1234 (hache) */
INSERT INTO utilisateur VALUES(1, 'Alpha', 'Amine', 'citoyen1@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'citoyen');
INSERT INTO utilisateur VALUES(2, 'Beta', 'Lina', 'citoyen2@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'citoyen');
INSERT INTO utilisateur VALUES(3, 'Gamma', 'Karim', 'chef1@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'chef');
INSERT INTO utilisateur VALUES(4, 'Delta', 'Sara', 'chef2@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'chef');
INSERT INTO utilisateur VALUES(5, 'Epsilon', 'Nadia', 'agent@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'agent');
