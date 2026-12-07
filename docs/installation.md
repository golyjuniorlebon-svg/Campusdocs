# Installation et essais de CampusDocs

**Binôme :** [Goly Junior Lebon] et [Akonan Yerielle]
**Date de rédaction :* 5 décembre 2026
**Point de contrôle :** reporté, présenté avec la remise finale le 8 décembre 2026 (présentiel, suivi de la démonstration)
**Environnement :** TP-projet Sécurité du Web, L2 CSIA, ESATIC 2026-2027

Statuts utilisés : **Vérifié** (constaté par une commande ou une capture), **À confirmer** (commande prévue ou résultat partiel), **À faire**.

Ce document sert de source pour le dossier final (PDF, 8 à 12 pages). Il consigne ce qui a été réalisé et testé, avec les anomalies rencontrées.

---

## 1. Environnement

| Élément | Valeur | Statut |
|---|---|---|
| Hôte | Windows avec VirtualBox | Vérifié |
| Machine virtuelle | `campusdocs`, Ubuntu Server 24.04.5 LTS | Vérifié (bannière de connexion) |
| Utilisateur système | `client_user`, avec droits sudo | Vérifié |
| Apache | 2.4.58 (`apache2 -v`) | Vérifié |
| PHP | 8.3.6 CLI (`php -v`) | Vérifié |
| MySQL | 8.0.46 (`mysql --version`) | Vérifié |

Apache, PHP et MySQL sont installés depuis les dépôts officiels Ubuntu avec `apt`, conformément au sujet. Une proposition de mise à niveau vers Ubuntu 26.04 a été ignorée : le sujet impose la version 24.04.

## 2. Réseau

| Interface | Rôle | Configuration | Statut |
|---|---|---|---|
| `enp0s3` | Accès depuis l'hôte uniquement | Réseau privé hôte, `192.168.56.10/24`, adresse fixe dans `/etc/netplan/99-hostonly.yaml` | Vérifié (ping depuis Windows, persistance après redémarrage) |
| `enp0s8` | Téléchargement des paquets pendant l'installation | NAT VirtualBox, désactivé après installation | Vérifié : adaptateur éteint, bloc retiré de Netplan (`grep -l enp0s8` sans résultat), `ip route` ne montre que `192.168.56.0/24 dev enp0s3` |

La VM n'a plus de route par défaut : elle ne peut atteindre ni Internet ni les autres réseaux. Le fichier `50-cloud-init.yaml` ne fait pas référence à `enp0s8`. **Vérifié.**

## 3. Pare-feu (UFW)

Sortie de `sudo ufw status verbose` :

- Politique entrante : `deny`. Politique sortante : `allow`.
- Ports 22, 80 et 443 en `ALLOW IN`, uniquement depuis `192.168.56.1` (l'hôte Windows).

**Vérifié.**

La politique sortante `allow` est justifiée par l'absence de route par défaut : aucun paquet sortant ne peut atteindre Internet. Une politique `deny` en sortie serait à envisager si l'accès Internet était rétabli. **Vérifié.**

## 4. Accès SSH

- Service `ssh` actif et activé au démarrage, à l'écoute sur `0.0.0.0:22` et `[::]:22`. **Vérifié.**
- Connexion depuis Windows avec `ssh client_user@192.168.56.10`. **Vérifié.**
- Empreinte ED25519 du serveur `SHA256:KLtL8dsNHBcFETpe5e3oI8btEGtKwr/o9vin+GlGGXs`, identique à celle affichée lors de l'installation. **Vérifié.**
- Une saisie erronée du mot de passe a été refusée, puis la connexion a réussi. **Vérifié.**
- Limite : aucune protection automatique contre les tentatives répétées (pas de fail2ban). L'accès est restreint à l'hôte par UFW.
- Authentification par clé SSH, avec désactivation de l'authentification par mot de passe : **À faire** (amélioration).

## 5. Serveur web et HTTPS

- Modules `ssl`, `rewrite` et `headers` activés. **Vérifié.**
- Certificat auto-signé ECDSA P-256, dans `/etc/ssl/certs/campusdocs.crt` (clé `/etc/ssl/private/campusdocs.key`, mode 600), avec `subjectAltName = IP:192.168.56.10`. **Vérifié** par `openssl s_client` sur le serveur en fonctionnement : `subject=CN = 192.168.56.10`, `IP Address:192.168.56.10`.
- `default-ssl.conf` : `SSLCertificateFile` et `SSLCertificateKeyFile` pointent vers ce certificat (lignes 35 et 36). **Vérifié** par `grep`.
- Site `default-ssl` : `DocumentRoot /var/www/campusdocs/public`, `Options -Indexes`, `AllowOverride None`. `configtest` : `Syntax OK`. **Vérifié.**
- Redirection HTTP vers HTTPS : `curl -I http://192.168.56.10` renvoie `301` avec `Location: https://192.168.56.10/`. **Vérifié.**
- HTTPS : `curl -kI https://192.168.56.10` renvoie `200`. **Vérifié.**
- Avertissement `NET::ERR_CERT_AUTHORITY_INVALID` dans le navigateur : attendu avec un certificat auto-signé. Limite documentée : en production, un certificat d'une autorité reconnue serait requis.
- Fichiers hors de la racine web : `/config/config.php` et `/src/bd.php` renvoient `404`. **Vérifié.**
- `ServerName 192.168.56.10` défini globalement (`conf-available/servername.conf`), suppression de l'avertissement `AH00558`. Choix justifié : l'hôte accède au serveur par cette adresse, et le certificat la porte. **Vérifié.**
- Affichage des pages de l'application dans le navigateur en HTTPS : **Vérifié** (page de connexion, liste des publications).
- En-têtes de sécurité (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Content-Security-Policy`) et masquage de la version Apache (`ServerTokens Prod`, `ServerSignature Off`) : **À faire**.

## 6. Base de données MySQL

- `mysql_secure_installation` exécuté : mot de passe root défini, utilisateurs anonymes et base de test supprimés, privilèges rechargés. **Vérifié.**
- `bind-address = 127.0.0.1` et `mysqlx-bind-address = 127.0.0.1`. `ss -tlnp` montre `127.0.0.1:3306` et `127.0.0.1:33060`. **Vérifié.**
- Base `campusdocs` (utf8mb4, `utf8mb4_unicode_ci`) créée par `sql/schema.sql`. Tables `utilisateurs`, `tentatives_connexion`, `enseignements`, `affectations` et `publications`. **Vérifié** (`SHOW TABLES`).
- Triggers `trg_publications_avant_maj` (enseignement et auteur figés) et `trg_utilisateurs_avant_suppression` (suppression interdite). **Vérifié** dans une transaction annulée : `ERROR 1644` pour les deux opérations, tables vides après `ROLLBACK`.
- Utilisateur `campusdocs_app@localhost` : mot de passe réinitialisé après l'exposition d'une capture d'écran. Connexion vérifiée. Le mot de passe n'apparaît dans aucun fichier du dépôt. **Vérifié.**
- Privilèges réduits par `sql/droits.sql`. `SHOW GRANTS` conforme : plus de `DELETE` sur `utilisateurs`, `UPDATE` limité aux colonnes modifiables, `INSERT` et `DELETE` limités aux tables concernées. **Vérifié.**
- Refus constatés avec `campusdocs_app` : `DELETE` sur `utilisateurs` (`ERROR 1142`), `UPDATE` de `login` (`ERROR 1143`), `DROP TABLE publications` (`ERROR 1142`). `SELECT` autorisé. **Vérifié.**
- Données fictives chargées (`sql/seed.sql`, hachage injecté à l'exécution, fichier versionné inchangé) : 7 utilisateurs, dont `ens_desactive` à `actif = 0`, 6 affectations, 3 publications. **Vérifié.**
- La publication de test « Test XSS » (identifiant 4) a été supprimée après la capture des preuves. **Vérifié.**

## 7. Dépôt de code

- Dépôt distant : https://github.com/golyjuniorlebon-svg/Campusdocs, créé par le binôme (commit initial `a40868a`). **Vérifié** (`git remote -v`).
- Commits de l'équipe, poussés sur `origin/main` : `2d361e0` (import du code initial), `a8cee3d` (script de déploiement), `0b45680` (données fictives), `a6528d6` (authentification), `8ac5930` (page de contrôle de session), et le commit des publications et des droits. **Vérifié.**
- `.gitignore` excluant `config/config.php`. **Vérifié** : le fichier n'apparaît pas dans `git status`.
- Transfert vers la VM sans accès Internet : `git bundle` créé sur Windows, empreinte SHA256 comparée avant le clone ou le pull, puis `git pull` depuis le bundle. **Vérifié.**
- Déploiement par `deploy.sh` : copie de `public/`, `src/` et `views/` vers `/var/www/campusdocs`, configuration du serveur exclue de la copie. Sortie : « Déploiement terminé ». **Vérifié.**
- Permissions de `/var/www/campusdocs/config/config.php` : `root:www-data`, mode `640`. **Vérifié.**
- Absence de secret dans le dépôt (`git ls-files config`, `git log --all -S`) : **À confirmer**.

## 8. Anomalies rencontrées et corrections

| Étape | Anomalie | Cause | Correction ou statut |
|---|---|---|---|
| Réseau | Connexion SSH expirée juste après l'activation d'UFW | Cause non identifiée | Un test de port ultérieur a réussi sans modification. Surveillé. |
| Réseau | Netplan refuse d'appliquer la configuration (`Invalid YAML`) | Fichier parasite `/etc/netplan/-hostonly...yaml` créé par une saisie accidentelle | Fichier supprimé, permissions corrigées à 600. |
| Réseau | Hypothèse de double route par défaut | Infirmée : `ip route get 192.168.56.1` passe par `enp0s3` | Aucun correctif de routage nécessaire. |
| Réseau | Bloc `enp0s8` encore présent dans Netplan alors que l'étape était cochée | Suppression faite par `sed` sans contrôle | Fichier réécrit en entier avec `tee`, contrôlé par `cat`. **Vérifié.** |
| Démarrage | Tentative de démarrage réseau (PXE) à chaque redémarrage | Ordre de démarrage VirtualBox avec réseau avant disque | Ordre corrigé. **À confirmer** (`systemctl is-enabled`). |
| Accès | Commandes `sudo mysql < ...` lancées dans PowerShell | PowerShell ne gère pas la redirection `<` | Commandes exécutées sur la VM, après connexion SSH. |
| Accès | `systemctl reload apache2` lancé sans `sudo` | Commande saisie sans privilège | Relancée avec `sudo`. |
| Dépôt | Dossier `~/campusdocs` absent de la VM | Fichiers créés sur Windows | Copie de `schema.sql` par `scp`, puis clone depuis le bundle. |
| Dépôt | Clone GitHub impossible depuis la VM | Accès Internet coupé après installation, conformément au sujet | Transfert par `git bundle`. |
| Dépôt | Bundle non recréé après un commit ; `scp` sans effet | Étape sautée | Bundle recréé, empreintes comparées. |
| Dépôt | Ancien dépôt déplacé dans un dossier existant | `mv` vers un répertoire déjà présent | Dossiers réorganisés, clone propre. |
| Certificat | Blocage CPU (`soft lockup`) pendant la génération d'une clé RSA 2048 | Ressources de la VM insuffisantes | Passage à une clé ECDSA P-256. |
| Certificat | Commande OpenSSL interrompue (`Use -help for summary`) | Continuation de ligne `\` altérée à la saisie | Commande saisie sur une ligne, puis configuration dans un fichier. |
| Certificat | Certificat sans `subjectAltName` | Option `-addext` non prise en compte, puis contrôle absent | Certificat régénéré avec fichier de configuration, contrôlé. |
| Certificat | Apache servait le certificat par défaut d'Ubuntu (`DNS:campusdocs`) | `SSLCertificateFile` et `SSLCertificateKeyFile` jamais modifiés ; premier `sed` sans effet (indentation) | Chemins corrigés, contrôle par `s_client`. **Vérifié.** |
| Apache | Avertissement `AH00558` | `ServerName` non défini globalement | `conf-available/servername.conf`. **Vérifié.** |
| Déploiement | Page Apache par défaut toujours servie | Premier changement de `DocumentRoot` fait dans `000-default.conf` (HTTP), qui ne sert aucun contenu | Modification faite dans `default-ssl.conf`. **Vérifié.** |
| Déploiement | Test CSRF renvoyant `200` au lieu de `403` | Fichier `connexion.php` vide sur la VM : commit non transféré | Bundle recréé, déploiement refait, test ensuite conforme. |
| Horloge | Traces de connexion datées du 2 décembre | VM sans accès Internet, donc sans synchronisation NTP | Horloge réglée ; `date` et `NOW()` concordent (UTC). **Vérifié.** |
| Données | `scp` avec `~` transformé en `⁓` | Caractère altéré au collage | Chemin complet utilisé. |
| Données | Hachage absent de `seed.sql` sur la VM | Hachage non reporté dans le fichier avant copie | Hachage injecté au chargement par `sed` ; fichier versionné inchangé. |
| MySQL | `Can't create database 'campusdocs'` | Script rejoué alors que la base existait | Base supprimée, puis script réexécuté. |
| MySQL | `ERROR 1045` sur le test `UPDATE` | Mot de passe saisi incorrect pour cette commande | Test répété : `ERROR 1143`. |
| Sécurité | Mot de passe de `campusdocs_app` visible dans une capture partagée | Capture non masquée | Mot de passe réinitialisé, connexion testée. |
| Tests | Variable `PWD` du shell écrasée par le script de verrouillage | `PWD` est une variable réservée de bash | Renommée en `MDP`, répertoire restauré. |
| Tests | Traces de `ens2` supprimées après le test de verrouillage | Commande de déblocage lancée avant la conservation de la sortie | Sortie conservée dans ce document. |
| Tests | Test de recherche exécuté avec la mauvaise session (`ens1` au lieu de `etu1`) | Commandes collées sur plusieurs lignes | Relancé avec `connexion etu1` : référence `3`, injection `0`, joker `0`, hors affectation `0`. |
| Tests | Retrait d'affectation testé sans état initial | Aucune mesure avant l'action | Relancé avec contrôle avant, pendant et après : `200`, `403`, `200`. |
| Tests | Désactivation en session : page non affichée après changement | Compte encore désactivé lors de la reconnexion | Cause identifiée par `actif = 0` ; essai refait dans l'ordre. |

## 9. Points restants

- [x] Réinitialiser le mot de passe de `campusdocs_app`, et le tester.
- [x] Appliquer `sql/droits.sql` et vérifier avec `SHOW GRANTS`.
- [x] Tester les refus avec `campusdocs_app` (DELETE, UPDATE sur `login`, DROP, SELECT).
- [x] Tester les triggers dans une transaction annulée.
- [x] Passer `DocumentRoot` à `/var/www/campusdocs/public`, avec `Options -Indexes`.
- [x] Vérifier que `config/config.php` et `src/bd.php` ne sont pas accessibles (`404`).
- [x] Ajouter le `ServerName` global (`AH00558`).
- [x] Charger les données fictives et vérifier comptes, affectations et publications.
- [x] Authentification : connexion, refus de compte désactivé, mauvais mot de passe, verrouillage, jeton CSRF.
- [x] Changement de profil en session, pris en compte à la requête suivante.
- [x] Désactivation pendant une session ouverte : nouvelle requête refusée (section 10).
- [x] Cookies de session (`Secure`, `HttpOnly`, `SameSite=Strict`), régénération à la connexion, déconnexion avec et sans jeton.
- [x] Désactiver l'adaptateur NAT et retirer `enp0s8` de Netplan.
- [x] Ping et SSH depuis l'hôte Windows.
- [x] Certificat servi par Apache conforme (`openssl s_client`).
- [x] Consigner `curl -I http://192.168.56.10` (`301`) et `curl -kI https://192.168.56.10` (`200`).
- [x] Consigner les permissions de `config.php` (`root:www-data`, `640`).
- [x] Consigner la sortie de `./deploy.sh` (« Déploiement terminé »).
- [x] Justifier la politique sortante d'UFW.
- [x] Persistance après redémarrage : route, certificat et Apache actif.
- [x] Droits côté serveur : étudiant, enseignant hors affectation, enseignant non auteur, administrateur (`403`), avec contrôle de la base.
- [x] Lien `javascript:` refusé : message d'erreur et base contrôlée.
- [x] Recherche : référence, injection, joker `%`, hors affectation.
- [x] Retrait d'affectation en session : `200`, `403`, `200`.
- [x] Titre `<script>` stocké tel quel et affiché en texte dans le navigateur (capture).
- [x] Affichage de l'écran enseignant `ens1` : formulaire de création, boutons Modifier et Supprimer uniquement sur ses publications.
- [ ] Sortie HTML échappée : `grep` sur `<script>alert` (attendu `0`) et `&lt;script&gt;` (attendu au moins `1`) en `ens1`.
- [ ] Affichage par profil dans le navigateur : `etu1`, `ens2`, `admin1`.
- [ ] Ordre de démarrage VirtualBox : disque en premier, réseau désactivé. Vérifier `systemctl is-enabled apache2 mysql ssh ufw`.
- [ ] En-têtes de sécurité Apache et `ServerTokens Prod`, `ServerSignature Off`.
- [ ] Absence de secret dans le dépôt (`git ls-files config`, `git log --all -S`).
- [ ] Supprimer les anciens dossiers (`~/ancien_campusdocs`, `~/ancien_Campusdocs`, `~/campusdocs_ancien`, `/etc/campusdocs`).
- [ ] Publications, droits d'accès aux publications et administration : contributions du binôme, à détailler dans le dossier.
- [ ] Mettre en place l'authentification SSH par clé (amélioration).

## 10. Authentification et sessions

Conditions communes : comptes de test `etu1`, `ens2`, `ens_desactive`, mot de passe fictif documenté dans l'annexe, base `campusdocs` rechargée depuis `sql/seed.sql`. Horloge système et horloge de la base concordantes (UTC).

Les identifiants de session ne sont pas reportés : on consigne seulement qu'ils changent, ou qu'ils sont refusés.

| Exigence | Essai | Résultat observé | Statut |
|---|---|---|---|
| Mots de passe stockés hachés | Lecture de `mot_de_passe` | Hachage `$2y$10$`, aucun mot de passe en clair | Vérifié |
| Page protégée sans session | `curl` sur `controle_session.php` | `302` vers `connexion.php` | Vérifié |
| Connexion sans jeton CSRF | `curl` POST sans `csrf` | `403`, aucune trace en base | Vérifié |
| Connexion réussie | `etu1`, bon mot de passe | Traces `reussie = 1` (13:45 et 14:00) | Vérifié |
| Mauvais mot de passe | `etu1`, mot de passe erroné | Traces `reussie = 0` (13:28:46 et 13:29:02), message générique | Vérifié |
| Compte désactivé | `etu1` avec `actif = 0` | Refus, traces `reussie = 0` (14:07 à 14:08), cause identifiée sans révéler le message | Vérifié |
| Verrouillage par compte | Cinq échecs sur `ens2`, puis bon mot de passe | Cinq traces `reussie = 0` (13:33:29 à 13:33:31), sixième tentative refusée sans trace | Vérifié |
| Désactivation pendant une session ouverte | `etu1` désactivé, page rechargée | Session refusée à la requête suivante, retour vers la connexion | Vérifié |
| Changement de profil en session | `etu1` passé à `enseignant` | `enseignant` affiché sans reconnexion, puis profil remis à `etudiant` | Vérifié |
| Attributs du cookie de session | `curl -i` sur la page de connexion | `Secure`, `HttpOnly`, `SameSite=Strict` | Vérifié |
| Régénération de l'identifiant | Comparaison avant et après connexion | Identifiant différent après connexion | Vérifié |
| Déconnexion sans jeton CSRF | POST sans `csrf` | `403`, session conservée | Vérifié |
| Déconnexion avec jeton CSRF | POST avec `csrf`, puis page protégée | `302` vers la connexion, page protégée refusée ensuite | Vérifié |

## 11. Droits d'accès aux publications

Conditions communes : comptes `etu1`, `ens1`, `ens2`, `admin1`, mot de passe fictif documenté dans l'annexe, base rechargée depuis `sql/seed.sql`. Chaque refus est vérifié par un contrôle de la base : les données restent identiques.

| Exigence | Essai | Résultat observé | Statut |
|---|---|---|---|
| Étudiant ne supprime pas une publication | POST `supprimer` avec `etu1` | `403`, publication conservée | Vérifié |
| Enseignant non auteur ne modifie pas | POST `modifier` avec `ens1` sur une publication de `ens2` | `403`, contenu inchangé | Vérifié |
| Enseignant hors affectation ne publie pas | POST `creer` avec `ens1` sur RES201 | `403`, aucune ligne créée | Vérifié |
| Administrateur sans fonction pédagogique | GET avec `admin1` | `403` | Vérifié |
| Lien non http(s) refusé | POST `creer` avec `javascript:` | Message d'erreur, aucune ligne créée | Vérifié |
| Retrait d'affectation en session | GET `?modifier=1` avant, pendant et après | `200`, `403`, `200` | Vérifié |
| Recherche limitée aux affectations | `q=TD` avec `etu1` | `0` (aucune fuite) | Vérifié |
| Injection dans la recherche | `q=' OR '1'='1` | `0`, traitée comme du texte | Vérifié |
| Caractère joker échappé | `q=%` | `0` (sans échappement, `3`) | Vérifié |
| XSS dans un titre | Titre `<script>alert('x')</script>` créé en `ens1` | Stocké tel quel en base ; affiché en texte dans la liste, sans exécution (capture) | Vérifié (sortie `grep` à compléter) |
| Affichage conforme au profil | Navigateur, quatre comptes | `ens1` conforme (capture : boutons uniquement sur ses publications) ; `etu1`, `ens2`, `admin1` à observer | Partiellement vérifié |

## 12. Annexe : comptes de laboratoire et reproduction

**Comptes fictifs.** Ces comptes ne servent qu'aux essais. Le mot de passe `Test-Dossier-2026` est fictif : il ne doit jamais être réutilisé.

| Login | Profil | Statut | Affectations |
|---|---|---|---|
| `admin1`, `admin2` | administrateur | actif | aucune |
| `ens1` | enseignant | actif | INF101, SEC301 |
| `ens2` | enseignant | actif | RES201 |
| `ens_desactive` | enseignant | désactivé | INF101 |
| `etu1` | étudiant | actif | INF101 |
| `etu2` | étudiant | actif | RES201 |

**Enseignements** : INF101 (Algorithmique), RES201 (Réseaux), SEC301 (Sécurité web).

**Reproduction.** Les essais serveur utilisent la même fonction de connexion, qui récupère le jeton CSRF avant chaque envoi :

```bash
connexion() {
  rm -f "$JAR"; JAR=$(mktemp)
  local t
  t=$(curl -k -s -c "$JAR" -b "$JAR" https://192.168.56.10/connexion.php | grep -o 'name="csrf" value="[^"]*"' | sed 's/.*value="//;s/"$//')
  curl -k -s -o /dev/null -c "$JAR" -b "$JAR" --data-urlencode "csrf=$t" --data-urlencode "login=$1" --data-urlencode "mot_de_passe=Test-Dossier-2026" https://192.168.56.10/connexion.php
}
```

Les contrôles en base sont faits avec `sudo mysql campusdocs -e "..."`, et les remises à l'état initial sont indiquées dans chaque section.

**Réinitialisation complète des données de test** :

```bash
sudo mysql -e "DROP DATABASE campusdocs;"
sudo mysql < sql/schema.sql
sed "s|HASH_A_REMPLACER|$(php -r 'echo password_hash("Test-Dossier-2026", PASSWORD_DEFAULT);')|" sql/seed.sql | sudo mysql
```

## 13. Pour le dossier final

Ce document contient les preuves. Le dossier PDF doit reprendre leur structure, en les résumant :

1. Présentation et périmètre (sections 1 et 11, profils et règles).
2. Architecture et modèle de données (sections 1, 2, 6).
3. Analyse des risques (à rédiger, par actifs et scénarios).
4. Gestion des utilisateurs (section 10).
5. Sécurité applicative (sections 5, 6, 11 : injection, XSS, CSRF).
6. Sécurité du serveur (sections 2, 3, 4, 5).
7. Vérifications (sections 8 à 11, avec les anomalies et leurs corrections).
8. Exploitation : journaux, maintenance, sauvegarde et restauration (à compléter).
9. Bilan : limites (certificat auto-signé, pas de fail2ban, pas de sauvegarde testée) et améliorations.
10. Références et contributions : répartition du binôme, commits et sources.