<?php 
session_start();
include('config.php'); 
include('fonctions.php');

$categories = [];
$produits = [];
$panier_count = 0;

if ($pdo) {
    $categories = getCategories($pdo);
    $produits = getProduits($pdo);
    if (isLoggedIn()) {
        $panier_count = getPanierCount($pdo, $_SESSION['user_id']);
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AgriVente | Directement de la terre à votre table</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="assets/css/enhanced.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style> 
    body { font-family: 'DM Sans', 'Segoe UI', sans-serif; }
    
    /* Styles pour les recommandations */
    .recommendations-section {
        margin: 40px 0;
        padding: 30px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        border-radius: 20px;
        color: white;
    }
    
    .recommendations-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
    }
    
    .recommendations-header h2 {
        margin: 0;
        font-size: 1.8rem;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .recommendation-cards {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 20px;
    }
    
    .recommendation-card {
        background: rgba(255, 255, 255, 0.15);
        backdrop-filter: blur(10px);
        border-radius: 16px;
        padding: 20px;
        border: 1px solid rgba(255, 255, 255, 0.2);
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .recommendation-card:hover {
        transform: translateY(-5px);
        background: rgba(255, 255, 255, 0.25);
        box-shadow: 0 15px 35px rgba(0, 0, 0, 0.2);
    }
    
    .recommendation-badge {
        display: inline-block;
        background: #ffb703;
        color: #1b4332;
        padding: 4px 12px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        margin-bottom: 10px;
    }
    
    /* Filtres avancés */
    .advanced-filters {
        background: white;
        padding: 25px;
        border-radius: 16px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.08);
        margin-bottom: 30px;
    }
    
    .filter-tags {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-bottom: 20px;
    }
    
    .filter-tag {
        background: #f0f0f0;
        padding: 8px 16px;
        border-radius: 20px;
        font-size: 0.9rem;
        cursor: pointer;
        transition: all 0.2s ease;
        border: 2px solid transparent;
    }
    
    .filter-tag:hover {
        background: #e0e0e0;
    }
    
    .filter-tag.active {
        background: var(--primary);
        color: white;
        border-color: var(--primary-dark);
    }
    
    .price-range-slider {
        margin: 20px 0;
    }
    
    .price-range-inputs {
        display: flex;
        gap: 15px;
        align-items: center;
        margin-top: 10px;
    }
    
    .price-range-inputs input {
        flex: 1;
        padding: 8px 12px;
            border: 2px solid #e0e0e0;
        border-radius: 8px;
    }
    
    /* Comparaison de produits */
    .compare-bar {
        position: fixed;
        bottom: -100px;
        left: 0;
        right: 0;
        background: white;
        box-shadow: 0 -4px 20px rgba(0,0,0,0.15);
        padding: 20px;
        z-index: 1000;
        transition: bottom 0.3s ease;
    }
    
    .compare-bar.show {
        bottom: 0;
    }
    
    .compare-content {
        max-width: 1200px;
        margin: 0 auto;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    
    .compare-items {
        display: flex;
        gap: 15px;
        flex: 1;
    }
    
    .compare-item {
        background: #f8f9fa;
        padding: 10px 15px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        gap: 10px;
    }
    
    .compare-item img {
        width: 40px;
        height: 40px;
        object-fit: cover;
        border-radius: 6px;
    }
    
    .compare-actions {
        display: flex;
        gap: 10px;
    }
    
    .btn-compare {
        background: var(--primary);
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
    }
    
    .btn-clear-compare {
        background: #dc3545;
        color: white;
        border: none;
        padding: 10px 20px;
        border-radius: 8px;
        cursor: pointer;
    }
    
    /* Animations */
    @keyframes slideInUp {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }
    
    @keyframes pulse {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.05); }
    }
    
    .animate-slide-in {
        animation: slideInUp 0.6s ease-out;
    }
    
    .pulse-on-hover:hover {
        animation: pulse 0.3s ease-in-out;
    }
    
    /* Notifications flottantes */
    .notification-float {
        position: fixed;
        top: 100px;
        right: 20px;
        background: white;
        padding: 15px 20px;
        border-radius: 12px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.15);
        z-index: 1001;
        max-width: 300px;
        transform: translateX(400px);
        transition: transform 0.3s ease;
    }
    
    .notification-float.show {
        transform: translateX(0);
    }
    
    .notification-float.success {
        border-left: 4px solid #28a745;
    }
    
    .notification-float.info {
        border-left: 4px solid #17a2b8;
    }
    
    /* Modal styles */
    .modal {
        position: fixed;
        z-index: 1002;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        background-color: rgba(0,0,0,0.5);
        backdrop-filter: blur(5px);
    }
    
    .modal-content {
        background-color: white;
        margin: 5% auto;
        padding: 30px;
        border-radius: 16px;
        width: 90%;
        max-width: 700px;
        max-height: 80vh;
        overflow-y: auto;
        position: relative;
        animation: slideInUp 0.3s ease-out;
    }
    
    .close {
        position: absolute;
        right: 20px;
        top: 20px;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        color: #666;
        transition: color 0.2s;
    }
    
    .close:hover {
        color: #333;
    }
    
    /* Boutons améliorés */
    .btn-compare {
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border: none;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .btn-compare:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(102, 126, 234, 0.4);
    }
    
    .btn-quick-view {
        background: linear-gradient(135deg, #4ecdc4 0%, #44a08d 100%);
        color: white;
        border: none;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        cursor: pointer;
        transition: all 0.3s ease;
    }
    
    .btn-quick-view:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(78, 205, 196, 0.4);
    }
    
    .btn-refresh-recommendations {
        background: rgba(255, 255, 255, 0.2);
        color: white;
        border: 2px solid rgba(255, 255, 255, 0.3);
        padding: 10px 20px;
        border-radius: 25px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.3s ease;
    }
    
    .btn-refresh-recommendations:hover {
        background: rgba(255, 255, 255, 0.3);
        border-color: rgba(255, 255, 255, 0.5);
        transform: translateY(-2px);
    }
    
    .btn-filter-price, .btn-reset-filters, .btn-save-search {
        background: var(--primary);
        color: white;
        border: none;
        padding: 8px 16px;
        border-radius: 8px;
        cursor: pointer;
        font-weight: 600;
        transition: all 0.2s ease;
    }
    
    .btn-filter-price:hover, .btn-reset-filters:hover, .btn-save-search:hover {
        background: var(--primary-dark);
        transform: translateY(-1px);
    }
    
    .btn-reset-filters {
        background: #6c757d;
    }
    
    .btn-reset-filters:hover {
        background: #5a6268;
    }
    
    .btn-save-search {
        background: var(--accent);
        color: var(--primary-dark);
    }
    
    .btn-save-search:hover {
        background: var(--accent-dark);
    }
    
    /* Responsive pour les nouvelles fonctionnalités */
    @media (max-width: 768px) {
        .recommendation-cards {
            grid-template-columns: repeat(2, 1fr);
        }
        
        .filter-tags {
            gap: 8px;
        }
        
        .filter-tag {
            font-size: 0.8rem;
            padding: 6px 12px;
        }
        
        .price-range-inputs {
            flex-direction: column;
            gap: 10px;
        }
        
        .price-range-inputs span {
            display: none;
        }
        
        .compare-content {
            flex-direction: column;
            gap: 15px;
        }
        
        .compare-items {
            justify-content: center;
        }
        
        .modal-content {
            margin: 10% auto;
            padding: 20px;
            width: 95%;
        }
        
        .recommendations-header {
            flex-direction: column;
            gap: 15px;
            text-align: center;
        }
    }
    
    /* Styles pour les catégories */
    .categories-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
        margin: 30px 0;
    }
    
    .category-card {
        background: white;
        border-radius: 16px;
        padding: 25px;
        text-align: center;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        cursor: pointer;
        transition: all 0.3s ease;
        border: 2px solid transparent;
    }
    
    .category-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        border-color: #667eea;
    }
    
    .category-icon {
        font-size: 48px;
        margin-bottom: 15px;
        display: block;
    }
    
    .category-card h3 {
        margin: 10px 0;
        color: #333;
        font-size: 1.2rem;
    }
    
    .category-card p {
        color: #666;
        font-size: 0.9rem;
        margin: 0;
    }
    
    /* Sections par catégorie */
    .category-section {
        margin: 40px 0;
        padding: 30px;
        background: white;
        border-radius: 16px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
    }
    
    .category-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 25px;
        padding-bottom: 15px;
        border-bottom: 2px solid #f0f0f0;
    }
    
    .category-header h3 {
        display: flex;
        align-items: center;
        gap: 10px;
        margin: 0;
        color: #333;
        font-size: 1.4rem;
    }
    
    .category-title-icon {
        font-size: 28px;
    }
    
    .voir-plus {
        color: #667eea;
        text-decoration: none;
        font-weight: 600;
        transition: color 0.3s ease;
    }
    
    .voir-plus:hover {
        color: #764ba2;
        text-decoration: underline;
    }
    
    /* Amélioration des cartes de produits */
    .card-actions {
        display: flex;
        gap: 8px;
        margin-top: 15px;
        flex-wrap: wrap;
    }
    
    .btn-favorite {
        background: #ff6b6b;
        color: white;
        border: none;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        cursor: pointer;
        transition: background 0.3s ease;
    }
    
    .btn-favorite:hover {
        background: #ff5252;
    }
    
    .btn-chat {
        background: #4ecdc4;
        color: white;
        border: none;
        padding: 8px 12px;
        border-radius: 6px;
        font-size: 12px;
        cursor: pointer;
        transition: background 0.3s ease;
    }
    
    .btn-chat:hover {
        background: #45b7aa;
    }
    
    .categorie-produits {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        gap: 20px;
    }
    
    @media (max-width: 768px) {
        .categories-grid {
            grid-template-columns: repeat(2, 1fr);
            gap: 15px;
        }
        
        .category-card {
            padding: 20px;
        }
        
        .category-icon {
            font-size: 36px;
        }
        
        .category-header {
            flex-direction: column;
            gap: 10px;
            text-align: center;
        }
        
        .categorie-produits {
            grid-template-columns: 1fr;
        }
    }
</style>
</head>
<body>
    <header>
        <nav>
            <div class="logo">🌿 Agri<span>Vente</span></div>
            <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
                <i class="fas fa-bars"></i>
            </button>
            <ul>
                <li><a href="#produits">Produits</a></li>
                <li><a href="#carte">Carte</a></li>
                <?php if (isLoggedIn()): ?>
                    <li><a href="panier.php" class="btn-panier">🛒 Panier (<?php echo $panier_count; ?>)</a></li>
                    <li><a href="<?php echo getUserRole() === 'admin' ? 'admin_dashboard.php' : (getUserRole() === 'agriculteur' ? 'agriculteur_dashboard.php' : 'client_dashboard.php'); ?>">Mon compte</a></li>
                    <li><a href="logout.php" class="btn-login">Déconnexion</a></li>
                <?php else: ?>
                    <li><a href="register.php">Créer un stand</a></li>
                    <li><a href="register_client.php">S'inscrire</a></li>
                    <li><a href="login.php" class="btn-login">Connexion</a></li>
                <?php endif; ?>
            </ul>
        </nav>
    </header>
    
    <!-- Mobile Navigation -->
    <div class="mobile-nav-overlay" onclick="closeMobileMenu()"></div>
    <nav class="mobile-nav">
        <div class="mobile-nav-content">
            <div class="mobile-nav-header">
                <div class="logo">🌿 Agri<span>Vente</span></div>
                <button class="mobile-nav-close" onclick="closeMobileMenu()">
                    <i class="fas fa-times"></i>
                </button>
            </div>
            <div class="mobile-nav-menu">
                <a href="#produits" onclick="closeMobileMenu()">🥬 Produits</a>
                <a href="#carte" onclick="closeMobileMenu()">📍 Carte</a>
                <?php if (isLoggedIn()): ?>
                    <a href="panier.php" onclick="closeMobileMenu()">🛒 Panier (<?php echo $panier_count; ?>)</a>
                    <a href="<?php echo getUserRole() === 'admin' ? 'admin_dashboard.php' : (getUserRole() === 'agriculteur' ? 'agriculteur_dashboard.php' : 'client_dashboard.php'); ?>" onclick="closeMobileMenu()">👤 Mon compte</a>
                    <a href="logout.php" onclick="closeMobileMenu()">🚪 Déconnexion</a>
                <?php else: ?>
                    <a href="register.php" onclick="closeMobileMenu()">🌾 Créer un stand</a>
                    <a href="register_client.php" onclick="closeMobileMenu()">📝 S'inscrire</a>
                    <a href="login.php" onclick="closeMobileMenu()">🔑 Connexion</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <section class="hero">
        <h1>Mangez frais, soutenez nos agriculteurs</h1>
        <p>Des produits locaux, sans intermédiaires, livrés ou à retirer près de chez vous.</p>
        <button onclick="document.getElementById('produits').scrollIntoView({behavior:'smooth'})">Voir le marché 🧺</button>
    </section>

    <main id="produits">
        <!-- Section Recommandations Intelligentes -->
        <section class="recommendations-section animate-slide-in">
            <div class="recommendations-header">
                <h2>🌟 Recommandé pour vous</h2>
                <button class="btn-refresh-recommendations" onclick="refreshRecommendations()">
                    🔄 Actualiser
                </button>
            </div>
            <div class="recommendation-cards" id="recommendations-grid">
                <!-- Les recommandations seront chargées ici -->
            </div>
        </section>

        <div class="search-section">
            <h2>Nos produits de saison</h2>
            
            <!-- Filtres Avancés -->
            <div class="advanced-filters">
                <h3>🎯 Filtres intelligents</h3>
                
                <div class="filter-tags">
                    <div class="filter-tag" data-filter="saisonnier">🌿 De saison</div>
                    <div class="filter-tag" data-filter="bio">🌿 Bio</div>
                    <div class="filter-tag" data-filter="local">📍 Local</div>
                    <div class="filter-tag" data-filter="promo">🔥 Promotion</div>
                    <div class="filter-tag" data-filter="nouveau">✨ Nouveau</div>
                    <div class="filter-tag" data-filter="populaire">⭐ Populaire</div>
                </div>
                
                <div class="price-range-slider">
                    <h4>Fourchette de prix</h4>
                    <div class="price-range-inputs">
                        <input type="number" id="price-min" placeholder="Min" min="0">
                        <span>-</span>
                        <input type="number" id="price-max" placeholder="Max" min="0">
                        <button onclick="applyPriceFilter()" class="btn-filter-price">Appliquer</button>
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button onclick="resetAllFilters()" class="btn-reset-filters">🔄 Réinitialiser</button>
                    <button onclick="saveSearchPreferences()" class="btn-save-search">💾 Enregistrer cette recherche</button>
                </div>
            </div>
            
            <!-- Catégories visuelles -->
            <div class="categories-grid">
                <?php if (!empty($categories)): ?>
                    <?php foreach ($categories as $categorie): ?>
                        <div class="category-card" onclick="filterByCategory('<?php echo $categorie['nom']; ?>')">
                            <div class="category-icon">
                                <?php 
                                $icons = [
                                    'Légumes' => '🥬',
                                    'Fruits' => '🍎', 
                                    'Céréales' => '🌾',
                                    'Produits laitiers' => '🥛',
                                    'Volailles' => '🐔',
                                    'Herbes aromatiques' => '🌿'
                                ];
                                echo $icons[$categorie['nom']] ?? '📦';
                                ?>
                            </div>
                            <h3><?php echo htmlspecialchars($categorie['nom']); ?></h3>
                            <p><?php echo htmlspecialchars($categorie['description'] ?? 'Découvrez nos produits'); ?></p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Barre de recherche et filtres -->
            <div class="search-filters">
                <div class="search-bar">
                    <input type="text" id="search-input" placeholder="🔍 Rechercher un produit...">
                    <button onclick="searchProducts()">Rechercher</button>
                </div>
                
                <div class="filters">
                    <select id="categorie-filter">
                        <option value="">Toutes catégories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['nom']; ?>"><?php echo $cat['nom']; ?></option>
                        <?php endforeach; ?>
                    </select>
                    
                    <select id="prix-filter">
                        <option value="">Tous prix</option>
                        <option value="0-1000">Moins de 1000 FCFA</option>
                        <option value="1000-3000">1000 - 3000 FCFA</option>
                        <option value="3000+">Plus de 3000 FCFA</option>
                    </select>
                    
                    <label class="checkbox-label">
                        <input type="checkbox" id="bio-filter">
                        <span>Produits bio uniquement</span>
                    </label>
                </div>
            </div>
        </div>
        
        <!-- Sections par catégorie -->
        <?php if (!empty($categories)): ?>
            <?php foreach ($categories as $categorie): ?>
                <?php 
                // Récupérer les produits de cette catégorie
                $produits_categorie = [];
                if ($pdo) {
                    $stmt = $pdo->prepare("SELECT p.*, a.nom_ferme, u.nom as agriculteur_nom, c.nom as categorie_nom 
                                           FROM produits p 
                                           JOIN agriculteurs a ON p.agriculteur_id = a.id 
                                           JOIN utilisateurs u ON a.utilisateur_id = u.id 
                                           JOIN categories c ON p.categorie_id = c.id 
                                           WHERE p.categorie_id = ? AND p.statut = 'disponible' AND p.stock_disponible > 0 
                                           ORDER BY p.created_at DESC LIMIT 8");
                    $stmt->execute([$categorie['id']]);
                    $produits_categorie = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                ?>
                
                <?php if (!empty($produits_categorie)): ?>
                    <div class="category-section" id="categorie-<?php echo $categorie['id']; ?>">
                        <div class="category-header">
                            <h3>
                                <span class="category-title-icon">
                                    <?php echo $icons[$categorie['nom']] ?? '📦'; ?>
                                </span>
                                <?php echo htmlspecialchars($categorie['nom']); ?>
                            </h3>
                            <a href="#" onclick="filterByCategory('<?php echo $categorie['nom']; ?>'); return false;" class="voir-plus">Voir plus →</a>
                        </div>
                        
                        <div class="grid-produits categorie-produits">
                            <?php foreach ($produits_categorie as $produit): ?>
                                <div class="card" data-categorie="<?php echo $produit['categorie_nom']; ?>" data-prix="<?php echo $produit['prix_unitaire']; ?>" data-bio="<?php echo $produit['is_bio'] ? 'true' : 'false'; ?>">
                                    <img src="<?php echo $produit['image_url'] ?: 'https://images.pexels.com/photos/1327838/pexels-photo-1327838.jpeg?auto=compress&w=400'; ?>" alt="<?php echo htmlspecialchars($produit['nom']); ?>">
                                    <div class="card-content">
                                        <?php if ($produit['is_bio']): ?>
                                            <span class="bio-badge">🌿 Bio</span>
                                        <?php endif; ?>
                                        <h4><?php echo htmlspecialchars($produit['nom']); ?></h4>
                                        <p class="ferme">📍 <?php echo htmlspecialchars($produit['nom_ferme']); ?></p>
                                        <p class="price"><?php echo formatPrix($produit['prix_unitaire']); ?> / <?php echo htmlspecialchars($produit['unite']); ?></p>
                                        <p class="stock">Stock: <?php echo $produit['stock_disponible']; ?> <?php echo htmlspecialchars($produit['unite']); ?></p>
                                        <div class="card-actions">
                                            <?php if (isLoggedIn()): ?>
                                                <button class="btn-buy" onclick="addToCart(<?php echo $produit['id']; ?>)">🛒</button>
                                                <button class="btn-favorite" onclick="addToFavorites(<?php echo $produit['id']; ?>)">❤️</button>
                                                <button class="btn-compare" onclick="toggleCompare(<?php echo $produit['id']; ?>, '<?php echo htmlspecialchars($produit['nom']); ?>', '<?php echo $produit['image_url'] ?: 'https://images.pexels.com/photos/1327838/pexels-photo-1327838.jpeg?auto=compress&w=400'; ?>')">⚖️</button>
                                                <button class="btn-chat" onclick="contactProducer(<?php echo $produit['agriculteur_id']; ?>)">💬</button>
                                                <button class="btn-quick-view" onclick="quickView(<?php echo $produit['id']; ?>)">👁️</button>
                                            <?php else: ?>
                                                <button class="btn-buy" onclick="window.location.href='login.php'">🛒</button>
                                                <button class="btn-favorite" onclick="window.location.href='login.php'">❤️</button>
                                                <button class="btn-compare" onclick="window.location.href='login.php'">⚖️</button>
                                                <button class="btn-chat" onclick="window.location.href='login.php'">💬</button>
                                                <button class="btn-quick-view" onclick="window.location.href='login.php'">👁️</button>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        <?php endif; ?>
        
        <!-- Section tous les produits (fallback) -->
        <div class="all-products-section" id="all-products" style="display: none;">
            <h3>Tous les produits</h3>
            <div class="grid-produits" id="produits-grid">
                <?php if ($pdo && !empty($produits)): ?>
                    <?php foreach ($produits as $produit): ?>
                        <div class="card" data-categorie="<?php echo $produit['categorie_nom']; ?>" data-prix="<?php echo $produit['prix_unitaire']; ?>" data-bio="<?php echo $produit['is_bio'] ? 'true' : 'false'; ?>">
                            <img src="<?php echo $produit['image_url'] ?: 'https://images.pexels.com/photos/1327838/pexels-photo-1327838.jpeg?auto=compress&w=400'; ?>" alt="<?php echo htmlspecialchars($produit['nom']); ?>">
                            <div class="card-content">
                                <?php if ($produit['is_bio']): ?>
                                    <span class="bio-badge">🌿 Bio</span>
                                <?php endif; ?>
                                <h4><?php echo htmlspecialchars($produit['nom']); ?></h4>
                                <p class="ferme">📍 <?php echo htmlspecialchars($produit['nom_ferme']); ?></p>
                                <p class="price"><?php echo formatPrix($produit['prix_unitaire']); ?> / <?php echo htmlspecialchars($produit['unite']); ?></p>
                                <p class="stock">Stock: <?php echo $produit['stock_disponible']; ?> <?php echo htmlspecialchars($produit['unite']); ?></p>
                                <div class="card-actions">
                                    <?php if (isLoggedIn()): ?>
                                        <button class="btn-buy" onclick="addToCart(<?php echo $produit['id']; ?>)">🛒</button>
                                        <button class="btn-favorite" onclick="addToFavorites(<?php echo $produit['id']; ?>)">❤️</button>
                                        <button class="btn-chat" onclick="contactProducer(<?php echo $produit['agriculteur_id']; ?>)">💬</button>
                                    <?php else: ?>
                                        <button class="btn-buy" onclick="window.location.href='login.php'">🛒</button>
                                        <button class="btn-favorite" onclick="window.location.href='login.php'">❤️</button>
                                        <button class="btn-chat" onclick="window.location.href='login.php'">💬</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="no-products">
                        <p>🌱 Aucun produit disponible pour le moment. Revenez bientôt !</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <section class="section-carte" id="carte">
        <h2>Où nous trouver</h2>
        <div class="map-container">
            <iframe 
                src="https://www.openstreetmap.org/export/embed.html?bbox=-17.55%2C14.65%2C-17.35%2C14.85&layer=mapnik" 
                width="100%" 
                height="320" 
                style="border: 0; border-radius: 16px;" 
                allowfullscreen="" 
                loading="lazy" 
                referrerpolicy="no-referrer-when-downgrade"
                title="Carte AgriVente - Dakar">
            </iframe>
            <p class="map-legend">📍 Point de retrait — Dakar et environs</p>
        </div>
    </section>

    <footer>
        <p>© <?php echo date('Y'); ?> AgriVente — De la terre à votre table.</p>
        <p><a href="login.php">Connexion</a> · <a href="register.php">Stand agriculteur</a> · <a href="register_client.php">Compte client</a></p>
    </footer>
    
    <!-- Barre de comparaison de produits -->
    <div class="compare-bar" id="compare-bar">
        <div class="compare-content">
            <div class="compare-items" id="compare-items">
                <!-- Les produits à comparer apparaîtront ici -->
            </div>
            <div class="compare-actions">
                <button class="btn-compare" onclick="compareProducts()">Comparer</button>
                <button class="btn-clear-compare" onclick="clearCompare()">Vider</button>
            </div>
        </div>
    </div>
    
    <!-- Notification flottante -->
    <div class="notification-float" id="notification-float">
        <div class="notification-content">
            <span id="notification-message"></span>
            <button onclick="hideNotification()" style="background: none; border: none; float: right; cursor: pointer;">✕</button>
        </div>
    </div>
    
    <!-- Modal pour vue rapide -->
    <div class="modal" id="quick-view-modal" style="display: none;">
        <div class="modal-content">
            <span class="close" onclick="closeQuickView()">&times;</span>
            <div id="quick-view-content">
                <!-- Le contenu du produit apparaîtra ici -->
            </div>
        </div>
    </div>
    
    <script>
        function searchProducts() {
            const searchTerm = document.getElementById('search-input').value.toLowerCase();
            const categorie = document.getElementById('categorie-filter').value;
            const prixRange = document.getElementById('prix-filter').value;
            const bioOnly = document.getElementById('bio-filter').checked;
            
            const cards = document.querySelectorAll('.card');
            
            cards.forEach(card => {
                const nom = card.querySelector('h3').textContent.toLowerCase();
                const cardCategorie = card.dataset.categorie;
                const prix = parseFloat(card.dataset.prix);
                const isBio = card.dataset.bio === 'true';
                
                let visible = true;
                
                // Filtre par terme de recherche
                if (searchTerm && !nom.includes(searchTerm)) {
                    visible = false;
                }
                
                // Filtre par catégorie
                if (categorie && cardCategorie !== categorie) {
                    visible = false;
                }
                
                // Filtre par prix
                if (prixRange) {
                    if (prixRange === '0-1000' && prix >= 1000) visible = false;
                    if (prixRange === '1000-3000' && (prix < 1000 || prix > 3000)) visible = false;
                    if (prixRange === '3000+' && prix < 3000) visible = false;
                }
                
                // Filtre bio
                if (bioOnly && !isBio) {
                    visible = false;
                }
                
                card.style.display = visible ? 'block' : 'none';
            });
        }
        
        function addToCart(produitId) {
            fetch('ajax_add_panier.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'produit_id=' + produitId + '&quantite=1'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Produit ajouté au panier !');
                    location.reload();
                } else {
                    alert(data.message || 'Erreur lors de l\'ajout au panier');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur technique, veuillez réessayer');
            });
        }
        
        function contactProducer(agriculteurId) {
            window.location.href = 'message.php?agriculteur_id=' + agriculteurId;
        }
        
        function filterByCategory(categorie) {
            // Masquer toutes les sections de catégories
            document.querySelectorAll('.category-section').forEach(section => {
                section.style.display = 'none';
            });
            
            // Afficher la section "tous les produits"
            document.getElementById('all-products').style.display = 'block';
            
            // Mettre à jour le filtre
            document.getElementById('categorie-filter').value = categorie;
            
            // Appliquer le filtre
            searchProducts();
            
            // Scroller vers la section des produits
            document.getElementById('all-products').scrollIntoView({behavior: 'smooth'});
        }
        
        function addToFavorites(produitId) {
            fetch('ajax_add_favori.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: 'action=ajouter_favori&produit_id=' + produitId
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Produit ajouté aux favoris !');
                } else {
                    alert(data.message || 'Erreur lors de l\'ajout aux favoris');
                }
            })
            .catch(error => {
                console.error('Erreur:', error);
                alert('Erreur technique, veuillez réessayer');
            });
        }
        
        // Auto-recherche lors des changements de filtres
        document.getElementById('categorie-filter').addEventListener('change', searchProducts);
        document.getElementById('prix-filter').addEventListener('change', searchProducts);
        document.getElementById('bio-filter').addEventListener('change', searchProducts);
        
        // Recherche en temps réel
        document.getElementById('search-input').addEventListener('input', searchProducts);
        
        // Initialisation des nouvelles fonctionnalités
        initializeAdvancedFeatures();
        loadRecommendations();
        initializeFilterTags();
    </script>
    
    <script>
        // ===== SYSTÈME DE RECOMMANDATION =====
        let recommendations = [];
        
        function loadRecommendations() {
            // Simuler des recommandations basées sur les produits disponibles
            const allProducts = [];
            document.querySelectorAll('.card').forEach(card => {
                const title = card.querySelector('h3, h4')?.textContent;
                const price = card.querySelector('.price')?.textContent;
                const image = card.querySelector('img')?.src;
                const farm = card.querySelector('.ferme')?.textContent;
                
                if (title && price && image) {
                    allProducts.push({ title, price, image, farm });
                }
            });
            
            // Mélanger et prendre 4 produits aléatoires comme recommandations
            recommendations = allProducts.sort(() => Math.random() - 0.5).slice(0, 4);
            displayRecommendations();
        }
        
        function displayRecommendations() {
            const grid = document.getElementById('recommendations-grid');
            if (!grid) return;
            
            grid.innerHTML = recommendations.map((product, index) => `
                <div class="recommendation-card" onclick="scrollToProduct('${product.title}')">
                    <div class="recommendation-badge">${getRecommendationBadge(index)}</div>
                    <img src="${product.image}" alt="${product.title}" style="width: 100%; height: 120px; object-fit: cover; border-radius: 8px; margin-bottom: 10px;">
                    <h4 style="margin: 10px 0 5px; font-size: 1rem;">${product.title}</h4>
                    <p style="margin: 5px 0; opacity: 0.9; font-size: 0.9rem;">${product.farm}</p>
                    <p style="margin: 5px 0; font-weight: bold;">${product.price}</p>
                </div>
            `).join('');
        }
        
        function getRecommendationBadge(index) {
            const badges = ['🔥 Tendance', '✨ Nouveau', '🌿 Bio', '⭐ Populaire'];
            return badges[index] || '🌟 Recommandé';
        }
        
        function refreshRecommendations() {
            showNotification('Nouvelles recommandations chargées !', 'success');
            loadRecommendations();
        }
        
        function scrollToProduct(productTitle) {
            const cards = document.querySelectorAll('.card');
            for (let card of cards) {
                const title = card.querySelector('h3, h4')?.textContent;
                if (title === productTitle) {
                    card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    card.classList.add('pulse-on-hover');
                    setTimeout(() => card.classList.remove('pulse-on-hover'), 2000);
                    return;
                }
            }
        }
        
        // ===== FILTRES AVANCÉS =====
        let activeFilters = new Set();
        
        function initializeFilterTags() {
            const filterTags = document.querySelectorAll('.filter-tag');
            filterTags.forEach(tag => {
                tag.addEventListener('click', function() {
                    const filter = this.dataset.filter;
                    this.classList.toggle('active');
                    
                    if (activeFilters.has(filter)) {
                        activeFilters.delete(filter);
                    } else {
                        activeFilters.add(filter);
                    }
                    
                    applyAdvancedFilters();
                });
            });
        }
        
        function applyAdvancedFilters() {
            const cards = document.querySelectorAll('.card');
            
            cards.forEach(card => {
                let shouldShow = true;
                
                // Appliquer les filtres actifs
                if (activeFilters.has('bio')) {
                    const isBio = card.dataset.bio === 'true';
                    shouldShow = shouldShow && isBio;
                }
                
                if (activeFilters.has('saisonnier')) {
                    // Simuler - en réalité, vérifier si le produit est de saison
                    shouldShow = shouldShow && Math.random() > 0.3;
                }
                
                if (activeFilters.has('local')) {
                    // Simuler - en réalité, vérifier la localisation
                    shouldShow = shouldShow && Math.random() > 0.2;
                }
                
                card.style.display = shouldShow ? 'block' : 'none';
            });
            
            showNotification(`${activeFilters.size} filtre(s) appliqué(s)`, 'info');
        }
        
        function applyPriceFilter() {
            const minPrice = parseFloat(document.getElementById('price-min').value) || 0;
            const maxPrice = parseFloat(document.getElementById('price-max').value) || Infinity;
            
            const cards = document.querySelectorAll('.card');
            cards.forEach(card => {
                const priceText = card.querySelector('.price')?.textContent;
                if (priceText) {
                    const price = parseFloat(priceText.replace(/[^0-9]/g, ''));
                    const shouldShow = price >= minPrice && price <= maxPrice;
                    card.style.display = shouldShow ? 'block' : 'none';
                }
            });
            
            showNotification('Filtre de prix appliqué', 'success');
        }
        
        function resetAllFilters() {
            activeFilters.clear();
            document.querySelectorAll('.filter-tag').forEach(tag => tag.classList.remove('active'));
            document.getElementById('price-min').value = '';
            document.getElementById('price-max').value = '';
            
            // Réafficher tous les produits
            document.querySelectorAll('.card').forEach(card => {
                card.style.display = 'block';
            });
            
            showNotification('Filtres réinitialisés', 'info');
        }
        
        function saveSearchPreferences() {
            const preferences = {
                filters: Array.from(activeFilters),
                priceMin: document.getElementById('price-min').value,
                priceMax: document.getElementById('price-max').value
            };
            
            localStorage.setItem('agrivente_search_prefs', JSON.stringify(preferences));
            showNotification('Préférences de recherche enregistrées', 'success');
        }
        
        // ===== COMPARAISON DE PRODUITS =====
        let compareItems = [];
        const MAX_COMPARE = 3;
        
        function toggleCompare(productId, productName, productImage) {
            const index = compareItems.findIndex(item => item.id === productId);
            
            if (index > -1) {
                compareItems.splice(index, 1);
                showNotification('Produit retiré de la comparaison', 'info');
            } else {
                if (compareItems.length >= MAX_COMPARE) {
                    showNotification(`Maximum ${MAX_COMPARE} produits peuvent être comparés`, 'error');
                    return;
                }
                compareItems.push({ id: productId, name: productName, image: productImage });
                showNotification('Produit ajouté à la comparaison', 'success');
            }
            
            updateCompareBar();
        }
        
        function updateCompareBar() {
            const bar = document.getElementById('compare-bar');
            const itemsContainer = document.getElementById('compare-items');
            
            if (compareItems.length > 0) {
                bar.classList.add('show');
                itemsContainer.innerHTML = compareItems.map(item => `
                    <div class="compare-item">
                        <img src="${item.image}" alt="${item.name}">
                        <span>${item.name}</span>
                        <button onclick="toggleCompare(${item.id}, '${item.name}', '${item.image}')" style="background: none; border: none; cursor: pointer;">✕</button>
                    </div>
                `).join('');
            } else {
                bar.classList.remove('show');
            }
        }
        
        function clearCompare() {
            compareItems = [];
            updateCompareBar();
            showNotification('Comparaison vidée', 'info');
        }
        
        function compareProducts() {
            if (compareItems.length < 2) {
                showNotification('Sélectionnez au moins 2 produits à comparer', 'error');
                return;
            }
            
            // Rediriger vers une page de comparaison (à créer)
            showNotification('Page de comparaison en cours de développement', 'info');
        }
        
        // ===== VUE RAPIDE =====
        function quickView(productId) {
            const modal = document.getElementById('quick-view-modal');
            const content = document.getElementById('quick-view-content');
            
            // Trouver les détails du produit
            const cards = document.querySelectorAll('.card');
            let productCard = null;
            
            cards.forEach(card => {
                const buttons = card.querySelectorAll('button');
                buttons.forEach(btn => {
                    if (btn.getAttribute('onclick')?.includes(productId)) {
                        productCard = card;
                    }
                });
            });
            
            if (productCard) {
                const title = productCard.querySelector('h3, h4')?.textContent;
                const image = productCard.querySelector('img')?.src;
                const price = productCard.querySelector('.price')?.textContent;
                const farm = productCard.querySelector('.ferme')?.textContent;
                const stock = productCard.querySelector('.stock')?.textContent;
                
                content.innerHTML = `
                    <div style="display: flex; gap: 20px;">
                        <img src="${image}" alt="${title}" style="width: 200px; height: 200px; object-fit: cover; border-radius: 8px;">
                        <div style="flex: 1;">
                            <h2>${title}</h2>
                            <p style="color: #666; margin: 10px 0;">${farm}</p>
                            <p style="font-size: 1.2rem; font-weight: bold; color: var(--primary);">${price}</p>
                            <p style="margin: 10px 0;">${stock}</p>
                            <div style="margin-top: 20px;">
                                <button onclick="addToCart(${productId}); closeQuickView();" class="btn-buy" style="padding: 10px 20px; margin-right: 10px;">🛒 Ajouter au panier</button>
                                <button onclick="closeQuickView()" style="padding: 10px 20px; background: #6c757d; color: white; border: none; border-radius: 8px; cursor: pointer;">Fermer</button>
                            </div>
                        </div>
                    </div>
                `;
                
                modal.style.display = 'block';
            }
        }
        
        function closeQuickView() {
            document.getElementById('quick-view-modal').style.display = 'none';
        }
        
        // ===== NOTIFICATIONS =====
        function showNotification(message, type = 'info') {
            const notification = document.getElementById('notification-float');
            const messageElement = document.getElementById('notification-message');
            
            messageElement.textContent = message;
            notification.className = `notification-float ${type} show`;
            
            setTimeout(() => {
                hideNotification();
            }, 3000);
        }
        
        function hideNotification() {
            const notification = document.getElementById('notification-float');
            notification.classList.remove('show');
        }
        
        // ===== NAVIGATION MOBILE =====
        function toggleMobileMenu() {
            const mobileNav = document.querySelector('.mobile-nav');
            const overlay = document.querySelector('.mobile-nav-overlay');
            
            mobileNav.classList.add('active');
            overlay.classList.add('active');
            document.body.style.overflow = 'hidden';
        }
        
        function closeMobileMenu() {
            const mobileNav = document.querySelector('.mobile-nav');
            const overlay = document.querySelector('.mobile-nav-overlay');
            
            mobileNav.classList.remove('active');
            overlay.classList.remove('active');
            document.body.style.overflow = '';
        }
        
        // ===== RECHERCHE AVANCÉE AVEC SUGGESTIONS =====
        function initializeSearchSuggestions() {
            const searchInput = document.getElementById('search-input');
            const suggestionsContainer = document.createElement('div');
            suggestionsContainer.className = 'search-suggestions';
            searchInput.parentNode.appendChild(suggestionsContainer);
            
            let searchTimeout;
            
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                const query = this.value.trim();
                
                if (query.length < 2) {
                    suggestionsContainer.classList.remove('active');
                    return;
                }
                
                searchTimeout = setTimeout(() => {
                    generateSearchSuggestions(query, suggestionsContainer);
                }, 300);
            });
            
            // Fermer les suggestions en cliquant dehors
            document.addEventListener('click', function(e) {
                if (!searchInput.contains(e.target) && !suggestionsContainer.contains(e.target)) {
                    suggestionsContainer.classList.remove('active');
                }
            });
        }
        
        function generateSearchSuggestions(query, container) {
            const allProducts = [];
            document.querySelectorAll('.card').forEach(card => {
                const title = card.querySelector('h3, h4')?.textContent;
                const farm = card.querySelector('.ferme')?.textContent;
                
                if (title) {
                    allProducts.push({ title, farm });
                }
            });
            
            const suggestions = allProducts.filter(product => 
                product.title.toLowerCase().includes(query.toLowerCase()) ||
                product.farm.toLowerCase().includes(query.toLowerCase())
            ).slice(0, 5);
            
            if (suggestions.length > 0) {
                container.innerHTML = suggestions.map(product => `
                    <div class="suggestion-item" onclick="selectSuggestion('${product.title}')">
                        <strong>${product.title}</strong>
                        <small style="color: #666; margin-left: 10px;">${product.farm}</small>
                    </div>
                `).join('');
                container.classList.add('active');
            } else {
                container.innerHTML = `
                    <div class="suggestion-item">
                        Aucun résultat trouvé pour "${query}"
                    </div>
                `;
                container.classList.add('active');
            }
        }
        
        function selectSuggestion(title) {
            document.getElementById('search-input').value = title;
            document.querySelector('.search-suggestions').classList.remove('active');
            searchProducts();
        }
        
        // ===== OPTIMISATION DES PERFORMANCES =====
        function optimizeImages() {
            const images = document.querySelectorAll('img[loading="lazy"]');
            
            if ('IntersectionObserver' in window) {
                const imageObserver = new IntersectionObserver((entries) => {
                    entries.forEach(entry => {
                        if (entry.isIntersecting) {
                            const img = entry.target;
                            img.src = img.dataset.src || img.src;
                            img.classList.remove('lazy');
                            imageObserver.unobserve(img);
                        }
                    });
                });
                
                images.forEach(img => imageObserver.observe(img));
            }
        }
        
        // ===== ACCESSIBILITÉ AMÉLIORÉE =====
        function enhanceAccessibility() {
            // Gérer le focus pour les utilisateurs de clavier
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeQuickView();
                    closeMobileMenu();
                }
            });
            
            // Ajouter des attributs ARIA
            const buttons = document.querySelectorAll('button[onclick]');
            buttons.forEach(btn => {
                if (!btn.getAttribute('aria-label')) {
                    btn.setAttribute('aria-label', btn.textContent);
                }
            });
        }
        
        // ===== ANALYTICS SIMPLIFIÉ =====
        function trackUserInteraction(action, element) {
            // Simuler un suivi des interactions utilisateur
            console.log(`User action: ${action} on ${element}`);
            
            // Enregistrer dans localStorage pour analyse future
            const interactions = JSON.parse(localStorage.getItem('user_interactions') || '[]');
            interactions.push({
                action,
                element,
                timestamp: new Date().toISOString()
            });
            
            // Garder seulement les 100 dernières interactions
            if (interactions.length > 100) {
                interactions.shift();
            }
            
            localStorage.setItem('user_interactions', JSON.stringify(interactions));
        }
        
        // ===== INITIALISATION =====
        function initializeAdvancedFeatures() {
            // Charger les préférences sauvegardées
            const savedPrefs = localStorage.getItem('agrivente_search_prefs');
            if (savedPrefs) {
                const prefs = JSON.parse(savedPrefs);
                // Appliquer les préférences si nécessaire
            }
            
            // Initialiser les nouvelles fonctionnalités
            initializeSearchSuggestions();
            optimizeImages();
            enhanceAccessibility();
            
            // Fermer la modal quand on clique en dehors
            window.onclick = function(event) {
                const modal = document.getElementById('quick-view-modal');
                if (event.target === modal) {
                    closeQuickView();
                }
            };
            
            // Animation d'entrée pour les cartes
            const observer = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('animate-slide-in');
                    }
                });
            });
            
            document.querySelectorAll('.card').forEach(card => {
                observer.observe(card);
            });
            
            // Suivi des interactions
            document.addEventListener('click', function(e) {
                if (e.target.matches('button, .btn, a')) {
                    trackUserInteraction('click', e.target.textContent || e.target.className);
                }
            });
            
            // Optimisation du scroll
            let scrollTimeout;
            window.addEventListener('scroll', function() {
                if (scrollTimeout) {
                    clearTimeout(scrollTimeout);
                }
                
                scrollTimeout = setTimeout(function() {
                    // Actions à effectuer après la fin du scroll
                    document.body.classList.remove('scrolling');
                }, 150);
                
                document.body.classList.add('scrolling');
            });
        }
    </script>
</body>
</html>
