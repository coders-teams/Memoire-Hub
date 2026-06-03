<?php
session_start();
require_once 'config/db.php';

$id_memoire = $_GET['id'] ?? null;

if (!$id_memoire) {
    header('Location: index.php');
    exit();
}

// 1. Récupération des détails du mémoire
$stmt = $pdo->prepare("SELECT m.*, u.Nom_User, u.Prenom_User FROM MEMOIRE m JOIN UTILISATEUR u ON m.Id_Etudiant = u.Id_User WHERE m.Id_Memoire = ?");
$stmt->execute([$id_memoire]);
$memoire = $stmt->fetch();

if (!$memoire) {
    die("Mémoire introuvable.");
}

// 2. Récupération des commentaires associés
$stmt_comments = $pdo->prepare("
    SELECT c.*, u.Nom_User, u.Prenom_User 
    FROM COMMENTAIRE c 
    JOIN UTILISATEUR u ON c.Id_Professeur = u.Id_User 
    WHERE c.Id_Memoire = ? 
    ORDER BY c.Date_commentaire DESC
");
$stmt_comments->execute([$id_memoire]);
$commentaires = $stmt_comments->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($memoire['Titre']); ?></title>
    <link rel="stylesheet" href="assets/css/dashboard.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@1,400;1,600&family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background-color: #f1f5f9;
            color: #334155;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 900px;
            margin: 40px auto;
            background: white;
            padding: 35px;
            border-radius: 12px;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            position: relative;
        }
        
        /* STYLE DU BOUTON DE RETOUR */
        .back-button {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: #64748b;
            text-decoration: none;
            font-size: 0.95rem;
            font-weight: 500;
            margin-bottom: 25px;
            transition: color 0.2s, transform 0.2s;
        }
        .back-button:hover {
            color: #3182ce;
            transform: translateX(-4px); /* Léger glissement vers la gauche */
        }

        .memoire-header h1 {
            font-family: 'Playfair Display', serif;
            font-style: italic;
            color: #0f172a;
            font-size: 2.2rem;
            line-height: 1.3;
            margin-bottom: 15px;
        }
        .memoire-meta {
            color: #64748b;
            font-size: 0.95rem;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .memoire-meta i { color: #3182ce; }
        
        hr {
            border: 0;
            height: 1px;
            background: #e2e8f0;
            margin: 30px 0;
        }

        /* SECTION COMMENTAIRES */
        .comments-section h3 {
            font-family: 'Playfair Display', serif;
            font-style: italic;
            color: #1e293b;
            font-size: 1.6rem;
            margin-bottom: 20px;
        }
        .comment-form-container {
            background: #f8fafc;
            padding: 20px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            margin-bottom: 30px;
            position: relative;
        }
        .comment-form-container textarea {
            width: 100%;
            min-height: 90px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 12px;
            font-family: inherit;
            font-size: 14px;
            resize: vertical;
            box-sizing: border-box;
            transition: border-color 0.2s;
        }
        .comment-form-container textarea:focus {
            outline: none;
            border-color: #3182ce;
        }
        .form-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 10px;
        }
        .btn-publier-direct {
            background-color: #3182ce;
            color: white;
            border: none;
            padding: 10px 18px;
            border-radius: 6px;
            cursor: pointer;
            font-weight: 500;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .btn-publier-direct:hover { background-color: #2b6cb0; }

        /* DESIGN DU SÉLECTEUR D'ÉMOJIS MAISON */
        .emoji-picker-container {
            position: relative;
        }
        .btn-emoji-toggle {
            background: none;
            border: none;
            font-size: 1.3rem;
            cursor: pointer;
            padding: 5px;
            color: #64748b;
            transition: color 0.2s;
        }
        .btn-emoji-toggle:hover { color: #3182ce; }

        .custom-emoji-picker {
            display: none;
            position: absolute;
            bottom: 40px;
            left: 0;
            background: white;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
            padding: 10px;
            width: 220px;
            grid-template-columns: repeat(6, 1fr);
            gap: 5px;
            z-index: 100;
        }
        .custom-emoji-picker span {
            font-size: 1.3rem;
            cursor: pointer;
            text-align: center;
            padding: 3px;
            border-radius: 4px;
            transition: background 0.2s;
            user-select: none;
        }
        .custom-emoji-picker span:hover {
            background: #e2e8f0;
        }

        /* LISTE DES COMMENTAIRES */
        .comment-item {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            padding: 15px;
            background: #ffffff;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #3182ce;
        }
        .comment-avatar {
            width: 38px;
            height: 38px;
            background: #4a5568;
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 14px;
            flex-shrink: 0;
        }
        .comment-body { flex-grow: 1; }
        .comment-header {
            display: flex;
            justify-content: space-between;
            margin-bottom: 6px;
            font-size: 0.9rem;
        }
        .comment-author { font-weight: 600; color: #1e293b; }
        .comment-date { color: #94a3b8; }
        .comment-text {
            color: #475569;
            line-height: 1.5;
            font-size: 0.95rem;
            margin: 0;
        }
        .no-comment {
            color: #94a3b8;
            font-style: italic;
            text-align: center;
            padding: 20px;
        }
    </style>
</head>
<body>

    <div class="container">
        <a href="javascript:history.back()" class="back-button">
            <i class="fas fa-arrow-left"></i> Retour au tableau de bord
        </a>

        <div class="memoire-header">
            <h1><?php echo htmlspecialchars($memoire['Titre']); ?></h1>
            <div class="memoire-meta">
                <i class="fas fa-user"></i>
                <span>Publié par : <strong><?php echo htmlspecialchars($memoire['Prenom_User'] . " " . $memoire['Nom_User']); ?></strong></span>
                <span style="margin-left: 15px; color: #cbd5e1;">|</span>
                <i class="fas fa-calendar-alt" style="margin-left: 15px;"></i>
                <span>Année : <?php echo htmlspecialchars($memoire['Annee_Academique'] ?? 'N/A'); ?></span>
            </div>
        </div>
        
        <hr>
        
        <div class="comments-section">
            <h3>Échanges et Commentaires</h3>
            
            <div class="comment-form-container">
                <form action="ajouter_commentaire.php" method="POST">
                    <input type="hidden" name="id_memoire" value="<?php echo $id_memoire; ?>">
                    <textarea id="comment-text" name="contenu" placeholder="Laissez un avis constructif sur ce document..." required></textarea>
                    
                    <div class="form-footer">
                        <div class="emoji-picker-container">
                            <button type="button" class="btn-emoji-toggle" id="emoji-btn">
                                <i class="far fa-smile"></i>
                            </button>
                            <div class="custom-emoji-picker" id="emoji-picker">
                                <span>👍</span><span>👏</span><span>💡</span><span>🔥</span><span>🎓</span><span>📚</span>
                                <span>👌</span><span>🙌</span><span>⭐</span><span>✅</span><span>💯</span><span>📝</span>
                                <span>😊</span><span>🤔</span><span>🚀</span><span>🔹</span><span>🙏</span><span>🎯</span>
                            </div>
                        </div>

                        <button type="submit" class="btn-publier-direct">
                            <i class="fas fa-paper-plane"></i> Envoyer
                        </button>
                    </div>
                </form>
            </div>
            
            <div class="liste-commentaires">
                <?php if (empty($commentaires)): ?>
                    <p class="no-comment"><i class="far fa-comments"></i> Aucun commentaire pour le moment. Soyez le premier à réagir !</p>
                <?php else: ?>
                    <?php foreach ($commentaires as $com): ?>
                        <div class="comment-item">
                            <div class="comment-avatar">
                                <?php echo strtoupper(substr($com['Prenom_User'], 0, 1)); ?>
                            </div>
                            <div class="comment-body">
                                <div class="comment-header">
                                    <span class="comment-author"><?php echo htmlspecialchars($com['Prenom_User'] . " " . $com['Nom_User']); ?></span>
                                    <span class="comment-date">le <?php echo date('d/m/Y à H:i', strtotime($com['Date_commentaire'])); ?></span>
                                </div>
                                <p class="comment-text"><?php echo nl2br(htmlspecialchars($com['Contenu'])); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        const emojiBtn = document.getElementById('emoji-btn');
        const emojiPicker = document.getElementById('emoji-picker');
        const commentText = document.getElementById('comment-text');

        // Ouvrir ou fermer le panneau au clic sur le smiley
        emojiBtn.addEventListener('click', (e) => {
            e.stopPropagation();
            if (emojiPicker.style.display === 'grid') {
                emojiPicker.style.display = 'none';
            } else {
                emojiPicker.style.display = 'grid';
            }
        });

        // Insérer l'émoji sélectionné à l'endroit du curseur dans le textarea
        emojiPicker.querySelectorAll('span').forEach(emojiSpan => {
            emojiSpan.addEventListener('click', (e) => {
                commentText.value += e.target.innerText;
                commentText.focus();
                emojiPicker.style.display = 'none';
            });
        });

        // Fermer le panneau si on clique n'importe où ailleurs sur l'écran
        document.addEventListener('click', () => {
            emojiPicker.style.display = 'none';
        });
    </script>
</body>
</html>