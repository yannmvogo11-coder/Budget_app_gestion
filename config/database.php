<?php
$host = "localhost"; //serveur
$db   = "budget_app";//nom de la base de données
$user = "root"; // nom de l'user dans wamp/xamp
$pass = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8",
        $user,
        $pass,
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
} catch (PDOException $e) {
    die("Erreur connexion DB");
}
?>  
