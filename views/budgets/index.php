<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

// Vérifier l'authentification
requireAuth();

// Vérifier les permissions (Administrateur et Gestionnaire uniquement)
requireRole(['Administrateur', 'Gestionnaire']);

// Configuration de la page
$page = 'budgets';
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

// Récupérer le mois/année actuels
$currentMonth = date('m');
$currentYear = date('Y');

// Filtres
$filterMonth = $_GET['mois'] ?? $currentMonth;
$filterYear = $_GET['annee'] ?? $currentYear;

// Récupérer tous les budgets
try {
    $stmt = $pdo->prepare("
        SELECT b.*, c.nom as categorie_nom, c.type as categorie_type
        FROM budgets b
        INNER JOIN categories c ON b.categorie_id = c.id
        WHERE b.mois = ? AND b.annee = ?
        ORDER BY b.created_at DESC
    ");
    $stmt->execute([$filterMonth, $filterYear]);
    $budgets = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer les totaux
    $totalRecettes = 0;
    $totalDepenses = 0;
    
    foreach ($budgets as $budget) {
        if ($budget['categorie_type'] === 'Recette') {
            $totalRecettes += $budget['montant'];
        } else {
            $totalDepenses += $budget['montant'];
        }
    }
    
    $solde = $totalRecettes - $totalDepenses;
    
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des budgets : " . $e->getMessage();
    $budgets = [];
}

// Messages flash
$success = getFlashMessage('success');
$error = getFlashMessage('error');

// Fonction pour formater le montant
function formatMontant($montant) {
    return number_format($montant, 0, ',', ' ') . ' FCFA';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Budgets | BudgetApp</title>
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
                <h1>Gestion des budgets</h1>
                <p class="subtitle">Définissez les budgets prévisionnels par catégorie</p>
            </div>
            <a href="create.php" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i>
                Nouveau budget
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

        <!-- Filtres -->
        <div class="content-wrapper" style="margin-bottom: 20px;">
            <form method="GET" action="" style="display: flex; gap: 15px; align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="mois">Mois</label>
                    <select name="mois" id="mois" class="form-control">
                        <?php 
                        $mois = [
                            '01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril',
                            '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août',
                            '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'
                        ];
                        foreach ($mois as $num => $nom):
                        ?>
                            <option value="<?= $num ?>" <?= $filterMonth == $num ? 'selected' : '' ?>>
                                <?= $nom ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="annee">Année</label>
                    <select name="annee" id="annee" class="form-control">
                        <?php for ($y = date('Y') - 2; $y <= date('Y') + 2; $y++): ?>
                            <option value="<?= $y ?>" <?= $filterYear == $y ? 'selected' : '' ?>>
                                <?= $y ?>
                            </option>
                        <?php endfor; ?>
                    </select>
                </div>
                
                <button type="submit" class="btn btn-primary">
                    <i class="fa-solid fa-filter"></i>
                    Filtrer
                </button>
            </form>
        </div>

        <!-- Statistiques -->
        <?php if (count($budgets) > 0): ?>
            <div class="stats-summary">
                <div class="summary-card green">
                    <h3>Budget Recettes</h3>
                    <div class="value"><?= formatMontant($totalRecettes) ?></div>
                </div>
                <div class="summary-card red">
                    <h3>Budget Dépenses</h3>
                    <div class="value"><?= formatMontant($totalDepenses) ?></div>
                </div>
                <div class="summary-card <?= $solde >= 0 ? 'green' : 'red' ?>">
                    <h3>Solde Prévisionnel</h3>
                    <div class="value"><?= formatMontant($solde) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="content-wrapper">
            <?php if (count($budgets) > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Catégorie</th>
                                <th>Type</th>
                                <th>Montant prévu</th>
                                <th>Période</th>
                                <th>Date création</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($budgets as $budget): ?>
                                <tr>
                                    <td><strong><?= htmlspecialchars($budget['categorie_nom']) ?></strong></td>
                                    <td>
                                        <?php if ($budget['categorie_type'] === 'Recette'): ?>
                                            <span class="badge badge-success">
                                                <i class="fa-solid fa-arrow-down"></i> Recette
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">
                                                <i class="fa-solid fa-arrow-up"></i> Dépense
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><strong><?= formatMontant($budget['montant']) ?></strong></td>
                                    <td>
                                        <?php 
                                        $moisFormatted = str_pad($budget['mois'], 2, '0', STR_PAD_LEFT);
                                        echo isset($mois[$moisFormatted]) ? $mois[$moisFormatted] : $budget['mois'];
                                        ?> <?= $budget['annee'] ?>
                                    </td>
                                    <td><?= date('d/m/Y à H:i', strtotime($budget['created_at'])) ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <a href="edit.php?id=<?= $budget['id'] ?>" class="action-btn action-btn-edit" title="Modifier">
                                                <i class="fa-solid fa-pen"></i>
                                            </a>
                                            <form method="POST" action="delete.php" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer ce budget ?');">
                                                <input type="hidden" name="id" value="<?= $budget['id'] ?>">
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
                        <i class="fa-solid fa-sack-dollar"></i>
                    </div>
                    <h3>Aucun budget pour cette période</h3>
                    <p>Commencez par définir vos budgets prévisionnels pour <?= $mois[$filterMonth] ?> <?= $filterYear ?></p>
                    <a href="create.php" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i>
                        Créer un budget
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