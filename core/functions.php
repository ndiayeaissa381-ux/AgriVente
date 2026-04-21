<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/database.php';

// Fonctions de sécurité
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function validateEmail($email) {
    return filter_var($email, FILTER_VALIDATE_EMAIL);
}

function validatePassword($password) {
    return strlen($password) >= 8;
}

function hashPassword($password) {
    return password_hash($password, HASH_ALGO, HASH_OPTIONS);
}

function verifyPassword($password, $hash) {
    return password_verify($password, $hash);
}

// Fonctions de session
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        session_set_cookie_params(SESSION_LIFETIME, SESSION_PATH, SESSION_DOMAIN);
        session_start();
    }
}

function isLoggedIn() {
    startSession();
    return isset($_SESSION['user_id']);
}

function getUserRole() {
    return $_SESSION['role'] ?? null;
}

function getUserId() {
    return $_SESSION['user_id'] ?? null;
}

function requireAuth($role = null) {
    if (!isLoggedIn()) {
        header('Location: /login');
        exit();
    }
    
    if ($role && getUserRole() !== $role) {
        header('Location: /dashboard');
        exit();
    }
}

// Messages flash
function setFlash($type, $message) {
    startSession();
    $_SESSION['flash'][$type] = $message;
}

function getFlash($type) {
    startSession();
    $message = $_SESSION['flash'][$type] ?? null;
    unset($_SESSION['flash'][$type]);
    return $message;
}

function hasFlash($type) {
    startSession();
    return isset($_SESSION['flash'][$type]);
}

// Fonctions de formatage
function formatPrix($prix) {
    return number_format($prix, 0, ',', ' ') . ' FCFA';
}

function formatDate($date, $format = 'd/m/Y H:i') {
    return date($format, strtotime($date));
}

function formatRelativeTime($date) {
    $timestamp = strtotime($date);
    $diff = time() - $timestamp;
    
    if ($diff < 60) {
        return 'À l\'instant';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return "Il y a $minutes minute" . ($minutes > 1 ? 's' : '');
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return "Il y a $hours heure" . ($hours > 1 ? 's' : '');
    } else {
        $days = floor($diff / 86400);
        return "Il y a $days jour" . ($days > 1 ? 's' : '');
    }
}

// Fonctions de base de données
function getProduits($pdo, $filters = []) {
    $sql = "
        SELECT p.*, a.nom_ferme, u.nom as agriculteur_nom, u.prenom as agriculteur_prenom, c.nom as categorie_nom 
        FROM produits p 
        JOIN agriculteurs a ON p.agriculteur_id = a.id 
        JOIN utilisateurs u ON a.utilisateur_id = u.id 
        JOIN categories c ON p.categorie_id = c.id 
        WHERE p.statut = 'disponible' AND p.stock_disponible > 0
    ";
    
    $params = [];
    
    if (!empty($filters['categorie'])) {
        $sql .= " AND c.nom = :categorie";
        $params[':categorie'] = $filters['categorie'];
    }
    
    if (!empty($filters['search'])) {
        $sql .= " AND (p.nom LIKE :search OR p.description LIKE :search)";
        $params[':search'] = '%' . $filters['search'] . '%';
    }
    
    if (!empty($filters['prix_min'])) {
        $sql .= " AND p.prix_unitaire >= :prix_min";
        $params[':prix_min'] = $filters['prix_min'];
    }
    
    if (!empty($filters['prix_max'])) {
        $sql .= " AND p.prix_unitaire <= :prix_max";
        $params[':prix_max'] = $filters['prix_max'];
    }
    
    if (!empty($filters['bio'])) {
        $sql .= " AND p.is_bio = :bio";
        $params[':bio'] = true;
    }
    
    $sql .= " ORDER BY p.created_at DESC";
    
    if (!empty($filters['limit'])) {
        $sql .= " LIMIT :limit";
        $params[':limit'] = (int)$filters['limit'];
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    return $stmt->fetchAll();
}

function getCategories($pdo) {
    return $pdo->fetchAll("SELECT * FROM categories ORDER BY nom");
}

function getPanier($pdo, $client_id) {
    $sql = "
        SELECT p.*, pan.quantite, pan.prix_unitaire as panier_prix, a.nom_ferme 
        FROM panier pan 
        JOIN produits p ON pan.produit_id = p.id 
        JOIN agriculteurs a ON p.agriculteur_id = a.id 
        WHERE pan.client_id = :client_id
    ";
    
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->execute();
    
    return $stmt->fetchAll();
}

function getPanierTotal($pdo, $client_id) {
    $sql = "SELECT SUM(quantite * prix_unitaire) as total FROM panier WHERE client_id = :client_id";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':client_id', $client_id);
    $stmt->execute();
    
    return $stmt->fetch()['total'] ?? 0;
}

function ajouterAuPanier($pdo, $client_id, $produit_id, $quantite) {
    // Vérifier le stock
    $produit = $pdo->fetch("SELECT stock_disponible, prix_unitaire FROM produits WHERE id = :id AND statut = 'disponible'", [':id' => $produit_id]);
    
    if (!$produit || $produit['stock_disponible'] < $quantite) {
        return false;
    }
    
    // Vérifier si déjà dans le panier
    $existing = $pdo->fetch("SELECT id, quantite FROM panier WHERE client_id = :client_id AND produit_id = :produit_id", [
        ':client_id' => $client_id,
        ':produit_id' => $produit_id
    ]);
    
    if ($existing) {
        $nouvelle_quantite = $existing['quantite'] + $quantite;
        if ($nouvelle_quantite > $produit['stock_disponible']) {
            return false;
        }
        
        return $pdo->update('panier', ['quantite' => $nouvelle_quantite], 'id = :id', [':id' => $existing['id']]);
    } else {
        return $pdo->insert('panier', [
            'client_id' => $client_id,
            'produit_id' => $produit_id,
            'quantite' => $quantite,
            'prix_unitaire' => $produit['prix_unitaire']
        ]);
    }
}

// Fonctions de notification
function sendNotification($user_id, $message, $type = 'info') {
    $db = Database::getInstance();
    return $db->insert('notifications', [
        'user_id' => $user_id,
        'message' => $message,
        'type' => $type,
        'is_read' => false,
        'created_at' => date('Y-m-d H:i:s')
    ]);
}

function getUnreadNotifications($pdo, $user_id) {
    return $pdo->fetchAll("
        SELECT * FROM notifications 
        WHERE user_id = :user_id AND is_read = false 
        ORDER BY created_at DESC 
        LIMIT 10
    ", [':user_id' => $user_id]);
}

// Fonctions de validation
function validateRequired($data, $required) {
    $errors = [];
    
    foreach ($required as $field) {
        if (empty($data[$field])) {
            $errors[$field] = "Le champ $field est requis";
        }
    }
    
    return $errors;
}

function validateFile($file, $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp']) {
    $errors = [];
    
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = "Erreur lors du téléchargement du fichier";
        return $errors;
    }
    
    if (!in_array($file['type'], $allowedTypes)) {
        $errors[] = "Type de fichier non autorisé";
    }
    
    if ($file['size'] > MAX_FILE_SIZE) {
        $errors[] = "Le fichier est trop volumineux (max " . (MAX_FILE_SIZE / 1024 / 1024) . "MB)";
    }
    
    return $errors;
}

// Fonctions utilitaires
function generateReference($prefix = 'CMD') {
    return $prefix . '-' . date('Y') . '-' . str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
}

function slugify($text) {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9]+/', '-', $text);
    return trim($text, '-');
}

function debug($var) {
    if (DEBUG_MODE) {
        echo '<pre>';
        var_dump($var);
        echo '</pre>';
    }
}
?>
