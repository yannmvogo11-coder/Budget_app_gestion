<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

// Vérifier l'authentification
requireAuth();

// Vérifier les permissions (Administrateur et Gestionnaire uniquement)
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

// Récupérer toutes les catégories
try {
    $stmt = $pdo->query("
        SELECT * 
        FROM categories
        ORDER BY created_at DESC
    ");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des catégories : " . $e->getMessage();
    $categories = [];
}

// Messages flash
$success = getFlashMessage('success');
$error = getFlashMessage('error');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Catégories | BudgetApp</title>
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
                <h1>Catégories budgétaires</h1>
                <p class="subtitle">Gérez les catégories de recettes et dépenses</p>
            </div>
            <a href="create.php" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i>
                Nouvelle catégorie
            </a>
        </div>

        <?php if ($success): ?>
            <div class="alert alert-success">
                <i class="fa-solid fa-check-circle"></i>
                <?= htmlspecialchars($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error">
                <i class="fa-solid fa-exclamation-circle"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <div class="content-wrapper">
            <?php if (count($categories) > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Nom</th>
                                <th>Type</th>
                                <th>Statut</th>
                                <th>Date création</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($categories as $categorie): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($categorie['nom']) ?></strong></td>
                                    <td>
                                        <?php if ($categorie['type'] === 'Recette'): ?>
                                            <span class="badge badge-success">
                                                <i class="fa-solid fa-arrow-down"></i> Recette
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">
                                                <i class="fa-solid fa-arrow-up"></i> Dépense
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($categorie['actif'] == 1): ?>
                                            <span class="badge badge-success">Active</span>
                                        <?php else: ?>
                                            <span class="badge badge-secondary">Inactive</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= date('d/m/Y à H:i', strtotime($categorie['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit.php?id=<?= $categorie['id'] ?>" class="action-btn action-btn-edit" title="Modifier">
                                                <i class="fa-solid fa-pen"></i>
                                            </a>
                                            <form method="POST" action="delete.php" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette catégorie ?');">
                                                <input type="hidden" name="id" value="<?= $categorie['id'] ?>">
                                                <button type="submit" class="action-btn action-btn-delete" title="Supprimer">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="fa-solid fa-folder-open"></i>
                    </div>
                    <h3>Aucune catégorie</h3>
                    <p>Commencez par créer votre première catégorie budgétaire</p>
                    <a href="create.php" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i>
                        Créer une catégorie
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>
</div>

<script>
// Gestion du Dark Mode
document.addEventListener('DOMContentLoaded', function() {
    const darkMode = localStorage.getItem('darkMode');
    if (darkMode === 'enabled') {
        document.body.classList.add('dark-mode');
    }
});
</script>

</body>
</html>