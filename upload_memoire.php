<?php
session_start();
require_once 'config/db.php';

// Sécurité : Vérifier si l'utilisateur est connecté et est un étudiant
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Etudiant') {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // 1. Récupération et nettoyage des données du formulaire
    $titre = htmlspecialchars(strip_tags($_POST['titre'] ?? ''));
    $annee_academique = htmlspecialchars(strip_tags($_POST['annee_academique'] ?? ''));
    $id_etudiant = $_SESSION['user_id'];
    
    // On récupère l'ID du président du jury (il servira pour la validation côté professeur)
    $jury_president = intval($_POST['jury_president'] ?? 0);

    // 2. Configuration et vérification de l'upload du fichier PDF
    $target_dir = "uploads/memoires/";
    
    // Créer le dossier s'il n'existe pas encore
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $file_name = $_FILES["memoire_pdf"]["name"] ?? '';
    $file_tmp = $_FILES["memoire_pdf"]["tmp_name"] ?? '';
    $file_size = $_FILES["memoire_pdf"]["size"] ?? 0;
    $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));

    // Génération d'un nom de fichier unique et sécurisé pour éviter les doublons
    $new_file_name = "MEM_" . $id_etudiant . "_" . time() . "_" . bin2hex(random_bytes(4)) . "." . $file_ext;
    $target_file = $target_dir . $new_file_name;

    $errors = [];

    // Vérification de l'extension
    if ($file_ext !== "pdf") {
        $errors[] = "Seuls les fichiers PDF sont autorisés.";
    }

    // Limite stricte de 20 Mo (20 * 1024 * 1024 octets)
    if ($file_size > 20971520) {
        $errors[] = "Le fichier est trop lourd. La limite maximale est de 20 Mo.";
    }

    // 3. Insertion en Base de données si aucune erreur sur le fichier
    if (empty($errors)) {
        
        if (move_uploaded_file($file_tmp, $target_file)) {
            
            try {
                // Requête calquée au millimètre près sur vos colonnes PhpMyAdmin
                // 'Statut' prendra automatiquement la valeur 'En attente' par défaut (configuration ENUM)
                // Requête mise à jour : on injecte l'ID du président du jury dans Id_Admin
                    $sql = "INSERT INTO MEMOIRE (Titre, Date_Soumission, Fichier_Pdf, Annee_Academique, Id_Etudiant, Id_Admin) 
                            VALUES (:titre, NOW(), :fichier, :annee, :id_etudiant, :id_admin)";

                    $stmt = $pdo->prepare($sql);
                    $stmt->execute([
                        ':titre'        => $titre,
                        ':fichier'      => $target_file,
                        ':annee'        => $annee_academique,
                        ':id_etudiant'  => $id_etudiant,
                        ':id_admin'     => $jury_president // L'ID du prof devient le gestionnaire/admin du mémoire
                    ]);

                // Optionnel : Si vous avez une colonne ou une table pour lier le président choisi, 
                // c'est ici qu'on exécuterait la seconde requête.

                // Redirection réussie vers le dashboard
                header('Location: dashboard.php?upload=success');
                exit();

            } catch (Exception $e) {
                // Sécurité : Si l'insertion SQL échoue, on supprime le fichier PDF du serveur
                if (file_exists($target_file)) {
                    unlink($target_file);
                }
                die("Erreur lors de l'enregistrement en base de données : " . $e->getMessage());
            }

        } else {
            die("Erreur critique : Impossible de transférer le fichier vers le dossier du serveur. Vérifiez les permissions du dossier 'uploads'.");
        }
    } else {
        // Affichage de l’erreur de taille ou de format
        die("Erreur de validation : " . $errors[0]);
    }

} else {
    header('Location: dashboard.php');
    exit();
}
?>