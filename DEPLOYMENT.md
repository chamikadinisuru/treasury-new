# DevOps Deployment Guide & Hosting Manual
**Department of Provincial Treasury — North Western Province**

This application is fully containerized, cloud-native, and structured according to the **12-Factor App** methodology. It supports deployment on Docker, Docker Compose, Kubernetes (K8s), and cloud platforms (AWS, DigitalOcean, Linode, GCP, or on-premise Linux servers).

---

## 🚀 1. Quick Start with Docker Compose (Local or Server)

You can launch the entire stack (PHP 8.2 Apache + MySQL 8.0 + Auto Database Import) with **a single command**:

```bash
# 1. Clone repository
git clone https://github.com/chamikadinisuru/treasury-new.git
cd treasury-new

# 2. Copy environment template
cp .env.example .env

# 3. Start containers in detached mode
docker compose up -d --build
```

### What Docker Compose Does Automatically:
1. Builds the **PHP 8.2 + Apache** container with all required extensions (`pdo_mysql`, `gd`, `intl`, `mbstring`, `zip`, `opcache`).
2. Starts the **MySQL 8.0** database container.
3. Automatically mounts and runs `treasurynwp_dump.sql` on first start to initialize all tables, admin accounts, and circular records.
4. Mounts persistent storage volumes so your database and uploaded documents (`assets/downloads/`) are preserved permanently across container updates.
5. Exposes the portal at: **`http://localhost:8080/`** (or port specified in `.env`).

To stop the services:
```bash
docker compose down
```

To view live container logs:
```bash
docker compose logs -f app
docker compose logs -f db
```

---

## ⚙️ 2. Environment Variables Configuration (`.env`)

All configurations are environment-driven. Edit `.env` to configure your instance:

| Variable | Default Value | Description |
| :--- | :--- | :--- |
| `APP_NAME` | `Provincial Treasury NWP` | Application Display Name |
| `APP_ENV` | `production` | Environment (`production` or `development`) |
| `APP_DEBUG` | `false` | Show verbose errors (`true` only for dev) |
| `BASE_URL` | `/` | URL path (`/` for root, or `/treasury-new` for subfolder) |
| `APP_PORT` | `8080` | Host port mapped to Web Container port 80 |
| `DB_HOST` | `db` | Database hostname (`db` in Docker, `localhost` in XAMPP) |
| `DB_PORT` | `3306` | MySQL Port |
| `DB_NAME` | `treasury_nwp` | MySQL Database Name |
| `DB_USER` | `treasury_user` | MySQL Application User |
| `DB_PASS` | `<your_db_password>` | MySQL Application Password (set in `.env`) |
| `DB_ROOT_PASSWORD` | `<your_root_password>` | MySQL Root Administrative Password (set in `.env`) |

---

## 🌐 3. Production Deployment on Linux VPS (Ubuntu / Debian)

### Prerequisites:
- Ubuntu 22.04 / 24.04 LTS
- Docker & Docker Compose plugin installed (`apt install docker-compose-plugin`)
- A registered domain (e.g., `treasury.nw.gov.lk`) pointing to your server's public IP.

### Step-by-Step Deployment:
1. Clone to `/opt/treasury-new`:
   ```bash
   cd /opt
   git clone https://github.com/chamikadinisuru/treasury-new.git
   cd treasury-new
   ```
2. Configure `.env`:
   ```bash
   cp .env.example .env
   nano .env
   # Update DB_PASS, DB_ROOT_PASSWORD, and set BASE_URL=/
   ```
3. Run automated deployment script:
   ```bash
   chmod +x deploy.sh
   ./deploy.sh
   ```

---

## 🔒 4. Production SSL & Domain Setup (Nginx + Let's Encrypt)

Run Nginx on the host server as a high-performance reverse proxy with free automated SSL:

### Nginx Virtual Host Config (`/etc/nginx/sites-available/treasury.conf`):
```nginx
server {
    listen 80;
    server_name treasury.nw.gov.lk;

    client_max_body_size 64M;

    location / {
        proxy_pass http://127.0.0.1:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

### Enable SSL with Certbot:
```bash
sudo ln -s /etc/nginx/sites-available/treasury.conf /etc/nginx/sites-enabled/
sudo nginx -t && sudo systemctl reload nginx
sudo certbot --nginx -d treasury.nw.gov.lk
```

---

## 🔄 5. CI/CD Automation (GitHub Actions)

The repository includes a ready-to-use CI/CD workflow at [`.github/workflows/ci-cd.yml`](file:///.github/workflows/ci-cd.yml).

### Workflow Stages:
1. **Lint & Syntax Validation**: Automatically verifies PHP syntax across all files on every Pull Request or Push.
2. **Docker Build**: Validates that the Docker container builds cleanly without dependency issues.
3. **Automated Continuous Deployment**: Automatically SSHs to your production server on every merge to `main`, pulls the commit, and restarts the containers with zero manual effort.

### GitHub Secrets to Add (for CD):
- `SERVER_HOST`: Your server IP or domain.
- `SERVER_USER`: Server username (e.g., `root` or `ubuntu`).
- `SERVER_SSH_KEY`: Private SSH Key with access to the server.

---

## 💾 6. Automated Database Backup Cron Job

Create a daily automated backup script (`/opt/backup_treasury.sh`):

```bash
#!/bin/bash
BACKUP_DIR="/opt/backups/treasury"
TIMESTAMP=$(date +"%Y%m%d_%H%M%S")
mkdir -p "$BACKUP_DIR"

docker exec treasury_db mysqldump -u root -p"$DB_ROOT_PASSWORD" treasury_nwp | gzip > "$BACKUP_DIR/treasury_backup_$TIMESTAMP.sql.gz"

# Keep only the last 30 days of backups
find "$BACKUP_DIR" -type f -name "*.sql.gz" -mtime +30 -delete
```

Add to cron (`crontab -e`):
```cron
# Run daily at 02:00 AM
0 2 * * * /bin/bash /opt/backup_treasury.sh
```

---

## ☸️ 7. Kubernetes Cloud Deployment (Optional)

For Kubernetes deployments (AWS EKS, GCP GKE, Azure AKS):
```bash
kubectl apply -f deploy/k8s/database.yaml
kubectl apply -f deploy/k8s/app-deployment.yaml
kubectl apply -f deploy/k8s/ingress.yaml
```

---

## 🛠️ 8. Useful Maintenance Commands

```bash
# Restart application container
docker compose restart app

# Access MySQL shell inside the container
docker compose exec db mysql -u treasury_user -p treasury_nwp

# Enter PHP container shell for debugging
docker compose exec app bash

# Re-import SQL database dump manually
cat treasurynwp_dump.sql | docker compose exec -T db mysql -u root -p"$DB_ROOT_PASSWORD" treasury_nwp
```
