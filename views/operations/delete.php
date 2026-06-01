<?php
session_start();
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../helpers/auth_helper.php';

// Vérifier l'authentification
requireAuth();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = $_POST['id'] ?? null;
    
    if (!$id) {
        setFlashMessage('error', 'Opération non trouvée.');
        header("Location: index.php");
        exit();
    }
    
    try {
        // Vérifier les permissions : seul le créateur ou un admin/gestionnaire peut supprimer
        $stmt = $pdo->prepare("SELECT user_id FROM operations WHERE id = ?");
        $stmt->execute([$id]);
        $operation = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$operation) {
            setFlashMessage('error', 'Opération non trouvée.');
            header("Location: index.php");
            exit();
        }
        
        $role = $_SESSION['role'];
        if ($role === 'Utilisateur' && $operation['user_id'] != $_SESSION['user_id']) {
            setFlashMessage('error', 'Vous ne pouvez supprimer que vos propres opérations.');
            header("Location: index.php");
            exit();
        }
        
        // Supprimer l'opération
        $stmt = $pdo->prepare("DELETE FROM operations WHERE id = ?");
        $stmt->execute([$id]);
        
        setFlashMessage('success', 'Opération supprimée avec succès !');
    } catch (Exception $e) {
        setFlashMessage('error', 'Erreur lors de la suppression : ' . $e->getMessage());
    }
}

header("Location: index.php");
exit();