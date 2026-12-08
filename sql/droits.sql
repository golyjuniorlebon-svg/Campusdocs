REVOKE ALL PRIVILEGES ON campusdocs.* FROM 'campusdocs_app'@'localhost';

GRANT SELECT ON campusdocs.* TO 'campusdocs_app'@'localhost';

GRANT INSERT ON campusdocs.utilisateurs TO 'campusdocs_app'@'localhost';
GRANT UPDATE (nom_affiche, profil, actif, mot_de_passe_hash) ON campusdocs.utilisateurs TO 'campusdocs_app'@'localhost';

GRANT INSERT, DELETE ON campusdocs.tentatives_connexion TO 'campusdocs_app'@'localhost';

GRANT INSERT, UPDATE ON campusdocs.enseignements TO 'campusdocs_app'@'localhost';

GRANT INSERT, DELETE ON campusdocs.affectations TO 'campusdocs_app'@'localhost';

GRANT INSERT, DELETE ON campusdocs.publications TO 'campusdocs_app'@'localhost';
GRANT UPDATE (titre, description, lien) ON campusdocs.publications TO 'campusdocs_app'@'localhost';

FLUSH PRIVILEGES;