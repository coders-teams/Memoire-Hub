<?php
// On s'assure que l'utilisateur est connecté
$id_user_connecte = $_SESSION['user_id'] ?? 0;

// Variables pour les filtres actifs
$search = htmlspecialchars(strip_tags($_GET['search'] ?? ''));
$filter_filiere = htmlspecialchars(strip_tags($_GET['filiere'] ?? ''));

// ---------------------------------------------------------
// 1. REQUÊTES DES STATISTIQUES GLOBALES (Les 3 blocs du haut)
// ---------------------------------------------------------
// Nombre total de mémoires publiés (Validés)
$stmt_total = $pdo->query("SELECT COUNT(*) FROM MEMOIRE WHERE Statut = 'Validé'");
$total_memoires = $stmt_total->fetchColumn();

// Nombre total de filières uniques couvertes parmi les mémoires publiés
$stmt_filieres = $pdo->query("SELECT COUNT(DISTINCT Filiere) FROM MEMOIRE WHERE Statut = 'Validé'");
$total_filieres = $stmt_filieres->fetchColumn();

// Nombre total de centres d'examen différents renseignés
$stmt_centres = $pdo->query("SELECT COUNT(DISTINCT Centre) FROM MEMOIRE WHERE Statut = 'Validé'");
$total_centres = $stmt_centres->fetchColumn();


// ---------------------------------------------------------
// 2. REQUÊTE POUR LE FLUX DES MÉMOIRES RECENTES
// ---------------------------------------------------------
$sql_feed = "SELECT m.*, u.Nom_User, u.Prenom_User,
            (SELECT COUNT(*) FROM VUE v WHERE v.Id_Memoire = m.Id_Memoire) AS nb_vues,
            (SELECT COUNT(*) FROM LIKE_MEMOIRE l WHERE l.Id_Memoire = m.Id_Memoire) AS nb_likes,
            (SELECT COUNT(*) FROM COMMENTAIRE c WHERE c.Id_Memoire = m.Id_Memoire) AS nb_comments,
            (SELECT COUNT(*) FROM LIKE_MEMOIRE l2 WHERE l2.Id_Memoire = m.Id_Memoire AND l2.Id_User = :id_user) AS a_like
            FROM MEMOIRE m
            INNER JOIN UTILISATEUR u ON m.Id_Etudiant = u.Id_User
            WHERE m.Statut = 'Validé'";

// Application des filtres de recherche ou de pilule de filière
$conditions = [];
$params = [':id_user' => $id_user_connecte];

if (!empty($search)) {
    $conditions[] = "(m.Titre LIKE :search OR u.Nom_User LIKE :search OR u.Prenom_User LIKE :search)";
    $params[':search'] = '%' . $search . '%';
}

if (!empty($filter_filiere)) {
    $conditions[] = "m.Filiere = :filiere";
    $params[':filiere'] = $filter_filiere;
}

if (!empty($conditions)) {
    $sql_feed .= " AND " . implode(" AND ", $conditions);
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
                <input type="text" name="search" value="<?php echo $search; ?>" placeholder="Rechercher par titre, filière, professeur...">
            </div>
            <?php if(!empty($filter_filiere)): ?>
                <input type="hidden" name="filiere" value="<?php echo $filter_filiere; ?>">
            <?php endif; ?>
            <button type="submit" class="btn-search-submit">Rechercher</button>
        </form>

        <div class="filter-pills">
            <a href="?<?php echo !empty($search) ? 'search='.$search : ''; ?>" class="pill-link <?php echo empty($filter_filiere) ? 'active' : ''; ?>">Tous</a>
            <a href="?filiere=Informatique<?php echo !empty($search) ? '&search='.$search : ''; ?>" class="pill-link <?php echo $filter_filiere === 'Informatique' ? 'active' : ''; ?>">Informatique</a>
            <a href="?filiere=Gestion<?php echo !empty($search) ? '&search='.$search : ''; ?>" class="pill-link <?php echo $filter_filiere === 'Gestion' ? 'active' : ''; ?>">Gestion</a>
            <a href="?filiere=Droit<?php echo !empty($search) ? '&search='.$search : ''; ?>" class="pill-link <?php echo $filter_filiere === 'Droit' ? 'active' : ''; ?>">Droit</a>
        </div>
    </div>

    <div class="stats-grid">
        <div class="stat-card">
            <h2><?php echo $total_memoires; ?></h2>
            <p>Mémoires publiés</p>
        </div>
        <div class="stat-card">
            <h2><?php echo $total_filieres; ?></h2>
            <p>Filières couvertes</p>
        </div>
        <div class="stat-card">
            <h2><?php echo $total_centres; ?></h2>
            <p>Centres</p>
        </div>
    </div>

    <div class="section-title-container">
        <h3>Mémoires récents</h3>
    </div>

    <div class="publications-grid">
        <?php if (empty($publications)): ?>
            <div style="grid-column: 1/-1; background: white; padding: 40px; text-align: center; border-radius: 12px; color: #718096; border: 1px solid #e2e8f0;">
                <i class="fas fa-search" style="font-size: 32px; color: #cbd5e1; margin-bottom: 10px;"></i>
                <p>Aucune publication ne correspond à vos critères actuels.</p>
            </div>
        <?php else: ?>
            <?php foreach ($publications as $pub): ?>
                <?php 
                    // Déterminer la classe de couleur additionnelle selon la filière
                    $filiere_clean = strtolower(htmlspecialchars($pub['Filiere']));
                    $filiere_class = (in_array($filiere_clean, ['informatique', 'gestion', 'droit'])) ? $filiere_clean : '';
                ?>
                <div class="memoire-card">
                    <div>
                        <div class="filiere-tag <?php echo $filiere_class; ?>">
                            <?php echo htmlspecialchars($pub['Filiere']); ?>
                        </div>

                        <h4 class="memoire-title">
                            <a href="<?php echo htmlspecialchars($pub['Fichier_Pdf']); ?>" target="_blank" onclick="compterVue(<?php echo $pub['Id_Memoire']; ?>)" style="color: inherit; text-decoration: none;">
                                <?php echo htmlspecialchars($pub['Titre']); ?>
                            </a>
                        </h4>

                        <div class="memoire-meta">
                            <p><i class="fas fa-user"></i> <?php echo htmlspecialchars($pub['Prenom_User'] . ' ' . $pub['Nom_User']); ?> · <?php echo htmlspecialchars($pub['Niveau'] ?? 'Licence 3'); ?></p>
                            <p><i class="fas fa-university"></i> <?php echo htmlspecialchars($pub['Centre']); ?></p>
                        </div>
                    </div>

                    <div class="card-footer-action">
                        <span class="status-badge-validated"><i class="fas fa-check"></i> Validé</span>
                        
                        <div class="interaction-buttons">
                            <a href="action_interaction.php?type=like&id=<?php echo $pub['Id_Memoire']; ?>" class="like-action-trigger <?php echo $pub['a_like'] > 0 ? 'liked' : ''; ?>" title="Mentions J'aime">
                                <i class="<?php echo $pub['a_like'] > 0 ? 'fas' : 'far'; ?> fa-heart"></i>
                                <span><?php echo $pub['nb_likes']; ?></span>
                            </a>

                            <a href="details_memoire.php?id=<?php echo $pub['Id_Memoire']; ?>" class="comment-action-trigger" title="Commenter ou voir les détails">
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

<script>
function compterVue(idMemoire) {
    // Appel discret en tâche de fond pour l'incrémentation du compteur de vues
    fetch('action_interaction.php?type=vue&id=' + idMemoire);
}
</script>