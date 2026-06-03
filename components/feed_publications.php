<?php
// On s'assure que l'utilisateur est connecté
$id_user_connecte = $_SESSION['user_id'] ?? 0;

// Variables pour les filtres actifs
$search = htmlspecialchars(strip_tags($_GET['search'] ?? ''));

// ---------------------------------------------------------
// 1. REQUÊTES DES STATISTIQUES GLOBALES
// ---------------------------------------------------------
// Nombre total de mémoires publiés (Validés)
$stmt_total = $pdo->query("SELECT COUNT(*) FROM MEMOIRE WHERE Statut = 'Validé'");
$total_memoires = $stmt_total->fetchColumn();

// Valeurs temporaires fixes pour les filières et centres (en attendant vos colonnes ETUDIANT)
$total_filieres = 3; 
$total_centres = 1; 

// ---------------------------------------------------------
// 2. REQUÊTE POUR LE FLUX DES MÉMOIRES (Avec MEMOIRE, UTILISATEUR, LIKE et COMMENTAIRE)
// ---------------------------------------------------------
$sql_feed = "SELECT m.*, u.Nom_User, u.Prenom_User,
            (SELECT COUNT(*) FROM LIKES l WHERE l.Id_Memoire = m.Id_Memoire) AS nb_likes,
            (SELECT COUNT(*) FROM COMMENTAIRE c WHERE c.Id_Memoire = m.Id_Memoire) AS nb_comments,
            (SELECT COUNT(*) FROM LIKES l2 WHERE l2.Id_Memoire = m.Id_Memoire AND l2.Id_User = :id_user) AS a_like
            FROM MEMOIRE m
            INNER JOIN UTILISATEUR u ON m.Id_Etudiant = u.Id_User
            WHERE m.Statut = 'Validé'";

$params = [':id_user' => $id_user_connecte];

// Filtre de recherche simple (sur le titre ou le nom de l'auteur)
if (!empty($search)) {
    $sql_feed .= " AND (m.Titre LIKE :search OR u.Nom_User LIKE :search OR u.Prenom_User LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

$sql_feed .= " ORDER BY m.Date_Soumission DESC";

$stmt_feed = $pdo->prepare($sql_feed);
$stmt_feed->execute($params);
$publications = $stmt_feed->fetchAll(PDO::FETCH_ASSOC);
?>

<link rel="stylesheet" href="assets/css/publications.css">

<div class="feed-container">
    
    <div class="search-wrapper">
        <form method="GET" action="" class="search-bar-form">
            <div class="search-input-group">
                <i class="fas fa-search"></i>
                <input type="text" name="search" value="<?php echo $search; ?>" placeholder="Rechercher par titre, auteur...">
            </div>
            <button type="submit" class="btn-search-submit">Rechercher</button>
        </form>

        <div class="filter-pills">
            <a href="?" class="pill-link active">Tous les mémoires</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h2><?php echo $total_memoires; ?></h2>
            <p>Mémoires publiés</p>
        </div>
        <div class="stat-card">
            <h2><?php echo $total_filieres; ?></h2>
            <p>Filières disponibles</p>
        </div>
        <div class="stat-card">
            <h2><?php echo $total_centres; ?></h2>
            <p>Centre d'examen</p>
        </div>
    </div>

    <div class="section-title-container">
        <h3>Mémoires récents</h3>
    </div>

    <div class="publications-grid">
        <?php if (empty($publications)): ?>
            <div style="grid-column: 1/-1; background: white; padding: 40px; text-align: center; border-radius: 12px; color: #718096; border: 1px solid #e2e8f0;">
                <i class="fas fa-search" style="font-size: 32px; color: #cbd5e1; margin-bottom: 10px;"></i>
                <p>Aucun mémoire publié pour le moment.</p>
            </div>
        <?php else: ?>
            <?php foreach ($publications as $pub): ?>
                <div class="memoire-card">
                    <div>
                        <div class="filiere-tag informatique">
                            Mémoire Académique
                        </div>

                        <h4 class="memoire-title">
                            <a href="<?php echo htmlspecialchars($pub['Fichier_Pdf']); ?>" target="_blank" style="color: inherit; text-decoration: none;">
                                <?php echo htmlspecialchars($pub['Titre']); ?>
                            </a>
                        </h4>

                        <div class="memoire-meta">
                            <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($pub['Prenom_User'] . ' ' . $pub['Nom_User']); ?></p>
                            <p><i class="fas fa-calendar-alt"></i> Année académique : <?php echo htmlspecialchars($pub['Annee_Academique']); ?></p>
                        </div>
                    </div>

                    <div class="card-footer-action">
                        <span class="status-badge-validated"><i class="fas fa-check"></i> Publié</span>
                        
                        <div class="interaction-buttons">
                            <a href="action_interaction.php?type=like&id=<?php echo $pub['Id_Memoire']; ?>" class="like-action-trigger <?php echo $pub['a_like'] > 0 ? 'liked' : ''; ?>" title="Mentions J'aime">
                                <i class="<?php echo $pub['a_like'] > 0 ? 'fas' : 'far'; ?> fa-heart"></i>
                                <span><?php echo $pub['nb_likes']; ?></span>
                            </a>

                            <a href="details_memoire.php?id=<?php echo $pub['Id_Memoire']; ?>" class="comment-action-trigger" title="Commenter">
                                <i class="far fa-comment"></i>
                                <span><?php echo $pub['nb_comments']; ?></span>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

</div>