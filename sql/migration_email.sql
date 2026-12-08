USE campusdocs;

ALTER TABLE utilisateurs
  RENAME COLUMN login TO email,
  RENAME COLUMN mot_de_passe TO mot_de_passe_hash,
  MODIFY nom_affiche VARCHAR(100) NULL;

ALTER TABLE enseignements RENAME COLUMN intitule TO nom;

ALTER TABLE publications RENAME COLUMN cree_le TO date_creation;

ALTER TABLE tentatives_connexion
  RENAME COLUMN login TO email,
  RENAME COLUMN tentative_le TO date_tentative;

UPDATE utilisateurs SET email = CONCAT(email, '@campusdocs.test');