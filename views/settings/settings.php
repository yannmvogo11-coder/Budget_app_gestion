<?php
session_start();

// Chemins absolus pour éviter les erreurs
require_once $_SERVER['DOCUMENT_ROOT'] . '/budget_app_gestion/config/database.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/budget_app_gestion/helpers/auth_helper.php';

// Vérifier l'authentification
requireAuth();

// Configuration de la page
$page = 'settings';
$username = $_SESSION['username'] ?? '';
$role = $_SESSION['role'] ?? 'Utilisateur';

switch ($role) {
    case 'Administrateur':
        $initials = 'AD';
        $display_name = 'Administrateur';
        break;
    case 'Gestionnaire':
        $initials = 'GE';
        $display_name = 'Gestionnaire';
        break;
    default:
        $initials = 'US';
        $display_name = 'Utilisateur';
        break;
}

// Récupérer les informations de l'utilisateur
try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND deleted_at IS NULL");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$user) {
        session_destroy();
        header("Location: /budget_app_gestion/auth/login.php");
        exit();
    }
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des informations : " . $e->getMessage();
    $user = [];
}

// Traitement du formulaire de modification du profil
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $nom = trim($_POST['nom'] ?? '');
    $prenom = trim($_POST['prenom'] ?? '');
    $new_email = trim($_POST['email'] ?? '');
    
    $errors = [];
    
    if (empty($nom)) {
        $errors[] = "Le nom est obligatoire.";
    }
    
    if (empty($prenom)) {
        $errors[] = "Le prénom est obligatoire.";
    }
    
    if (empty($new_email) || !filter_var($new_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "L'email est invalide.";
    }
    
    // Vérifier si l'email existe déjà pour un autre utilisateur
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ? AND id != ? AND deleted_at IS NULL");
    $stmt->execute([$new_email, $_SESSION['user_id']]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "Cet email est déjà utilisé par un autre utilisateur.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("UPDATE users SET nom = ?, prenom = ?, email = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$nom, $prenom, $new_email, $_SESSION['user_id']]);
            
            $_SESSION['username'] = trim($prenom . ' ' . $nom);
            $user['nom'] = $nom;
            $user['prenom'] = $prenom;
            $user['email'] = $new_email;
            
            $success = "Profil mis à jour avec succès !";
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la mise à jour : " . $e->getMessage();
        }
    }
}

// Traitement du formulaire de modification du mot de passe
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'change_password') {
    $current_password = $_POST['current_password'] ?? '';
    $new_password = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    
    $errors_pwd = [];
    
    // Vérifier le mot de passe actuel (en priorité nouveau_password, sinon password)
    $passwordMatch = false;
    if (!empty($user['nouveau_password']) && $current_password === $user['nouveau_password']) {
        $passwordMatch = true;
    } elseif ($current_password === $user['password']) {
        $passwordMatch = true;
    }
    
    if (!$passwordMatch) {
        $errors_pwd[] = "Le mot de passe actuel est incorrect.";
    }
    
    if (empty($new_password) || strlen($new_password) < 6) {
        $errors_pwd[] = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
    }
    
    if ($new_password !== $confirm_password) {
        $errors_pwd[] = "Les mots de passe ne correspondent pas.";
    }
    
    if (empty($errors_pwd)) {
        try {
            // Mettre à jour nouveau_password et password
            $stmt = $pdo->prepare("UPDATE users SET nouveau_password = ?, password = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_password, $new_password, $_SESSION['user_id']]);
            
            $success_pwd = "Mot de passe modifié avec succès !";
        } catch (Exception $e) {
            $errors_pwd[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Paramètres | BudgetApp</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="/budget_app_gestion/assets/css/dashboard.css">
    <link rel="stylesheet" href="/budget_app_gestion/assets/css/forms.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        /* Toggle Switch pour Dark Mode */
        .dark-mode-section {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 20px;
            background-color: #F9FAFB;
            border-radius: 10px;
            margin-bottom: 25px;
        }
        
        body.dark-mode .dark-mode-section {
            background-color: #3d3d3d;
        }
        
        .dark-mode-info h3 {
            margin: 0 0 5px 0;
            font-size: 16px;
            font-weight: 600;
        }
        
        .dark-mode-info p {
            margin: 0;
            font-size: 14px;
            color: #6B7280;
        }
        
        body.dark-mode .dark-mode-info h3 {
            color: #e0e0e0;
        }
        
        body.dark-mode .dark-mode-info p {
            color: #a0a0a0;
        }
        
        .switch {
            position: relative;
            display: inline-block;
            width: 60px;
            height: 34px;
        }
        
        .switch input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        
        .slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #ccc;
            transition: .4s;
            border-radius: 34px;
        }
        
        .slider:before {
            position: absolute;
            content: "";
            height: 26px;
            width: 26px;
            left: 4px;
            bottom: 4px;
            background-color: white;
            transition: .4s;
            border-radius: 50%;
        }
        
        input:checked + .slider {
            background-color: #FF6B35;
        }
        
        input:checked + .slider:before {
            transform: translateX(26px);
        }
    </style>
</head>
<body>

<div class="app-container">
    <?php include $_SERVER['DOCUMENT_ROOT'] . '/budget_app_gestion/sidebar.php'; ?>

    <main class="main-content">
        <div class="page-title">
            <div>
                <h1>Paramètres du compte</h1>
                <p class="subtitle">Gérez vos informations personnelles</p>
            </div>
        </div>

        <!-- Section Dark Mode -->
        <div class="content-wrapper" style="margin-bottom: 25px;">
            <h2 style="font-size: 20px; margin-bottom: 20px; color: #1F2937;">
                <i class="fa-solid fa-moon"></i> Apparence
            </h2>
            
            <div class="dark-mode-section">
                <div class="dark-mode-info">
                    <h3>Mode sombre</h3>
                    <p>Activez le mode sombre pour réduire la fatigue oculaire</p>
                </div>
                <label class="switch">
                    <input type="checkbox" id="darkModeToggle">
                    <span class="slider"></span>
                </label>
            </div>
        </div>

        <!-- Section Informations du profil -->
        <div class="content-wrapper" style="margin-bottom: 25px;">
            <h2 style="font-size: 20px; margin-bottom: 20px; color: #1F2937;">
                <i class="fa-solid fa-user"></i> Informations du profil
            </h2>

            <?php if (isset($success)): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-check-circle"></i>
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <?php if (isset($errors) && !empty($errors)): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-exclamation-circle"></i>
                    <div>
                        <?php foreach ($errors as $error): ?>
                            <p><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="prenom">
                            Prénom <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="prenom" 
                            name="prenom" 
                            class="form-control"
                            value="<?= htmlspecialchars($user['prenom'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="nom">
                            Nom <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="nom" 
                            name="nom" 
                            class="form-control"
                            value="<?= htmlspecialchars($user['nom'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="email">
                            Adresse email <span class="required">*</span>
                        </label>
                        <input 
                            type="email" 
                            id="email" 
                            name="email" 
                            class="form-control"
                            value="<?= htmlspecialchars($user['email'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="role">Rôle</label>
                        <input 
                            type="text" 
                            id="role" 
                            class="form-control"
                            value="<?= htmlspecialchars($user['role'] ?? 'Utilisateur') ?>"
                            disabled
                        >
                    </div>

                    <div class="form-group">
                        <label for="created_at">Membre depuis</label>
                        <input 
                            type="text" 
                            id="created_at" 
                            class="form-control"
                            value="<?= isset($user['created_at']) ? date('d/m/Y', strtotime($user['created_at'])) : '-' ?>"
                            disabled
                        >
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-check"></i>
                        Enregistrer les modifications
                    </button>
                </div>
            </form>
        </div>

        <!-- Section Mot de passe -->
        <div class="content-wrapper">
            <h2 style="font-size: 20px; margin-bottom: 20px; color: #1F2937;">
                <i class="fa-solid fa-lock"></i> Modifier le mot de passe
            </h2>

            <?php if (isset($success_pwd)): ?>
                <div class="alert alert-success">
                    <i class="fa-solid fa-check-circle"></i>
                    <?= htmlspecialchars($success_pwd) ?>
                </div>
            <?php endif; ?>

            <?php if (isset($errors_pwd) && !empty($errors_pwd)): ?>
                <div class="alert alert-error">
                    <i class="fa-solid fa-exclamation-circle"></i>
                    <div>
                        <?php foreach ($errors_pwd as $error): ?>
                            <p><?= htmlspecialchars($error) ?></p>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <form method="POST" action="">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="current_password">
                            Mot de passe actuel <span class="required">*</span>
                        </label>
                        <input 
                            type="password" 
                            id="current_password" 
                            name="current_password" 
                            class="form-control"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="new_password">
                            Nouveau mot de passe <span class="required">*</span>
                        </label>
                        <input 
                            type="password" 
                            id="new_password" 
                            name="new_password" 
                            class="form-control"
                            minlength="6"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirm_password">
                            Confirmer le mot de passe <span class="required">*</span>
                        </label>
                        <input 
                            type="password" 
                            id="confirm_password" 
                            name="confirm_password" 
                            class="form-control"
                            minlength="6"
                            required
                        >
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-key"></i>
                        Modifier le mot de passe
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
// Gestion du Dark Mode
document.addEventListener('DOMContentLoaded', function() {
    // Vérifier la préférence stockée
    const darkMode = localStorage.getItem('darkMode');
    
    if (darkMode === 'enabled') {
        document.body.classList.add('dark-mode');
    }
    
    // Écouteur pour le toggle
    const darkModeToggle = document.getElementById('darkModeToggle');
    if (darkModeToggle) {
        // Mettre à jour l'état du toggle au chargement
        if (darkMode === 'enabled') {
            darkModeToggle.checked = true;
        }
        
        darkModeToggle.addEventListener('change', function() {
            if (this.checked) {
                document.body.classList.add('dark-mode');
                localStorage.setItem('darkMode', 'enabled');
            } else {
                document.body.classList.remove('dark-mode');
                localStorage.setItem('darkMode', 'disabled');
            }
        });
    }
});
</script>

</body>
</html>