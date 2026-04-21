<!-- Hero Section -->
<section class="hero" id="home">
    <div class="hero-container">
        <div class="hero-content">
            <h1 class="hero-title">
                Mangez frais,<br>
                soutenez nos agriculteurs
            </h1>
            <p class="hero-subtitle">
                Des produits locaux, sans intermédiaires, livrés ou à retirer près de chez vous.
            </p>
            <div class="hero-actions">
                <a href="#produits" class="btn btn-primary btn-large">
                    <i class="fas fa-shopping-basket"></i>
                    Voir le marché
                </a>
                <a href="#comment-ca-marche" class="btn btn-outline btn-large">
                    <i class="fas fa-play-circle"></i>
                    Comment ça marche
                </a>
            </div>
        </div>
        <div class="hero-image">
            <div class="hero-illustration">
                <div class="floating-element floating-1">🥬</div>
                <div class="floating-element floating-2">🍅</div>
                <div class="floating-element floating-3">🌾</div>
                <div class="floating-element floating-4">🥕</div>
            </div>
        </div>
    </div>
    <div class="hero-scroll">
        <i class="fas fa-chevron-down"></i>
    </div>
</section>

<!-- Stats Section -->
<section class="stats-section">
    <div class="container">
        <div class="stats-grid">
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-users"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number" data-target="150">0</h3>
                    <p class="stat-label">Agriculteurs partenaires</p>
                </div>
            </div>
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number" data-target="2500">0</h3>
                    <p class="stat-label">Commandes livrées</p>
                </div>
            </div>
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-leaf"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number" data-target="50">0</h3>
                    <p class="stat-label">Produits disponibles</p>
                </div>
            </div>
            <div class="stat-item">
                <div class="stat-icon">
                    <i class="fas fa-star"></i>
                </div>
                <div class="stat-content">
                    <h3 class="stat-number" data-target="4.8">0</h3>
                    <p class="stat-label">Note moyenne</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- How it works -->
<section class="how-it-works" id="comment-ca-marche">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Comment ça marche</h2>
            <p class="section-subtitle">Simple, rapide et efficace</p>
        </div>
        
        <div class="steps-grid">
            <div class="step-item">
                <div class="step-number">1</div>
                <div class="step-icon">
                    <i class="fas fa-search"></i>
                </div>
                <h3 class="step-title">Découvrez</h3>
                <p class="step-description">Parcourez notre sélection de produits frais et locaux</p>
            </div>
            
            <div class="step-item">
                <div class="step-number">2</div>
                <div class="step-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h3 class="step-title">Commandez</h3>
                <p class="step-description">Ajoutez vos produits préférés au panier</p>
            </div>
            
            <div class="step-item">
                <div class="step-number">3</div>
                <div class="step-icon">
                    <i class="fas fa-credit-card"></i>
                </div>
                <h3 class="step-title">Payez</h3>
                <p class="step-description">Choisissez votre mode de paiement sécurisé</p>
            </div>
            
            <div class="step-item">
                <div class="step-number">4</div>
                <div class="step-icon">
                    <i class="fas fa-truck"></i>
                </div>
                <h3 class="step-title">Recevez</h3>
                <p class="step-description">Livraison ou retrait selon votre choix</p>
            </div>
        </div>
    </div>
</section>

<!-- Products Section -->
<section class="products-section" id="produits">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Nos produits de saison</h2>
            <p class="section-subtitle">Directement de la ferme à votre table</p>
        </div>
        
        <!-- Search and Filters -->
        <div class="search-filters">
            <div class="search-bar">
                <div class="search-input-wrapper">
                    <i class="fas fa-search"></i>
                    <input type="text" id="search-input" placeholder="Rechercher un produit..." class="search-input">
                    <button type="button" id="clear-search" class="clear-search">&times;</button>
                </div>
            </div>
            
            <div class="filters-bar">
                <div class="filter-group">
                    <label for="category-filter" class="filter-label">Catégorie</label>
                    <select id="category-filter" class="filter-select">
                        <option value="">Toutes catégories</option>
                        <?php foreach ($categories ?? [] as $category): ?>
                            <option value="<?php echo $category['nom']; ?>"><?php echo $category['nom']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label for="price-filter" class="filter-label">Prix</label>
                    <select id="price-filter" class="filter-select">
                        <option value="">Tous prix</option>
                        <option value="0-1000">Moins de 1000 FCFA</option>
                        <option value="1000-3000">1000 - 3000 FCFA</option>
                        <option value="3000+">Plus de 3000 FCFA</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="bio-filter" class="filter-checkbox">
                        <span class="checkbox-text">Produits bio</span>
                    </label>
                </div>
                
                <button type="button" id="reset-filters" class="btn btn-outline">
                    <i class="fas fa-redo"></i>
                    Réinitialiser
                </button>
            </div>
        </div>
        
        <!-- Products Grid -->
        <div class="products-grid" id="products-grid">
            <?php if (!empty($products)): ?>
                <?php foreach ($products as $product): ?>
                    <div class="product-card" data-category="<?php echo $product['categorie_nom']; ?>" data-price="<?php echo $product['prix_unitaire']; ?>" data-bio="<?php echo $product['is_bio'] ? 'true' : 'false'; ?>">
                        <div class="product-image">
                            <img src="<?php echo $product['image_url'] ?: APP_URL . 'assets/images/placeholder-product.jpg'; ?>" alt="<?php echo $product['nom']; ?>" loading="lazy">
                            <?php if ($product['is_bio']): ?>
                                <span class="product-badge bio-badge">🌿 Bio</span>
                            <?php endif; ?>
                            
                            <div class="product-actions">
                                <button type="button" class="btn-icon btn-favorite" data-product-id="<?php echo $product['id']; ?>">
                                    <i class="far fa-heart"></i>
                                </button>
                                <button type="button" class="btn-icon btn-quick-view" data-product-id="<?php echo $product['id']; ?>">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </div>
                        </div>
                        
                        <div class="product-content">
                            <div class="product-header">
                                <h3 class="product-title"><?php echo $product['nom']; ?></h3>
                                <div class="product-farm">
                                    <i class="fas fa-map-marker-alt"></i>
                                    <?php echo $product['nom_ferme']; ?>
                                </div>
                            </div>
                            
                            <div class="product-info">
                                <div class="product-price">
                                    <?php echo formatPrix($product['prix_unitaire']); ?>
                                    <span class="price-unit">/ <?php echo $product['unite']; ?></span>
                                </div>
                                
                                <div class="product-stock">
                                    <i class="fas fa-box"></i>
                                    <?php echo $product['stock_disponible']; ?> <?php echo $product['unite']; ?>
                                </div>
                            </div>
                            
                            <div class="product-footer">
                                <button type="button" class="btn btn-primary btn-add-cart" data-product-id="<?php echo $product['id']; ?>">
                                    <i class="fas fa-cart-plus"></i>
                                    Ajouter
                                </button>
                                <button type="button" class="btn btn-outline btn-contact" data-agriculteur-id="<?php echo $product['agriculteur_id']; ?>">
                                    <i class="fas fa-comment"></i>
                                    Contacter
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-products">
                    <div class="no-products-icon">🌱</div>
                    <h3>Aucun produit disponible</h3>
                    <p>Revenez bientôt pour découvrir nos nouveaux produits de saison !</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Load More -->
        <div class="load-more-container">
            <button type="button" id="load-more" class="btn btn-outline btn-large">
                <i class="fas fa-plus"></i>
                Charger plus de produits
            </button>
        </div>
    </div>
</section>

<!-- Map Section -->
<section class="map-section" id="carte">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Où nous trouver</h2>
            <p class="section-subtitle">Nos points de retrait et agriculteurs partenaires</p>
        </div>
        
        <div class="map-container">
            <div class="map-wrapper">
                <iframe 
                    src="https://www.openstreetmap.org/export/embed.html?bbox=-17.55%2C14.65%2C-17.35%2C14.85&layer=mapnik" 
                    width="100%" 
                    height="450" 
                    style="border: 0; border-radius: var(--radius-lg);" 
                    allowfullscreen="" 
                    loading="lazy"
                    referrerpolicy="no-referrer-when-downgrade"
                    title="Carte AgriVente - Dakar">
                </iframe>
            </div>
            
            <div class="map-legend">
                <h4>Légende</h4>
                <div class="legend-items">
                    <div class="legend-item">
                        <span class="legend-icon">📍</span>
                        <span>Point de retrait</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-icon">🌾</span>
                        <span>Ferme partenaire</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-icon">🚚</span>
                        <span>Zone de livraison</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Testimonials Section -->
<section class="testimonials-section">
    <div class="container">
        <div class="section-header">
            <h2 class="section-title">Ce que disent nos clients</h2>
            <p class="section-subtitle">Des témoignages authentiques</p>
        </div>
        
        <div class="testimonials-slider">
            <div class="testimonial-item">
                <div class="testimonial-content">
                    <div class="testimonial-stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">
                        "Des produits incroyablement frais ! Je peux vraiment goûter la différence avec les produits du supermarché."
                    </p>
                </div>
                <div class="testimonial-author">
                    <div class="author-avatar">
                        <img src="<?php echo APP_URL; ?>assets/images/avatar-1.jpg" alt="Marie Ndiaye">
                    </div>
                    <div class="author-info">
                        <h4 class="author-name">Marie Ndiaye</h4>
                        <p class="author-role">Cliente fidèle</p>
                    </div>
                </div>
            </div>
            
            <div class="testimonial-item">
                <div class="testimonial-content">
                    <div class="testimonial-stars">
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </div>
                    <p class="testimonial-text">
                        "En tant qu'agriculteur, cette plateforme m'a permis de vendre directement aux consommateurs et d'améliorer mes revenus."
                    </p>
                </div>
                <div class="testimonial-author">
                    <div class="author-avatar">
                        <img src="<?php echo APP_URL; ?>assets/images/avatar-2.jpg" alt="Ibrahim Fall">
                    </div>
                    <div class="author-info">
                        <h4 class="author-name">Ibrahim Fall</h4>
                        <p class="author-role">Agriculteur partenaire</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Newsletter Section -->
<section class="newsletter-section">
    <div class="container">
        <div class="newsletter-content">
            <div class="newsletter-text">
                <h2 class="newsletter-title">Restez informé</h2>
                <p class="newsletter-subtitle">
                    Recevez nos dernières offres et découvrez les nouveaux produits de saison
                </p>
            </div>
            <form class="newsletter-form" id="newsletter-form-home">
                <div class="newsletter-input-group">
                    <input type="email" placeholder="Votre adresse email" required class="newsletter-input">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-paper-plane"></i>
                        S'inscrire
                    </button>
                </div>
            </form>
        </div>
    </div>
</section>
