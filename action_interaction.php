<?php
session_start();
require_once 'config/db.php';

// Sécurité : Vérifier que l'utilisateur est bien connecté pour interagir
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Récupération et sécurisation des paramètres URL
$type = isset($_GET['type']) ? trim($_GET['type']) : '';
$id_memoire = isset($_GET['id']) ? intval($_GET['id']) : 0;
$id_user = $_SESSION['user_id'];

// Si l'identifiant du mémoire est invalide, on stoppe tout
if ($id_memoire <= 0) {
    header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'dashboard.php'));
    exit();
}

try {
    // ---------------------------------------------------------
    // CAS 1 : GESTION DES VUES (Appel Ajax/Fetch au clic sur Lire)
    // ---------------------------------------------------------
    if ($type === 'vue') {
        // Le INSERT IGNORE évite les doublons si la contrainte UNIQUE(Id_Memoire, Id_User) est déclenchée
        $sql_vue = "INSERT IGNORE INTO VUE (Id_Memoire, Id_User) VALUES (:memoire, :user)";
        $stmt_vue = $pdo->prepare($sql_vue);
        $stmt_vue->execute([
            ':memoire' => $id_memoire,
            ':user'    => $id_user
        ]);
        
        // Comme c'est un appel fetch en arrière-plan, pas besoin de redirection, on arrête le script proprement
        exit();
    } 
    
    // ---------------------------------------------------------
    // CAS 2 : GESTION DES LIKES (Système Toggle / Interrupteur)
    // ---------------------------------------------------------
    elseif ($type === 'like') {
        // Vérifier si l'utilisateur a déjà liké ce mémoire
        $sql_check = "SELECT Id_Like FROM LIKES WHERE Id_Memoire = :memoire AND Id_User = :user";
        $stmt_check = $pdo->prepare($sql_check);
        $stmt_check->execute([
            ':memoire' => $id_memoire,
            ':user'    => $id_user
        ]);
        
        if ($stmt_check->fetch()) {
            // S'il existe déjà, on le supprime (Unlike)
            $sql_action = "DELETE FROM LIKES WHERE Id_Memoire = :memoire AND Id_User = :user";
        } else {
            // S'il n'existe pas, on l'ajoute (Like)
            $sql_action = "INSERT INTO LIKES (Id_Memoire, Id_User) VALUES (:memoire, :user)";
        }
        
        $stmt_action = $pdo->prepare($sql_action);
        $stmt_action->execute([
            ':memoire' => $id_memoire,
            ':user'    => $id_user
        ]);
    }

} catch (PDOException $e) {
    // En cas d'erreur de base de données, on peut journaliser l'erreur discrètement
    // error_log($e->getMessage());
}

// Redirection automatique vers la page d'origine (dashboard.php ou dashboard_prof.php)
$redirect_url = $_SERVER['HTTP_REFERER'] ?? 'dashboard.php';
header('Location: ' . $redirect_url);
exit();