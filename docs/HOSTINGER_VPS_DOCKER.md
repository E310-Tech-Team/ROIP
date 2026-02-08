# Hostinger VPS Deployment (Docker + MySQL)

This project ships with a production-oriented Docker Compose setup:

- `compose.yml` (app + queue + scheduler + mysql)
- `docker/.env.docker.example` (server-side `.env` template)

## 1) VPS prerequisites

- Ubuntu 24.04 LTS recommended
- A domain/subdomain A record pointing to the VPS public IP
- SSH access (key-based)

## 2) Install Docker (Ubuntu)

On the VPS:

```bash
sudo apt-get update
sudo apt-get -y install ca-certificates curl
sudo install -m 0755 -d /etc/apt/keyrings
sudo curl -fsSL https://download.docker.com/linux/ubuntu/gpg -o /etc/apt/keyrings/docker.asc
sudo chmod a+r /etc/apt/keyrings/docker.asc

echo "deb [arch=$(dpkg --print-architecture) signed-by=/etc/apt/keyrings/docker.asc] https://download.docker.com/linux/ubuntu \
$(. /etc/os-release && echo \"$VERSION_CODENAME\") stable" | sudo tee /etc/apt/sources.list.d/docker.list > /dev/null

sudo apt-get update
sudo apt-get -y install docker-ce docker-ce-cli containerd.io docker-buildx-plugin docker-compose-plugin
```

Optional: allow running Docker without `sudo`:

```bash
sudo usermod -aG docker $USER
newgrp docker
```

## 3) Firewall

```bash
sudo ufw allow OpenSSH
sudo ufw allow 80/tcp
# add 443/tcp once HTTPS is set up
sudo ufw enable
```

## 4) Upload code to the VPS

Pick a directory (example uses `/srv/roip`):

```bash
sudo mkdir -p /srv/roip
sudo chown -R $USER:$USER /srv/roip
cd /srv/roip
git clone YOUR_REPO_URL .
```

If the repo is private, use an SSH deploy key or `gh auth login` (GitHub CLI), or upload a zip via SFTP.

## 5) Create `.env` (server-side)

```bash
cp docker/.env.docker.example .env
```

Edit `.env` and set:

- `APP_URL` to your real domain (HTTPS later)
- `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD`
- `MYSQL_ROOT_PASSWORD` (strong)
- mail settings

Generate and paste `APP_KEY`:

```bash
docker compose run --rm app php artisan key:generate --show
```

## 6) Start services

```bash
docker compose up -d --build
```

Run one-time setup:

```bash
docker compose exec app php artisan migrate --force
docker compose exec app php artisan db:seed --class=Database\\Seeders\\RccgDirectorySeeder --force
docker compose exec app php artisan optimize
```

Verify:

```bash
docker compose ps
docker compose logs -n 200 --no-color app
```

## 7) Updates

```bash
git pull origin main
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan optimize
```

cd /srv/roip
git pull --ff-only
docker compose up -d --build
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan optimize

git pull --ff-only
docker compose up -d --build
docker compose exec app php artisan migrate --force
docker compose exec app php artisan optimize:clear
docker compose exec app php artisan optimize

## 8) HTTPS (recommended)

The simplest next step is to add a TLS-terminating reverse proxy (commonly Caddy) in front of the `app` container and expose `80/443`.
Ask for “Caddy HTTPS setup” and provide your domain name(s).
