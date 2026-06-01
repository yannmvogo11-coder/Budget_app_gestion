<?php
// Sécurité : éviter l'accès direct
if (!isset($page)) {
    $page = '';
}

// Déterminer le chemin racine selon la page actuelle
// Si on est dans models/, on remonte de 2 niveaux, sinon 0 niveau
$isInModels = (strpos($_SERVER['PHP_SELF'], '/views/') !== false);
$rootPath = $isInModels ? '../../' : '';
?>
<aside class="sidebar">
    <div class="sidebar-header">
        <div class="logo">
            <span class="logo-icon"><i class="fa-solid fa-wallet"></i></span>
            <span class="logo-text">BudgetApp</span>
        </div>
    </div>

    <nav class="sidebar-nav">

        <a href="<?= $rootPath ?>dashboard.php" class="nav-item <?= $page === 'dashboard' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-solid fa-chart-line"></i></span>
            <span class="nav-text">Tableau de bord</span>
        </a>

        <a href="<?= $rootPath ?>views/budgets/index.php" class="nav-item <?= $page === 'budgets' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-solid fa-sack-dollar"></i></span>
            <span class="nav-text">Budgets</span>
        </a>

        <a href="<?= $rootPath ?>views/categories/index.php" class="nav-item <?= $page === 'categories' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-solid fa-folder-open"></i></span>
            <span class="nav-text">Catégories</span>
        </a>

        <a href="<?= $rootPath ?>views/operations/index.php" class="nav-item <?= $page === 'operations' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-solid fa-credit-card"></i></span>
            <span class="nav-text">Opérations</span>
        </a>
        
        <a href="<?= $rootPath ?>views/settings/settings.php" class="nav-item <?= $page === 'settings' ? 'active' : '' ?>">
            <span class="nav-icon"><i class="fa-solid fa-sliders"></i></span>
            <span class="nav-text">Paramètres</span>
        </a>

        <a href="<?= $rootPath ?>auth/logout.php" class="nav-item">
            <span class="nav-icon"><i class="fa-solid fa-right-from-bracket"></i></span>
            <span class="nav-text">Déconnexion</span>
        </a>

    </nav>

    <div class="sidebar-footer">
        <div class="user-card">
            <div class="user-avatar"><?= strtoupper($initials) ?></div>
            <div class="user-details">
                <div class="user-name"><?= htmlspecialchars($username) ?></div>
                <div class="user-role"><?= htmlspecialchars($display_name) ?></div>
            </div>
        </div>
    </div>
</aside>