-- =========================================================
-- BiblioUniv - Base de donnees MySQL / MariaDB
-- Conforme au schema minimal de l'enonce de la micro-interrogation
-- Encodage : UTF-8
-- Comptes de test :
-- Administrateur : admin@bibliouniv.dz / Admin@123
-- Etudiants     : etudiant1@bibliouniv.dz a etudiant5@bibliouniv.dz
-- Mot de passe commun : Etudiant@123
-- IMPORTANT : changer ces mots de passe apres les tests.
-- =========================================================

CREATE DATABASE IF NOT EXISTS bibliouniv
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE bibliouniv;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS messages;
DROP TABLE IF EXISTS emprunts;
DROP TABLE IF EXISTS reservations;
DROP TABLE IF EXISTS livres;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS utilisateurs;
SET FOREIGN_KEY_CHECKS = 1;

-- 1. Utilisateurs : etudiants et administrateur
CREATE TABLE utilisateurs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    matricule VARCHAR(30) NOT NULL UNIQUE,
    groupe VARCHAR(30) NOT NULL,
    email VARCHAR(190) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('etudiant', 'admin') NOT NULL DEFAULT 'etudiant',
    actif TINYINT(1) NOT NULL DEFAULT 1,
    date_inscription DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- 2. Categories
CREATE TABLE categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(120) NOT NULL UNIQUE,
    description TEXT NULL
) ENGINE=InnoDB;

-- 3. Livres
CREATE TABLE livres (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    titre VARCHAR(200) NOT NULL,
    auteur VARCHAR(150) NOT NULL,
    editeur VARCHAR(150) NOT NULL,
    annee SMALLINT UNSIGNED NULL,
    isbn VARCHAR(20) NULL UNIQUE,
    resume TEXT NULL,
    couverture VARCHAR(255) NULL,
    nb_exemplaires INT UNSIGNED NOT NULL DEFAULT 1,
    nb_disponibles INT UNSIGNED NOT NULL DEFAULT 1,
    categorie_id INT UNSIGNED NOT NULL,
    date_ajout DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_livres_categories
      FOREIGN KEY (categorie_id) REFERENCES categories(id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT chk_livres_stock
      CHECK (nb_disponibles <= nb_exemplaires)
) ENGINE=InnoDB;

-- 4. Reservations
CREATE TABLE reservations (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    livre_id INT UNSIGNED NOT NULL,
    date_reservation DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
     statut ENUM(
    'en_attente',
    'validee',
    'refusee',
    'annulee',
    'empruntee'
) NOT NULL DEFAULT 'en_attente',
    CONSTRAINT fk_reservations_utilisateurs
      FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_reservations_livres
      FOREIGN KEY (livre_id) REFERENCES livres(id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_reservations_statut (statut),
    INDEX idx_reservations_utilisateur (utilisateur_id)
) ENGINE=InnoDB;

-- 5. Emprunts
CREATE TABLE emprunts (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT UNSIGNED NOT NULL,
    livre_id INT UNSIGNED NOT NULL,
    date_emprunt DATE NOT NULL,
    date_retour_prevue DATE NOT NULL,
    date_retour_effective DATE NULL,
    statut ENUM('en_cours', 'rendu', 'en_retard')
      NOT NULL DEFAULT 'en_cours',
    CONSTRAINT fk_emprunts_utilisateurs
      FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_emprunts_livres
      FOREIGN KEY (livre_id) REFERENCES livres(id)
      ON UPDATE CASCADE ON DELETE RESTRICT,
    INDEX idx_emprunts_statut (statut),
    INDEX idx_emprunts_utilisateur (utilisateur_id)
) ENGINE=InnoDB;

-- 6. Messages du formulaire de contact
CREATE TABLE messages (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(150) NOT NULL,
    email VARCHAR(190) NOT NULL,
    sujet VARCHAR(200) NOT NULL,
    message TEXT NOT NULL,
    date_envoi DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    lu TINYINT(1) NOT NULL DEFAULT 0,
    INDEX idx_messages_lu (lu)
) ENGINE=InnoDB;

-- =========================================================
-- DONNEES DE TEST
-- =========================================================

INSERT INTO utilisateurs
(nom, prenom, matricule, groupe, email, mot_de_passe, role, actif)
VALUES
('Administrateur', 'Bibliotheque', 'ADMIN001', 'Administration',
 'admin@bibliouniv.dz',
 '$2y$12$bTCmmuELwXZYQiIwrmeZ/OgzO/xFRBjHIaAbN1EjmcaY8reic..BG',
 'admin', 1),
('Benali', 'Amine', '20260001', '3ISIL-G1',
 'etudiant1@bibliouniv.dz',
 '$2y$12$0yJTnyBnEKIU9oW9.eatGde5nXpYBqWSLt9CvuTBP4HE./XeB3kXlW',
 'etudiant', 1),
('Mansouri', 'Lina', '20260002', '3ISIL-G1',
 'etudiant2@bibliouniv.dz',
 '$2y$12$0yJTnyBnEKIU9oW9.eatGde5nXpYBqWSLt9CvuTBP4HE./XeB3kXlW',
 'etudiant', 1),
('Khelifi', 'Yacine', '20260003', '3ISIL-G2',
 'etudiant3@bibliouniv.dz',
 '$2y$12$0yJTnyBnEKIU9oW9.eatGde5nXpYBqWSLt9CvuTBP4HE./XeB3kXlW',
 'etudiant', 1),
('Bouzid', 'Sara', '20260004', '3ISIL-G2',
 'etudiant4@bibliouniv.dz',
 '$2y$12$0yJTnyBnEKIU9oW9.eatGde5nXpYBqWSLt9CvuTBP4HE./XeB3kXlW',
 'etudiant', 1),
('Rahmani', 'Ilyes', '20260005', '3ISIL-G3',
 'etudiant5@bibliouniv.dz',
 '$2y$12$0yJTnyBnEKIU9oW9.eatGde5nXpYBqWSLt9CvuTBP4HE./XeB3kXlW',
 'etudiant', 1);

INSERT INTO categories (nom, description) VALUES
('Programmation', 'Langages de programmation et developpement logiciel.'),
('Reseaux', 'Reseaux informatiques, protocoles et telecommunications.'),
('Bases de donnees', 'Conception, administration et exploitation des bases de donnees.'),
('Systemes', 'Systemes d exploitation et architecture des ordinateurs.'),
('Genie logiciel', 'Methodes, modelisation, tests et gestion de projets logiciels.');

INSERT INTO livres
(titre, auteur, editeur, annee, isbn, resume, couverture,
 nb_exemplaires, nb_disponibles, categorie_id)
VALUES
('Introduction a Python', 'Mark Lutz', 'O Reilly', 2013, '9781449355739',
 'Introduction au langage Python et a ses principaux concepts.', 'assets/img/books/python.jpg', 3, 2, 1),
('Apprendre Java', 'Herbert Schildt', 'McGraw-Hill', 2018, '9781260440232',
 'Les bases du langage Java et de la programmation orientee objet.', 'assets/img/books/java.jpg', 3, 3, 1),
('Clean Code', 'Robert C. Martin', 'Prentice Hall', 2008, '9780132350884',
 'Principes et bonnes pratiques pour produire du code lisible.', 'assets/img/books/clean-code.jpg', 3, 3, 1),
('The C Programming Language', 'Brian W. Kernighan', 'Prentice Hall', 1988, '9780131103627',
 'Reference classique du langage C.', 'assets/img/books/c-language.jpg', 3, 3, 1),
('PHP et MySQL', 'Luke Welling', 'Addison-Wesley', 2016, '9780133039990',
 'Developpement web dynamique avec PHP et MySQL.', 'assets/img/books/php-mysql.jpg', 3, 3, 1),
('Computer Networking', 'James Kurose', 'Pearson', 2016, '9780133594140',
 'Principes des reseaux informatiques.', 'assets/img/books/networking.jpg', 3, 2, 2),
('TCP IP Illustrated', 'W. Richard Stevens', 'Addison-Wesley', 1994, '9780201633467',
 'Etude detaillee de la suite de protocoles TCP IP.', 'assets/img/books/tcp-ip.jpg', 3, 3, 2),
('Reseaux informatiques', 'Andrew Tanenbaum', 'Pearson', 2011, '9780132126953',
 'Architecture et fonctionnement des reseaux.', 'assets/img/books/reseaux.jpg', 3, 3, 2),
('Network Security Essentials', 'William Stallings', 'Pearson', 2016, '9780134527338',
 'Notions essentielles de securite des reseaux.', 'assets/img/books/network-security.jpg', 3, 3, 2),
('CCNA Routing and Switching', 'Wendell Odom', 'Cisco Press', 2016, '9781587205804',
 'Preparation aux notions de routage et commutation.', 'assets/img/books/ccna.jpg', 3, 3, 2),
('Database System Concepts', 'Abraham Silberschatz', 'McGraw-Hill', 2019, '9780078022159',
 'Concepts fondamentaux des systemes de bases de donnees.', 'assets/img/books/database-concepts.jpg', 3, 2, 3),
('SQL in 10 Minutes', 'Ben Forta', 'Sams', 2019, '9780135182796',
 'Apprentissage pratique du langage SQL.', 'assets/img/books/sql.jpg', 3, 3, 3),
('Learning MySQL', 'Seyed Tahaghoghi', 'O Reilly', 2007, '9780596008642',
 'Conception et administration avec MySQL.', 'assets/img/books/mysql.jpg', 3, 3, 3),
('Fundamentals of Database Systems', 'Ramez Elmasri', 'Pearson', 2015, '9780133970777',
 'Modelisation et conception des bases de donnees.', 'assets/img/books/fundamentals-db.jpg', 3, 3, 3),
('SQL and Relational Theory', 'C. J. Date', 'O Reilly', 2015, '9781449316402',
 'Fondements theoriques des bases relationnelles.', 'assets/img/books/relational-theory.jpg', 3, 3, 3),
('Operating System Concepts', 'Abraham Silberschatz', 'Wiley', 2018, '9781119456339',
 'Principes des systemes d exploitation.', 'assets/img/books/os-concepts.jpg', 3, 2, 4),
('Modern Operating Systems', 'Andrew Tanenbaum', 'Pearson', 2014, '9780133591620',
 'Etude des systemes modernes.', 'assets/img/books/modern-os.jpg', 3, 3, 4),
('Computer Organization', 'Carl Hamacher', 'McGraw-Hill', 2012, '9780073380650',
 'Organisation et architecture des ordinateurs.', 'assets/img/books/computer-organization.jpg', 3, 3, 4),
('Software Engineering', 'Ian Sommerville', 'Pearson', 2015, '9780133943030',
 'Methodes et processus du genie logiciel.', 'assets/img/books/software-engineering.jpg', 3, 2, 5),
('UML Distilled', 'Martin Fowler', 'Addison-Wesley', 2003, '9780321193681',
 'Introduction pratique a la modelisation UML.', 'assets/img/books/uml-distilled.jpg', 3, 3, 5);

-- Quelques reservations de demonstration
INSERT INTO reservations (utilisateur_id, livre_id, date_reservation, statut) VALUES
(2, 2, NOW() - INTERVAL 1 DAY, 'en_attente'),
(3, 3, NOW() - INTERVAL 2 DAY, 'en_attente'),
(4, 4, NOW() - INTERVAL 3 DAY, 'refusee');

-- Emprunts : deux retards au minimum, et un emprunt en cours.
-- La disponibilite des livres 1, 6 et 11 est deja reduite a 2 sur 3.
INSERT INTO emprunts
(utilisateur_id, livre_id, date_emprunt, date_retour_prevue, date_retour_effective, statut)
VALUES
(2, 1, CURDATE() - INTERVAL 30 DAY, CURDATE() - INTERVAL 16 DAY, NULL, 'en_retard'),
(3, 6, CURDATE() - INTERVAL 25 DAY, CURDATE() - INTERVAL 11 DAY, NULL, 'en_retard'),
(4, 11, CURDATE() - INTERVAL 4 DAY, CURDATE() + INTERVAL 10 DAY, NULL, 'en_cours');

INSERT INTO messages (nom, email, sujet, message, lu) VALUES
('Test Visiteur', 'visiteur@example.com', 'Question sur les horaires',
 'Bonjour, quels sont les horaires de la bibliotheque ?', 0),
('Etudiant Demo', 'demo@example.com', 'Disponibilite',
 'Je souhaite connaitre les disponibilites des ouvrages.', 1);
