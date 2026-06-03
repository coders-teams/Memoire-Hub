<?php
session_start();
require_once 'config/db.php';

// Sécurité : si l'utilisateur n'est pas connecté ou n'est pas un Étudiant
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Etudiant') {
    header('Location: index.php');
    exit();
}

$id_user = $_SESSION['user_id'];
// 1. Récupération des infos de l'étudiant (Dans la table ETUDIANT, la colonne est Id_User)
$stmt_etudiant = $pdo->prepare("SELECT Niveau_Etude FROM ETUDIANT WHERE Id_User = :id");
$stmt_etudiant->execute([':id' => $id_user]);
$info_etudiant = $stmt_etudiant->fetch(PDO::FETCH_ASSOC);
$niveau_etude = $info_etudiant['Niveau_Etude'] ?? '';

// Vérification du droit de soumission (Règle métier : L3 ou M2 uniquement)
$peut_soumettre = ($niveau_etude === 'L3' || $niveau_etude === 'M2');

// 2. Récupération des professeurs pour les listes déroulantes des jurys
$stmt_profs = $pdo->query("SELECT u.Id_User, u.Nom_User, u.Prenom_User, p.Grade FROM UTILISATEUR u INNER JOIN PROFESSEUR p ON u.Id_User = p.Id_User ORDER BY u.Nom_User ASC");
$professeurs = $stmt_profs->fetchAll(PDO::FETCH_ASSOC);

// 3. Récupération du statut actuel du mémoire de l'étudiant (CORRIGÉ : Id_Etudiant et Statut)
$stmt_memoire = $pdo->prepare("SELECT Statut, Motif_Rejet FROM MEMOIRE WHERE Id_Etudiant = :id ORDER BY Id_Memoire DESC LIMIT 1");
$stmt_memoire->execute([':id' => $id_user]);
$mon_memoire = $stmt_memoire->fetch(PDO::FETCH_ASSOC);

$statut = $mon_memoire['Statut'] ?? 'Aucun dépôt';
$motif_rejet = $mon_memoire['Motif_Rejet'] ?? '';
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Étudiant - MemoireHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>
<body>

    <div class="dashboard-container">
        <aside class="dash-sidebar student-theme">
            <div class="student-profile">
                <div class="avatar"><i class="fas fa-user-graduate"></i></div>
                <h3><?php echo htmlspecialchars($_SESSION['user_prenom'] . ' ' . $_SESSION['user_nom']); ?></h3>
                <span>Niveau : <?php echo htmlspecialchars($niveau_etude); ?></span>
            </div>

            <nav class="dash-nav">
                <a href="#" class="nav-link active" onclick="switchTab('feed')"><i class="fas fa-th-large"></i> Tableau de bord</a>
                
                <a href="#" class="nav-link" onclick="switchTab('notifications')">
                    <i class="fas fa-bell"></i> Notifications 
                    <?php if ($statut === 'Rejeté'): ?><span class="badge-red">1</span><?php endif; ?>
                </a>

                <?php if ($peut_soumettre): ?>
                    <a href="#" class="nav-link" onclick="switchTab('upload')"><i class="fas fa-cloud-upload-alt"></i>Upload</a>
                <?php endif; ?>
            </nav>

            <div class="dash-footer">
                <a href="deconnexion.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </aside>

        <main class="dash-content">
            
            <div id="tab-feed" class="tab-content-block">
                <header class="dash-header" style="margin-bottom: 20px;">
                    <h1>Tableau de bord général</h1>
                    <p>Consultez, recherchez et commentez les mémoires publiés par vos pairs.</p>
                </header>
                
                <div class="status-widget" style="margin-bottom: 25px;">
                    <span>Statut de votre soumission :</span>
                    <span class="badge-status <?php echo strtolower(str_replace(' ', '-', $statut)); ?>">
                        <?php echo htmlspecialchars($statut); ?>
                    </span>
                </div>

                <?php if (isset($_GET['upload']) && $_GET['upload'] === 'success'): ?>
                    <div class="alert-success" style="margin-bottom: 20px; background-color: #d4edda; color: #155724; padding: 12px; border-radius: 6px;">
                        <i class="fas fa-check-circle"></i> Votre mémoire a été soumis avec succès et est en attente de validation !
                    </div>
                <?php endif; ?>

                <?php include 'components/feed_publications.php'; ?>
            </div>

            <div id="tab-notifications" class="tab-content-block" style="display:none;">
                <header class="dash-header">
                    <h1>Vos Notifications</h1>
                </header>
                
                <?php if ($statut === 'Rejeté'): ?>
                    <div class="notification-box error">
                        <div class="notification-title"><i class="fas fa-times-circle"></i> Mémoire rejeté par le Président du jury</div>
                        <p class="notification-body"><strong>Motif du rejet :</strong> <?php echo htmlspecialchars($motif_rejet); ?></p>
                    </div>
                <?php else: ?>
                    <p class="no-notif">Aucune nouvelle notification.</p>
                <?php endif; ?>
            </div>

            <?php if ($peut_soumettre): ?>
            <div id="tab-upload" class="tab-content-block" style="display:none;">
                <header class="dash-header">
                    <h1>Formulaire de dépôt de mémoire</h1>
                    <p>Veuillez renseigner scrupuleusement tous les champs requis pour le traitement par le jury.</p>
                </header>

                <section class="form-section">
                    <form action="upload_memoire.php" method="POST" enctype="multipart/form-data" class="dash-form">
                        
                        <div class="input-group full-width">
                            <label>Titre complet du mémoire</label>
                            <input type="text" name="titre" placeholder="Entrez le titre officiel" required>
                        </div>

                        <div class="input-group full-width">
                            <label>Description / Résumé</label>
                            <textarea name="description" rows="4" placeholder="Résumé succinct de votre travail..." required></textarea>
                        </div>

                        <div class="input-group">
                            <label>Filière</label>
                            <input type="text" name="filiere" placeholder="Ex: Informatique de Gestion" required>
                        </div>

                        <div class="input-group">
                            <label>Niveau d'étude</label>
                            <input type="text" name="niveau_affiche" value="<?php echo htmlspecialchars($niveau_etude); ?>" disabled>
                            <input type="hidden" name="niveau" value="<?php echo htmlspecialchars($niveau_etude); ?>">
                        </div>

                        <div class="input-group">
                            <label>Date de soumission</label>
                            <input type="text" value="<?php echo date('d/m/Y'); ?>" disabled>
                        </div>

                        <div class="input-group">
                            <label>Année académique</label>
                            <input type="text" name="annee_academique" placeholder="Ex: 2025-2026" required pattern="\d{4}-\d{4}">
                        </div>

                        <div class="input-group full-width">
                            <label>Mots-clés (séparés par des virgules)</label>
                            <input type="text" name="mots_cles" placeholder="Ex: PHP, Base de données, Sécurité, Bénin" required>
                        </div>

                        <div class="jury-selection-box full-width">
                            <h3><i class="fas fa-users"></i> Composition du Jury proposé</h3>
                            <div class="jury-grid">
                                <div class="input-group">
                                    <label>Président du Jury</label>
                                    <select name="jury_president" required>
                                        <option value="" disabled selected>Choisir...</option>
                                        <?php foreach($professeurs as $prof): ?>
                                            <option value="<?php echo $prof['Id_User']; ?>">Prof. <?php echo htmlspecialchars($prof['Nom_User'].' '.$prof['Prenom_User']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="input-group">
                                    <label>Rapporteur</label>
                                    <select name="jury_rapporteur" required>
                                        <option value="" disabled selected>Choisir...</option>
                                        <?php foreach($professeurs as $prof): ?>
                                            <option value="<?php echo $prof['Id_User']; ?>">Prof. <?php echo htmlspecialchars($prof['Nom_User'].' '.$prof['Prenom_User']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="input-group">
                                    <label>Examinateur</label>
                                    <select name="jury_examinateur" required>
                                        <option value="" disabled selected>Choisir...</option>
                                        <?php foreach($professeurs as $prof): ?>
                                            <option value="<?php echo $prof['Id_User']; ?>">Prof. <?php echo htmlspecialchars($prof['Nom_User'].' '.$prof['Prenom_User']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="input-group full-width">
                            <label>Fichier du mémoire (Format PDF uniquement)</label>
                            <div class="file-drop-zone">
                                <input type="file" name="memoire_pdf" accept=".pdf" required>
                                <div class="drop-zone-text">
                                    <i class="fas fa-file-pdf" style="font-size: 36px; color: #e74c3c;"></i>
                                    <p>Glissez-déposez votre document final ici</p>
                                    <span>Taille maximale autorisée : 20 Mo</span>
                                </div>
                            </div>
                        </div>

                        <button type="submit" class="btn-submit-dash"><i class="fas fa-check"></i> Soumettre le mémoire</button>
                    </form>
                </section>
            </div>
            <?php endif; ?>

        </main>
    </div>

    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content-block').forEach(block => {
                block.style.display = 'none';
            });
            document.querySelectorAll('.nav-link').forEach(link => {
                link.classList.remove('active');
            });
            
            const activeBlock = document.getElementById('tab-' + tabName);
            if(activeBlock) activeBlock.style.display = 'block';
            
            event.currentTarget.classList.add('active');
        }

        // Nettoyage de l'URL (?upload=success) pour éviter les répétitions au rafraîchissement
        if (window.history.replaceState) {
            const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
            window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
        }
    </script>
</body>
</html>