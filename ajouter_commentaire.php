<?php
session_start();
require_once 'config/db.php';

// Sécurité : Vérifier si l'utilisateur est bien connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

// Vérifier si le formulaire a été soumis proprement
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contenu'], $_POST['id_memoire'])) {
    
    $id_memoire = intval($_POST['id_memoire']);
    $contenu = trim($_POST['contenu']);
    
    // Récupérer l'ID de la personne connectée (qui commente)
    $id_user = $_SESSION['user_id']; 

    if (!empty($contenu) && $id_memoire > 0) {
        try {
            // Requête d'insertion synchronisée avec ta structure de table COMMENTAIRE :
            // Colonnes : Contenu, Id_Professeur (ton champ clé étrangère), Id_Memoire
            $sql = "INSERT INTO COMMENTAIRE (Contenu, Id_Professeur, Id_Memoire, Date_commentaire) 
                    VALUES (:contenu, :id_user, :id_memoire, NOW())";
            
            $stmt = $pdo->prepare($sql);
            $stmt->execute([
                ':contenu' => $contenu,
                ':id_user' => $id_user,
                ':id_memoire' => $id_memoire
            ]);
            
            // Une fois enregistré, on redirige l'utilisateur sur le mémoire avec un message de succès
            header("Location: details_memoire.php?id=" . $id_memoire . "&status=success");
            exit();

        } catch (PDOException $e) {
            // En cas d'erreur de base de données, on bloque proprement pour débugger
            die("Erreur lors de l'ajout du commentaire : " . $e->getMessage());
        }
    }
}

// Si quelqu'un tente d'accéder au fichier directement sans poster, retour à l'accueil
header('Location: index.php');
exit();