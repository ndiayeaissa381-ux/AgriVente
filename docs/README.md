# AgriVente - Plateforme de Vente de Produits Agricoles Locaux

## Description

AgriVente est une plateforme web qui connecte directement les agriculteurs locaux avec les consommateurs, permettant la vente de produits frais de saison sans intermédiaires.

## Nouvelles Fonctionnalités Implémentées

### 1. Base de Données Complète
- **Structure SQL** (`database.sql`) : Tables pour utilisateurs, agriculteurs, produits, commandes, panier, messages, avis, etc.
- **Relations optimisées** : Intégrité référentielle et indexation pour de meilleures performances
- **Données initiales** : Catégories de produits et compte administrateur par défaut

### 2. Page d'Accueil Dynamique
- **Recherche en temps réel** : Filtrage instantané des produits
- **Filtres avancés** : Par catégorie, prix, produits bio
- **Affichage dynamique** : Produits chargés depuis la base de données
- **Interface responsive** : Adaptée à tous les écrans

### 3. Système de Panier d'Achat
- **Gestion complète** : Ajout, modification, suppression d'articles
- **Mise à jour en temps réel** : AJAX pour une meilleure expérience utilisateur
- **Calcul automatique** : Totals et frais de livraison
- **Persistance** : Panier conservé pendant la session

### 4. Système de Commandes
- **Processus complet** : Du panier à la confirmation
- **Options de livraison** : Retrait sur place ou livraison à domicile
- **Méthodes de paiement** : Orange Money, Wave, espèces
- **Suivi des commandes** : Statuts en temps réel
- **Emails de confirmation** : Notifications automatiques

### 5. Tableau de Bord Administrateur
- **Statistiques détaillées** : Users, produits, commandes, chiffre d'affaires
- **Gestion des utilisateurs** : Activation, désactivation, suppression
- **Vue d'ensemble** : Commandes récentes, nouveaux utilisateurs
- **Actions rapides** : Accès direct aux fonctionnalités principales

### 6. Espace Client Amélioré
- **Profil personnel** : Gestion des informations
- **Historique des commandes** : Suivi complet
- **Favoris** : Produits préférés
- **Messagerie** : Communication directe avec les agriculteurs

### 7. Système de Messagerie
- **Chat en temps réel** : Conversations client-producteur
- **Notifications** : Messages non lus
- **Historique** : Conservation des échanges
- **Interface intuitive** : Design moderne et responsive

### 8. Recherche et Filtrage Avancé
- **Recherche textuelle** : Par nom de produit
- **Filtres multiples** : Catégorie, prix, bio
- **Résultats instantanés** : Mise à jour dynamique
- **Performance optimisée** : Recherche côté client

## Structure des Fichiers

```
AgriVente/
|-- database.sql                 # Structure de la base de données
|-- config.php                   # Configuration de la connexion BDD
|-- fonctions.php                # Fonctions utilitaires
|-- index.php                    # Page d'accueil améliorée
|-- panier.php                   # Gestion du panier
|-- checkout.php                 # Finalisation de commande
|-- commande_confirmation.php     # Page de confirmation
|-- message.php                  # Messagerie client-producteur
|-- admin_dashboard.php          # Tableau de bord admin
|-- admin_users.php              # Gestion des utilisateurs
|-- client_dashboard.php         # Espace client
|-- agriculteur_dashboard.php    # Espace agriculteur
|-- ajax_add_panier.php          # AJAX - Ajout au panier
|-- ajax_update_panier.php       # AJAX - Mise à jour panier
|-- ajax_remove_panier.php       # AJAX - Suppression panier
|-- style.css                    # Styles CSS améliorés
|-- login.php                    # Connexion
|-- register.php                 # Inscription agriculteur
|-- register_client.php          # Inscription client
|-- logout.php                   # Déconnexion
|-- redirect.php                 # Redirection automatique
```

## Installation

### 1. Configuration de la Base de Données
1. Importer le fichier `database.sql` dans phpMyAdmin
2. Vérifier les paramètres de connexion dans `config.php`
3. Assurer que l'extension PDO est activée

### 2. Configuration du Serveur
- PHP 7.4+ requis
- MySQL/MariaDB
- Extension PDO MySQL
- Apache/Nginx avec mod_rewrite

### 3. Permissions
- Assurer les droits d'écriture sur les logs si nécessaire
- Vérifier les permissions des fichiers PHP

## Fonctionnalités Techniques

### Sécurité
- **Password hashing** : Utilisation de password_hash()
- **PDO prepared statements** : Protection contre SQL injection
- **Session sécurisée** : Vérification des rôles et permissions
- **XSS protection** : htmlspecialchars() sur les sorties

### Performance
- **Requêtes optimisées** : Indexation et jointures efficaces
- **AJAX** : Interactions sans rechargement complet
- **CSS optimisé** : Variables CSS et animations fluides
- **Images compressées** : Pexels avec paramètres de compression

### Responsive Design
- **Mobile-first** : Approche adaptative
- **Grid et Flexbox** : Layouts modernes
- **Media queries** : Points de rupture optimisés
- **Touch-friendly** : Interfaces adaptées au tactile

## Utilisation

### Pour les Clients
1. Créer un compte client
2. Parcourir les produits avec filtres
3. Ajouter au panier
4. Passer commande
5. Suivre la livraison
6. Contacter les producteurs

### Pour les Agriculteurs
1. S'inscrire comme agriculteur
2. Gérer leurs produits
3. Suivre les commandes
4. Communiquer avec les clients
5. Gérer leur profil

### Pour les Administrateurs
1. Accéder au tableau de bord
2. Gérer les utilisateurs
3. Surveiller les activités
4. Générer des rapports
5. Configurer la plateforme

## Améliorations Futures Possibles

1. **Application mobile** : Version iOS/Android
2. **Notifications push** : Alertes en temps réel
3. **Systeme d'avis** : Évaluation des produits et agriculteurs
4. **Carte interactive** : Géolocalisation des producteurs
5. **Promotions** : Codes de réduction et offres spéciales
6. **Abonnement** : Livraisons récurrentes
7. **Multilingue** : Support de plusieurs langues
8. **API REST** : Intégration avec des services tiers

## Support

Pour toute question ou problème technique, veuillez contacter l'administrateur système.

---

**AgriVente** - De la terre à votre table, en toute simplicité.
