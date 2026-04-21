<?php
session_start();
include('config.php');
include('fonctions.php');

header('Content-Type: application/json');

// Vérifier si l'utilisateur est connecté
if (!isLoggedIn()) {
    echo json_encode(['success' => false, 'message' => 'Vous devez être connecté pour ajouter des favoris']);
    exit();
}

// Vérifier les paramètres
if (!isset($_POST['produit_id'])) {
    echo json_encode(['success' => false, 'message' => 'Paramètre manquant']);
    exit();
}

$produit_id = (int)$_POST['produit_id'];
$client_id = $_SESSION['user_id'];

if ($produit_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Donnée invalide']);
    exit();
}

if (!$pdo) {
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit();
}

// Vérifier si le produit existe
$stmt = $pdo->prepare("SELECT id FROM produits WHERE id = ? AND statut = 'disponible'");
$stmt->execute([$produit_id]);
if (!$stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Produit non disponible']);
    exit();
}

// Vérifier si déjà dans les favoris
$stmt = $pdo->prepare("SELECT id FROM favoris WHERE client_id = ? AND produit_id = ?");
$stmt->execute([$client_id, $produit_id]);
if ($stmt->fetch()) {
    echo json_encode(['success' => false, 'message' => 'Produit déjà dans les favoris']);
    exit();
}

// Ajouter aux favoris
$stmt = $pdo->prepare("INSERT INTO favoris (client_id, produit_id) VALUES (?, ?)");
if ($stmt->execute([$client_id, $produit_id])) {
    echo json_encode(['success' => true, 'message' => 'Produit ajouté aux favoris']);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de l\'ajout aux favoris']);
}
?>
