<?php
require_once 'config/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $nom = htmlspecialchars(strip_tags($_POST['nom'] ?? ''));
    $prenom = htmlspecialchars(strip_tags($_POST['prenom'] ?? ''));
    $email = filter_var($_POST['email'] ?? '', FILTER_VALIDATE_EMAIL);
    $telephone = htmlspecialchars(strip_tags($_POST['telephone'] ?? ''));
    $password = $_POST['password'] ?? '';

    // Détection du rôle
    $role = isset($_POST['niveau']) ? 'Etudiant' : (isset($_POST['grade']) ? 'Professeur' : null);

    if (!$email || empty($password) || !$role || empty($nom)) {
        die("Erreur : Formulaire incomplet ou données de base invalides.");
    }

    $password_hash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();

        // 1. Insertion Utilisateur
        $sql_user = "INSERT INTO UTILISATEUR (Nom_User, Prenom_User, Email_User, Telephone, Mot_de_pass, Role_User) 
                     VALUES (:nom, :prenom, :email, :tel, :pass, :role)";
        
        $stmt_user = $pdo->prepare($sql_user);
        $stmt_user->execute([
            ':nom'       => $nom,
            ':prenom'    => $prenom,
            ':email'     => $email,
            ':tel'       => $telephone,
            ':pass'      => $password_hash,
            ':role'      => $role
        ]);
        
        $id_user = $pdo->lastInsertId();

        // 2. Insertion spécifique selon le rôle
        if ($role === 'Etudiant') {
            $niveau = htmlspecialchars(strip_tags($_POST['niveau']));
            $centre = htmlspecialchars(strip_tags($_POST['centre'] ?? ''));

            $sql_etudiant = "INSERT INTO ETUDIANT (Id_User, Niveau_Etude, Centre) VALUES (:id, :niveau, :centre)";
            $stmt_etudiant = $pdo->prepare($sql_etudiant);
            $stmt_etudiant->execute([
                ':id'     => $id_user,
                ':niveau' => $niveau,
                ':centre' => $centre
            ]);
        } else {
            $grade = htmlspecialchars(strip_tags($_POST['grade']));
            $specialite = htmlspecialchars(strip_tags($_POST['specialite']));
            
            $sql_prof = "INSERT INTO PROFESSEUR (Id_User, Grade, Specialite) VALUES (:id, :grade, :specialite)";
            $stmt_prof = $pdo->prepare($sql_prof);
            $stmt_prof->execute([
                ':id'         => $id_user,
                ':grade'      => $grade,
                ':specialite' => $specialite
            ]);
        }

        // Si tout est bon, on valide la transaction
        $pdo->commit();
        
        // Redirection vers l'accueil avec notification de succès
        header('Location: index.php?registration=success');
        exit();

    } catch (Exception $e) {
        // En cas d'erreur, on annule tout
        $pdo->rollBack();
        echo "Une erreur est survenue lors de l'inscription : " . $e->getMessage();
    }

} else {
    header('Location: index.php');
    exit();
}
?>