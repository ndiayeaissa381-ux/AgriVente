<?php
session_start();
include('config.php');
include('fonctions.php');

header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Vous devez être connecté pour ajouter des produits au panier']);
    exit();
}

// Vérifier les paramètres
if (!isset($_POST['produit_id']) || !isset($_POST['quantite'])) {
    echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
    exit();
}

$produit_id = (int)$_POST['produit_id'];
$quantite = (float)$_POST['quantite'];
$client_id = $_SESSION['user_id'];

// Valider les données
if ($produit_id <= 0 || $quantite <= 0) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit();
}

if (!$pdo) {
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit();
}

// Ajouter au panier
if (ajouterAuPanier($pdo, $client_id, $produit_id, $quantite)) {
    echo json_encode(['success' => true, 'message' => 'Produit ajouté au panier avec succès']);
} else {
    echo json_encode(['success' => false, 'message' => 'Impossible d\'ajouter ce produit au panier (stock insuffisant ou produit indisponible)']);
}
?>
