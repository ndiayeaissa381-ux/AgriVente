<?php
include('config.php');

echo "<h1>Configuration de la base de données AgriVente</h1>";

if (!$pdo) {
    echo "<p style='color: red;'>Erreur de connexion à la base de données: " . (DB_ERROR ?? 'Erreur inconnue') . "</p>";
    echo "<p>Veuillez vérifier votre configuration dans config.php</p>";
    exit;
}

echo "<p style='color: green;'>Connexion à la base de données réussie!</p>";

// Vérifier/Créer les tables
$tables = [
    "CREATE TABLE IF NOT EXISTS utilisateurs (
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
    )",
    
    "CREATE TABLE IF NOT EXISTS agriculteurs (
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
    )",
    
    "CREATE TABLE IF NOT EXISTS categories (
        id INT AUTO_INCREMENT PRIMARY KEY,
        nom VARCHAR(100) NOT NULL,
        description TEXT,
        icone VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "CREATE TABLE IF NOT EXISTS produits (
        id INT AUTO_INCREMENT PRIMARY KEY,
        agriculteur_id INT NOT NULL,
        categorie_id INT NOT NULL,
        nom VARCHAR(150) NOT NULL,
        description TEXT,
        prix_unitaire DECIMAL(10,2) NOT NULL,
        unite VARCHAR(50) NOT NULL,
        stock_disponible DECIMAL(10,2) DEFAULT 0,
        image_url VARCHAR(500),
        is_bio BOOLEAN DEFAULT FALSE,
        statut ENUM('disponible', 'indisponible', 'archive') DEFAULT 'disponible',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (agriculteur_id) REFERENCES agriculteurs(id) ON DELETE CASCADE,
        FOREIGN KEY (categorie_id) REFERENCES categories(id) ON DELETE CASCADE
    )",
    
    "CREATE TABLE IF NOT EXISTS panier (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        produit_id INT NOT NULL,
        quantite DECIMAL(10,2) NOT NULL,
        prix_unitaire DECIMAL(10,2) NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
        FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
    )",
    
    "CREATE TABLE IF NOT EXISTS commandes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        montant_total DECIMAL(10,2) NOT NULL,
        statut ENUM('en_attente', 'confirmee', 'preparation', 'prete', 'livree', 'annulee') DEFAULT 'en_attente',
        methode_livraison ENUM('retrait', 'livraison') DEFAULT 'retrait',
        adresse_livraison TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES utilisateurs(id) ON DELETE CASCADE
    )",
    
    "CREATE TABLE IF NOT EXISTS commande_details (
        id INT AUTO_INCREMENT PRIMARY KEY,
        commande_id INT NOT NULL,
        produit_id INT NOT NULL,
        quantite DECIMAL(10,2) NOT NULL,
        prix_unitaire DECIMAL(10,2) NOT NULL,
        FOREIGN KEY (commande_id) REFERENCES commandes(id) ON DELETE CASCADE,
        FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE
    )",
    
    "CREATE TABLE IF NOT EXISTS avis (
        id INT AUTO_INCREMENT PRIMARY KEY,
        agriculteur_id INT NOT NULL,
        client_id INT NOT NULL,
        produit_id INT NULL,
        note INT NOT NULL CHECK (note >= 1 AND note <= 5),
        commentaire TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (agriculteur_id) REFERENCES agriculteurs(id) ON DELETE CASCADE,
        FOREIGN KEY (client_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
        FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE SET NULL
    )",
    
    "CREATE TABLE IF NOT EXISTS favoris (
        id INT AUTO_INCREMENT PRIMARY KEY,
        client_id INT NOT NULL,
        produit_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (client_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
        FOREIGN KEY (produit_id) REFERENCES produits(id) ON DELETE CASCADE,
        UNIQUE KEY unique_favori (client_id, produit_id)
    )"
];

echo "<h2>Création des tables...</h2>";
foreach ($tables as $sql) {
    try {
        $pdo->exec($sql);
        echo "<p style='color: green;'>Table créée avec succès</p>";
    } catch (PDOException $e) {
        echo "<p style='color: orange;'>Attention: " . $e->getMessage() . "</p>";
    }
}

// Insérer les catégories de base
$categories = [
    ['Légumes', 'Légumes frais et de saison', 'vegetables'],
    ['Fruits', 'Fruits frais et juteux', 'fruits'],
    ['Céréales', 'Céréales et dérivés', 'grains'],
    ['Produits laitiers', 'Fromages et produits laitiers', 'dairy'],
    ['Volailles', 'Volailles et viandes', 'meat'],
    ['Herbes aromatiques', 'Herbes et épices', 'herbs']
];

echo "<h2>Insertion des catégories...</h2>";
$stmt = $pdo->prepare("INSERT IGNORE INTO categories (nom, description, icone) VALUES (?, ?, ?)");
foreach ($categories as $cat) {
    if ($stmt->execute($cat)) {
        echo "<p style='color: green;'>Catégorie '{$cat[0]}' insérée</p>";
    }
}

// Créer un administrateur par défaut
$admin_email = 'admin@agrivente.com';
$admin_password = password_hash('admin123', PASSWORD_DEFAULT);

$stmt = $pdo->prepare("INSERT IGNORE INTO utilisateurs (nom, prenom, email, password, role) VALUES (?, ?, ?, ?, 'admin')");
if ($stmt->execute(['Admin', 'System', $admin_email, $admin_password])) {
    echo "<p style='color: green;'>Administrateur créé: admin@agrivente.com / admin123</p>";
} else {
    echo "<p style='color: blue;'>Administrateur déjà existant</p>";
}

echo "<h2>Vérification des tables...</h2>";
$tables_check = ['utilisateurs', 'agriculteurs', 'categories', 'produits', 'panier', 'commandes', 'commande_details', 'avis', 'favoris'];
foreach ($tables_check as $table) {
    $stmt = $pdo->query("SHOW TABLES LIKE '$table'");
    if ($stmt->rowCount() > 0) {
        echo "<p style='color: green;'>Table '$table' existe</p>";
    } else {
        echo "<p style='color: red;'>Table '$table' manquante</p>";
    }
}

echo "<h2>Configuration terminée!</h2>";
echo "<p><a href='index.php'>Aller à l'accueil</a> | <a href='login.php'>Se connecter</a></p>";
?>
