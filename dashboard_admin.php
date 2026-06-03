<?php
session_start();
require_once 'config/db.php';

// Sécurité : si l'utilisateur n'est pas connecté ou n'est pas Administrateur
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'Administrateur') {
    header('Location: index.php');
    exit();
}

$id_admin = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// ---------------------------------------------------------
// TRAITEMENT DU FORMULAIRE D'UPLOAD DIRECT (ANCIENS MÉMOIRES)
// ---------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_upload_direct'])) {
    $titre = htmlspecialchars(trim($_POST['titre']));
    $annee_academique = htmlspecialchars(trim($_POST['annee_academique']));
    $mention = htmlspecialchars(trim($_POST['mention_obtenue'] ?? 'Très Bien'));
    
    // Récupération des nouveaux champs convenus
    $description = htmlspecialchars(trim($_POST['description']));
    $filiere = htmlspecialchars(trim($_POST['filiere']));
    $niveau = htmlspecialchars(trim($_POST['niveau_etude']));
    $mots_cles = htmlspecialchars(trim($_POST['mots_cles']));
    
    // Gestion de l'upload du fichier PDF
    if (isset($_FILES['fichier_pdf']) && $_FILES['fichier_pdf']['error'] === 0) {
        $allowed = ['pdf'];
        $filename = $_FILES['fichier_pdf']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
        if (in_array($ext, $allowed)) {
            // Créer le dossier s'il n'existe pas
            if (!file_exists('uploads')) {
                mkdir('uploads', 0777, true);
            }
            
            $nouveau_nom = 'uploads/' . uniqid('ancien_') . '.' . $ext;
            
            if (move_uploaded_file($_FILES['fichier_pdf']['tmp_name'], $nouveau_nom)) {
                try {
                    // Insertion directe avec Statut = 'Validé' (Workflow court-circuité)
                    // Note : Id_Etudiant et Id_Admin sont mis sur l'ID de l'admin pour l'archivage historique
                    $sql_insert = "INSERT INTO MEMOIRE (Titre, Date_Soumission, Statut, Fichier_Pdf, Annee_Academique, Mention_Obtenue, Id_Etudiant, Id_Admin) 
                                   VALUES (:titre, NOW(), 'Validé', :pdf, :annee, :mention, :id_admin, :id_admin)";
                    
                    $stmt_insert = $pdo->prepare($sql_insert);
                    $stmt_insert->execute([
                        ':titre' => $titre,
                        ':pdf' => $nouveau_nom,
                        ':annee' => $annee_academique,
                        ':mention' => $mention,
                        ':id_admin' => $id_admin
                    ]);
                    
                    $success_msg = "Le mémoire historique a été publié et ajouté à la bibliothèque avec succès !";
                } catch (PDOException $e) {
                    $error_msg = "Erreur lors de l'enregistrement en base de données : " . $e->getMessage();
                }
            } else {
                $error_msg = "Erreur lors du déplacement du fichier PDF.";
            }
        } else {
            $error_msg = "Format de fichier incorrect. Seuls les fichiers PDF sont autorisés.";
        }
    } else {
        $error_msg = "Veuillez sélectionner un fichier PDF valide.";
    }
}

// 1. Statistiques pour les compteurs de l'admin
$total_users = $pdo->query("SELECT COUNT(*) FROM UTILISATEUR")->fetchColumn();
$total_memoires_global = $pdo->query("SELECT COUNT(*) FROM MEMOIRE")->fetchColumn();
$total_en_attente = $pdo->query("SELECT COUNT(*) FROM MEMOIRE WHERE Statut = 'En attente'")->fetchColumn();

// 2. Récupération de tous les utilisateurs pour le tableau de gestion
$query_users = "SELECT Id_User, Nom_User, Prenom_User, Email_User, Role_User FROM UTILISATEUR ORDER BY Nom_User ASC";
$liste_utilisateurs = $pdo->query($query_users)->fetchAll(PDO::FETCH_ASSOC);

// 3. Récupération de TOUS les mémoires pour l'historique général
$query_all_memoires = "SELECT m.*, u.Nom_User, u.Prenom_User 
                       FROM MEMOIRE m 
                       INNER JOIN UTILISATEUR u ON m.Id_Etudiant = u.Id_User 
                       ORDER BY m.Date_Soumission DESC";
$tous_les_memoires = $pdo->query($query_all_memoires)->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Espace Admin - MemoireHub</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <style>
        /* Formulaire d'upload direct */
        .form-upload-direct {
            background: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-bottom: 30px;
        }
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 15px;
            margin-bottom: 15px;
        }
        .form-group-full {
            grid-column: 1 / -1;
        }
        .form-control-admin {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            font-family: inherit;
            font-size: 14px;
            box-sizing: border-box;
        }
        .form-control-admin:disabled {
            background-color: #e2e8f0;
            color: #718096;
            cursor: not-allowed;
        }
        .btn-publier-direct {
            background-color: #3182ce;
            color: white;
            border: none;
            padding: 12px 20px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-publier-direct:hover { background-color: #2b6cb0; }

        /* Style des listes/tableaux */
        .admin-table {
            width: 100%;
            border-collapse: collapse;
            background: white;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
            margin-top: 15px;
        }
        .admin-table th, .admin-table td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        .admin-table th { background-color: #4a5568; color: white; font-weight: 500; }
        .admin-table tr:hover { background-color: #f7fafc; }
        
        .badge-role { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: 500; }
        .role-admin { background: #feebc8; color: #c05621; }
        .role-prof { background: #ebf8ff; color: #2b6cb0; }
        .role-student { background: #e6fffa; color: #234e52; }
        
        .status-badge { padding: 4px 8px; border-radius: 20px; font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; }
        .status-attente { background: #fef3c7; color: #d97706; }
        .status-valide { background: #d1fae5; color: #059669; }
        .status-rejete { background: #fee2e2; color: #dc2626; }
        
        .alert-admin { padding: 12px; border-radius: 6px; margin-bottom: 20px; font-weight: 500; }
        .alert-success-admin { background-color: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error-admin { background-color: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>

    <div class="dashboard-container">
        <aside class="dash-sidebar">
            <div class="student-profile">
                <div class="avatar" style="background: #4a5568;"><i class="fas fa-user-shield"></i></div>
                <h3>Admin <?php echo htmlspecialchars($_SESSION['user_prenom'] ?? 'Système'); ?></h3>
                <span>Supervision Générale</span>
            </div>
            
            <nav class="dash-nav">
                <a href="#" id="nav-feed" class="nav-link active" onclick="switchTab('feed')">
                    <i class="fas fa-chart-line"></i> Flux & Statistiques
                </a>
                <a href="#" id="nav-upload" class="nav-link" onclick="switchTab('upload')">
                    <i class="fas fa-plus-circle"></i> Enrichir Bibliothèque
                </a>
                <a href="#" id="nav-users" class="nav-link" onclick="switchTab('users')">
                    <i class="fas fa-users"></i> Gestion Utilisateurs
                </a>
                <a href="#" id="nav-logs" class="nav-link" onclick="switchTab('logs')">
                    <i class="fas fa-folder-open"></i> Registre des Mémoires
                </a>
            </nav>
            
            <div class="dash-footer">
                <a href="deconnexion.php" class="btn-logout"><i class="fas fa-sign-out-alt"></i> Déconnexion</a>
            </div>
        </aside>

        <main class="dash-content">
            
            <?php if(!empty($success_msg)): ?>
                <div class="alert-admin alert-success-admin"><i class="fas fa-check-circle"></i> <?php echo $success_msg; ?></div>
            <?php endif; ?>
            <?php if(!empty($error_msg)): ?>
                <div class="alert-admin alert-error-admin"><i class="fas fa-exclamation-circle"></i> <?php echo $error_msg; ?></div>
            <?php endif; ?>

            <div id="tab-feed" class="tab-content-block">
                <header class="dash-header" style="margin-bottom: 20px;">
                    <h1>Tableau de Bord Institutionnel</h1>
                    <p>Aperçu en temps réel de l'activité de la plateforme et des publications validées.</p>
                </header>

                <div class="stats-grid" style="margin-bottom: 25px; display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px;">
                    <div class="stat-card">
                        <h2><?php echo $total_memoires_global; ?></h2>
                        <p>Total Mémoires (Tous statuts)</p>
                    </div>
                    <div class="stat-card">
                        <h2 style="color: #d97706;"><?php echo $total_en_attente; ?></h2>
                        <p>Validations en attente</p>
                    </div>
                    <div class="stat-card">
                        <h2><?php echo $total_users; ?></h2>
                        <p>Comptes Utilisateurs Créés</p>
                    </div>
                </div>

                <?php include 'components/feed_publications.php'; ?>
            </div>

            <div id="tab-upload" class="tab-content-block" style="display:none;">
                <header class="dash-header">
                    <h1>Enrichir la bibliothèque</h1>
                    <p>Ajoutez d'anciens mémoires ou des publications externes directement sans passer par le workflow d'évaluation du jury.</p>
                </header>

                <form action="" method="POST" enctype="multipart/form-data" class="form-upload-direct">
                    <div class="form-grid">
                        <div class="form-group-full">
                            <label style="display:block; margin-bottom:5px; font-weight:500;">Titre du mémoire *</label>
                            <input type="text" name="titre" required class="form-control-admin" placeholder="Ex: Conception d'une application de traçabilité spatiale">
                        </div>
                        
                        <div class="form-group-full">
                            <label style="display:block; margin-bottom:5px; font-weight:500;">Description / Résumé</label>
                            <textarea name="description" rows="3" class="form-control-admin" placeholder="Résumé introductif du mémoire..."></textarea>
                        </div>

                        <div>
                            <label style="display:block; margin-bottom:5px; font-weight:500;">Filière *</label>
                            <input type="text" name="filiere" required class="form-control-admin" placeholder="Ex: Informatique">
                        </div>

                        <div>
                            <label style="display:block; margin-bottom:5px; font-weight:500;">Niveau d'étude *</label>
                            <select name="niveau_etude" required class="form-control-admin">
                                <option value="Licence">Licence</option>
                                <option value="Master">Master</option>
                                <option value="Ingénieur">Ingénieur</option>
                                <option value="Doctorat">Doctorat</option>
                            </select>
                        </div>

                        <div>
                            <label style="display:block; margin-bottom:5px; font-weight:500;">Date de soumission (Actuelle)</label>
                            <input type="text" value="<?php echo date('d/m/Y'); ?>" disabled class="form-control-admin">
                        </div>

                        <div>
                            <label style="display:block; margin-bottom:5px; font-weight:500;">Année académique * (0000-0000)</label>
                            <input type="text" name="annee_academique" required pattern="\d{4}-\d{4}" placeholder="Ex: 2023-2024" class="form-control-admin">
                        </div>

                        <div class="form-group-full">
                            <label style="display:block; margin-bottom:5px; font-weight:500;">Mots-clés (Séparés par des virgules)</label>
                            <input type="text" name="mots_cles" class="form-control-admin" placeholder="Ex: PHP, Sécurité, SQL, Réseau">
                        </div>

                        <div class="form-group-full">
                            <label style="display:block; margin-bottom:5px; font-weight:500;">Fichier du mémoire (PDF uniquement) *</label>
                            <input type="file" name="fichier_pdf" accept=".pdf" required class="form-control-admin">
                        </div>
                    </div>

                    <button type="submit" name="action_upload_direct" class="btn-publier-direct">
                        <i class="fas fa-upload"></i> Publier
                    </button>
                </form>
            </div>

            <div id="tab-users" class="tab-content-block" style="display:none;">
                <header class="dash-header">
                    <h1>Gestion des Comptes</h1>
                    <p>Consultez la liste des personnes inscrites sur la plateforme MemoireHub.</p>
                </header>

                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nom & Prénom</th>
                            <th>Email</th>
                            <th>Rôle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($liste_utilisateurs as $user): ?>
                            <?php 
                                $role_lower = strtolower($user['Role_User']);
                                $role_class = 'role-student';
                                if (strpos($role_lower, 'admin') !== false) $role_class = 'role-admin';
                                if (strpos($role_lower, 'prof') !== false || strpos($role_lower, 'ens') !== false) $role_class = 'role-prof';
                            ?>
                            <tr>
                                <td>#<?php echo $user['Id_User']; ?></td>
                                <td><strong><?php echo htmlspecialchars($user['Nom_User'] . ' ' . $user['Prenom_User']); ?></strong></td>
                                <td><?php echo htmlspecialchars($user['Email_User']); ?></td>
                                <td><span class="badge-role <?php echo $role_class; ?>"><?php echo htmlspecialchars($user['Role_User']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div id="tab-logs" class="tab-content-block" style="display:none;">
                <header class="dash-header">
                    <h1>Registre général des dépôts</h1>
                    <p>Historique complet et statuts de l'ensemble des mémoires.</p>
                </header>

                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Titre du mémoire</th>
                            <th>Auteur / Déposant</th>
                            <th>Année</th>
                            <th>Statut</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tous_les_memoires as $m): ?>
                            <?php 
                                $status_class = 'status-attente';
                                $status_icon = '<i class="fas fa-clock"></i>';
                                if ($m['Statut'] === 'Validé') { $status_class = 'status-valide'; $status_icon = '<i class="fas fa-check-circle"></i>'; }
                                if ($m['Statut'] === 'Rejeté') { $status_class = 'status-rejete'; $status_icon = '<i class="fas fa-times-circle"></i>'; }
                            ?>
                            <tr>
                                <td><span style="font-weight: 500; color: #2d3748;"><?php echo htmlspecialchars($m['Titre']); ?></span></td>
                                <td><?php echo htmlspecialchars($m['Prenom_User'] . ' ' . $m['Nom_User']); ?></td>
                                <td><?php echo htmlspecialchars($m['Annee_Academique']); ?></td>
                                <td><span class="status-badge <?php echo $status_class; ?>"><?php echo $status_icon . ' ' . htmlspecialchars($m['Statut']); ?></span></td>
                                <td><a href="<?php echo htmlspecialchars($m['Fichier_Pdf']); ?>" target="_blank" style="color: #3182ce; text-decoration: none;"><i class="fas fa-file-pdf"></i> Ouvrir</a></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

    <script>
        function switchTab(tabName) {
            document.querySelectorAll('.tab-content-block').forEach(block => { block.style.display = 'none'; });
            document.querySelectorAll('.nav-link').forEach(link => { link.classList.remove('active'); });
            
            const activeBlock = document.getElementById('tab-' + tabName);
            if (activeBlock) { activeBlock.style.display = 'block'; }
            event.currentTarget.classList.add('active');
        }
    </script>
</body>
</html>