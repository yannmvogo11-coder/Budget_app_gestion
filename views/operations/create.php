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

// Récupérer les catégories actives
try {
    $stmt = $pdo->query("SELECT id, nom, type FROM categories WHERE actif = 1 ORDER BY type, nom ASC");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $categories = [];
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $type = $_POST['type'] ?? '';
    $categorie_id = $_POST['categorie_id'] ?? '';
    $montant = $_POST['montant'] ?? '';
    $date_operation = $_POST['date_operation'] ?? '';
    $mode_paiement = $_POST['mode_paiement'] ?? '';
    $description = trim($_POST['description'] ?? '');
    
    $errors = [];
    
    // Validation
    if (empty($type) || !in_array($type, ['Recette', 'Depense'])) {
        $errors[] = "Type d'opération invalide.";
    }
    
    if (empty($categorie_id)) {
        $errors[] = "Veuillez sélectionner une catégorie.";
    }
    
    if (empty($montant) || $montant <= 0) {
        $errors[] = "Le montant doit être supérieur à 0.";
    }
    
    if (empty($date_operation)) {
        $errors[] = "La date de l'opération est obligatoire.";
    }
    
    if (empty($mode_paiement)) {
        $errors[] = "Le mode de paiement est obligatoire.";
    }
    
    // Vérifier que la catégorie correspond au type
    if (!empty($categorie_id) && !empty($type)) {
        $stmt = $pdo->prepare("SELECT type FROM categories WHERE id = ?");
        $stmt->execute([$categorie_id]);
        $catType = $stmt->fetchColumn();
        
        if ($catType !== $type) {
            $errors[] = "La catégorie sélectionnée ne correspond pas au type d'opération.";
        }
    }
    
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO operations (type, categorie_id, montant, date_operation, mode_paiement, description, user_id, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");
            
            $stmt->execute([
                $type,
                $categorie_id,
                $montant,
                $date_operation,
                $mode_paiement,
                $description,
                $_SESSION['user_id']
            ]);
            
            setFlashMessage('success', 'Opération créée avec succès !');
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
    <title>Nouvelle opération | BudgetApp</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="../../assets/css/dashboard.css">
    <link rel="stylesheet" href="../../assets/css/forms.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <script>
        // Filtrer les catégories selon le type sélectionné
        function filterCategories() {
            const type = document.getElementById('type').value;
            const categorieSelect = document.getElementById('categorie_id');
            const options = categorieSelect.querySelectorAll('option');
            
            options.forEach(option => {
                if (option.value === '') {
                    option.style.display = 'block';
                    return;
                }
                
                const optionType = option.getAttribute('data-type');
                if (type === '' || optionType === type) {
                    option.style.display = 'block';
                } else {
                    option.style.display = 'none';
                }
            });
            
            // Réinitialiser la sélection si la catégorie n'est plus visible
            const selectedOption = categorieSelect.options[categorieSelect.selectedIndex];
            if (selectedOption && selectedOption.style.display === 'none') {
                categorieSelect.value = '';
            }
        }
    </script>
</head>
<body>

<div class="app-container">
    <?php include __DIR__ . '/../../sidebar.php'; ?>

    <main class="main-content">
        <div class="page-title">
            <div>
                <h1>Nouvelle opération</h1>
                <p class="subtitle">Enregistrez une nouvelle recette ou dépense</p>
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

        <?php if (empty($categories)): ?>
            <div class="alert alert-warning">
                <i class="fa-solid fa-exclamation-triangle"></i>
                Aucune catégorie active disponible. Veuillez d'abord créer des catégories.
            </div>
        <?php endif; ?>

        <div class="content-wrapper">
            <form method="POST" action="">
                <div class="form-grid">
                    <div class="form-group">
                        <label for="type">
                            Type d'opération <span class="required">*</span>
                        </label>
                        <select id="type" name="type" class="form-control" required onchange="filterCategories()">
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
                        <label for="categorie_id">
                            Catégorie <span class="required">*</span>
                        </label>
                        <select id="categorie_id" name="categorie_id" class="form-control" required <?= empty($categories) ? 'disabled' : '' ?>>
                            <option value="">-- Sélectionnez une catégorie --</option>
                            <?php foreach ($categories as $cat): ?>
                                <option value="<?= $cat['id'] ?>" data-type="<?= $cat['type'] ?>" <?= (isset($_POST['categorie_id']) && $_POST['categorie_id'] == $cat['id']) ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cat['nom']) ?> (<?= $cat['type'] ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="montant">
                            Montant (FCFA) <span class="required">*</span>
                        </label>
                        <input 
                            type="number" 
                            id="montant" 
                            name="montant" 
                            class="form-control"
                            placeholder="Ex: 50000"
                            value="<?= htmlspecialchars($_POST['montant'] ?? '') ?>"
                            min="0"
                            step="0.01"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="date_operation">
                            Date de l'opération <span class="required">*</span>
                        </label>
                        <input 
                            type="date" 
                            id="date_operation" 
                            name="date_operation" 
                            class="form-control"
                            value="<?= htmlspecialchars($_POST['date_operation'] ?? date('Y-m-d')) ?>"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="mode_paiement">
                            Mode de paiement <span class="required">*</span>
                        </label>
                        <select id="mode_paiement" name="mode_paiement" class="form-control" required>
                            <option value="">-- Sélectionnez un mode --</option>
                            <option value="Espèces" <?= (isset($_POST['mode_paiement']) && $_POST['mode_paiement'] === 'Espèces') ? 'selected' : '' ?>>
                                Espèces
                            </option>
                            <option value="Virement" <?= (isset($_POST['mode_paiement']) && $_POST['mode_paiement'] === 'Virement') ? 'selected' : '' ?>>
                                Virement
                            </option>
                            <option value="Chèque" <?= (isset($_POST['mode_paiement']) && $_POST['mode_paiement'] === 'Chèque') ? 'selected' : '' ?>>
                                Chèque
                            </option>
                            <option value="Carte" <?= (isset($_POST['mode_paiement']) && $_POST['mode_paiement'] === 'Carte') ? 'selected' : '' ?>>
                                Carte bancaire
                            </option>
                        </select>
                    </div>
                </div>

                <div class="form-grid single-column">
                    <div class="form-group">
                        <label for="description">Description (optionnel)</label>
                        <textarea 
                            id="description" 
                            name="description" 
                            class="form-control"
                            placeholder="Ajoutez une description..."
                        ><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
                    </div>
                </div>

                <div class="form-actions">
                    <a href="index.php" class="btn btn-secondary">
                        <i class="fa-solid fa-times"></i>
                        Annuler
                    </a>
                    <button type="submit" class="btn btn-primary" <?= empty($categories) ? 'disabled' : '' ?>>
                        <i class="fa-solid fa-check"></i>
                        Créer l'opération
                    </button>
                </div>
            </form>
        </div>
    </main>
</div>

<script>
    // Filtrer au chargement de la page si un type est déjà sélectionné
    window.addEventListener('DOMContentLoaded', filterCategories);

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