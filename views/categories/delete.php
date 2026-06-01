<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

// Vérifier l'authentification
requireAuth();

// Vérifier les permissions
requireRole(['Administrateur', 'Gestionnaire']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    
    if (!$id) {
        setFlashMessage('error', 'Catégorie non trouvée.');
        header("Location: index.php");
        exit();
    }
    
    try {
        // Vérifier si la catégorie est utilisée dans des budgets
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM budgets WHERE categorie_id = ?");
        $stmt->execute([$id]);
        $budgetCount = $stmt->fetchColumn();
        
        // Vérifier si la catégorie est utilisée dans des opérations
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM operations WHERE categorie_id = ?");
        $stmt->execute([$id]);
        $operationCount = $stmt->fetchColumn();
        
        if ($budgetCount > 0 || $operationCount > 0) {
            setFlashMessage('error', "Impossible de supprimer cette catégorie car elle est utilisée dans $budgetCount budget(s) et $operationCount opération(s).");
            header("Location: index.php");
            exit();
        }
        
        // Supprimer la catégorie
        $stmt = $pdo->prepare("DELETE FROM categories WHERE id = ?");
        $stmt->execute([$id]);
        
        setFlashMessage('success', 'Catégorie supprimée avec succès !');
    } catch (Exception $e) {
        setFlashMessage('error', 'Erreur lors de la suppression : ' . $e->getMessage());
    }
}

header("Location: index.php");
exit();