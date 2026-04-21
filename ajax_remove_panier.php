<?php
session_start();
include('config.php');
include('fonctions.php');

header('Content-Type: application/json');

redirectIfNotLoggedIn();

if (!isset($_POST['item_id'])) {
    echo json_encode(['success' => false, 'message' => 'Paramètre manquant']);
    exit();
}

$item_id = (int)$_POST['item_id'];
$client_id = $_SESSION['user_id'];

if ($item_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Donnée invalide']);
    exit();
}

if (!$pdo) {
    echo json_encode(['success' => false, 'message' => 'Erreur de connexion à la base de données']);
    exit();
}

// Supprimer l'article du panier
$sql = "DELETE FROM panier WHERE id = :item_id AND client_id = :client_id";
$stmt = $pdo->prepare($sql);
$stmt->bindParam(':item_id', $item_id, PDO::PARAM_INT);
$stmt->bindParam(':client_id', $client_id, PDO::PARAM_INT);

if ($stmt->execute()) {
    echo json_encode(['success' => true]);
} else {
    echo json_encode(['success' => false, 'message' => 'Erreur lors de la suppression']);
}
?>
