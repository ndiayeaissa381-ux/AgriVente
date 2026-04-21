<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $title ?? 'AgriVente'; ?> | Plateforme de produits locaux</title>
    <meta name="description" content="<?php echo $description ?? 'Achetez des produits frais directement auprès des agriculteurs locaux'; ?>">
    <meta name="keywords" content="produits locaux, agriculture, sénégal, frais, bio">
    <meta name="author" content="AgriVente">
    
    <!-- Open Graph -->
    <meta property="og:title" content="<?php echo $title ?? 'AgriVente'; ?>">
    <meta property="og:description" content="<?php echo $description ?? 'Achetez des produits frais directement auprès des agriculteurs locaux'; ?>">
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?php echo APP_URL; ?>">
    <meta property="og:image" content="<?php echo APP_URL; ?>assets/images/logo.png">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="<?php echo APP_URL; ?>assets/images/favicon.ico">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- CSS -->
    <link rel="stylesheet" href="<?php echo APP_URL; ?>assets/css/main.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>assets/css/components.css">
    <link rel="stylesheet" href="<?php echo APP_URL; ?>assets/css/responsive.css">
    
    <!-- Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <?php if (isset($extra_css)): ?>
        <?php echo $extra_css; ?>
    <?php endif; ?>
</head>
<body class="<?php echo $body_class ?? ''; ?>">
    <!-- Notifications -->
    <div id="notification-container" class="notification-container"></div>
    
    <!-- Header -->
    <header class="header">
        <nav class="navbar">
            <div class="nav-container">
                <div class="nav-brand">
                    <a href="<?php echo APP_URL; ?>" class="brand-link">
                        <span class="brand-icon">🌿</span>
                        <span class="brand-text">Agri<span>Vente</span></span>
                    </a>
                </div>
                
                <div class="nav-menu" id="nav-menu">
                    <ul class="nav-list">
                        <li class="nav-item">
                            <a href="<?php echo APP_URL; ?>#produits" class="nav-link">Produits</a>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo APP_URL; ?>#carte" class="nav-link">Carte</a>
                        </li>
                        <li class="nav-item">
                            <a href="<?php echo APP_URL; ?>a-propos" class="nav-link">À propos</a>
                        </li>
                        
                        <?php if (isLoggedIn()): ?>
                            <li class="nav-item nav-dropdown">
                                <a href="#" class="nav-link dropdown-toggle">
                                    <i class="fas fa-user"></i>
                                    <span>Mon compte</span>
                                    <i class="fas fa-chevron-down"></i>
                                </a>
                                <ul class="dropdown-menu">
                                    <li><a href="<?php echo APP_URL; ?>dashboard">Tableau de bord</a></li>
                                    <li><a href="<?php echo APP_URL; ?>profile">Profil</a></li>
                                    <li><a href="<?php echo APP_URL; ?>orders">Mes commandes</a></li>
                                    <li><a href="<?php echo APP_URL; ?>messages">Messages</a></li>
                                    <li class="divider"></li>
                                    <li><a href="<?php echo APP_URL; ?>logout">Déconnexion</a></li>
                                </ul>
                            </li>
                            
                            <li class="nav-item">
                                <a href="<?php echo APP_URL; ?>panier" class="nav-link nav-cart">
                                    <i class="fas fa-shopping-cart"></i>
                                    <span class="cart-count" id="cart-count">0</span>
                                </a>
                            </li>
                            
                            <?php if (hasUnreadNotifications()): ?>
                                <li class="nav-item">
                                    <a href="<?php echo APP_URL; ?>notifications" class="nav-link nav-notifications">
                                        <i class="fas fa-bell"></i>
                                        <span class="notification-dot"></span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        <?php else: ?>
                            <li class="nav-item">
                                <a href="<?php echo APP_URL; ?>register" class="nav-link">S'inscrire</a>
                            </li>
                            <li class="nav-item">
                                <a href="<?php echo APP_URL; ?>login" class="nav-link btn btn-primary">Connexion</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </div>
                
                <button class="nav-toggle" id="nav-toggle">
                    <span></span>
                    <span></span>
                    <span></span>
                </button>
            </div>
        </nav>
    </header>

    <!-- Flash Messages -->
    <?php if (hasFlash(FLASH_SUCCESS)): ?>
        <div class="flash-message flash-success">
            <i class="fas fa-check-circle"></i>
            <span><?php echo getFlash(FLASH_SUCCESS); ?></span>
            <button class="flash-close">&times;</button>
        </div>
    <?php endif; ?>
    
    <?php if (hasFlash(FLASH_ERROR)): ?>
        <div class="flash-message flash-error">
            <i class="fas fa-exclamation-circle"></i>
            <span><?php echo getFlash(FLASH_ERROR); ?></span>
            <button class="flash-close">&times;</button>
        </div>
    <?php endif; ?>
    
    <?php if (hasFlash(FLASH_WARNING)): ?>
        <div class="flash-message flash-warning">
            <i class="fas fa-exclamation-triangle"></i>
            <span><?php echo getFlash(FLASH_WARNING); ?></span>
            <button class="flash-close">&times;</button>
        </div>
    <?php endif; ?>
    
    <?php if (hasFlash(FLASH_INFO)): ?>
        <div class="flash-message flash-info">
            <i class="fas fa-info-circle"></i>
            <span><?php echo getFlash(FLASH_INFO); ?></span>
            <button class="flash-close">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Main Content -->
    <main class="main">
        <?php echo $content; ?>
    </main>

    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-grid">
                <div class="footer-section">
                    <h3>AgriVente</h3>
                    <p>La plateforme qui connecte directement les agriculteurs locaux avec les consommateurs pour des produits frais et de qualité.</p>
                    <div class="social-links">
                        <a href="#" class="social-link"><i class="fab fa-facebook"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-instagram"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-twitter"></i></a>
                        <a href="#" class="social-link"><i class="fab fa-whatsapp"></i></a>
                    </div>
                </div>
                
                <div class="footer-section">
                    <h4>Liens utiles</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo APP_URL; ?>#produits">Produits</a></li>
                        <li><a href="<?php echo APP_URL; ?>agriculteurs">Agriculteurs</a></li>
                        <li><a href="<?php echo APP_URL; ?>comment-ca-marche">Comment ça marche</a></li>
                        <li><a href="<?php echo APP_URL; ?>blog">Blog</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul class="footer-links">
                        <li><a href="<?php echo APP_URL; ?>aide">Centre d'aide</a></li>
                        <li><a href="<?php echo APP_URL; ?>contact">Contact</a></li>
                        <li><a href="<?php echo APP_URL; ?>faq">FAQ</a></li>
                        <li><a href="<?php echo APP_URL; ?>mentions-legales">Mentions légales</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Newsletter</h4>
                    <p>Inscrivez-vous pour recevoir nos dernières offres et nouveautés.</p>
                    <form class="newsletter-form" id="newsletter-form">
                        <input type="email" placeholder="Votre email" required>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> AgriVente. Tous droits réservés.</p>
                <p>Made with <i class="fas fa-heart" style="color: var(--accent);"></i> au Sénégal</p>
            </div>
        </div>
    </footer>

    <!-- Scripts -->
    <script src="<?php echo APP_URL; ?>assets/js/main.js"></script>
    <script src="<?php echo APP_URL; ?>assets/js/components.js"></script>
    <script src="<?php echo APP_URL; ?>assets/js/ajax.js"></script>
    
    <?php if (isset($extra_js)): ?>
        <?php echo $extra_js; ?>
    <?php endif; ?>
    
    <script>
        // Initialisation des composants
        document.addEventListener('DOMContentLoaded', function() {
            // Navigation mobile
            initMobileNav();
            
            // Dropdown menus
            initDropdowns();
            
            // Flash messages
            initFlashMessages();
            
            // Notifications
            initNotifications();
            
            <?php if (isset($page_script)): ?>
                <?php echo $page_script; ?>
            <?php endif; ?>
        });
    </script>
</body>
</html>
