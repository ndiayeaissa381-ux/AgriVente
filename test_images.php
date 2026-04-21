<?php
session_start();
include('config.php'); 
include('fonctions.php');

// Récupérer quelques produits pour tester
$produits = [];
if ($pdo) {
    $produits = getProduits($pdo, null, 8);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Images - AgriVente</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .test-container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 20px;
        }
        .image-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        .image-card {
            border: 1px solid #ddd;
            border-radius: 8px;
            padding: 10px;
            text-align: center;
        }
        .image-card img {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 4px;
            margin-bottom: 10px;
        }
        .image-path {
            font-size: 12px;
            color: #666;
            word-break: break-all;
        }
        .status {
            padding: 5px 10px;
            border-radius: 4px;
            margin-top: 5px;
            font-size: 12px;
        }
        .status.success {
            background-color: #d4edda;
            color: #155724;
        }
        .status.error {
            background-color: #f8d7da;
            color: #721c24;
        }
    </style>
</head>
<body>
    <div class="test-container">
        <h1>Test d'affichage des images - AgriVente</h1>
        
        <h2>Images organisées par catégorie</h2>
        
        <?php if (!empty($produits)): ?>
            <div class="image-grid">
                <?php foreach ($produits as $produit): ?>
                    <div class="image-card">
                        <img src="<?php echo $produit['image_url'] ?: 'https://images.pexels.com/photos/1327838/pexels-photo-1327838.jpeg?auto=compress&w=400'; ?>" 
                             alt="<?php echo htmlspecialchars($produit['nom']); ?>"
                             onerror="this.src='https://images.pexels.com/photos/1327838/pexels-photo-1327838.jpeg?auto=compress&w=400';">
                        <h4><?php echo htmlspecialchars($produit['nom']); ?></h4>
                        <p class="image-path"><?php echo htmlspecialchars($produit['image_url']); ?></p>
                        <p><?php echo formatPrix($produit['prix_unitaire']); ?></p>
                        <p><?php echo htmlspecialchars($produit['nom_ferme']); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p>Aucun produit trouvé. Veuillez d'abord exécuter les scripts SQL pour ajouter des produits.</p>
        <?php endif; ?>
        
        <h2>Test direct des images du dossier</h2>
        <div class="image-grid">
            <div class="image-card">
                <img src="images/legumes/tomates_fraiches.jpeg" alt="Tomates fraîches" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <div class="status error" style="display:none;">Image non trouvée</div>
                <p>Tomates fraîches</p>
                <p class="image-path">images/legumes/tomates_fraiches.jpeg</p>
            </div>
            
            <div class="image-card">
                <img src="images/fruits/oranges_juteuses.jpeg" alt="Oranges juteuses" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <div class="status error" style="display:none;">Image non trouvée</div>
                <p>Oranges juteuses</p>
                <p class="image-path">images/fruits/oranges_juteuses.jpeg</p>
            </div>
            
            <div class="image-card">
                <img src="images/volailles/poulet_fermier.jpeg" alt="Poulet fermier" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <div class="status error" style="display:none;">Image non trouvée</div>
                <p>Poulet fermier</p>
                <p class="image-path">images/volailles/poulet_fermier.jpeg</p>
            </div>
            
            <div class="image-card">
                <img src="images/cereales/riz_local.jpeg" alt="Riz local" onerror="this.style.display='none'; this.nextElementSibling.style.display='block';">
                <div class="status error" style="display:none;">Image non trouvée</div>
                <p>Riz local</p>
                <p class="image-path">images/cereales/riz_local.jpeg</p>
            </div>
        </div>
        
        <div style="margin-top: 30px; padding: 15px; background-color: #f8f9fa; border-radius: 8px;">
            <h3>Instructions pour finaliser l'intégration</h3>
            <ol>
                <li>Exécutez le script <code>create_agriculteurs.sql</code> dans votre base de données</li>
                <li>Exécutez ensuite le script <code>update_images.sql</code> pour ajouter les produits avec images</li>
                <li>Vérifiez que les images s'affichent correctement sur la page d'accueil</li>
                <li>Testez la page principale : <a href="index.php">index.php</a></li>
            </ol>
        </div>
    </div>
</body>
</html>
