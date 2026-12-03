REVOKE ALL PRIVILEGES ON campusdocs.* FROM 'campusdocs_app'@'localhost';

-- Lecture sur toutes les tables (consultation et recherche)
GRANT SELECT ON campusdocs.* TO 'campusdocs_app'@'localhost';

-- Comptes : création, désactivation, changement de profil et de mot de passe.
-- Le login n'est jamais modifiable et aucun compte n'est supprimé.
GRANT INSERT ON campusdocs.utilisateurs TO 'campusdocs_app'@'localhost';
GRANT UPDATE (nom_affiche, profil, actif, mot_de_passe) ON campusdocs.utilisateurs TO 'campusdocs_app'@'localhost';

-- Journal des tentatives de connexion : ajout seulement
GRANT INSERT ON campusdocs.tentatives_connexion TO 'campusdocs_app'@'localhost';

-- Enseignements (administrateur)
GRANT INSERT, UPDATE ON campusdocs.enseignements TO 'campusdocs_app'@'localhost';

-- Affectations (administrateur) : ajout et retrait
GRANT INSERT, DELETE ON campusdocs.affectations TO 'campusdocs_app'@'localhost';

-- Publications : création, suppression et modification du contenu.
-- L'enseignement et l'auteur restent figés par le trigger.
GRANT INSERT, DELETE ON campusdocs.publications TO 'campusdocs_app'@'localhost';
GRANT UPDATE (titre, description, lien) ON campusdocs.publications TO 'campusdocs_app'@'localhost';

FLUSH PRIVILEGES;