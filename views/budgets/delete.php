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
        setFlashMessage('error', 'Budget non trouvé.');
        header("Location: index.php");
        exit();
    }
    
    try {
        // Supprimer le budget
        $stmt = $pdo->prepare("DELETE FROM budgets WHERE id = ?");
        $stmt->execute([$id]);
        
        setFlashMessage('success', 'Budget supprimé avec succès !');
    } catch (Exception $e) {
        setFlashMessage('error', 'Erreur lors de la suppression : ' . $e->getMessage());
    }
}

header("Location: index.php");
exit();