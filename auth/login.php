<?php
session_start();

// Connexion à la base de données
$host = "localhost";
$dbname = "budget_app";
$user = "root";
$pass = "";
//Vérifier les informations relatives à la base de données pour la connexion, //pdo sécurise la connexion avec la bd et permet d'utiliser les requêtes préparées
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// Vérifier si le formulaire est soumis
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = :email AND deleted_at IS NULL LIMIT 1");
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        // Vérifier d'abord avec nouveau_password, sinon avec password
        $passwordMatch = false;
        if (!empty($user['nouveau_password']) && $password === $user['nouveau_password']) {
            $passwordMatch = true;
        } elseif ($password === $user['password']) {
            $passwordMatch = true;
        }
        
        if ($passwordMatch) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = trim($user['prenom'] . ' ' . $user['nom']);
            $_SESSION['role'] = $user['role'];
            //Navigation vers l'accueil
            header("Location: ../dashboard.php");
            exit();
        } else {
            $error = "Mot de passe incorrect."; //Si le mot de passe est incorrect
        }
    } else {
        $error = "Utilisateur non trouvé."; //Au cas ou les infos ne sont pas trouvés dans la base de donnees
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Connexion | BudgetApp</title>

    <!-- Pour lier le fichier css -->
    <link rel="stylesheet" href="../assets/css/login.css">

    <!-- Font Awesome Logo du porte feuille-->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>

<div class="login-container">

    <!-- A gauche -->
    <div class="login-left">
        <div class="brand">
            <div class="logo">
                <i class="fa-solid fa-credit-card"></i>
            </div>
            <span>BudgetApp</span>
        </div>

        <h1>
            Gérez votre budget<br>
            en toute simplicité
        </h1>

        <p>
            Une application complète pour suivre vos dépenses,
            gérer vos recettes et visualiser l'exécution de votre
            budget mensuel.
        </p>
    </div>

    <!-- A droite-->
    <div class="login-right">
        <h2>Connexion</h2>

        <p class="subtitle">
            Entrez vos identifiants pour accéder à votre espace
        </p>

        <?php if (isset($error)) : ?>
            <p class="error"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>

        <form method="post" action="">
            <label>Adresse email</label>
            <div class="input-group">
                <input
                    type="email"
                    name="email"
                    placeholder="exemple@ucac.org"
                    required
                >
            </div>

            <label>Mot de passe</label>
            <div class="input-group">
                <input
                    type="password"
                    name="password"
                    placeholder="********"
                    required
                >
            </div>

            <button type="submit">
                Se connecter
            </button>
        </form>
    </div>

</div>

</body>
</html>