<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

// Vérifier l'authentification
requireAuth();

// Vérifier les permissions
requireRole(['Administrateur', 'Gestionnaire']);

// Configuration de la page
$page = 'categories';
$username = $_SESSION['username'];
$role = $_SESSION['role'];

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

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = trim($_POST['nom'] ?? '');
    $type = $_POST['type'] ?? '';
    $actif = isset($_POST['actif']) && $_POST['actif'] === '1' ? 1 : 0;
    
    $errors = [];
    
    // Validation
    if (empty($nom)) {
        $errors[] = "Le nom de la catégorie est obligatoire.";
    }
    
    if (empty($type) || !in_array($type, ['Recette', 'Depense'])) {
        $errors[] = "Le type de catégorie est invalide.";
    }
    
    // Vérifier si la catégorie existe déjà
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM categories WHERE nom = ? AND type = ?");
    $stmt->execute([$nom, $type]);
    if ($stmt->fetchColumn() > 0) {
        $errors[] = "Une catégorie avec ce nom et ce type existe déjà.";
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO categories (nom, type, actif, created_at) 
                VALUES (?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $nom,
                $type,
                $actif
            ]);
            
            setFlashMessage('success', 'Catégorie créée avec succès !');
            header("Location: index.php");
            exit();
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la création : " . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Nouvelle catégorie | BudgetApp</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/forms.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<div class="app-container">
    <?php include __DIR__ . '/../../sidebar.php'; ?>

    <main class="main-content">
        <div class="page-title">
            <div>
                <h1>Nouvelle catégorie</h1>
                <p class="subtitle">Créez une nouvelle catégorie budgétaire</p>
            </div>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-exclamation-circle"></i>
                <div>
                    <?php foreach ($errors as $error): ?>
                        <p><?= htmlspecialchars($error) ?></p>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <div class="content-wrapper">
            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nom">
                            Nom de la catégorie <span class="required">*</span>
                        </label>
                        <input 
                            type="text" 
                            id="nom" 
                            name="nom" 
                            class="form-control"
                            placeholder="Ex: Personnel, Fournitures..."
                            value="<?= htmlspecialchars($_POST['nom'] ?? '') ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="type">
                            Type <span class="required">*</span>
                        </label>
                        <select id="type" name="type" class="form-control" required>
                            <option value="">-- Sélectionnez un type --</option>
                            <option value="Recette" <?= (isset($_POST['type']) && $_POST['type'] === 'Recette') ? 'selected' : '' ?>>
                                Recette
                            </option>
                            <option value="Depense" <?= (isset($_POST['type']) && $_POST['type'] === 'Depense') ? 'selected' : '' ?>>
                                Dépense
                            </option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="actif">
                            Statut <span class="required">*</span>
                        </label>
                        <select id="actif" name="actif" class="form-control" required>
                            <option value="1" <?= (!isset($_POST['actif']) || $_POST['actif'] === '1') ? 'selected' : '' ?>>
                                Active
                            </option>
                            <option value="0" <?= (isset($_POST['actif']) && $_POST['actif'] === '0') ? 'selected' : '' ?>>
                                Inactive
                            </option>
                        </select>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fa-solid fa-times"></i>
                        Annuler
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa-solid fa-check"></i>
                        Créer la catégorie
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

</body>
</html>