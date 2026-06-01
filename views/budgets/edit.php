<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

// Vérifier l'authentification
requireAuth();

// Vérifier les permissions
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

// Récupérer l'ID du budget
$id = $_GET['id'] ?? null;

if (!$id) {
    setFlashMessage('error', 'Budget non trouvé.');
    header("Location: index.php");
    exit();
}

// Récupérer les informations du budget
try {
    $stmt = $pdo->prepare("SELECT * FROM budgets WHERE id = ?");
    $stmt->execute([$id]);
    $budget = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$budget) {
        setFlashMessage('error', 'Budget non trouvé.');
        header("Location: index.php");
        exit();
    }
} catch (Exception $e) {
    setFlashMessage('error', 'Erreur lors de la récupération du budget.');
    header("Location: index.php");
    exit();
}

// Récupérer les catégories actives
try {
    $stmt = $pdo->query("SELECT id, nom, type FROM categories WHERE actif = 1 ORDER BY nom ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $categories = [];
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $categorie_id = $_POST['categorie_id'] ?? '';
    $montant = $_POST['montant'] ?? '';
    $mois = $_POST['mois'] ?? '';
    $annee = $_POST['annee'] ?? '';
    
    $errors = [];
    
    // Validation
    if (empty($categorie_id)) {
        $errors[] = "Veuillez sélectionner une catégorie.";
    }
    
    if (empty($montant) || $montant <= 0) {
        $errors[] = "Le montant prévu doit être supérieur à 0.";
    }
    
    if (empty($mois) || $mois < 1 || $mois > 12) {
        $errors[] = "Mois invalide.";
    }
    
    if (empty($annee)) {
        $errors[] = "Année invalide.";
    }
    
    // Vérifier si un autre budget existe pour cette catégorie/période
    if (!empty($categorie_id) && !empty($mois) && !empty($annee)) {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM budgets WHERE categorie_id = ? AND mois = ? AND annee = ? AND id != ?");
        $stmt->execute([$categorie_id, $mois, $annee, $id]);
        if ($stmt->fetchColumn() > 0) {
            $errors[] = "Un autre budget existe déjà pour cette catégorie et cette période.";
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE budgets 
                SET categorie_id = ?, montant = ?, mois = ?, annee = ?
                WHERE id = ?
            ");
            
            $stmt->execute([
                $categorie_id,
                $montant,
                $mois,
                $annee,
                $id
            ]);
            
            setFlashMessage('success', 'Budget modifié avec succès !');
            header("Location: index.php?mois=" . $mois . "&annee=" . $annee);
            exit();
        } catch (Exception $e) {
            $errors[] = "Erreur lors de la modification : " . $e->getMessage();
        }
    }
} else {
    // Pré-remplir le formulaire
    $_POST = $budget;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Modifier budget | BudgetApp</title>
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
                <h1>Modifier le budget</h1>
                <p class="subtitle">Modifiez les informations du budget</p>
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
                        <label for="categorie_id">
                            Catégorie <span class="required">*</span>
                        </label>
                        <select id="categorie_id" name="categorie_id" class="form-control" required>
                            <option value="">-- Sélectionnez une catégorie --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" <?= (isset($_POST['categorie_id']) && $_POST['categorie_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nom']) ?> (<?= $cat['type'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="montant">
                            Montant prévu (FCFA) <span class="required">*</span>
                        </label>
                        <input 
                            type="number" 
                            id="montant" 
                            name="montant" 
                            class="form-control"
                            placeholder="Ex: 500000"
                            value="<?= htmlspecialchars($_POST['montant'] ?? '') ?>"
                            min="0"
                            step="0.01"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="mois">
                            Mois <span class="required">*</span>
                        </label>
                        <select id="mois" name="mois" class="form-control" required>
                            <?php 
                            $mois = [
                                '01' => 'Janvier', '02' => 'Février', '03' => 'Mars', '04' => 'Avril',
                                '05' => 'Mai', '06' => 'Juin', '07' => 'Juillet', '08' => 'Août',
                                '09' => 'Septembre', '10' => 'Octobre', '11' => 'Novembre', '12' => 'Décembre'
                            ];
                            foreach ($mois as $num => $nom):
                            ?>
                                <option value="<?= $num ?>" <?= (isset($_POST['mois']) && $_POST['mois'] == $num) ? 'selected' : '' ?>>
                                    <?= $nom ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="annee">
                            Année <span class="required">*</span>
                        </label>
                        <select id="annee" name="annee" class="form-control" required>
                            <?php 
                            $currentYear = date('Y');
                            for ($y = $currentYear - 1; $y <= $currentYear + 5; $y++): 
                            ?>
                                <option value="<?= $y ?>" <?= (isset($_POST['annee']) && $_POST['annee'] == $y) ? 'selected' : '' ?>>
                                    <?= $y ?>
                                </option>
                            <?php endfor; ?>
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
                        Enregistrer les modifications
                    </button>
                </div>
            </form>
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