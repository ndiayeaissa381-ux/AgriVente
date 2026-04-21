-- Base de données AgriVente - Structure complète
CREATE DATABASE IF NOT EXISTS agrivente_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE agrivente_db;

-- Table des utilisateurs
CREATE TABLE utilisateurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(150) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    telephone VARCHAR(20),
    role ENUM('client', 'agriculteur', 'admin') DEFAULT 'client',
    adresse TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    is_active BOOLEAN DEFAULT TRUE
);

-- Table des agriculteurs (extension pour les agriculteurs)
CREATE TABLE agriculteurs (
    id INT AUTO_INCREMENT PRIMARY KEY,
    utilisateur_id INT NOT NULL,
    nom_ferme VARCHAR(150),
    description TEXT,
    localisation VARCHAR(255),
    coordonnees_lat DECIMAL(10, 8),
    coordonnees_lng DECIMAL(11, 8),
    certifications JSON,
    note_moyenne DECIMAL(3,2) DEFAULT 0.00,
    nb_ventes INT DEFAULT 0,
    FOREIGN KEY (utilisateur_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
);

-- Table des catégories de produits
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nom VARCHAR(100) NOT NULL,
    description TEXT,
    icone VARCHAR(50),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Table des produits
CREATE TABLE produits (
    id INT AUTO_INCREMENT PRIMARY KEY,
    agriculteur_id INT NOT NULL,
    categorie_id INT NOT NULL,
    nom VARCHAR(150) NOT NULL,
    description TEXT,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    unite VARCHAR(50) DEFAULT 'kg',
    stock_disponible DECIMAL(10,2) DEFAULT 0,
    image_url VARCHAR(500),
    is_bio BOOLEAN DEFAULT FALSE,
    is_saisonnier BOOLEAN DEFAULT TRUE,
    statut ENUM('disponible', 'rupture', 'indisponible') DEFAULT 'disponible',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (agriculteur_id) REFERENCES agriculteurs(id) ON DELETE CASCADE,
    FOREIGN KEY (categorie_id) REFERENCES categories(id)
);

-- Table du panier
CREATE TABLE panier (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite DECIMAL(10,2) NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
    UNIQUE KEY unique_panier_produit (client_id, produit_id)
);

-- Table des commandes
CREATE TABLE commandes (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    reference VARCHAR(50) UNIQUE NOT NULL,
    montant_total DECIMAL(10,2) NOT NULL,
    statut ENUM('en_attente', 'confirmee', 'preparation', 'prete', 'livree', 'annulee') DEFAULT 'en_attente',
    methode_livraison ENUM('retrait', 'livraison') DEFAULT 'retrait',
    adresse_livraison TEXT,
    frais_livraison DECIMAL(10,2) DEFAULT 0.00,
    date_livraison_souhaitee DATE,
    instructions_livraison TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES utilisateurs(id)
);

-- Table des détails de commande
CREATE TABLE commande_details (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    produit_id INT NOT NULL,
    quantite DECIMAL(10,2) NOT NULL,
    prix_unitaire DECIMAL(10,2) NOT NULL,
    total_ligne DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id)
);

-- Table des paiements
CREATE TABLE paiements (
    id INT AUTO_INCREMENT PRIMARY KEY,
    commande_id INT NOT NULL,
    montant DECIMAL(10,2) NOT NULL,
    methode ENUM('orange_money', 'wave', 'carte', 'especes') NOT NULL,
    reference_transaction VARCHAR(100),
    statut ENUM('en_attente', 'effectue', 'echoue', 'rembourse') DEFAULT 'en_attente',
    date_paiement TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (commande_id) REFERENCES commandes(id)
);

-- Table des messages
CREATE TABLE messages (
    id INT AUTO_INCREMENT PRIMARY KEY,
    expediteur_id INT NOT NULL,
    destinataire_id INT NOT NULL,
    produit_id INT NULL,
    commande_id INT NULL,
    sujet VARCHAR(200),
    contenu TEXT NOT NULL,
    is_lu BOOLEAN DEFAULT FALSE,
    date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (expediteur_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (destinataire_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (produit_id) REFERENCES produits(id),
    FOREIGN KEY (commande_id) REFERENCES commandes(id)
);

-- Table des avis
CREATE TABLE avis (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    agriculteur_id INT NOT NULL,
    produit_id INT NULL,
    commande_id INT NULL,
    note INT NOT NULL CHECK (note >= 1 AND note <= 5),
    commentaire TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (agriculteur_id) REFERENCES agriculteurs(id),
    FOREIGN KEY (produit_id) REFERENCES produits(id),
    FOREIGN KEY (commande_id) REFERENCES commandes(id)
);

-- Table des favoris
CREATE TABLE favoris (
    id INT AUTO_INCREMENT PRIMARY KEY,
    client_id INT NOT NULL,
    produit_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (client_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
    UNIQUE KEY unique_favori (client_id, produit_id)
);

-- Insertion des données initiales
INSERT INTO categories (nom, description, icone) VALUES
('Légumes', 'Légumes frais de saison', 'vegetables'),
('Fruits', 'Fruits juteux et savoureux', 'fruits'),
('Céréales', 'Riz, mil, sorgho et autres céréales', 'grains'),
('Produits laitiers', 'Lait, yaourts, fromages locaux', 'dairy'),
('Volailles', 'Poulets, pintades et autres volailles', 'poultry'),
('Herbes aromatiques', 'Aromates et épices locales', 'herbs');

-- Création d'un compte admin par défaut
INSERT INTO utilisateurs (nom, prenom, email, password, role) VALUES
('Admin', 'AgriVente', 'admin@agrivente.sn', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');
