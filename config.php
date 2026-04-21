<?php
// 1. Activation des rapports d'erreurs (pour ne plus avoir de page blanche)
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// 2. Paramètres de connexion
$host = 'localhost';
$dbname = 'agrivente_db'; // Le nom exact de ta base dans phpMyAdmin
$user = 'root';           // Utilisateur par défaut de XAMPP
$pass = '';               // Mot de passe vide par défaut sur XAMPP

try {
    // 3. Tentative de connexion avec PDO
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $user, $pass);
    
    // Configurer PDO pour lancer des exceptions en cas d'erreur SQL
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // Si on arrive ici, la connexion est réussie (optionnel : tu peux décommenter la ligne suivante pour tester)
    // echo "Connexion réussie !"; 

} catch (PDOException $e) {
    // 4. En cas d'erreur : ne pas bloquer l'affichage de la page d'accueil
    $pdo = null;
    if (!defined('DB_ERROR')) {
        define('DB_ERROR', $e->getMessage());
    }
}
?>