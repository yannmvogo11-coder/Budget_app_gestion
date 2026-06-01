<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

// Vérifier l'authentification
requireAuth();

// Configuration de la page
$page = 'operations';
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

// Filtres
$filterType = $_GET['type'] ?? '';
$filterMonth = $_GET['mois'] ?? date('m');
$filterYear = $_GET['annee'] ?? date('Y');

// Construire la requête avec filtres
$sql = "
    SELECT o.*, c.nom as categorie_nom, c.type as categorie_type, 
           CONCAT(u.prenom, ' ', u.nom) as created_by_name 
    FROM operations o
    INNER JOIN categories c ON o.categorie_id = c.id
    LEFT JOIN users u ON o.user_id = u.id
    WHERE MONTH(o.date_operation) = ? AND YEAR(o.date_operation) = ?
";

$params = [$filterMonth, $filterYear];

if (!empty($filterType)) {
    $sql .= " AND o.type = ?";
    $params[] = $filterType;
}

$sql .= " ORDER BY o.date_operation DESC, o.created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $operations = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Calculer les totaux
    $totalRecettes = 0;
    $totalDepenses = 0;
    
    foreach ($operations as $operation) {
        if ($operation['type'] === 'Recette') {
            $totalRecettes += $operation['montant'];
        } else {
            $totalDepenses += $operation['montant'];
        }
    }
    
    $solde = $totalRecettes - $totalDepenses;
    
} catch (Exception $e) {
    $error = "Erreur lors de la récupération des opérations : " . $e->getMessage();
    $operations = [];
    $totalRecettes = 0;
    $totalDepenses = 0;
    $solde = 0;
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
    <title>Opérations | BudgetApp</title>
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
                <h1>Gestion des opérations</h1>
                <p class="subtitle">Enregistrez vos recettes et dépenses</p>
            </div>
            <a href="create.php" class="btn btn-primary">
                <i class="fa-solid fa-plus"></i>
                Nouvelle opération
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
            <form method="GET" action="" style="display: flex; gap: 15px; align-items: end; flex-wrap: wrap;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="type">Type</label>
                    <select name="type" id="type" class="form-control">
                        <option value="">Tous les types</option>
                        <option value="Recette" <?= $filterType === 'Recette' ? 'selected' : '' ?>>Recettes</option>
                        <option value="Depense" <?= $filterType === 'Depense' ? 'selected' : '' ?>>Dépenses</option>
                    </select>
                </div>
                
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
        <?php if (count($operations) > 0): ?>
            <div class="stats-summary">
                <div class="summary-card green">
                    <h3>Total Recettes</h3>
                    <div class="value"><?= formatMontant($totalRecettes) ?></div>
                </div>
                <div class="summary-card red">
                    <h3>Total Dépenses</h3>
                    <div class="value"><?= formatMontant($totalDepenses) ?></div>
                </div>
                <div class="summary-card <?= $solde >= 0 ? 'green' : 'red' ?>">
                    <h3>Solde</h3>
                    <div class="value"><?= formatMontant($solde) ?></div>
                </div>
            </div>
        <?php endif; ?>

        <div class="content-wrapper">
            <?php if (count($operations) > 0): ?>
                <div class="table-responsive">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Type</th>
                                <th>Catégorie</th>
                                <th>Description</th>
                                <th>Montant</th>
                                <th>Mode de paiement</th>
                                <th>Créé par</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($operations as $operation): ?>
                                <tr>
                                    <td><?= date('d/m/Y', strtotime($operation['date_operation'])) ?></td>
                                    <td>
                                        <?php if ($operation['type'] === 'Recette'): ?>
                                            <span class="badge badge-success">
                                                <i class="fa-solid fa-arrow-down"></i> Recette
                                            </span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">
                                                <i class="fa-solid fa-arrow-up"></i> Dépense
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($operation['categorie_nom']) ?></td>
                                    <td><?= htmlspecialchars($operation['description'] ?? '-') ?></td>
                                    <td>
                                        <strong style="color: <?= $operation['type'] === 'Recette' ? '#10B981' : '#EF4444' ?>">
                                            <?= $operation['type'] === 'Recette' ? '+' : '-' ?><?= formatMontant($operation['montant']) ?>
                                        </strong>
                                    </td>
                                    <td>
                                        <span class="badge badge-info"><?= htmlspecialchars($operation['mode_paiement']) ?></span>
                                    </td>
                                    <td><?= htmlspecialchars($operation['created_by_name'] ?? '-') ?></td>
                                    <td>
                                        <div class="action-buttons">
                                            <?php 
                                            // Permettre modification seulement si admin/gestionnaire OU si c'est l'utilisateur qui l'a créé
                                            $canEdit = ($role === 'Administrateur' || $role === 'Gestionnaire') || 
                                                       ($operation['user_id'] == $_SESSION['user_id']);
                                            ?>
                                            <?php if ($canEdit): ?>
                                                <a href="edit.php?id=<?= $operation['id'] ?>" class="action-btn action-btn-edit" title="Modifier">
                                                    <i class="fa-solid fa-pen"></i>
                                                </a>
                                                <form method="POST" action="delete.php" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir supprimer cette opération ?');">
                                                    <input type="hidden" name="id" value="<?= $operation['id'] ?>">
                                                    <button type="submit" class="action-btn action-btn-delete" title="Supprimer">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span style="color: #9CA3AF; font-size: 12px;">Pas d'accès</span>
                                            <?php endif; ?>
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
                        <i class="fa-solid fa-credit-card"></i>
                    </div>
                    <h3>Aucune opération pour cette période</h3>
                    <p>Commencez par enregistrer votre première transaction</p>
                    <a href="create.php" class="btn btn-primary">
                        <i class="fa-solid fa-plus"></i>
                        Créer une opération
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