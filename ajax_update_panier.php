<?php
session_start();
include('config.php');
include('fonctions.php');

header('Content-Type: application/json');

redirectIfNotLoggedIn();

if (!isset($_POST['item_id']) || !isset($_POST['quantite'])) {
    echo json_encode(['success' => false, 'message' => 'Paramètres manquants']);
    exit();
}

$item_id = (int)$_POST['item_id'];
$quantite = (float)$_POST['quantite'];
$client_id = $_SESSION['user_id'];

if ($item_id <= 0 || $quantite <= 0) {
    echo json_encode(['success' => false, 'message' => 'Données invalides']);
    exit();
}

if (!$pdo) {
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit();
}

// Vérifier le stock disponible
$sql = "SELECT p.stock_disponible, pan.prix_unitaire 
        FROM panier pan 
        JOIN produits p ON pan.produit_id = p.id 
        WHERE pan.id = :item_id AND pan.client_id = :client_id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);
$stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);
$stmt->execute();
$item = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$item || $quantite > $item['stock_disponible']) {
    echo json_encode(['success' => false, 'message' => 'Stock insuffisant']);
    exit();
}

// Mettre à jour la quantité
$sql = "UPDATE panier SET quantite = :quantite WHERE id = :item_id AND client_id = :client_id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':quantite', $quantite);
$stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);
$stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la mise à jour']);
}
?>
