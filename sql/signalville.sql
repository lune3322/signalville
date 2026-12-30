-- SignalVille : a lancer UNE SEULE FOIS pour creer la base
-- (commandes du TP7, exercices 4, 6 et 10)

SET NAMES utf8mb4;                                  -- pour les accents
CREATE DATABASE signalville CHARACTER SET utf8mb4;  -- pour les accents
USE signalville;

-- AUTO_INCREMENT : MySQL choisit lui-meme le prochain id

/* Les comptes. profil = citoyen, chef ou agent */
CREATE TABLE utilisateur (id INT PRIMARY KEY AUTO_INCREMENT,
                          nom VARCHAR(50),
                          prenom VARCHAR(50),
                          email VARCHAR(100),
                          mot_de_passe VARCHAR(255),
                          profil VARCHAR(20));

/* MODULE A : les signalements. statut = Nouveau, En cours ou Résolu */
CREATE TABLE signalement (id INT PRIMARY KEY AUTO_INCREMENT,
                          titre VARCHAR(100),
                          description VARCHAR(500),
                          categorie VARCHAR(20),
                          adresse VARCHAR(150),
                          photo VARCHAR(255),
                          statut VARCHAR(20),
                          date_creation DATE,
                          citoyen_id INT);

/* MODULE A : les commentaires */
CREATE TABLE commentaire (id INT PRIMARY KEY AUTO_INCREMENT,
                          contenu VARCHAR(500),
                          date_creation DATE,
                          signalement_id INT,
                          auteur_id INT);

/* Les notifications du citoyen et du chef. lu = 0 (pas encore vue) ou 1 (vue) */
CREATE TABLE notification (id INT PRIMARY KEY AUTO_INCREMENT,
                           message VARCHAR(255),
                           date_creation DATE,
                           lu INT,
                           utilisateur_id INT,
                           signalement_id INT);

/* Les mots de passe faux : une ligne par essai rate. DATETIME = la date et l'heure */
CREATE TABLE tentative (id INT PRIMARY KEY AUTO_INCREMENT,
                        email VARCHAR(100),
                        date_tentative DATETIME);

/* MODULE B : les equipes. etat = Disponible ou Occupée */
CREATE TABLE equipe (id INT PRIMARY KEY AUTO_INCREMENT,
                     nom VARCHAR(50),
                     specialite VARCHAR(20),
                     etat VARCHAR(20),
                     chef_id INT);

/* MODULE B : les interventions. statut = En cours ou Terminée */
CREATE TABLE intervention (id INT PRIMARY KEY AUTO_INCREMENT,
                           signalement_id INT,
                           equipe_id INT,
                           statut VARCHAR(20),
                           date_debut DATE,
                           date_fin DATE);

/* Donnees fictives. Mot de passe de tous les comptes : Test1234 (hache) */
INSERT INTO utilisateur VALUES(1, 'Alpha', 'Amine', 'citoyen1@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'citoyen');
INSERT INTO utilisateur VALUES(2, 'Beta', 'Lina', 'citoyen2@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'citoyen');
INSERT INTO utilisateur VALUES(3, 'Gamma', 'Karim', 'chef1@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'chef');
INSERT INTO utilisateur VALUES(4, 'Delta', 'Sara', 'chef2@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'chef');
INSERT INTO utilisateur VALUES(5, 'Epsilon', 'Nadia', 'agent@signalville.test', '$2y$10$0JBokw6J6mMw7XawW8w7ueK1HuFIrieESrtRlk93h.RrIqGBXnRZm', 'agent');

INSERT INTO signalement VALUES(1, 'Nid-de-poule dangereux', 'Un grand trou au milieu de la route.', 'voirie', '12 rue des Oliviers', NULL, 'Nouveau', '2026-12-28', 1);
INSERT INTO signalement VALUES(2, 'Lampadaire cassé', 'La rue est dans le noir depuis 3 jours.', 'eclairage', '5 avenue du Parc', NULL, 'En cours', '2026-12-26', 1);
INSERT INTO signalement VALUES(3, 'Fuite d''eau', 'De l''eau coule sur le trottoir.', 'eau', '8 place du Marché', NULL, 'Nouveau', '2026-12-28', 2);
INSERT INTO signalement VALUES(4, 'Poubelles pleines', 'Les bacs débordent devant l''école.', 'proprete', '20 rue de l''École', NULL, 'Résolu', '2026-12-19', 2);

INSERT INTO commentaire VALUES(1, 'Une équipe a été envoyée.', '2026-12-27', 2, 5);
INSERT INTO commentaire VALUES(2, 'Merci, c''est propre maintenant !', '2026-12-21', 4, 2);

INSERT INTO equipe VALUES(1, 'Équipe Voirie', 'voirie', 'Disponible', 3);
INSERT INTO equipe VALUES(2, 'Équipe Éclairage', 'eclairage', 'Occupée', 3);
INSERT INTO equipe VALUES(3, 'Équipe Eau', 'eau', 'Disponible', 4);
INSERT INTO equipe VALUES(4, 'Équipe Propreté', 'proprete', 'Disponible', 4);

INSERT INTO intervention VALUES(1, 2, 2, 'En cours', '2026-12-27', NULL);
INSERT INTO intervention VALUES(2, 4, 4, 'Terminée', '2026-12-20', '2026-12-20');
