<?php
session_start();
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = htmlspecialchars(strip_tags($_POST['email'] ?? ''));
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        header('Location: index.php?error=empty');
        exit();
    }

    try {
        // On récupère l'utilisateur par son email
        $sql = "SELECT * FROM UTILISATEUR WHERE Email_User = :email";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        // CORRECTION DE LA CLÉ : On vérifie si la colonne s'appelle Mot_De_Passe ou Mot_de_pass
        // Pour être 100% sûr, on teste dynamiquement la clé renvoyée par le FETCH
        $db_password = $user['Mot_De_Passe'] ?? $user['Mot_de_pass'] ?? '';

        // Vérification de l'existence et du mot de passe
        if ($user && password_verify($password, $db_password)) {
            
            // On stocke les infos en session
            $_SESSION['user_id'] = $user['Id_User'];
            $_SESSION['user_nom'] = $user['Nom_User'];
            $_SESSION['user_prenom'] = $user['Prenom_User'];
            $_SESSION['user_role'] = $user['Role_User'];

            // ---------------------------------------------------------
            // REDIRECTION CORRIGÉE SELON LE RÔLE EXACT
            // ---------------------------------------------------------
            if ($_SESSION['user_role'] === 'Administrateur') {
                header('Location: dashboard_admin.php');
            } elseif ($_SESSION['user_role'] === 'Etudiant') {
                header('Location: dashboard.php');
            } elseif ($_SESSION['user_role'] === 'Professeur') {
                header('Location: dashboard_prof.php');
            } else {
                // Rôle inconnu ou non configuré
                header('Location: index.php?error=role');
            }
            exit();

        } else {
            // Email ou mot de passe incorrect
            header('Location: index.php?error=invalid');
            exit();
        }

    } catch (Exception $e) {
        // Erreur de base de données
        header('Location: index.php?error=system');
        exit();
    }
} else {
    // Si on essaie d'accéder au fichier sans passer par le formulaire
    header('Location: index.php');
    exit();
}
?>