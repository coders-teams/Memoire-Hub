<?php
session_start();
session_destroy(); // Détruit toutes les données de session
header('Location: index.php'); // Redirection vers l'accueil
exit();
?>