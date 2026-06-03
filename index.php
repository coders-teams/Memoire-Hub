<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MemoireHub - Connexion & Inscription</title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@1,400;1,600&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

    <div class="container-global">
        <aside class="sidebar">
            <h2>MEMOIRE HUB</h2>
            <ul>
                <li><i class="fas fa-file-alt"></i>Publiez votre travail</li>
                <li><i class="fas fa-comments"></i>Commentez & Likez d'autres publications</li>
                <li><i class="fas fa-search"></i>Inspirez-vous</li>
            </ul>
        </aside>

        <main class="main-content">
            <!-- Onglets de navigation -->
            <div class="tabs">
                <button id="btn-inscrire" class="active" onclick="showSection('inscription')">
                    <i class="fas fa-user-plus"></i> S'inscrire
                </button>
                <button id="btn-connecter" onclick="showSection('connexion')">
                    <i class="fas fa-lock"></i> Se Connecter
                </button>
            </div>

            <!-- Formulaire de Connexion (Caché par défaut si on suit l'ordre logique) -->
            <form id="form-connexion" class="form-container" method="POST" action="traitement_connexion.php" style="display:none;">
                <div class="form-grid-single">
                    <?php if (isset($_GET['registration']) && $_GET['registration'] === 'success'): ?>
                        <div class="alert-success">
                            <i class="fas fa-check-circle"></i> Inscription réussie ! Connectez-vous.
                        </div>
                    <?php endif; ?>

                    <?php if (isset($_GET['error'])): ?>
                        <div class="alert-danger">
                            <i class="fas fa-exclamation-circle"></i> 
                            <?php 
                                if ($_GET['error'] === 'empty') echo "Veuillez remplir tous les champs.";
                                elseif ($_GET['error'] === 'invalid') echo "Email ou mot de passe incorrect.";
                                else echo "Une erreur système est survenue.";
                            ?>
                        </div>
                    <?php endif; ?>

                    <input type="email" name="email" placeholder="Email" required>
                    <input type="password" name="password" placeholder="Mot de passe" required>
                    <button type="submit" class="btn-submit">Se Connecter</button>
                </div>
            </form>

            <!-- Formulaire d'Inscription -->
            <form id="form-inscription" class="form-container" method="POST" action="traitement_inscription.php">
                <div class="role-selector">
                    <button type="button" id="role-etudiant" onclick="loadRegisterForm('etudiant')">
                        <i class="fas fa-user-graduate"></i> Étudiant
                    </button>
                    <button type="button" id="role-professeur" onclick="loadRegisterForm('professeur')">
                        <i class="fas fa-chalkboard-teacher"></i> Professeur
                    </button>
                </div>
                
                <!-- Zone où le JS injecte les champs -->
                <div id="dynamic-fields"></div>
            </form>
        </main>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        // Initialisation par défaut au chargement de la page
        document.addEventListener("DOMContentLoaded", function() {
            loadRegisterForm('etudiant');
        });
    </script>
</body>
</html>