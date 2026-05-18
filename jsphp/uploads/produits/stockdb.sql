-- ============================================================
-- Base de données : stockdb
-- Projet PHP/JS - Gestion de Stock
-- Groupe : Yasmine Abbesi, Salma Khahla, Arij Chaibi
-- ============================================================

CREATE DATABASE IF NOT EXISTS stockdb CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE stockdb;

-- ============================================================
-- Table : utilisateur
-- ============================================================
CREATE TABLE IF NOT EXISTS utilisateur (
  id BIGINT(20) NOT NULL AUTO_INCREMENT,
  nom VARCHAR(255) DEFAULT NULL,
  email VARCHAR(255) NOT NULL,
  password VARCHAR(255) NOT NULL,
  role VARCHAR(255) DEFAULT 'client',
  PRIMARY KEY (id),
  UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO utilisateur (nom, email, password, role) VALUES
('Admin Principal', 'admin@stock.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Yasmine Abbesi', 'yasmine@stock.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Client Test', 'client@stock.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'client');
-- Mot de passe par défaut pour tous : password

-- ============================================================
-- Table : fournisseur
-- ============================================================
CREATE TABLE IF NOT EXISTS fournisseur (
  id BIGINT(20) NOT NULL AUTO_INCREMENT,
  nom VARCHAR(255) NOT NULL,
  email VARCHAR(255) DEFAULT NULL,
  telephone VARCHAR(255) DEFAULT NULL,
  adresse VARCHAR(255) DEFAULT NULL,
  ville VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (id)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO fournisseur (nom, email, telephone, adresse, ville) VALUES
('TechSupply Tunisie', 'contact@techsupply.tn', '71 123 456', 'Rue de la Liberté 12', 'Tunis'),
('MegaStock Pro', 'info@megastock.tn', '73 456 789', 'Avenue Habib Bourguiba 45', 'Sfax'),
('InfoMatériel', 'sales@infomateriel.tn', '78 789 012', 'Rue Ibn Khaldoun 8', 'Sousse');

-- ============================================================
-- Table : produit
-- ============================================================
CREATE TABLE IF NOT EXISTS produit (
  id BIGINT(20) NOT NULL AUTO_INCREMENT,
  nom VARCHAR(255) NOT NULL,
  description VARCHAR(255) DEFAULT NULL,
  prix DOUBLE DEFAULT NULL,
  quantite INT(11) DEFAULT 0,
  categorie VARCHAR(255) DEFAULT NULL,
  seuil_alerte INT(11) DEFAULT 5,
  stock_minimum INT(11) DEFAULT NULL,
  image VARCHAR(255) DEFAULT NULL,
  fournisseur_id BIGINT(20) DEFAULT NULL,
  PRIMARY KEY (id),
  KEY fk_fournisseur (fournisseur_id),
  CONSTRAINT fk_fournisseur FOREIGN KEY (fournisseur_id) REFERENCES fournisseur(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO produit (nom, description, prix, quantite, categorie, seuil_alerte, stock_minimum, fournisseur_id) VALUES
('Ordinateur Portable Dell', 'Dell Inspiron 15 pouces, 8GB RAM, 256GB SSD', 1299.99, 15, 'Informatique', 5, 3, 1),
('Souris Logitech MX', 'Souris sans fil ergonomique', 89.99, 30, 'Périphériques', 10, 5, 1),
('Clavier Mécanique', 'Clavier gaming RGB, switches blue', 149.99, 20, 'Périphériques', 8, 4, 2),
('Écran 24 pouces', 'Moniteur Full HD IPS 24 pouces', 399.99, 8, 'Écrans', 3, 2, 2),
('Câble HDMI 2m', 'Câble HDMI haute vitesse 4K', 19.99, 50, 'Accessoires', 15, 10, 3),
('Disque SSD 1TB', 'Disque SSD Samsung 870 EVO 1TB', 129.99, 4, 'Stockage', 5, 2, 3);

-- ============================================================
-- Table : mouvement
-- ============================================================
CREATE TABLE IF NOT EXISTS mouvement (
  id BIGINT(20) NOT NULL AUTO_INCREMENT,
  produit_id BIGINT(20) NOT NULL,
  type_mouvement VARCHAR(10) NOT NULL COMMENT 'ENTREE ou SORTIE',
  quantite INT(11) NOT NULL,
  date_mouvement DATETIME DEFAULT CURRENT_TIMESTAMP,
  note VARCHAR(255) DEFAULT NULL,
  utilisateur_id BIGINT(20) DEFAULT NULL,
  PRIMARY KEY (id),
  KEY fk_produit_mouvement (produit_id),
  KEY fk_utilisateur_mouvement (utilisateur_id),
  CONSTRAINT fk_produit_mouvement FOREIGN KEY (produit_id) REFERENCES produit(id) ON DELETE CASCADE,
  CONSTRAINT fk_utilisateur_mouvement FOREIGN KEY (utilisateur_id) REFERENCES utilisateur(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO mouvement (produit_id, type_mouvement, quantite, date_mouvement, note, utilisateur_id) VALUES
(1, 'ENTREE', 2, '2026-05-09 16:48:44', 'fournisseur', 1),
(1, 'ENTREE', 3, '2026-05-09 17:45:45', 'fournisseur', 1),
(1, 'SORTIE', 5, '2026-05-09 17:46:11', 'fournisseur', 1),
(1, 'ENTREE', 7, '2026-05-09 17:46:43', 'fournisseur', 1),
(1, 'ENTREE', 10, '2026-05-10 09:51:06', 'fournisseur', 1);