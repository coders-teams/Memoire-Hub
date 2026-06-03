-- 1. Table Utilisateur (Héritage)
CREATE TABLE UTILISATEUR (
    Id_User INT AUTO_INCREMENT PRIMARY KEY,
    Nom_User VARCHAR(50),
    Prenom_User VARCHAR(50),
    Email_User VARCHAR(100) UNIQUE,
    Telephone VARCHAR(20),
    Mot_de_pass VARCHAR(255),
    Role_User ENUM('Etudiant', 'Professeur', 'Administrateur')
);

-- 2. Spécialisations (Tables liées à l'héritage)
CREATE TABLE ETUDIANT (
    Id_User INT PRIMARY KEY,
    Centre VARCHAR(100),
    Niveau_Etude VARCHAR(20),
    FOREIGN KEY (Id_User) REFERENCES UTILISATEUR(Id_User)
);

CREATE TABLE ADMINISTRATEUR (
    Id_User INT PRIMARY KEY,
    Telephone_Pro VARCHAR(20),
    FOREIGN KEY (Id_User) REFERENCES UTILISATEUR(Id_User)
);

CREATE TABLE PROFESSEUR (
    Id_User INT PRIMARY KEY,
    Grade VARCHAR(50),
    Specialite VARCHAR(100),
    FOREIGN KEY (Id_User) REFERENCES UTILISATEUR(Id_User)
);

-- 3. Table Mémoire
CREATE TABLE MEMOIRE (
    Id_Memoire INT AUTO_INCREMENT PRIMARY KEY,
    Titre VARCHAR(255),
    Date_Soumission DATE,
    Statut ENUM('En attente', 'Validé', 'Rejeté') DEFAULT 'En attente',
    Fichier_Pdf VARCHAR(255),
    Annee_Academique VARCHAR(9),
    Mention_Obtenue VARCHAR(50),
    Motif_Rejet TEXT,
    Id_Etudiant INT,
    Id_Admin INT DEFAULT NULL,
    FOREIGN KEY (Id_Etudiant) REFERENCES ETUDIANT(Id_User),
    FOREIGN KEY (Id_Admin) REFERENCES ADMINISTRATEUR(Id_User)
);

-- 4. Table Commentaire
CREATE TABLE COMMENTAIRE (
    Id_Commentaire INT AUTO_INCREMENT PRIMARY KEY,
    Contenu TEXT,
    Date_commentaire TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Id_Professeur INT,
    Id_Memoire INT,
    FOREIGN KEY (Id_Professeur) REFERENCES PROFESSEUR(Id_User),
    FOREIGN KEY (Id_Memoire) REFERENCES MEMOIRE(Id_Memoire)
);

-- 5. Table Notification
CREATE TABLE NOTIFICATION (
    Id_Notif INT AUTO_INCREMENT PRIMARY KEY,
    Type_notif VARCHAR(50),
    Message TEXT,
    Date_envoi TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    Lu BOOLEAN DEFAULT FALSE,
    Id_User INT,
    FOREIGN KEY (Id_User) REFERENCES UTILISATEUR(Id_User)
);

-- 6. Table Likes (Gestion des Likes)
CREATE TABLE LIKES (
    Id_Like INT AUTO_INCREMENT PRIMARY KEY,
    Id_Memoire INT,
    Id_User INT,
    Date_Like TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (Id_Memoire) REFERENCES MEMOIRE(Id_Memoire),
    FOREIGN KEY (Id_User) REFERENCES UTILISATEUR(Id_User),
    UNIQUE(Id_Memoire, Id_User) -- Empêche un utilisateur de liker deux fois le même mémoire
);

CREATE TABLE JURY (
    Id_Jury INT AUTO_INCREMENT PRIMARY KEY,
    Id_Memoire INT,
    President_Id INT,
    Rapporteur_Id INT,
    Examinateur_Id INT,
    FOREIGN KEY (Id_Memoire) REFERENCES MEMOIRE(Id_Memoire),
    FOREIGN KEY (President_Id) REFERENCES PROFESSEUR(Id_User),
    FOREIGN KEY (Rapporteur_Id) REFERENCES PROFESSEUR(Id_User),
    FOREIGN KEY (Examinateur_Id) REFERENCES PROFESSEUR(Id_User)
);