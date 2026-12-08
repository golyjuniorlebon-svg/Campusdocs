set -euo pipefail
SRC="$HOME/campusdocs"
DST="/var/www/campusdocs"

sudo rsync -a --delete \
     --exclude '.git' --exclude 'sql' --exclude 'docs' --exclude 'deploy' --exclude 'deploy.sh' --exclude 'logs' \
  --exclude 'config/config.php' --exclude 'logs/'\
  "$SRC/" "$DST/"

sudo chown -R root:root "$DST"
if [ -f "$DST/config/config.php" ]; then
  sudo chown root:www-data "$DST/config/config.php"
  sudo chmod 640 "$DST/config/config.php"
fi
echo "Déploiement terminé."
