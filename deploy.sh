#!/usr/bin/env bash
# ==============================================================================
# Department of Provincial Treasury - North Western Province
# Production Deployment Automation Script (Linux / Cloud VPS)
# ==============================================================================

set -e

# Color output helpers
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

echo -e "${BLUE}======================================================${NC}"
echo -e "${BLUE}   Provincial Treasury NWP - Deployment Automation    ${NC}"
echo -e "${BLUE}======================================================${NC}"

# 1. Verify Docker and Docker Compose are installed
if ! command -v docker &> /dev/null; then
    echo -e "${RED}[ERROR] Docker is not installed. Please install Docker first.${NC}"
    exit 1
fi

# 2. Check for .env file
if [ ! -f .env ]; then
    echo -e "${YELLOW}[WARN] .env file not found. Creating from .env.example...${NC}"
    cp .env.example .env
    echo -e "${GREEN}[OK] Created .env. Please update your DB passwords if needed.${NC}"
fi

# 3. Pull latest changes if git repository
if [ -d .git ]; then
    echo -e "${BLUE}[1/4] Pulling latest git updates...${NC}"
    git pull origin main || git pull origin master || true
fi

# 4. Build and Launch Containers
echo -e "${BLUE}[2/4] Building and launching Docker containers...${NC}"
docker compose down --remove-orphans || true
docker compose up -d --build

# 5. Wait for Database to become healthy
echo -e "${BLUE}[3/4] Waiting for database initialization to complete...${NC}"
until docker compose ps db | grep -q "healthy"; do
    echo -n "."
    sleep 3
done
echo -e "\n${GREEN}[OK] Database service is healthy and online!${NC}"

# 6. Verify Application Health
echo -e "${BLUE}[4/4] Verifying web application health...${NC}"
sleep 5
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" http://localhost:8080/ || curl -s -o /dev/null -w "%{http_code}" http://localhost/ || echo "000")

if [ "$HTTP_CODE" -eq 200 ] || [ "$HTTP_CODE" -eq 302 ]; then
    echo -e "${GREEN}======================================================${NC}"
    echo -e "${GREEN}  ✓ Deployment Successful! Service is running.       ${NC}"
    echo -e "${GREEN}  Access URL: http://localhost:8080/                  ${NC}"
    echo -e "${GREEN}======================================================${NC}"
else
    echo -e "${YELLOW}[WARN] Application returned HTTP $HTTP_CODE. Check container logs:${NC}"
    echo -e "Command: docker compose logs app"
fi
