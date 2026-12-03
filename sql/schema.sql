SET NAMES utf8mb4;

CREATE DATABASE campusdocs CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE campusdocs;

CREATE TABLE utilisateurs (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  login          VARCHAR(50)  NOT NULL UNIQUE,
  mot_de_passe   VARCHAR(255) NOT NULL,
  nom_affiche    VARCHAR(100) NOT NULL,
  profil         ENUM('etudiant', 'enseignant', 'administrateur') NOT NULL,
  actif          TINYINT(1)   NOT NULL DEFAULT 1,
  cree_le        DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_utilisateurs_actif CHECK (actif IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE tentatives_connexion (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  login          VARCHAR(50)  NOT NULL,
  adresse_ip     VARCHAR(45)  NOT NULL,
  reussie        TINYINT(1)   NOT NULL DEFAULT 0,
  tentative_le   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_tentatives_login (login, tentative_le),
  INDEX idx_tentatives_ip (adresse_ip, tentative_le),
  CONSTRAINT chk_tentatives_reussie CHECK (reussie IN (0, 1))
) ENGINE=InnoDB;

CREATE TABLE enseignements (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code           VARCHAR(20)  NOT NULL UNIQUE,
  intitule       VARCHAR(150) NOT NULL
) ENGINE=InnoDB;

CREATE TABLE affectations (
  utilisateur_id  INT UNSIGNED NOT NULL,
  enseignement_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (utilisateur_id, enseignement_id),
  INDEX idx_affectations_enseignement (enseignement_id),
  CONSTRAINT fk_affectations_utilisateur FOREIGN KEY (utilisateur_id)
    REFERENCES utilisateurs (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_affectations_enseignement FOREIGN KEY (enseignement_id)
    REFERENCES enseignements (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE publications (
  id              INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  titre           VARCHAR(200) NOT NULL,
  description     TEXT         NOT NULL,
  lien            VARCHAR(500) NOT NULL,
  enseignement_id INT UNSIGNED NOT NULL,
  auteur_id       INT UNSIGNED NOT NULL,
  cree_le         DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_publications_enseignement (enseignement_id),
  INDEX idx_publications_auteur (auteur_id),
  CONSTRAINT chk_publications_lien CHECK (lien LIKE 'https://%' OR lien LIKE 'http://%'),
  CONSTRAINT fk_publications_enseignement FOREIGN KEY (enseignement_id)
    REFERENCES enseignements (id) ON DELETE RESTRICT ON UPDATE RESTRICT,
  CONSTRAINT fk_publications_auteur FOREIGN KEY (auteur_id)
    REFERENCES utilisateurs (id) ON DELETE RESTRICT ON UPDATE RESTRICT
) ENGINE=InnoDB;


DELIMITER $$
CREATE TRIGGER trg_publications_avant_maj
BEFORE UPDATE ON publications
FOR EACH ROW
BEGIN
  IF NEW.enseignement_id <> OLD.enseignement_id OR NEW.auteur_id <> OLD.auteur_id THEN
    SIGNAL SQLSTATE '45000'
      SET MESSAGE_TEXT = 'Enseignement et auteur non modifiables';
  END IF;
END$$

CREATE TRIGGER trg_utilisateurs_avant_suppression
BEFORE DELETE ON utilisateurs
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000'
    SET MESSAGE_TEXT = 'Suppression d un utilisateur interdite : desactiver le compte';
END$$
DELIMITER ;