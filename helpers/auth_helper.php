<?php
/*Vérifie si l'utilisateur a le rôle requis*/
function hasRole($requiredRoles) {
    if (!isset($_SESSION['role'])) {
        return false;
    }
    
    if (is_array($requiredRoles)) {
        return in_array($_SESSION['role'], $requiredRoles);
    }
    
    return $_SESSION['role'] === $requiredRoles;
}

/*Redirige si l'utilisateur n'a pas le rôle requis*/
function requireRole($requiredRoles, $redirectUrl = '../../dashboard.php') {
    if (!hasRole($requiredRoles)) {
        $_SESSION['error'] = "Accès refusé. Vous n'avez pas les permissions nécessaires.";
        header("Location: $redirectUrl");
        exit();
    }
}

/*Vérifie si l'utilisateur est connecté*/
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        header("Location: ../../auth/login.php");
        exit();
    }
}

/*Affiche un message flash*/
function getFlashMessage($type) {
    if (isset($_SESSION[$type])) {
        $message = $_SESSION[$type];
        unset($_SESSION[$type]);
        return $message;
    }
    return null;
}

/*Définit un message flash*/
function setFlashMessage($type, $message) {
    $_SESSION[$type] = $message;
}