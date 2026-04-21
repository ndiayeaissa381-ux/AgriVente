<?php
// Fonctions utilitaires pour AgriVente

function getProduits($pdo, $categorie = null, $limit = 12) {
    $sql = "SELECT p.*, a.nom_ferme, u.nom as agriculteur_nom, c.nom as categorie_nom 
            FROM produits p 
            JOIN agriculteurs a ON p.agriculteur_id = a.id 
            JOIN utilisateurs u ON a.utilisateur_id = u.id 
            JOIN categories c ON p.categorie_id = c.id 
            WHERE p.statut = 'disponible' AND p.stock_disponible > 0";
    
    if ($categorie) {
        $sql .= " AND c.nom = :categorie";
    }
    
    $sql .= " ORDER BY p.created_at DESC LIMIT :limit";
    
    $stmt = $pdo->prepare($sql);
    
    if ($categorie) {
        $stmt->bindParam(':categorie', $categorie);
    }
    $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getCategories($pdo) {
    $sql = "SELECT * FROM categories ORDER BY nom";
    $stmt = $pdo->query($sql);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPanierCount($pdo, $client_id) {
    if (!$client_id) return 0;
    
    $sql = "SELECT SUM(quantite) as total FROM panier WHERE client_id = :client_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'] ?? 0;
}

function getProduitsRecherches($pdo, $terme, $categorie = null, $prix_min = null, $prix_max = null, $bio = null) {
    $sql = "SELECT p.*, a.nom_ferme, u.nom as agriculteur_nom, c.nom as categorie_nom 
            FROM produits p 
            JOIN agriculteurs a ON p.agriculteur_id = a.id 
            JOIN utilisateurs u ON a.utilisateur_id = u.id 
            JOIN categories c ON p.categorie_id = c.id 
            WHERE p.statut = 'disponible' AND p.stock_disponible > 0";
    
    $params = [];
    
    if ($terme) {
        $sql .= " AND (p.nom LIKE :terme OR p.description LIKE :terme)";
        $params[':terme'] = '%' . $terme . '%';
    }
    
    if ($categorie) {
        $sql .= " AND c.nom = :categorie";
        $params[':categorie'] = $categorie;
    }
    
    if ($prix_min !== null) {
        $sql .= " AND p.prix_unitaire >= :prix_min";
        $params[':prix_min'] = $prix_min;
    }
    
    if ($prix_max !== null) {
        $sql .= " AND p.prix_unitaire <= :prix_max";
        $params[':prix_max'] = $prix_max;
    }
    
    if ($bio !== null) {
        $sql .= " AND p.is_bio = :bio";
        $params[':bio'] = $bio;
    }
    
    $sql .= " ORDER BY p.created_at DESC";
    
    $stmt = $pdo->prepare($sql);
    foreach ($params as $key => $value) {
        $stmt->bindValue($key, $value);
    }
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function ajouterAuPanier($pdo, $client_id, $produit_id, $quantite) {
    // Vérifier si le produit existe et est disponible
    $sql = "SELECT stock_disponible, prix_unitaire FROM produits WHERE id = :produit_id AND statut = 'disponible'";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':produit_id', $produit_id);
    $stmt->execute();
    $produit = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$produit || $produit['stock_disponible'] < $quantite) {
        return false;
    }
    
    // Vérifier si le produit est déjà dans le panier
    $sql = "SELECT id, quantite FROM panier WHERE client_id = :client_id AND produit_id = :produit_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->bindParam(':produit_id', $produit_id);
    $stmt->execute();
    
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($existing) {
        // Mettre à jour la quantité
        $nouvelle_quantite = $existing['quantite'] + $quantite;
        if ($nouvelle_quantite > $produit['stock_disponible']) {
            return false;
        }
        
        $sql = "UPDATE panier SET quantite = :quantite WHERE id = :id";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':quantite', $nouvelle_quantite);
        $stmt->bindParam(':id', $existing['id'], PDO::PARAM_INT);
    } else {
        // Ajouter au panier
        $sql = "INSERT INTO panier (client_id, produit_id, quantite, prix_unitaire) 
                VALUES (:client_id, :produit_id, :quantite, :prix_unitaire)";
        $stmt = $pdo->prepare($sql);
        $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
        $stmt->bindParam(':produit_id', $produit_id, PDO::PARAM_INT);
        $stmt->bindParam(':quantite', $quantite);
        $stmt->bindParam(':prix_unitaire', $produit['prix_unitaire']);
    }
    
    return $stmt->execute();
}

function getPanier($pdo, $client_id) {
    $sql = "SELECT p.*, pr.nom, pr.image_url, a.nom_ferme 
            FROM panier p 
            JOIN produits pr ON p.produit_id = pr.id 
            JOIN agriculteurs a ON pr.agriculteur_id = a.id 
            WHERE p.client_id = :client_id";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->execute();
    
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function getPanierTotal($pdo, $client_id) {
    $sql = "SELECT SUM(quantite * prix_unitaire) as total FROM panier WHERE client_id = :client_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
    $stmt->execute();
    
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    return $result['total'] ?? 0;
}

function formatPrix($prix) {
    return number_format($prix, 0, ',', ' ') . ' FCFA';
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function redirectIfNotLoggedIn() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

function redirectIfNotAdmin() {
    if (!isLoggedIn() || getUserRole() !== 'admin') {
        header('Location: login.php');
        exit();
    }
}
?>
