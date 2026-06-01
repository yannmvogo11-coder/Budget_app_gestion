<?php
session_start();
require_once "../config/database.php";

if (!empty($_POST['email']) && !empty($_POST['password'])) {

    $sql = "SELECT * FROM users WHERE email = :email AND deleted_at IS NULL";
    $stmt = $pdo->prepare($sql);
    $stmt->execute(['email' => $_POST['email']]);

    $user = $stmt->fetch();

    if ($user && password_verify($_POST['password'], $user['password'])) {

        $_SESSION['user'] = [
            'id'    => $user['id'],
            'nom'   => $user['nom'],
            'role'  => $user['role']
        ];

        header("Location: ../dashboard.php");
        exit;
    }
}

header("Location: login.php?error=1");
