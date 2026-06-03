<?php
session_start();
require_once 'config/db.php';

// Sécurité : si l'utilisateur n'est pas connecté ou n'est pas Professeur
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Professeur') {
    header('Location: index.php');
    exit();
}

$id_prof = $_SESSION['user_id'];

// 1. Récupération des mémoires en attente assignés à ce professeur (via Id_Admin)
$query_attente = "SELECT m.*, u.Nom_User, u.Prenom_User 
                  FROM MEMOIRE m 
                  INNER JOIN UTILISATEUR u ON m.Id_Etudiant = u.Id_User 
                  WHERE m.Id_Admin = :id_prof AND m.Statut = 'En attente'
                  ORDER BY m.Date_Soumission ASC";

$stmt_attente = $pdo->prepare($query_attente);
$stmt_attente->execute([':id_prof' => $id_prof]);
$memoires_en_attente = $stmt_attente->fetchAll(PDO::FETCH_ASSOC);

// Compteur pour le badge de notification de la sidebar
$nb_en_attente = count($memoires_en_attente);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Enseignant - MemoireHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>

    <div class="dashboard-container">
        <aside class="dash-sidebar">
            <div class="student-profile">
                <div class="avatar"><i class="fas fa-user-tie"></i></div>
                <h3>Prof. <?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?></h3>
                <span>Espace Académique</span>
            </div>
            
            <nav class="dash-nav">
                <a href="#" id="nav-feed" class="nav-link active" onclick="switchTab('feed')">
                    <i class="fas fa-th-large"></i> Tableau de bord général
                </a>
                <a href="#" id="nav-evaluation" class="nav-link" onclick="switchTab('evaluation')">
                    <i class="fas fa-tasks"></i> Validations en attente
                    <?php if ($nb_en_attente > 0): ?>
                        <span class="badge-red" style="background-color: #e53e3e; color: white; padding: 2px 7px; border-radius: 50%; font-size: 11px; margin-left: 5px;"><?php echo $nb_en_attente; ?></span>
                    <?php endif; ?>
                </a>
            </nav>
            
            <div class="dash-footer">
                <a href="deconnexion.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </aside>

        <main class="dash-content">
            
            <div id="tab-feed" class="tab-content-block">
                <header class="dash-header" style="margin-bottom: 20px;">
                    <h1>Tableau de bord général</h1>
                    <p>Consultez, recherchez, aimez et commentez les mémoires validés et publiés au sein de l'institution.</p>
                </header>

                <?php if (isset($_GET['status']) && $_GET['status'] === 'updated'): ?>
                    <div class="alert-success" style="background-color: #d4edda; color: #155724; padding: 12px; border-radius: 6px; margin-bottom: 20px;">
                        <i class="fas fa-check-circle"></i> La décision concernant le mémoire a été enregistrée avec succès.
                    </div>
                <?php endif; ?>

                <?php include 'components/feed_publications.php'; ?>
            </div>

            <div id="tab-evaluation" class="tab-content-block" style="display:none;">
                <header class="dash-header">
                    <h1>Mémoires en attente de votre validation</h1>
                    <p>En tant que Président du jury, examinez les soumissions, lisez le PDF et soumettez votre verdict.</p>
                </header>

                <div class="memoires-liste">
                    <?php if (empty($memoires_en_attente)): ?>
                        <p class="no-notif">Aucun mémoire en attente de votre validation pour le moment.</p>
                    <?php else: ?>
                        <?php foreach ($memoires_en_attente as $memoire): ?>
                            <div class="memoire-card" style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px; box-shadow: 0 2px 4px rgba(0,0,0,0.05);">
                                <h2><?php echo htmlspecialchars($memoire['Titre']); ?></h2>
                                <p style="margin: 5px 0; color: #7f8c8d;">
                                    <i class="fas fa-user"></i> Étudiant : <?php echo htmlspecialchars($memoire['Prenom_User'] . ' ' . $memoire['Nom_User']); ?> | 
                                    <i class="fas fa-calendar"></i> Année : <?php echo htmlspecialchars($memoire['Annee_Academique']); ?>
                                </p>
                                
                                <div class="actions-box" style="margin-top: 15px; display: flex; gap: 10px; align-items: center; flex-wrap: wrap;">
                                    <a href="<?php echo htmlspecialchars($memoire['Fichier_Pdf']); ?>" target="_blank" class="badge-status" style="background: #e2e8f0; color: #4a5568; text-decoration: none; padding: 6px 12px; border-radius: 4px; font-size: 13px;"><i class="fas fa-file-pdf"></i> Lire le PDF</a>
                                    
                                    <form action="traitement_validation.php" method="POST" style="display: inline-flex; gap: 10px; align-items: center;">
                                        <input type="hidden" name="id_memoire" value="<?php echo $memoire['Id_Memoire']; ?>">
                                        
                                        <button type="submit" name="action" value="Valider" class="badge-status validé" style="border:none; cursor:pointer; padding: 6px 12px; border-radius: 4px; background-color: #2ecc71; color: white;"><i class="fas fa-check"></i> Valider</button>
                                        
                                        <button type="button" onclick="showRejectionBox(<?php echo $memoire['Id_Memoire']; ?>)" class="badge-status rejeté" style="border:none; cursor:pointer; padding: 6px 12px; border-radius: 4px; background-color: #e74c3c; color: white;"><i class="fas fa-times"></i> Rejeter</button>
                                        
                                        <div id="reject-box-<?php echo $memoire['Id_Memoire']; ?>" style="display: none; gap: 5px; margin-left: 10px;">
                                            <input type="text" name="motif_rejet" placeholder="Motif du rejet..." style="padding: 6px; border: 1px solid #e74c3c; border-radius: 4px; width: 200px;">
                                            <button type="submit" name="action" value="Rejeter" class="badge-status rejeté" style="border:none; background-color: #c0392b; color: white; padding: 6px 10px; border-radius: 4px;">Confirmer</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>

    <script>
        /**
         * Permet de basculer dynamiquement d'un onglet à un autre
         */
        function switchTab(tabName) {
            // Cacher tous les blocs d'onglets
            document.querySelectorAll('.tab-content-block').forEach(block => {
                block.style.display = 'none';
            });
            // Retirer la classe active de tous les liens de navigation
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            
            // Afficher le bloc demandé
            const activeBlock = document.getElementById('tab-' + tabName);
            if (activeBlock) {
                activeBlock.style.display = 'block';
            }
            
            // Mettre en surbrillance l'onglet cliqué
            event.currentTarget.classList.add('active');
        }

        /**
         * Affiche la boîte de saisie pour le motif du rejet
         */
        function showRejectionBox(id) {
            const box = document.getElementById('reject-box-' + id);
            if (box.style.display === 'none' || box.style.display === '') {
                box.style.display = 'inline-flex';
            } else {
                box.style.display = 'none';
            }
        }

        // Nettoyage esthétique de l'URL (?status=updated)
        if (window.history.replaceState) {
            const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
            window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
        }
    </script>
</body>
</html>