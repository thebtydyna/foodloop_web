-- FoodLoop : base de données MySQL
CREATE DATABASE IF NOT EXISTS foodloop_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE foodloop_db;

DROP TABLE IF EXISTS livraison;
DROP TABLE IF EXISTS commande;
DROP TABLE IF EXISTS plat;
DROP TABLE IF EXISTS restaurant;
DROP TABLE IF EXISTS utilisateur;

CREATE TABLE utilisateur (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    mot_de_passe VARCHAR(255) NOT NULL,
    role ENUM('admin','livreur') NOT NULL DEFAULT 'livreur',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE restaurant (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(80) NOT NULL,
    email VARCHAR(120) NULL,
    telephone VARCHAR(20) NOT NULL,
    adresse VARCHAR(160) NOT NULL,
    description VARCHAR(300) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE plat (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    nom VARCHAR(80) NOT NULL,
    categorie ENUM('Entrée','Plat','Dessert','Boisson') NOT NULL,
    prix DECIMAL(8,2) NOT NULL,
    description VARCHAR(250) NULL,
    disponibilite ENUM('Disponible','Indisponible') NOT NULL DEFAULT 'Disponible',
    CONSTRAINT fk_plat_restaurant FOREIGN KEY (restaurant_id) REFERENCES restaurant(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE commande (
    id INT AUTO_INCREMENT PRIMARY KEY,
    restaurant_id INT NOT NULL,
    client VARCHAR(80) NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    statut ENUM('En attente','Confirmée','En préparation','Prête','Refusée') NOT NULL DEFAULT 'En attente',
    date_commande DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_commande_restaurant FOREIGN KEY (restaurant_id) REFERENCES restaurant(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE livraison (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    livreur_id INT NULL,
    adresse VARCHAR(160) NOT NULL,
    statut ENUM('À assigner','En cours','Livrée','Annulée') NOT NULL DEFAULT 'À assigner',
    date_livraison DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_livraison_commande FOREIGN KEY (commande_id) REFERENCES commande(id) ON DELETE CASCADE,
    CONSTRAINT fk_livraison_livreur FOREIGN KEY (livreur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Données de démonstration
-- Compte administrateur : admin@foodloop.tn / Admin123
INSERT INTO utilisateur (nom, email, mot_de_passe, role) VALUES
('Administrateur', 'admin@foodloop.tn', '$2y$12$w4G9YOtMJNvKXmfraP6yI.BsAG80empTj8m4Wmqt/QAbiRV.RGc3C', 'admin'),
('Ali Ben Salah', 'ali.livreur@foodloop.tn', '$2y$12$w4G9YOtMJNvKXmfraP6yI.BsAG80empTj8m4Wmqt/QAbiRV.RGc3C', 'livreur'),
('Sonia Trabelsi', 'sonia.livreur@foodloop.tn', '$2y$12$w4G9YOtMJNvKXmfraP6yI.BsAG80empTj8m4Wmqt/QAbiRV.RGc3C', 'livreur');

INSERT INTO restaurant (nom, email, telephone, adresse, description) VALUES
('Dar Zitouna', 'contact@darzitouna.tn', '+216 71 000 111', '12 rue de la Médina, Tunis', 'Cuisine tunisienne traditionnelle.'),
('Pizza Bella', 'info@pizzabella.tn', '+216 73 222 333', 'Avenue Habib Bourguiba, Monastir', 'Pizzas au feu de bois et pâtes fraîches.'),
('Sushi Corniche', NULL, '+216 73 444 555', 'Corniche de Monastir', 'Sushis et spécialités japonaises.');

INSERT INTO plat (restaurant_id, nom, categorie, prix, description, disponibilite) VALUES
(1, 'Salade méchouia', 'Entrée', 6.50, 'Poivrons et tomates grillés.', 'Disponible'),
(1, 'Couscous à l''agneau', 'Plat', 18.00, 'Semoule, légumes et agneau.', 'Disponible'),
(1, 'Makroudh', 'Dessert', 4.00, 'Pâtisserie aux dattes.', 'Disponible'),
(2, 'Pizza Margherita', 'Plat', 12.50, 'Tomate, mozzarella, basilic.', 'Disponible'),
(2, 'Tiramisu', 'Dessert', 7.00, NULL, 'Indisponible'),
(3, 'Plateau maki', 'Plat', 24.00, '12 pièces assorties.', 'Disponible'),
(3, 'Thé vert glacé', 'Boisson', 5.00, NULL, 'Disponible');

INSERT INTO commande (restaurant_id, client, montant, statut) VALUES
(1, 'Mohamed Gharbi', 24.50, 'Confirmée'),
(2, 'Amira Jlassi', 12.50, 'En attente'),
(3, 'Karim Mejri', 29.00, 'Prête');

INSERT INTO livraison (commande_id, livreur_id, adresse, statut) VALUES
(1, 2, '5 rue des Jasmins, Monastir', 'En cours'),
(2, NULL, '8 avenue de la République, Sousse', 'À assigner'),
(3, 3, 'Résidence Les Pins, Monastir', 'Livrée');
