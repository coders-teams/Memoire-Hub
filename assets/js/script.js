/**
 * Basculer proprement entre les sections Connexion et Inscription
 */
function showSection(section) {
    const formConnexion = document.getElementById('form-connexion');
    const formInscription = document.getElementById('form-inscription');
    const btnConnecter = document.getElementById('btn-connecter');
    const btnInscrire = document.getElementById('btn-inscrire');

    if (section === 'connexion') {
        if (formConnexion) formConnexion.style.display = 'block';
        if (formInscription) formInscription.style.display = 'none';
        if (btnConnecter) btnConnecter.classList.add('active');
        if (btnInscrire) btnInscrire.classList.remove('active');
    } else {
        if (formConnexion) formConnexion.style.display = 'none';
        if (formInscription) formInscription.style.display = 'block';
        if (btnConnecter) btnConnecter.classList.remove('active');
        if (btnInscrire) btnInscrire.classList.add('active');
        loadRegisterForm('etudiant'); // Recharge proprement les champs étudiants
    }
}

/**
 * Charger dynamiquement les champs selon le rôle avec une grille alignée
 */
function loadRegisterForm(role) {
    const dynamicFields = document.getElementById('dynamic-fields');
    const btnEtudiant = document.getElementById('role-etudiant');
    const btnProfesseur = document.getElementById('role-professeur');

    if (!dynamicFields) return;

    if (role === 'etudiant') {
        if (btnEtudiant) btnEtudiant.classList.add('active');
        if (btnProfesseur) btnProfesseur.classList.remove('active');
    } else {
        if (btnEtudiant) btnEtudiant.classList.remove('active');
        if (btnProfesseur) btnProfesseur.classList.add('active');
    }

    const commonFields = `
        <div class="form-grid-double">
            <input type="text" name="nom" placeholder="Nom" required>
            <input type="text" name="prenom" placeholder="Prénom" required>
        </div>
        <div class="form-grid-double">
            <input type="email" name="email" placeholder="Email" required>
            <input type="tel" name="telephone" placeholder="Téléphone" required>
        </div>
    `;

    if (role === 'etudiant') {
        dynamicFields.innerHTML = commonFields + `
            <div class="form-grid-double">
                <select name="niveau" required>
                    <option value="" disabled selected>Niveau d'étude</option>
                    <option value="L1">Licence 1</option>
                    <option value="L2">Licence 2</option>
                    <option value="L3">Licence 3</option>
                    <option value="M1">Master 1</option>
                    <option value="M2">Master 2</option>
                </select>
                <select name="centre" required>
                    <option value="" disabled selected>Centre</option>
                    <option value="calavi">Calavi</option>
                    <option value="gbegamey">Gbegamey</option>
                    <option value="akpakpa">Akpakpa</option>
                    <option value="porto">Porto-Novo</option>
                    <option value="agla">Agla</option>
                </select>
            </div>
            <div class="form-grid-single">
                <input type="password" name="password" placeholder="Créer un mot de passe" required autocomplete="new-password">
            </div>
            <input type="hidden" name="role" value="Etudiant">
            <button type="submit" class="btn-submit">S'inscrire en tant qu'Étudiant</button>
        `;
    } else {
        dynamicFields.innerHTML = commonFields + `
            <div class="form-grid-double">
                <select name="grade" required>
                    <option value="" disabled selected>Grade</option>
                    <option value="Docteur">Docteur</option>
                    <option value="Maître de Conférences">Maître de Conférences</option>
                    <option value="Professeur Titulaire">Professeur Titulaire</option>
                </select>
                <input type="text" name="specialite" placeholder="Spécialité / Domaine" required>
            </div>
            <div class="form-grid-single">
                <input type="password" name="password" placeholder="Créer un mot de passe" required autocomplete="new-password">
            </div>
            <input type="hidden" name="role" value="Professeur">
            <button type="submit" class="btn-submit">S'inscrire en tant que Professeur</button>
        `;
    }
}

/**
 * Gérer l'état initial au chargement de la page et la détection d'alertes URL
 */
document.addEventListener("DOMContentLoaded", function() {
    const urlParams = new URLSearchParams(window.location.search);
    
    // Si l'URL contient un message (erreur de connexion ou succès d'inscription)
    if (urlParams.has('registration') || urlParams.has('error')) {
        showSection('connexion'); // On force l'affichage de l'onglet connexion
    } else {
        showSection('inscription'); // Par défaut, on va sur l'inscription
    }

    // Nettoyage de l'URL pour éviter les répétitions au rafraîchissement
    if (window.history.replaceState) {
        const cleanUrl = window.location.protocol + "//" + window.location.host + window.location.pathname;
        window.history.replaceState({ path: cleanUrl }, '', cleanUrl);
    }
});