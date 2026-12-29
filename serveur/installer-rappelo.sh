#!/bin/bash
# A lancer sur le VPS, en root. Prepare rappelo.lupeo.be : PHP, base, file d'attente, taches planifiees, Nginx, acces GitHub.
# Peut etre relance : le .env, la base et les photos sont gardes ; seul l'acces GitHub est remplace.
set -e
[ "$(id -u)" = 0 ] || { echo "Lance ce script en root."; exit 1; }
DOMAINE=${DOMAINE:-rappelo.lupeo.be}
D=/var/www/rappelo
export DEBIAN_FRONTEND=noninteractive
echo "1/6 Paquets PHP..."
apt-get update -qq
apt-get install -y -qq php-cli php-fpm php-bcmath php-curl php-gd php-gmp php-intl php-mbstring php-sqlite3 php-xml php-zip sqlite3 rsync curl openssl >/dev/null
V=$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')

echo "2/6 Compte et dossiers..."
id rappelo >/dev/null 2>&1 || useradd -m -s /bin/bash rappelo
usermod -p '*' rappelo
install -d -o rappelo -g rappelo -m 755 $D $D/arrivee $D/releases $D/shared
install -d -o rappelo -g rappelo -m 700 $D/shared/base $D/shared/sauvegardes
for s in app/private app/public framework/cache/data framework/sessions framework/views logs; do
  install -d -o rappelo -g rappelo -m 750 $D/shared/storage/$s
done
chown -R rappelo:rappelo $D/shared/storage

echo "3/6 Reglages (.env)..."
if [ ! -f $D/shared/.env ]; then
  MAIL='MAIL_MAILER=log'
  if [ -s /etc/lupeo-smtp ] && [ -f /etc/msmtprc ]; then
    H=$(awk '$1=="host"{print $2}' /etc/msmtprc); U=$(awk '$1=="user"{print $2}' /etc/msmtprc); P=$(awk '$1=="port"{print $2}' /etc/msmtprc)
    M=$(sed 's/[\\"$]/\\&/g' /etc/lupeo-smtp)
    MAIL=$(printf 'MAIL_MAILER=smtp\nMAIL_SCHEME=smtps\nMAIL_HOST=%s\nMAIL_PORT=%s\nMAIL_USERNAME=%s\nMAIL_PASSWORD="%s"\nMAIL_FROM_ADDRESS=%s\nMAIL_FROM_NAME=Rappelo' "$H" "$P" "$U" "$M" "$U")
  fi
  install -o rappelo -g rappelo -m 600 /dev/null $D/shared/.env
  cat > $D/shared/.env <<FIN
APP_NAME=Rappelo
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:$(openssl rand -base64 32)
APP_URL=https://$DOMAINE
APP_TIMEZONE=Europe/Brussels
APP_LOCALE=fr
APP_FALLBACK_LOCALE=fr

LOG_CHANNEL=daily
LOG_LEVEL=debug

DB_CONNECTION=sqlite
DB_DATABASE=$D/shared/base/database.sqlite
QUEUE_CONNECTION=database
CACHE_STORE=database
SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true

$MAIL

# SMS : "log" = simules (ecrits dans les journaux). "android", "vonage" ou "twilio" = vrais SMS.
RAPPELO_SMS_DRIVER=log
RAPPELO_SMS_ENABLED=true
SMS_GATE_USERNAME=
SMS_GATE_PASSWORD=
VONAGE_KEY=
VONAGE_SECRET=
TWILIO_ACCOUNT_SID=
TWILIO_AUTH_TOKEN=

# Notifications push : cles creees toutes seules a la premiere mise en ligne. Ne plus les changer ensuite.
VAPID_SUBJECT=https://$DOMAINE
VAPID_PUBLIC_KEY=
VAPID_PRIVATE_KEY=

# Anti-robot (Cloudflare Turnstile)
TURNSTILE_SITE_KEY=
TURNSTILE_SECRET=

# Paiement Stripe : vide = masque
STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=
STRIPE_PRODUCT=
STRIPE_TAX_RATE=
CASHIER_CURRENCY=eur
CASHIER_CURRENCY_LOCALE=fr_BE

RAPPELO_PEPPOL_DRIVER=log
FIN
fi
B=$D/shared/base/database.sqlite
[ -f $B ] || runuser -u rappelo -- sqlite3 $B 'PRAGMA journal_mode=WAL;' >/dev/null

echo "4/6 PHP, file d'attente et taches planifiees..."
cat > /etc/php/$V/fpm/pool.d/rappelo.conf <<FIN
[rappelo]
user = rappelo
group = rappelo
listen = /run/php/rappelo.sock
listen.owner = www-data
listen.group = www-data
pm = ondemand
pm.max_children = 10
pm.process_idle_timeout = 60s
pm.max_requests = 500
php_admin_value[upload_max_filesize] = 12M
php_admin_value[post_max_size] = 64M
php_admin_value[memory_limit] = 256M
php_admin_flag[expose_php] = off
FIN
php-fpm$V -t 2>/dev/null || { echo "Configuration PHP refusee."; rm /etc/php/$V/fpm/pool.d/rappelo.conf; exit 1; }
systemctl reload php$V-fpm
cat > /etc/systemd/system/rappelo-queue.service <<FIN
[Unit]
Description=File d'attente de Rappelo
After=network-online.target
[Service]
User=rappelo
Group=rappelo
WorkingDirectory=$D
# Avant la premiere mise en ligne, attend. Ensuite, traite les jobs ; systemd relance apres chaque deploiement.
ExecStart=/bin/sh -c '[ -f current/artisan ] || { sleep 20; exit 0; }; cd current && exec php artisan queue:work --tries=3 --timeout=60 --max-time=3600'
Restart=always
RestartSec=3
TimeoutStopSec=90
[Install]
WantedBy=multi-user.target
FIN
systemctl daemon-reload
systemctl enable --now rappelo-queue >/dev/null 2>&1
echo "* * * * * rappelo [ -f $D/current/artisan ] && cd $D/current && php artisan schedule:run >/dev/null 2>&1" > /etc/cron.d/rappelo
chmod 644 /etc/cron.d/rappelo

echo "5/6 Nginx..."
if [ ! -f /etc/nginx/sites-available/rappelo ]; then
cat > /etc/nginx/sites-available/rappelo <<FIN
server {
    listen 80;
    listen [::]:80;
    server_name $DOMAINE;

    root $D/current/public;
    index index.php;
    client_max_body_size 64m;

    # Pas dans Google tant que Rappelo n'est pas ouvert au public : ligne a retirer ensuite.
    add_header X-Robots-Tag "noindex, nofollow" always;

    location / { try_files \$uri \$uri/ /index.php?\$query_string; }

    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$realpath_root/index.php;
        fastcgi_param DOCUMENT_ROOT \$realpath_root;
        fastcgi_param HTTP_PROXY "";
        fastcgi_pass unix:/run/php/rappelo.sock;
        fastcgi_read_timeout 60s;
    }
    location ~ \.php\$ { return 404; }
    location ~ /\.(?!well-known) { deny all; }
}
FIN
fi
ln -sf /etc/nginx/sites-available/rappelo /etc/nginx/sites-enabled/rappelo
nginx -t 2>/dev/null || { rm /etc/nginx/sites-enabled/rappelo; echo "Configuration Nginx refusee, site desactive."; exit 1; }
systemctl reload nginx

echo "6/6 Acces GitHub..."
cat > /usr/local/bin/rappelo-acces <<FIN
#!/bin/bash
# Seules actions permises avec la cle de GitHub : envoyer les fichiers, puis publier.
case "\$SSH_ORIGINAL_COMMAND" in
  "rsync --server "*) exec $(command -v rrsync) -wo $D/arrivee ;;
  publier) exec /usr/local/bin/rappelo-publier ;;
  *) echo "Commande refusee."; exit 1 ;;
esac
FIN
cat > /usr/local/bin/rappelo-publier <<FIN
#!/bin/bash
# Publie le code recu : nouvelle version, sauvegarde et migration de la base, bascule, controle.
set -e
D=$D
DOMAINE=$DOMAINE
FIN
cat >> /usr/local/bin/rappelo-publier <<'FIN'
exec 9>$D/shared/.verrou
flock -w 300 9
[ -f $D/arrivee/artisan ] && [ -f $D/arrivee/vendor/autoload.php ] || { echo "Aucun code complet recu."; exit 1; }
AVANT=$(readlink $D/current || true)
N=$D/releases/$(date +%Y%m%d-%H%M%S)
cp -a $D/arrivee $N
[ ! -e $N/storage ] || rm -r $N/storage
ln -s $D/shared/storage $N/storage
ln -s $D/shared/.env $N/.env
mkdir -p $N/bootstrap/cache
cd $N
grep -qE '^VAPID_PUBLIC_KEY=.+' .env || php artisan webpush:vapid --force --no-interaction
B=$D/shared/base/database.sqlite
S=$D/shared/sauvegardes/avant-$(basename $N).sqlite
sqlite3 $B ".backup '$S'"
php artisan migrate --force --no-interaction
php artisan optimize --no-interaction
ln -sfn $N $D/suivant
mv -T $D/suivant $D/current
php artisan queue:restart
code=$(curl -ksL -o /dev/null -w '%{http_code}' --max-time 20 --resolve $DOMAINE:80:127.0.0.1 --resolve $DOMAINE:443:127.0.0.1 http://$DOMAINE/up || true)
if [ "$code" != 200 ]; then
  echo "La nouvelle version ne repond pas (code $code)."
  if [ -n "$AVANT" ]; then
    ln -sfn $AVANT $D/suivant && mv -T $D/suivant $D/current && (cd $AVANT && php artisan queue:restart)
    echo "Version precedente remise. Copie de la base d'avant : $S"
  fi
  exit 1
fi
ls -1d $D/releases/* | head -n -3 | while read -r v; do [ "$v" = "$(readlink $D/current)" ] || rm -r "$v"; done
ls -1 $D/shared/sauvegardes/avant-*.sqlite | head -n -10 | while read -r v; do rm "$v"; done
echo "En ligne : https://$DOMAINE"
FIN
chmod 755 /usr/local/bin/rappelo-acces /usr/local/bin/rappelo-publier
T=$(mktemp -d)
ssh-keygen -q -t ed25519 -N "" -C github-rappelo -f "$T/cle"
install -d -o rappelo -g rappelo -m 700 /home/rappelo/.ssh
echo "restrict,command=\"/usr/local/bin/rappelo-acces\" $(cat "$T/cle.pub")" > /home/rappelo/.ssh/authorized_keys
chown rappelo:rappelo /home/rappelo/.ssh/authorized_keys
chmod 600 /home/rappelo/.ssh/authorized_keys
SECRET=$( { cut -d' ' -f1,2 /etc/ssh/ssh_host_ed25519_key.pub; cat "$T/cle"; } | base64 -w0 )
rm "$T/cle" "$T/cle.pub"
rmdir "$T"
echo
grep -q '^MAIL_MAILER=smtp' $D/shared/.env && echo "Mails : envoyes avec le meme Gmail que Lupeo." || echo "Mails : simules (ecrits dans les journaux)."
echo "Copie toute la ligne ci-dessous dans GitHub (secret VPS_ACCES du depot rappelo), et nulle part ailleurs :"
echo
echo "$SECRET"
echo
