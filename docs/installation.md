client_user@campusdocs:~$ cd campusdocs
client_user@campusdocs:~/campusdocs$ sudo mysql < sql/droits.sql
[sudo] password for client_user:
client_user@campusdocs:~/campusdocs$ sudo mysql -e "SHOW GRANTS FOR 'campusdocs_app'@'localhost';"
+----------------------------------------------------------------------------------------------------------------------------------------+
| Grants for campusdocs_app@localhost                                                                                                    |
+----------------------------------------------------------------------------------------------------------------------------------------+
| GRANT USAGE ON *.* TO `campusdocs_app`@`localhost`                                                                                     |
| GRANT SELECT ON `campusdocs`.* TO `campusdocs_app`@`localhost`                                                                         |
| GRANT INSERT, DELETE ON `campusdocs`.`affectations` TO `campusdocs_app`@`localhost`                                                    |
| GRANT INSERT, UPDATE ON `campusdocs`.`enseignements` TO `campusdocs_app`@`localhost`                                                   |
| GRANT INSERT, UPDATE (`description`, `lien`, `titre`), DELETE ON `campusdocs`.`publications` TO `campusdocs_app`@`localhost`           |
| GRANT INSERT ON `campusdocs`.`tentatives_connexion` TO `campusdocs_app`@`localhost`                                                    |
| GRANT INSERT, UPDATE (`actif`, `mot_de_passe`, `nom_affiche`, `profil`) ON `campusdocs`.`utilisateurs` TO `campusdocs_app`@`localhost` |
+----------------------------------------------------------------------------------------------------------------------------------------+
client_user@campusdocs:~/campusdocs$