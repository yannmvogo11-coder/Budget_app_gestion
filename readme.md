BudgetApp - Application de Gestion Budgétaire

Version 1.0.0

Il s'agit d'une application web complète de gestion budgétaire permettant de suivre les recettes, les dépenses et et analyser l'exécution du budget mensuel.

Table des matières

-1. Fonctionnalités
-2. Technologies utilisées
-3. Prérequis
-4. Installation
-5. Structure du projet
-6. Rôles et permissions
-7. Configuration
-8. Captures d'écran
-9. Contributions


 Fonctionnalités

 1. Fonctionnalités principales

-Tableau de bord dynamique
  - Vue d'ensemble des recettes et dépenses du mois
  - Calcul automatique du solde
  - Visualisation de l'exécution du budget par catégorie
  - Affichage des dernières opérations

-Gestion des catégories (Admin & Gestionnaire)
  - Création de catégories personnalisées (Recettes/Dépenses)
  - Activation/désactivation des catégories
  - Suivi de l'utilisation des catégories

-Gestion des budgets (Admin & Gestionnaire)
  - Définition de budgets prévisionnels mensuels par catégorie
  - Suivi de l'exécution du budget avec pourcentages
  - Alertes visuelles (Normal, Attention, Dépassé)
  - Filtrage par mois et année

-Gestion des opérations (Tous les utilisateurs)
  - Enregistrement des recettes et dépenses
  - Association aux catégories
  - Modes de paiement multiples (Espèces, Virement, Chèque, Carte)
  - Filtrage avancé par type, mois et année
  - Permissions : modification/suppression uniquement pour le créateur ou admin/gestionnaire

-Paramètres du compte
  - Modification des informations personnelles (nom, prénom, email)
  - Changement de mot de passe sécurisé
  - Mode sombre (Dark Mode) avec sauvegarde de préférence

Sécurité

- Authentification par email et mot de passe
- Gestion des sessions utilisateur
- Système de permissions par rôle (RBAC)
- Protection contre les injections SQL (requêtes préparées)
- Validation des données côté serveur

Design

- Interface moderne et responsive
- Composants UI intuitifs
- Animations et transitions fluides
- Mode clair/sombre
- Icônes Font Awesome
- Palette de couleurs cohérente

Technologies utilisées

Backend
- PHP 8.0+ - Langage serveur
- MySQL-WAMPSERVER- pour  Base de données
- PDO - Couche d'abstraction pour la base de données

 Frontend
- HTML5 - Structure
- CSS3 - S
- JavaScript - Interactivité
- Font Awesome 

Architecture
- MVC
- Sessions PHP - Gestion de l'authentification
- 

 Prérequis

- Serveur web : WAMPSERVER
- PHP : 8.0 ou supérieur
- Base de données : MySQL 
- Extensions PHP :
  - PDO
  - pdo_mysql
  - 
 


2. Configuration de la base de données

```sql
CREATE DATABASE budget_app CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

Importez le schéma de base de données :
-- Base de données : `budget_app`
--

-- --------------------------------------------------------

--
-- Structure de la table `budgets`
--

DROP TABLE IF EXISTS `budgets`;
CREATE TABLE IF NOT EXISTS `budgets` (
  `id` int NOT NULL AUTO_INCREMENT,
  `categorie_id` int DEFAULT NULL,
  `mois` int DEFAULT NULL,
  `annee` int DEFAULT NULL,
  `montant` decimal(12,2) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `categorie_id` (`categorie_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `budgets`
--

INSERT INTO `budgets` (`id`, `categorie_id`, `mois`, `annee`, `montant`, `created_at`) VALUES
(4, 6, 1, 2026, '1150000.00', '2026-01-22 14:36:56'),
(5, 8, 1, 2026, '500000.00', '2026-01-22 14:40:36');

-- --------------------------------------------------------

--
-- Structure de la table `categories`
--

DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) DEFAULT NULL,
  `type` enum('Depense','Recette') DEFAULT NULL,
  `actif` tinyint(1) DEFAULT '1',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `categories`
--

INSERT INTO `categories` (`id`, `nom`, `type`, `actif`, `created_at`, `updated_at`) VALUES
(8, 'Appareils', 'Recette', 1, '2026-01-22 14:40:10', NULL),
(7, 'Fournitures', 'Depense', 1, '2026-01-22 14:26:59', NULL),
(6, 'Personnel', 'Depense', 1, '2026-01-22 14:25:49', NULL);

-- --------------------------------------------------------

--
-- Structure de la table `operations`
--

DROP TABLE IF EXISTS `operations`;
CREATE TABLE IF NOT EXISTS `operations` (
  `id` int NOT NULL AUTO_INCREMENT,
  `date_operation` date DEFAULT NULL,
  `montant` decimal(12,2) DEFAULT NULL,
  `type` enum('Depense','Recette') DEFAULT NULL,
  `categorie_id` int DEFAULT NULL,
  `description` text,
  `mode_paiement` varchar(50) DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `categorie_id` (`categorie_id`),
  KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `operations`
--

INSERT INTO `operations` (`id`, `date_operation`, `montant`, `type`, `categorie_id`, `description`, `mode_paiement`, `user_id`, `created_at`) VALUES
(4, '2026-01-22', '25000.00', 'Recette', 8, '', 'Carte', 1, '2026-01-22 14:41:38'),
(5, '2026-01-22', '250000.00', 'Depense', 6, 'Paie pour le personnel', 'Virement', 1, '2026-01-22 14:45:44');

-- --------------------------------------------------------

--
-- Structure de la table `users`
--

DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) DEFAULT NULL,
  `prenom` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `nouveau_password` varchar(255) DEFAULT NULL,
  `role` enum('Administrateur','Gestionnaire','Utilisateur') DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Déchargement des données de la table `users`
--

INSERT INTO `users` (`id`, `nom`, `prenom`, `email`, `password`, `nouveau_password`, `role`, `created_at`, `updated_at`, `deleted_at`) VALUES
(1, 'Jordan', 'Yann', 'admin@budgetapp.local', 'password123', NULL, 'Administrateur', '2026-01-19 16:35:42', '2026-01-21 20:34:44', NULL),
(2, 'Tockodi', 'Timothée', 'gestionnaire@budgetapp.local', 'tommy123', 'tommy123', 'Gestionnaire', '2026-01-19 16:35:42', '2026-01-21 20:59:45', NULL),
(3, 'Atangana', 'Patrick', 'user@budgetapp.local', 'password123', NULL, 'Utilisateur', '2026-01-19 16:35:42', '2026-01-21 20:48:38', NULL);
COMMIT;


3. Configuration du fichier database.php

Créez le fichier `config/database.php` :

```php
<?php
$host = "localhost";
$db   = "budget_app";
$user = "root";
$pass = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Erreur connexion DB: " . $e->getMessage());
}
?>
```

 4. Créer un utilisateur administrateur

```sql
INSERT INTO users (nom, prenom, email, password, role) 
VALUES ('Admin', 'Super', 'admin@budgetapp.local', 'admin123', 'Administrateur');
```



Lancer l'application

Accédez à : `http://localhost/budget_app_gestion/`

**Connexion par défaut :**
- Email : `admin@budgetapp.local`
- Mot de passe : `admin123`

Structure du projet

```
budget_app_gestion/
├── assets/
│   ├── css/
│   │   ├── dashboard.css      # Pour la mise en forme Styles + Dark Mode
│   │   ├── forms.css          # Pour le style des formulaires
│   │   └── login.css          # Pour le style page de connexion
│   └── js/
│       └── darkmode.js        # Pour gérer le mode sombre
├── auth/
│   ├── login.php              # La page de connexion
│   └── logout.php             # Déconnexion
├── config/
│   └── database.php           # Configuration base de données
├── helpers/
│   └── auth_helper.php        # Fonctions d'authentification
├── VIEWS/
│   ├── budgets/
│   │   ├── index.php          # Page de Liste des budgets
│   │   ├── create.php         # Page de Création de budget
│   │   ├── edit.php           # Page de Modification de budget
│   │   └── delete.php         # Page de Suppression de budget
│   ├── categories/
│   │   ├── index.php          # Page de Liste des catégories
│   │   ├── create.php         # Page de Création des catégorie
│   │   ├── edit.php           # Page de Modification une catégorie
│   │   └── delete.php         # Page de Suppression une catégorie
│   ├── operations/
│   │   ├── index.php          # Page de Liste des opérations
│   │   ├── create.php         # Page de Création des opérations
│   │   ├── edit.php           # Page de Modification d'opération
│   │   └── delete.php         # Page de Suppression une opération
│   └── settings/
|        |
         |__settings.php   # Page de Paramètres du compte
├── dashboard.php              # Page de Tableau de bord
├── sidebar.php                # Menu de navigation intégrée partout
└── README.md                  # Documentation du projet
```

Rôles et permissions

Administrateur
- Accès complet à toutes les fonctionnalités
- Gestion des catégories (CRUD complet)
- Gestion des budgets (CRUD complet)
- Gestion de toutes les opérations (modification/suppression de n'importe quelle opération)
- Accès aux paramètres du compte

Gestionnaire
- Gestion des catégories (CRUD complet)
- Gestion des budgets (CRUD complet)
- Gestion de toutes les opérations (modification/suppression de n'importe quelle opération)
- Accès aux paramètres du compte

Utilisateur
- Consultation du tableau de bord
- Création d'opérations
- Modification/suppression uniquement de ses propres opérations
- Accès aux paramètres du compte
- Pas d'accès aux catégories et budgets

Configuration

```php
$host = "localhost";        // Hôte de la base de données
$db   = "budget_app";       // Nom de la base de données
$user = "root";             // Utilisateur
$pass = "";                 // Mot de passe
```

Personnalisation

Couleurs principales (assets/css/dashboard.css)
```css
/* Couleur primaire */
Orange: #FF6B35;

/* Couleur du menu latéral */
Bleu: #285684;

/* Mode sombre */
--dark-bg: #1a1a1a;
--dark-card: #2d2d2d;
```

Langue
L'application est en français



Auteur

MVOGO YANN JORDAN ADRIANI
- Email: yannmvogo11@icloud.com

Remerciements
- M. ATANGANA, professeur de programmation web



