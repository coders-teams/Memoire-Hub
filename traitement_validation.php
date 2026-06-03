<?php
session_start();
require_once 'config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Professeur') {
    header('Location: index.php');
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_memoire = intval($_POST['id_memoire'] ?? 0);
    $action = $_POST['action'] ?? '';
    $motif_rejet = htmlspecialchars(strip_tags($_POST['motif_rejet'] ?? ''));

    if ($id_memoire > 0) {
        try {
            if ($action === 'Valider') {
                $sql = "UPDATE MEMOIRE SET Statut = 'Validé', Motif_Rejet = NULL WHERE Id_Memoire = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([':id' => $id_memoire]);
            } 
            elseif ($action === 'Rejeter' && !empty($motif_rejet)) {
                $sql = "UPDATE MEMOIRE SET Statut = 'Rejeté', Motif_Rejet = :motif WHERE Id_Memoire = :id";
                $stmt = $pdo->prepare($sql);
                $stmt->execute([
                    ':motif' => $motif_rejet,
                    ':id'    => $id_memoire
                ]);
            }

            header('Location: dashboard_prof.php?status=updated');
            exit();

        } catch (Exception $e) {
            die("Erreur lors de la mise à jour : " . $e->getMessage());
        }
    }
}

header('Location: dashboard_prof.php');
exit();