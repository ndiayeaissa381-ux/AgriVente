<?php
session_start();
include('config.php');
include('fonctions.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'agriculteur') {
    header("Location: login.php");
    exit();
}

$nom = $_SESSION['nom'] ?? 'Agriculteur';
$user_id = $_SESSION['user_id'];

// Récupérer les informations de l'agriculteur
$agriculteur_info = [];
$mes_produits = [];
$stats = [];

if ($pdo) {
    // Récupérer les infos de l'agriculteur
    $stmt = $pdo->prepare("SELECT a.*, u.email, u.telephone FROM agriculteurs a JOIN utilisateurs u ON a.utilisateur_id = u.id WHERE u.id = ?");
    $stmt->execute([$user_id]);
    $agriculteur_info = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Récupérer les produits de l'agriculteur
    $stmt = $pdo->prepare("SELECT p.*, c.nom as categorie_nom FROM produits p JOIN categories c ON p.categorie_id = c.id WHERE p.agriculteur_id = ? ORDER BY p.created_at DESC");
    $stmt->execute([$agriculteur_info['id']]);
    $mes_produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer les statistiques
    $stmt = $pdo->prepare("SELECT COUNT(*) as total_produits, SUM(stock_disponible) as total_stock FROM produits WHERE agriculteur_id = ?");
    $stmt->execute([$agriculteur_info['id']]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    // Statistiques de ventes
    $stmt = $pdo->prepare("SELECT COUNT(DISTINCT cd.commande_id) as nb_ventes, SUM(cd.quantite * cd.prix_unitaire) as chiffre_affaires 
                           FROM commande_details cd 
                           JOIN produits p ON cd.produit_id = p.id 
                           WHERE p.agriculteur_id = ?");
    $stmt->execute([$agriculteur_info['id']]);
    $ventes_stats = $stmt->fetch(PDO::FETCH_ASSOC);
    $stats['nb_ventes'] = $ventes_stats['nb_ventes'] ?? 0;
    $stats['chiffre_affaires'] = $ventes_stats['chiffre_affaires'] ?? 0;
}

// Traitement des formulaires
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'ajouter_produit':
                $nom = trim($_POST['nom']);
                $description = trim($_POST['description']);
                $prix = floatval($_POST['prix']);
                $unite = trim($_POST['unite']);
                $stock = floatval($_POST['stock']);
                $categorie_id = intval($_POST['categorie_id']);
                $is_bio = isset($_POST['is_bio']);
                $image_url = trim($_POST['image_url']);
                
                if ($nom && $prix > 0 && $stock > 0 && $categorie_id) {
                    $stmt = $pdo->prepare("INSERT INTO produits (agriculteur_id, categorie_id, nom, description, prix_unitaire, unite, stock_disponible, image_url, is_bio, statut) 
                                         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'disponible')");
                    if ($stmt->execute([$agriculteur_info['id'], $categorie_id, $nom, $description, $prix, $unite, $stock, $image_url, $is_bio])) {
                        $message = 'Produit ajouté avec succès!';
                        header("Location: agriculteur_dashboard_new.php?success=1");
                        exit();
                    }
                }
                break;
                
            case 'supprimer_produit':
                $produit_id = intval($_POST['produit_id']);
                $stmt = $pdo->prepare("DELETE FROM produits WHERE id = ? AND agriculteur_id = ?");
                if ($stmt->execute([$produit_id, $agriculteur_info['id']])) {
                    $message = 'Produit supprimé avec succès!';
                }
                break;
                
            case 'modifier_stock':
                $produit_id = intval($_POST['produit_id']);
                $nouveau_stock = floatval($_POST['stock']);
                $stmt = $pdo->prepare("UPDATE produits SET stock_disponible = ? WHERE id = ? AND agriculteur_id = ?");
                if ($stmt->execute([$nouveau_stock, $produit_id, $agriculteur_info['id']])) {
                    $message = 'Stock mis à jour avec succès!';
                }
                break;
        }
    }
}

// Récupérer les catégories
$categories = [];
if ($pdo) {
    $categories = getCategories($pdo);
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Agriculteur | AgriVente</title>
    <link rel="stylesheet" href="style.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'DM Sans', 'Segoe UI', sans-serif; background: #f8f9fa; }
        .dashboard-container { max-width: 1400px; margin: 0 auto; padding: 20px; }
        .header-section { background: white; border-radius: 16px; padding: 30px; margin-bottom: 30px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; border-radius: 12px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); text-align: center; }
        .stat-number { font-size: 2.5rem; font-weight: 700; color: #667eea; margin-bottom: 5px; }
        .stat-label { color: #666; font-size: 0.9rem; }
        .content-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 30px; }
        .section-card { background: white; border-radius: 16px; padding: 25px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .section-title { font-size: 1.3rem; font-weight: 600; margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 20px; }
        .form-group label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 12px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 14px; }
        .form-group input:focus, .form-group select:focus, .form-group textarea:focus { outline: none; border-color: #667eea; }
        .checkbox-group { display: flex; align-items: center; gap: 10px; }
        .btn { padding: 12px 24px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-sm { padding: 8px 16px; font-size: 12px; }
        .products-table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .products-table th, .products-table td { padding: 12px; text-align: left; border-bottom: 1px solid #eee; }
        .products-table th { background: #f8f9fa; font-weight: 600; }
        .stock-badge { padding: 4px 8px; border-radius: 12px; font-size: 12px; font-weight: 600; }
        .stock-high { background: #d4edda; color: #155724; }
        .stock-medium { background: #fff3cd; color: #856404; }
        .stock-low { background: #f8d7da; color: #721c24; }
        .action-buttons { display: flex; gap: 8px; }
        .success-message { background: #d4edda; color: #155724; padding: 15px; border-radius: 8px; margin-bottom: 20px; }
        .nav-tabs { display: flex; gap: 10px; margin-bottom: 25px; border-bottom: 2px solid #eee; }
        .tab-btn { padding: 12px 20px; background: none; border: none; font-weight: 600; color: #666; cursor: pointer; border-bottom: 3px solid transparent; }
        .tab-btn.active { color: #667eea; border-bottom-color: #667eea; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }
        @media (max-width: 768px) { .content-grid { grid-template-columns: 1fr; } }
    </style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">🌿 Agri<span>Vente</span></div>
            <ul>
                <li><a href="index.php">Accueil</a></li>
                <li><a href="agriculteur_dashboard_new.php">Mon Dashboard</a></li>
                <li><a href="logout.php" class="btn-login">Déconnexion</a></li>
            </ul>
        </nav>
    </header>

    <div class="dashboard-container">
        <div class="header-section">
            <h1>👨‍🌾 Dashboard de <?php echo htmlspecialchars($nom); ?></h1>
            <p style="color: #666; margin-top: 10px;">Gérez votre ferme et suivez vos performances</p>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="success-message">✅ Opération réalisée avec succès!</div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_produits'] ?? 0; ?></div>
                <div class="stat-label">Produits en ligne</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['total_stock'] ?? 0; ?></div>
                <div class="stat-label">Stock total (unités)</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo $stats['nb_ventes'] ?? 0; ?></div>
                <div class="stat-label">Commandes vendues</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?php echo formatPrix($stats['chiffre_affaires'] ?? 0); ?></div>
                <div class="stat-label">Chiffre d'affaires</div>
            </div>
        </div>

        <div class="nav-tabs">
            <button class="tab-btn active" onclick="showTab('produits')">📦 Mes Produits</button>
            <button class="tab-btn" onclick="showTab('ajouter')">➕ Ajouter Produit</button>
            <button class="tab-btn" onclick="showTab('ventes')">📊 Ventes</button>
            <button class="tab-btn" onclick="showTab('profil')">⚙️ Mon Profil</button>
        </div>

        <div id="produits" class="tab-content active">
            <div class="section-card">
                <h2 class="section-title">📦 Mes Produits</h2>
                <?php if (empty($mes_produits)): ?>
                    <p style="text-align: center; color: #666; padding: 40px;">Vous n'avez pas encore de produits en ligne.</p>
                <?php else: ?>
                    <table class="products-table">
                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Catégorie</th>
                                <th>Prix</th>
                                <th>Stock</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mes_produits as $produit): ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; align-items: center; gap: 10px;">
                                            <?php if ($produit['image_url']): ?>
                                                <img src="<?php echo $produit['image_url']; ?>" alt="<?php echo htmlspecialchars($produit['nom']); ?>" style="width: 40px; height: 40px; object-fit: cover; border-radius: 8px;">
                                            <?php endif; ?>
                                            <div>
                                                <strong><?php echo htmlspecialchars($produit['nom']); ?></strong>
                                                <?php if ($produit['is_bio']): ?><span style="color: green;">🌿</span><?php endif; ?>
                                            </div>
                                        </div>
                                    </td>
                                    <td><?php echo htmlspecialchars($produit['categorie_nom']); ?></td>
                                    <td><?php echo formatPrix($produit['prix_unitaire']); ?>/<?php echo htmlspecialchars($produit['unite']); ?></td>
                                    <td>
                                        <?php 
                                        $stock = $produit['stock_disponible'];
                                        $class = $stock > 20 ? 'stock-high' : ($stock > 5 ? 'stock-medium' : 'stock-low');
                                        echo "<span class='stock-badge $class'>$stock " . htmlspecialchars($produit['unite']) . "</span>";
                                        ?>
                                    </td>
                                    <td>
                                        <span class="stock-badge <?php echo $produit['statut'] === 'disponible' ? 'stock-high' : 'stock-low'; ?>">
                                            <?php echo ucfirst($produit['statut']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn btn-sm btn-success" onclick="modifierStock(<?php echo $produit['id']; ?>, <?php echo $produit['stock_disponible']; ?>)">📊</button>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Supprimer ce produit?');">
                                                <input type="hidden" name="action" value="supprimer_produit">
                                                <input type="hidden" name="produit_id" value="<?php echo $produit['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger">🗑️</button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </div>

        <div id="ajouter" class="tab-content">
            <div class="section-card">
                <h2 class="section-title">➕ Ajouter un Nouveau Produit</h2>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="ajouter_produit">
                    
                    <div class="form-group">
                        <label for="nom">Nom du produit *</label>
                        <input type="text" id="nom" name="nom" required placeholder="Ex: Tomates cerises">
                    </div>

                    <div class="form-group">
                        <label for="description">Description</label>
                        <textarea id="description" name="description" rows="3" placeholder="Décrivez votre produit..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="categorie_id">Catégorie *</label>
                        <select id="categorie_id" name="categorie_id" required>
                            <option value="">Sélectionner une catégorie</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['nom']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
                        <div class="form-group">
                            <label for="prix">Prix unitaire *</label>
                            <input type="number" id="prix" name="prix" step="0.01" required placeholder="800">
                        </div>

                        <div class="form-group">
                            <label for="unite">Unité *</label>
                            <select id="unite" name="unite" required>
                                <option value="kg">Kilogramme (kg)</option>
                                <option value="pièce">Pièce</option>
                                <option value="litre">Litre (L)</option>
                                <option value="botte">Botte</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="stock">Stock disponible *</label>
                            <input type="number" id="stock" name="stock" step="0.01" required placeholder="50">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="image_url">URL de l'image</label>
                        <input type="text" id="image_url" name="image_url" placeholder="images/legumes/tomates_fraiches.jpeg">
                    </div>

                    <div class="form-group">
                        <div class="checkbox-group">
                            <input type="checkbox" id="is_bio" name="is_bio">
                            <label for="is_bio">🌿 Produit biologique</label>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">🌱 Ajouter le produit</button>
                </form>
            </div>
        </div>

        <div id="ventes" class="tab-content">
            <div class="section-card">
                <h2 class="section-title">📊 Statistiques de Ventes</h2>
                <div style="text-align: center; padding: 40px; color: #666;">
                    <p>📈 Vos statistiques détaillées apparaîtront ici</p>
                    <p>Graphiques des ventes, produits populaires, tendances saisonnières...</p>
                </div>
            </div>
        </div>

        <div id="profil" class="tab-content">
            <div class="section-card">
                <h2 class="section-title">⚙️ Mon Profil</h2>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                    <div>
                        <h4>Informations personnelles</h4>
                        <p><strong>Nom:</strong> <?php echo htmlspecialchars($agriculteur_info['nom'] ?? ''); ?></p>
                        <p><strong>Prénom:</strong> <?php echo htmlspecialchars($agriculteur_info['prenom'] ?? ''); ?></p>
                        <p><strong>Email:</strong> <?php echo htmlspecialchars($agriculteur_info['email'] ?? ''); ?></p>
                        <p><strong>Téléphone:</strong> <?php echo htmlspecialchars($agriculteur_info['telephone'] ?? ''); ?></p>
                    </div>
                    <div>
                        <h4>Informations de la ferme</h4>
                        <p><strong>Nom de la ferme:</strong> <?php echo htmlspecialchars($agriculteur_info['nom_ferme'] ?? 'Non défini'); ?></p>
                        <p><strong>Localisation:</strong> <?php echo htmlspecialchars($agriculteur_info['localisation'] ?? 'Non défini'); ?></p>
                        <p><strong>Note moyenne:</strong> ⭐ <?php echo number_format($agriculteur_info['note_moyenne'] ?? 0, 1); ?>/5</p>
                        <p><strong>Nombre de ventes:</strong> <?php echo $agriculteur_info['nb_ventes'] ?? 0; ?></p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        function showTab(tabName) {
            document.querySelectorAll('.tab-content').forEach(tab => tab.classList.remove('active'));
            document.querySelectorAll('.tab-btn').forEach(btn => btn.classList.remove('active'));
            
            document.getElementById(tabName).classList.add('active');
            event.target.classList.add('active');
        }

        function modifierStock(produitId, currentStock) {
            const nouveauStock = prompt('Nouveau stock:', currentStock);
            if (nouveauStock && !isNaN(nouveauStock)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = '<input type="hidden" name="action" value="modifier_stock">' +
                                '<input type="hidden" name="produit_id" value="' + produitId + '">' +
                                '<input type="hidden" name="stock" value="' + nouveauStock + '">';
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
