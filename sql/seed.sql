SET NAMES utf8mb4;
USE campusdocs;

INSERT INTO enseignements (code, intitule) VALUES
  ('INF101', 'Algorithmique'),
  ('RES201', 'Réseaux'),
  ('SEC301', 'Sécurité web');

SET @hash = 'HASH_A_REMPLACER';

INSERT INTO utilisateurs (login, mot_de_passe, nom_affiche, profil, actif) VALUES
  ('admin1',        @hash, 'Administrateur Un',    'administrateur', 1),
  ('admin2',        @hash, 'Administrateur Deux',  'administrateur', 1),
  ('ens1',          @hash, 'Enseignant Un',        'enseignant',     1),
  ('ens2',          @hash, 'Enseignant Deux',      'enseignant',     1),
  ('ens_desactive', @hash, 'Enseignant Désactivé', 'enseignant',     0),
  ('etu1',          @hash, 'Étudiant Un',          'etudiant',       1),
  ('etu2',          @hash, 'Étudiant Deux',        'etudiant',       1);


INSERT INTO affectations (utilisateur_id, enseignement_id)
SELECT u.id, e.id FROM utilisateurs u JOIN enseignements e ON
     (u.login = 'ens1'          AND e.code IN ('INF101', 'SEC301'))
  OR (u.login = 'ens2'          AND e.code = 'RES201')
  OR (u.login = 'ens_desactive' AND e.code = 'INF101')
  OR (u.login = 'etu1'          AND e.code = 'INF101')
  OR (u.login = 'etu2'          AND e.code = 'RES201');

INSERT INTO publications (titre, description, lien, enseignement_id, auteur_id) VALUES
  ('Cours 1 : tableaux', 'Support de cours sur les tableaux', 'https://example.org/inf101/tableaux',
     (SELECT id FROM enseignements WHERE code = 'INF101'),
     (SELECT id FROM utilisateurs  WHERE login = 'ens1')),
  ('TD réseaux : adressage', 'Exercices sur l adressage IP', 'https://example.org/res201/td1',
     (SELECT id FROM enseignements WHERE code = 'RES201'),
     (SELECT id FROM utilisateurs  WHERE login = 'ens2')),
  ('Ancien cours : pile', 'Publication d un enseignant désactivé', 'https://example.org/inf101/pile',
     (SELECT id FROM enseignements WHERE code = 'INF101'),
     (SELECT id FROM utilisateurs  WHERE login = 'ens_desactive'));