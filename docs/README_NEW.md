# AgriVente 2.0 - Plateforme Moderne de Vente de Produits Agricoles

## 🌿 Description

AgriVente est une plateforme web moderne qui connecte directement les agriculteurs locaux avec les consommateurs, permettant la vente de produits frais de saison sans intermédiaires. Cette version 2.0 a été complètement refondue avec une architecture moderne et des fonctionnalités avancées.

## 🚀 Nouvelles Fonctionnalités de la Version 2.0

### Architecture Moderne
- **Structure MVC** : Séparation claire des responsabilités
- **Routing moderne** : Système de routage PHP élégant
- **Templates PHP** : Séparation du code et du HTML
- **JavaScript modulaire** : Architecture ES6+ avec composants réutilisables
- **CSS organisé** : Variables CSS, modules et responsive design

### Fonctionnalités Utilisateur
- **Recherche avancée** : En temps réel avec filtres multiples
- **Panier intelligent** : Gestion AJAX avec synchronisation automatique
- **Système de commandes** : Processus complet de validation
- **Messagerie instantanée** : Chat client-producteur en temps réel
- **Notifications** : Système de notifications en temps réel
- **Favoris** : Sauvegarde des produits préférés
- **Avis et notations** : Système d'évaluation des produits

### Fonctionnalités Administrateur
- **Tableau de bord complet** : Statistiques détaillées en temps réel
- **Gestion des utilisateurs** : Administration complète des comptes
- **Gestion des produits** : Modération et validation
- **Système de rapports** : Export et analyse des données
- **Configuration avancée** : Paramètres personnalisables

### Performances et UX
- **Lazy loading** : Chargement optimisé des images
- **Cache intelligent** : Mise en cache des données fréquemment utilisées
- **Animations fluides** : Micro-interactions et transitions
- **Responsive design** : Adaptation parfaite à tous les écrans
- **Accessibilité** : Conforme WCAG 2.1 AA
- **SEO optimisé** : Balisage sémantique et métadonnées

## 📁 Structure des Dossiers

```
AgriVente/
├── core/                          # Cœur de l'application
│   ├── config.php                # Configuration principale
│   ├── database.php              # Gestion de la base de données
│   ├── router.php                # Système de routage
│   └── functions.php              # Fonctions utilitaires
├── templates/                      # Templates HTML
│   ├── layout.php                # Template principal
│   ├── home.php                  # Page d'accueil
│   ├── login.php                 # Connexion
│   ├── register.php              # Inscription
│   └── ...                      # Autres templates
├── assets/                        # Ressources statiques
│   ├── css/                      # Feuilles de style
│   │   ├── main.css              # Styles principaux et variables
│   │   ├── components.css        # Composants UI
│   │   └── responsive.css        # Design responsive
│   ├── js/                       # Fichiers JavaScript
│   │   ├── main.js               # Logique principale
│   │   ├── components.js         # Composants UI
│   │   └── ajax.js               # Appels API et services
│   └── images/                   # Images du site
├── api/                          # Endpoints API
├── includes/                      # Fichiers inclus (legacy)
├── database.sql                   # Structure de la base de données
├── index_new.php                  # Point d'entrée principal
└── README_NEW.md                  # Documentation
```

## 🛠️ Installation

### Prérequis
- PHP 7.4+ avec extensions PDO, JSON, cURL
- MySQL/MariaDB 5.7+
- Apache/Nginx avec mod_rewrite
- Composer (optionnel pour les dépendances)

### Configuration

1. **Base de données**
   ```sql
   mysql -u root -p
   CREATE DATABASE agrivente_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   USE agrivente_db;
   SOURCE database.sql;
   ```

2. **Configuration**
   ```bash
   cp core/config.example.php core/config.php
   # Éditer les paramètres de base de données
   ```

3. **Permissions**
   ```bash
   chmod -R 755 assets/
   chmod -R 644 assets/images/
   ```

4. **Serveur web**
   - Configurer le DocumentRoot vers le répertoire AgriVente
   - Activer mod_rewrite (Apache) ou équivalent Nginx
   - Rediriger toutes les requêtes vers `index_new.php`

### URL d'accès
- Local : `http://localhost/agrivente/`
- Production : `https://votre-domaine.com/`

## 🎨 Personnalisation

### Thèmes et Couleurs
Les couleurs sont définies dans `assets/css/main.css` via les variables CSS :
```css
:root {
    --primary: #2d6a4f;
    --secondary: #40916c;
    --accent: #ffb703;
    /* ... */
}
```

### Composants JavaScript
Les composants sont réutilisables et peuvent être étendus :
```javascript
// Utiliser un composant existant
const modal = new App.components.modal();
modal.open('mon-modal');

// Créer un composant personnalisé
class MonComposant {
    constructor(options) {
        // Logique du composant
    }
}
```

## 📚 Documentation Technique

### Architecture MVC
- **Modèles** : Interactions avec la base de données
- **Vues** : Templates PHP avec séparation du HTML
- **Contrôleurs** : Logique métier et routing

### Services API
Les services JavaScript sont organisés par fonctionnalité :
- `AuthService` : Gestion de l'authentification
- `ProductService` : Gestion des produits
- `CartService` : Gestion du panier
- `OrderService` : Gestion des commandes
- `MessageService` : Messagerie
- `NotificationService` : Notifications

### Base de Données
Structure relationnelle complète avec :
- Tables utilisateurs avec rôles
- Produits avec catégories et stocks
- Commandes avec détails et suivi
- Messagerie et notifications
- Avis et évaluations

## 🔧 Développement

### Outils recommandés
- **IDE** : VS Code, PhpStorm
- **Extensions navigateur** : React DevTools, Vue DevTools
- **Testing** : PHPUnit, Cypress
- **Version control** : Git

### Standards de code
- **PHP** : PSR-12, PSR-4
- **JavaScript** : ES6+, airbnb style guide
- **CSS** : BEM, CSS custom properties
- **Accessibilité** : WCAG 2.1 AA

### Scripts utiles
```bash
# Validation syntaxique PHP
find . -name "*.php" -exec php -l {} \;

# Minification CSS/JS
npm run build

# Tests automatisés
npm test
```

## 🚀 Déploiement

### Production
1. **Configuration serveur**
   - Activer HTTPS avec certificat SSL
   - Configurer les en-têtes de sécurité
   - Activer la compression Gzip

2. **Optimisation**
   - Minifier CSS/JS
   - Optimiser les images
   - Activer le cache navigateur

3. **Monitoring**
   - Configurer les logs d'erreurs
   - Mettre en place des alertes de performance
   - Surveiller les ressources serveur

### Docker (Optionnel)
```dockerfile
FROM php:7.4-apache
COPY . /var/www/html/
RUN docker-php-ext-install pdo_mysql
EXPOSE 80
```

## 🔒 Sécurité

### Mesures implémentées
- **Password hashing** : bcrypt avec salt unique
- **CSRF protection** : Tokens pour les formulaires
- **XSS protection** : Échappement des sorties
- **SQL injection** : Requêtes préparées
- **Session security** : Configuration sécurisée des cookies
- **Input validation** : Validation côté client et serveur

### Recommandations
- Mettre à jour régulièrement les dépendances
- Utiliser HTTPS en production
- Limiter les tentatives de connexion
- Sauvegarder régulièrement la base de données

## 📊 Performance

### Optimisations
- **Lazy loading** des images
- **Cache applicatif** pour les données fréquentes
- **Compression Gzip** des réponses
- **CDN** pour les ressources statiques
- **Database indexing** optimisé

### Monitoring
- **Page load time** < 2 secondes
- **First Contentful Paint** < 1.5 secondes
- **Lighthouse score** > 90

## 🌍 Internationalisation

### Support multilingue
- Structure prévue pour i18n
- Fichiers de traduction par langue
- Détection automatique de la langue
- Formatage des nombres et dates locaux

## 🤝 Contribution

### Guidelines
1. Forker le projet
2. Créer une branche feature
3. Commits avec messages clairs
4. Pull request avec description

### Standards de commits
```
feat: Ajout nouvelle fonctionnalité
fix: Correction de bug
docs: Mise à jour documentation
style: Refactorisation code
test: Ajout tests
```

## 📄 License

Ce projet est sous license MIT - voir le fichier LICENSE pour plus de détails.

## 🆘 Support

- **Documentation** : `/docs`
- **Issues** : GitHub Issues
- **Email** : support@agrivente.sn
- **Téléphone** : +221 33 123 45 67

---

**AgriVente 2.0** - De la terre à votre table, avec modernité et performance.

*Made with ❤️ au Sénégal*
