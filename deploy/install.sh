#!/usr/bin/env bash
# Installation de CommerceInfo sur un VPS Ubuntu 22.04 / 24.04 (ou Debian 12).
# Usage (en root) :
#   bash install.sh commerceinfo.ci votre@email.com
#   bash install.sh            # sans nom de domaine : site accessible par l'adresse IP, sans HTTPS
set -euo pipefail

DOMAIN="${1:-}"
EMAIL="${2:-}"
REPO="https://github.com/billdoss/maquette-site-actu-eco.git"
APP_DIR="/opt/commerceinfo"
DATA_DIR="/var/lib/commerceinfo"
BACKUP_DIR="/var/backups/commerceinfo"
APP_USER="commerceinfo"
PORT=3000

[ "$(id -u)" -eq 0 ] || { echo "Lancez ce script en root (sudo bash install.sh ...)"; exit 1; }
say() { printf '\n\033[1;32m==> %s\033[0m\n' "$*"; }

say "Mise à jour du système et installation des outils"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y curl git nginx ufw sqlite3 build-essential python3 ca-certificates gnupg

# Petits serveurs (1 Go de RAM) : ajouter 1 Go de mémoire d'échange pour éviter les plantages.
if [ "$(awk '/MemTotal/ {print $2}' /proc/meminfo)" -lt 1900000 ] && ! swapon --show | grep -q .; then
  say "Ajout de 1 Go de mémoire d'échange (swap)"
  fallocate -l 1G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
  grep -q '^/swapfile' /etc/fstab || echo '/swapfile none swap sw 0 0' >> /etc/fstab
fi

if ! command -v node >/dev/null || [ "$(node -v | cut -d. -f1 | tr -d v)" -lt 20 ]; then
  say "Installation de Node.js 22"
  curl -fsSL https://deb.nodesource.com/setup_22.x | bash -
  apt-get install -y nodejs
fi

say "Création de l'utilisateur et des dossiers"
id "$APP_USER" >/dev/null 2>&1 || useradd --system --home "$APP_DIR" --shell /usr/sbin/nologin "$APP_USER"
mkdir -p "$DATA_DIR" "$BACKUP_DIR"

say "Téléchargement du site"
git config --global --add safe.directory "$APP_DIR" 2>/dev/null || true
if [ -d "$APP_DIR/.git" ]; then git -C "$APP_DIR" pull --ff-only; else git clone --depth 1 "$REPO" "$APP_DIR"; fi
cd "$APP_DIR"
npm ci --omit=dev

ADMIN_PASSWORD=""
if [ ! -f "$APP_DIR/.env" ]; then
  say "Création de la configuration"
  ADMIN_PASSWORD="$(openssl rand -base64 12 | tr -d '/+=' | cut -c1-14)"
  cat > "$APP_DIR/.env" <<EOF
PORT=$PORT
NODE_ENV=production
DATA_DIR=$DATA_DIR
ADMIN_EMAIL=${EMAIL:-admin@commerceinfo.ci}
ADMIN_PASSWORD=$ADMIN_PASSWORD
SESSION_SECRET=$(openssl rand -hex 32)
DEMO_CONTENT=0
EOF
  # Sans domaine, pas de HTTPS : les cookies de connexion doivent accepter le HTTP.
  [ -z "$DOMAIN" ] && echo "COOKIE_SECURE=0" >> "$APP_DIR/.env"
fi
chown -R "$APP_USER:$APP_USER" "$APP_DIR" "$DATA_DIR"
chmod 600 "$APP_DIR/.env"

say "Service système (démarrage automatique)"
cat > /etc/systemd/system/commerceinfo.service <<EOF
[Unit]
Description=CommerceInfo
After=network.target

[Service]
User=$APP_USER
WorkingDirectory=$APP_DIR
ExecStart=/usr/bin/node server.js
Restart=always
RestartSec=3
Environment=NODE_ENV=production

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable --now commerceinfo
systemctl restart commerceinfo

say "Serveur web Nginx"
SERVER_NAME="${DOMAIN:-_}"
[ -n "$DOMAIN" ] && SERVER_NAME="$DOMAIN www.$DOMAIN"
cat > /etc/nginx/sites-available/commerceinfo <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name $SERVER_NAME;
    client_max_body_size 6m;

    location / {
        proxy_pass http://127.0.0.1:$PORT;
        proxy_http_version 1.1;
        proxy_set_header Host \$host;
        proxy_set_header X-Real-IP \$remote_addr;
        proxy_set_header X-Forwarded-For \$proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto \$scheme;
    }
}
EOF
ln -sf /etc/nginx/sites-available/commerceinfo /etc/nginx/sites-enabled/commerceinfo
rm -f /etc/nginx/sites-enabled/default
nginx -t && systemctl reload nginx

say "Pare-feu"
ufw allow OpenSSH >/dev/null
ufw allow 'Nginx Full' >/dev/null
ufw --force enable >/dev/null
# Images Ubuntu d'Oracle Cloud : leurs règles iptables bloquent les ports web par défaut.
if [ -f /etc/iptables/rules.v4 ] && iptables -S INPUT | grep -q -- '-j REJECT'; then
  say "Ouverture des ports 80 et 443 (règles Oracle Cloud)"
  for p in 443 80; do iptables -C INPUT -p tcp --dport "$p" -j ACCEPT 2>/dev/null || iptables -I INPUT 1 -p tcp --dport "$p" -j ACCEPT; done
  command -v netfilter-persistent >/dev/null && netfilter-persistent save || iptables-save > /etc/iptables/rules.v4
fi

HTTPS_OK=0
if [ -n "$DOMAIN" ]; then
  say "Certificat HTTPS gratuit (Let's Encrypt)"
  apt-get install -y certbot python3-certbot-nginx
  CERT_DOMAINS=(-d "$DOMAIN")
  getent hosts "www.$DOMAIN" >/dev/null && CERT_DOMAINS+=(-d "www.$DOMAIN")
  if certbot --nginx --non-interactive --agree-tos --redirect -m "${EMAIL:-admin@$DOMAIN}" "${CERT_DOMAINS[@]}"; then
    HTTPS_OK=1
  else
    echo "HTTPS non activé : vérifiez que le domaine pointe vers l'IP de ce serveur, puis relancez ce script."
    grep -q '^COOKIE_SECURE=' "$APP_DIR/.env" || echo "COOKIE_SECURE=0" >> "$APP_DIR/.env"
    systemctl restart commerceinfo
  fi
fi
if [ "$HTTPS_OK" = 1 ] && grep -q '^COOKIE_SECURE=0' "$APP_DIR/.env"; then
  sed -i '/^COOKIE_SECURE=0/d' "$APP_DIR/.env"; systemctl restart commerceinfo
fi

say "Sauvegarde automatique chaque nuit (14 jours conservés)"
cat > /usr/local/bin/commerceinfo-backup <<EOF
#!/usr/bin/env bash
set -e
STAMP=\$(date +%F)
sqlite3 $DATA_DIR/commerceinfo.db ".backup '$BACKUP_DIR/db-\$STAMP.sqlite'"
tar -czf $BACKUP_DIR/uploads-\$STAMP.tar.gz -C $DATA_DIR uploads
find $BACKUP_DIR -type f -mtime +14 -delete
EOF
chmod +x /usr/local/bin/commerceinfo-backup
echo "30 2 * * * root /usr/local/bin/commerceinfo-backup" > /etc/cron.d/commerceinfo-backup

sleep 2
IP="$(curl -s -4 https://ifconfig.me || hostname -I | awk '{print $1}')"
URL="http://$IP"
[ -n "$DOMAIN" ] && URL="http://$DOMAIN"
[ "$HTTPS_OK" = 1 ] && URL="https://$DOMAIN"

say "Terminé !"
echo "Site            : $URL"
echo "Espace rédaction: $URL/admin"
if [ -n "$ADMIN_PASSWORD" ]; then
  echo "E-mail admin    : ${EMAIL:-admin@commerceinfo.ci}"
  echo "Mot de passe    : $ADMIN_PASSWORD   (notez-le, puis changez-le dans « Mon compte »)"
fi
echo "Mise à jour     : bash $APP_DIR/deploy/update.sh"
