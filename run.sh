#!/bin/bash

# ─────────────────────────────────────────────
#  Ngelelang — Start Script
# ─────────────────────────────────────────────

ROOT_DIR="$(cd "$(dirname "$0")" && pwd)"
BACKEND_DIR="$ROOT_DIR/backend"
FRONTEND_DIR="$ROOT_DIR/frontend"

GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

open_terminal() {
  local title="$1"
  local dir="$2"
  local cmd="$3"
  osascript \
    -e "tell application \"Terminal\"" \
    -e "  set t to do script \"echo -e '\\\\033[1;36m[$title]\\\\033[0m' && cd '$dir' && $cmd\"" \
    -e "  set custom title of t to \"$title\"" \
    -e "end tell" \
    > /dev/null
}

run_docker() {
  echo -e "${CYAN}Menjalankan dengan Docker...${NC}"
  if ! command -v docker &> /dev/null; then
    echo -e "${RED}Docker tidak ditemukan. Install Docker Desktop terlebih dahulu.${NC}"
    exit 1
  fi
  cd "$ROOT_DIR"
  docker compose up --build
}

run_manual() {
  echo -e "${CYAN}Memeriksa dependensi...${NC}"

  # Cek PHP
  if ! command -v php &> /dev/null; then
    echo -e "${RED}PHP tidak ditemukan. Install PHP >= 8.2 terlebih dahulu.${NC}"
    exit 1
  fi

  # Cek Composer
  if ! command -v composer &> /dev/null; then
    echo -e "${RED}Composer tidak ditemukan. Install Composer terlebih dahulu.${NC}"
    exit 1
  fi

  # Cek Node
  if ! command -v node &> /dev/null; then
    echo -e "${RED}Node.js tidak ditemukan. Install Node.js >= 20 terlebih dahulu.${NC}"
    exit 1
  fi

  echo -e "${GREEN}Semua dependensi tersedia.${NC}"

  # Install composer dependencies jika belum ada
  if [ ! -d "$BACKEND_DIR/vendor" ]; then
    echo -e "${YELLOW}Menginstall PHP dependencies...${NC}"
    cd "$BACKEND_DIR" && composer install
  fi

  # Setup .env backend jika belum ada
  if [ ! -f "$BACKEND_DIR/.env" ]; then
    echo -e "${YELLOW}Membuat file .env backend...${NC}"
    cp "$BACKEND_DIR/.env.example" "$BACKEND_DIR/.env"
    cd "$BACKEND_DIR" && php artisan key:generate
  fi

  # Install npm dependencies frontend jika belum ada
  if [ ! -d "$FRONTEND_DIR/node_modules" ]; then
    echo -e "${YELLOW}Menginstall Node dependencies frontend...${NC}"
    cd "$FRONTEND_DIR" && npm install
  fi

  # Jalankan migrasi
  echo -e "${YELLOW}Menjalankan migrasi database...${NC}"
  cd "$BACKEND_DIR" && php artisan migrate --force

  # Buat storage link jika belum ada
  if [ ! -L "$BACKEND_DIR/public/storage" ]; then
    cd "$BACKEND_DIR" && php artisan storage:link
  fi

  echo ""
  echo -e "${GREEN}Membuka terminal untuk setiap service...${NC}"
  sleep 1

  open_terminal "Backend (Laravel)" "$BACKEND_DIR" "php artisan serve"
  sleep 1

  open_terminal "WebSocket (Reverb)" "$BACKEND_DIR" "php artisan reverb:start --host=0.0.0.0 --port=8080"
  sleep 1

  open_terminal "Queue Worker" "$BACKEND_DIR" "php artisan queue:work --tries=3"
  sleep 1

  open_terminal "Scheduler" "$BACKEND_DIR" "php artisan schedule:work"
  sleep 1

  open_terminal "Frontend (Vue)" "$FRONTEND_DIR" "npm run dev"

  echo ""
  echo -e "${GREEN}Semua service berhasil dijalankan!${NC}"
  echo ""
  echo -e "  ${CYAN}Frontend    :${NC} http://localhost:5173"
  echo -e "  ${CYAN}Backend     :${NC} http://localhost:8000"
  echo -e "  ${CYAN}WebSocket   :${NC} ws://localhost:8080"
  echo -e "  ${CYAN}Queue Worker:${NC} berjalan di background"
  echo ""
}

# ─── Menu ────────────────────────────────────

echo ""
echo -e "${CYAN}╔════════════════════════════╗${NC}"
echo -e "${CYAN}║      Ngelelang Starter     ║${NC}"
echo -e "${CYAN}╚════════════════════════════╝${NC}"
echo ""
echo "  1) Docker   (semua service sekaligus)"
echo "  2) Manual   (buka terminal per service)"
echo "  3) Keluar"
echo ""
read -p "Pilih [1/2/3]: " pilihan

case $pilihan in
  1) run_docker ;;
  2) run_manual ;;
  3) echo "Keluar."; exit 0 ;;
  *) echo -e "${RED}Pilihan tidak valid.${NC}"; exit 1 ;;
esac
