-- SERVICE A : a lancer UNE SEULE FOIS pour creer sa base

SET NAMES utf8mb4;                                    -- pour les accents
CREATE DATABASE signalville_a CHARACTER SET utf8mb4;  -- pour les accents
USE signalville_a;

/* Les signalements. statut = Nouveau, En cours ou Résolu.
   citoyen_id est le numero du compte : la table des comptes n'est pas dans cette base */
CREATE TABLE signalement (id INT PRIMARY KEY AUTO_INCREMENT,
                          titre VARCHAR(100),
                          description VARCHAR(500),
                          categorie VARCHAR(20),
                          adresse VARCHAR(150),
                          photo VARCHAR(255),
                          statut VARCHAR(20),
                          date_creation DATE,
                          citoyen_id INT);

/* Les commentaires. Le prenom et le profil de l'auteur sont copies ici,
   car on ne peut pas faire de JOIN avec une table d'une autre base */
CREATE TABLE commentaire (id INT PRIMARY KEY AUTO_INCREMENT,
                          contenu VARCHAR(500),
                          date_creation DATE,
                          signalement_id INT,
                          auteur_id INT,
                          auteur_prenom VARCHAR(50),
                          auteur_profil VARCHAR(20));

/* Les notifications du citoyen. lu = 0 (pas encore vue) ou 1 (vue) */
CREATE TABLE notification (id INT PRIMARY KEY AUTO_INCREMENT,
                           message VARCHAR(255),
                           date_creation DATE,
                           lu INT,
                           utilisateur_id INT,
                           signalement_id INT);

/* Donnees fictives */
INSERT INTO signalement VALUES(1, 'Nid-de-poule dangereux', 'Un grand trou au milieu de la route.', 'voirie', '12 rue des Oliviers', NULL, 'Nouveau', '2026-12-28', 1);
INSERT INTO signalement VALUES(2, 'Lampadaire cassé', 'La rue est dans le noir depuis 3 jours.', 'eclairage', '5 avenue du Parc', NULL, 'En cours', '2026-12-26', 1);
INSERT INTO signalement VALUES(3, 'Fuite d''eau', 'De l''eau coule sur le trottoir.', 'eau', '8 place du Marché', NULL, 'Nouveau', '2026-12-28', 2);
INSERT INTO signalement VALUES(4, 'Poubelles pleines', 'Les bacs débordent devant l''école.', 'proprete', '20 rue de l''École', NULL, 'Résolu', '2026-12-19', 2);

INSERT INTO commentaire VALUES(1, 'Une équipe a été envoyée.', '2026-12-27', 2, 5, 'Nadia', 'agent');
INSERT INTO commentaire VALUES(2, 'Merci, c''est propre maintenant !', '2026-12-21', 4, 2, 'Lina', 'citoyen');
