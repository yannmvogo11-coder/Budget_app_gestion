<?php
session_start();

/* =========================
   SÉCURITÉ : utilisateur connecté
========================= */
if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

/* PAGE ACTIVE POUR LA SIDEBAR */
$page = 'dashboard';

/*INFOS UTILISATEUR*/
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

/*CONNEXION À LA BASE DE DONNÉES*/
require_once __DIR__ . '/config/database.php';

/*RÉCUPÉRATION DES DONNÉES DU MOIS EN COURS*/
$currentMonth = date('m');
$currentYear = date('Y');

try {
    // Vérifier s'il y a des opérations ce mois
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as total
        FROM operations 
        WHERE MONTH(date_operation) = ? 
        AND YEAR(date_operation) = ?
    ");
    $stmt->execute([$currentMonth, $currentYear]);
    $nombreOperations = $stmt->fetchColumn();
    
    $hasOperations = ($nombreOperations > 0);
    
    if ($hasOperations) {
        // Récupérer le total des recettes du mois
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(montant), 0) as total
            FROM operations 
            WHERE type = 'Recette' 
            AND MONTH(date_operation) = ? 
            AND YEAR(date_operation) = ?
        ");
        $stmt->execute([$currentMonth, $currentYear]);
        $totalRecettes = $stmt->fetchColumn();

        // Récupérer le total des dépenses du mois
        $stmt = $pdo->prepare("
            SELECT COALESCE(SUM(montant), 0) as total
            FROM operations 
            WHERE type = 'Depense' 
            AND MONTH(date_operation) = ? 
            AND YEAR(date_operation) = ?
        ");
        $stmt->execute([$currentMonth, $currentYear]);
        $totalDepenses = $stmt->fetchColumn();

        // Calculer le solde
        $solde = $totalRecettes - $totalDepenses;
    } else {
        $totalRecettes = 0;
        $totalDepenses = 0;
        $solde = 0;
    }

    // Récupérer l'exécution du budget par catégorie (top 2)
    $stmt = $pdo->prepare("
        SELECT 
            c.nom as categorie,
            b.montant as montant_prevu,
            COALESCE(SUM(o.montant), 0) as montant_realise,
            ROUND((COALESCE(SUM(o.montant), 0) / b.montant) * 100, 0) as pourcentage
        FROM budgets b
        INNER JOIN categories c ON b.categorie_id = c.id
        LEFT JOIN operations o ON o.categorie_id = b.categorie_id 
            AND MONTH(o.date_operation) = b.mois 
            AND YEAR(o.date_operation) = b.annee
        WHERE b.mois = ? AND b.annee = ?
        GROUP BY c.nom, b.montant
        ORDER BY pourcentage DESC
        LIMIT 2
    ");
    $stmt->execute([$currentMonth, $currentYear]);
    $budgetExecution = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Récupérer les dernières opérations (5 dernières)
    $stmt = $pdo->prepare("
        SELECT 
            o.description,
            o.montant,
            o.date_operation,
            o.type,
            o.mode_paiement,
            c.nom as categorie
        FROM operations o
        INNER JOIN categories c ON o.categorie_id = c.id
        WHERE MONTH(o.date_operation) = ? 
        AND YEAR(o.date_operation) = ?
        ORDER BY o.date_operation DESC, o.created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$currentMonth, $currentYear]);
    $dernieresOperations = $stmt->fetchAll(PDO::FETCH_ASSOC);

} catch (Exception $e) {
    $hasOperations = false;
    $totalRecettes = 0;
    $totalDepenses = 0;
    $solde = 0;
    $nombreOperations = 0;
    $budgetExecution = [];
    $dernieresOperations = [];
}

// Fonction pour formater les montants utilisant number_format
function formatMontant($montant) {
    return number_format($montant, 0, ',', ' ') . ' FCFA';
}

// Tableau des mois en français
$moisFr = [
    '01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril',
    '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août',
    '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Tableau de bord | BudgetApp</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- CSS -->
    <link rel="stylesheet" href="assets/css/dashboard.css">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<div class="app-container">

    <!--SIDEBAR -->
    <?php include 'sidebar.php'; ?>

    <!--  CONTENU PRINCIPal -->
    <main class="main-content">

        <!-- HEADER -->
        <header class="page-header">
            <div>
                <h1>Bonjour <?php echo htmlspecialchars($username); ?></h1>
                <p class="subtitle">Voici un aperçu de votre budget</p>
            </div>

            <div class="month-selector">
                <i class="fa-solid fa-calendar-days"></i>
                <span><?= $moisFr[$currentMonth] ?> <?= $currentYear ?></span>
            </div>
        </header>

        <?php if ($hasOperations): ?>
            <!-- STATS -->
            <section class="stats-grid">

                <div class="stat-card recettes">
                    <div class="stat-icon"><i class="fa-solid fa-arrow-trend-up"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Total Recettes</div>
                        <div class="stat-value"><?= formatMontant($totalRecettes) ?></div>
                        <div class="stat-period">Ce mois</div>
                    </div>
                </div>

                <div class="stat-card depenses">
                    <div class="stat-icon"><i class="fa-solid fa-arrow-trend-down"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Total Dépenses</div>
                        <div class="stat-value"><?= formatMontant($totalDepenses) ?></div>
                        <div class="stat-period">Ce mois</div>
                    </div>
                </div>

                <div class="stat-card solde">
                    <div class="stat-icon"><i class="fa-solid fa-coins"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Solde Global</div>
                        <div class="stat-value"><?= formatMontant($solde) ?></div>
                        <div class="stat-status"><?= $solde >= 0 ? 'Excédent' : 'Déficit' ?></div>
                    </div>
                </div>

                <div class="stat-card operations">
                    <div class="stat-icon"><i class="fa-solid fa-list-check"></i></div>
                    <div class="stat-content">
                        <div class="stat-label">Opérations</div>
                        <div class="stat-value"><?= $nombreOperations ?></div>
                        <div class="stat-period">Transactions</div>
                    </div>
                </div>

            </section>

            <!-- CONTENU -->
            <section class="content-grid">

                <!-- BUDGET -->
                <div class="budget-section">
                    <div class="section-header">
                        <h2>Exécution du budget</h2>
                        <span class="section-subtitle">Par catégorie</span>
                    </div>

                    <div class="budget-grid">
                        <?php if (count($budgetExecution) > 0): ?>
                            <?php foreach ($budgetExecution as $budget): ?>
                                <?php
                                    $pourcentage = $budget['pourcentage'];
                                    if ($pourcentage >= 100) {
                                        $badge = 'badge-danger';
                                        $badgeText = 'Dépassé';
                                        $progressClass = 'progress-danger';
                                    } elseif ($pourcentage >= 80) {
                                        $badge = 'badge-warning';
                                        $badgeText = 'Attention';
                                        $progressClass = 'progress-warning';
                                    } else {
                                        $badge = 'badge-success';
                                        $badgeText = 'Normal';
                                        $progressClass = 'progress-success';
                                    }
                                ?>
                                <div class="budget-card">
                                    <div class="budget-header">
                                        <span class="budget-name"><?= htmlspecialchars($budget['categorie']) ?></span>
                                        <span class="budget-badge <?= $badge ?>"><?= $badgeText ?></span>
                                    </div>
                                    <div class="progress-bar">
                                        <div class="progress-fill <?= $progressClass ?>" style="width:<?= min($pourcentage, 100) ?>%"></div>
                                    </div>
                                    <div class="budget-info">
                                        <span><?= formatMontant($budget['montant_realise']) ?> / <?= formatMontant($budget['montant_prevu']) ?></span>
                                        <span class="budget-percent"><?= $pourcentage ?>%</span>
                                    </div>
                                    <div class="budget-remaining">
                                        <span>Reste disponible</span>
                                        <span class="remaining-amount" style="color: <?= ($budget['montant_prevu'] - $budget['montant_realise']) >= 0 ? '#10B981' : '#EF4444' ?>">
                                            <?= formatMontant($budget['montant_prevu'] - $budget['montant_realise']) ?>
                                        </span>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div style="grid-column: 1 / -1; text-align: center; padding: 40px; color: #6B7280;">
                                <i class="fa-solid fa-chart-pie" style="font-size: 48px; margin-bottom: 15px; opacity: 0.3;"></i>
                                <p>Aucun budget défini pour ce mois</p>
                                <?php if ($role === 'Administrateur' || $role === 'Gestionnaire'): ?>
                                    <a href="views/budgets/create.php" style="color: #FF6B35; text-decoration: none; font-weight: 600;">
                                        <i class="fa-solid fa-plus"></i> Créer un budget
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- OPÉRATIONS -->
                <div class="operations-section">
                    <h2>Dernières opérations</h2>

                    <div class="operations-list">
                        <?php foreach ($dernieresOperations as $operation): ?>
                            <div class="operation-item">
                                <div class="operation-left">
                                    <div class="operation-icon icon-<?= $operation['type'] === 'Recette' ? 'recette' : 'depense' ?>">
                                        <i class="fa-solid fa-arrow-<?= $operation['type'] === 'Recette' ? 'down' : 'up' ?>"></i>
                                    </div>
                                    <div>
                                        <div class="operation-description"><?= htmlspecialchars($operation['description'] ?: $operation['categorie']) ?></div>
                                        <div class="operation-meta"><?= htmlspecialchars($operation['categorie']) ?> • <?= htmlspecialchars($operation['mode_paiement']) ?></div>
                                    </div>
                                </div>
                                <div class="operation-right">
                                    <div class="operation-amount amount-<?= $operation['type'] === 'Recette' ? 'recette' : 'depense' ?>">
                                        <?= $operation['type'] === 'Recette' ? '+' : '-' ?><?= formatMontant($operation['montant']) ?>
                                    </div>
                                    <div class="operation-date"><?= date('d/m/Y', strtotime($operation['date_operation'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

            </section>

        <?php else: ?>
            <!-- MESSAGE D'ACCUEIL VIDE -->
            <div class="empty-state" style="background: white; border-radius: 15px; padding: 80px 40px; text-align: center; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);">
                <div style="font-size: 80px; color: #D1D5DB; margin-bottom: 25px;">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
                <h2 style="font-size: 28px; color: #1F2937; margin-bottom: 15px; font-weight: 700;">
                    Bienvenue BudgetApp !
                </h2>
                <p style="font-size: 16px; color: #6B7280; margin-bottom: 35px; max-width: 600px; margin-left: auto; margin-right: auto; line-height: 1.6;">
                    Vous n'avez pas encore d'opérations enregistrées pour ce mois. Commencez par créer vos catégories, définir vos budgets et enregistrer vos premières transactions.
                </p>
                
                <div style="display: flex; gap: 15px; justify-content: center; flex-wrap: wrap;">
                    <?php if ($role === 'Administrateur' || $role === 'Gestionnaire'): ?>
                        <a href="views/categories/index.php" style="display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: #285684; color: white; text-decoration: none; border-radius: 10px; font-weight: 600; transition: all 0.3s;">
                            <i class="fa-solid fa-folder-open"></i>
                            Gérer les catégories
                        </a>
                        <a href="views/budgets/index.php" style="display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: #6B7280; color: white; text-decoration: none; border-radius: 10px; font-weight: 600; transition: all 0.3s;">
                            <i class="fa-solid fa-sack-dollar"></i>
                            Définir les budgets
                        </a>
                    <?php endif; ?>
                    <a href="views/operations/create.php" style="display: inline-flex; align-items: center; gap: 8px; padding: 14px 28px; background: #FF6B35; color: white; text-decoration: none; border-radius: 10px; font-weight: 600; transition: all 0.3s;">
                        <i class="fa-solid fa-plus"></i>
                        Créer une opération
                    </a>
                </div>
            </div>
        <?php endif; ?>

    </main>
</div>

</body>
</html>