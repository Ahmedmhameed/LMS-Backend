#!/usr/bin/env bash
# Running migrations changes the configured database.

set -e

# ANSI Color Codes
CYAN='\033[0;36m'
MAGENTA='\033[0;35m'
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
BOLD='\033[1m'
NC='\033[0m'

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Resolve directories
if [ -d "${SCRIPT_DIR}/LMS Backend" ]; then
    BACKEND_DIR="${SCRIPT_DIR}/LMS Backend"
    FRONTEND_DIR="${SCRIPT_DIR}/LMS Front"
elif [ -f "${SCRIPT_DIR}/artisan" ]; then
    BACKEND_DIR="${SCRIPT_DIR}"
    FRONTEND_DIR="${SCRIPT_DIR}/../LMS Front"
else
    BACKEND_DIR="${SCRIPT_DIR}"
    FRONTEND_DIR="${SCRIPT_DIR}"
fi

echo -e "${BLUE}${BOLD}====================================================${NC}"
echo -e "${BLUE}${BOLD}      LMS — Development Environment           ${NC}"
echo -e "${BLUE}${BOLD}====================================================${NC}"

# Cleanup handler for graceful shutdown
cleanup() {
    echo -e "\n${YELLOW}${BOLD}[SYSTEM] Shutting down development processes...${NC}"
    kill 0 2>/dev/null || true
    exit 0
}

trap cleanup SIGINT SIGTERM

run_migrations=${DEV_MIGRATE:-0}
for arg in "$@"; do
    if [[ "$arg" == "--migrate" ]]; then
        run_migrations=1
    fi
done

echo -e "${YELLOW}[SYSTEM] Database migrations are off by default. Enable with --migrate or DEV_MIGRATE=1.${NC}"
cd "${BACKEND_DIR}"
if [[ "$run_migrations" == "1" ]]; then
    echo -e "${YELLOW}[SYSTEM] Applying database migrations...${NC}"
    php artisan migrate --force || true
fi

echo -e "\n${GREEN}[SYSTEM] Launching development services...${NC}"
echo -e "${CYAN}  → Backend API Server: http://127.0.0.1:8000${NC}"
echo -e "${MAGENTA}  → Queue Worker: Active (processing jobs)${NC}"
echo -e "${GREEN}  → Frontend App: http://127.0.0.1:5173${NC}"
echo -e "${YELLOW}Press Ctrl+C to stop all services.${NC}\n"

# Start Backend API Server
(
    cd "${BACKEND_DIR}"
    exec php artisan serve --port=8000 2>&1 | sed "s/^/$(echo -e "${CYAN}[BACKEND]${NC}") /"
) &

# Start Queue Worker
(
    cd "${BACKEND_DIR}"
    exec php artisan queue:work --tries=3 --timeout=90 2>&1 | sed "s/^/$(echo -e "${MAGENTA}[QUEUE]${NC}") /"
) &

# Start Frontend Dev Server on http://127.0.0.1:5173
(
    cd "${FRONTEND_DIR}"
    exec npm run dev -- --host 127.0.0.1 --port 5173 2>&1 | sed "s/^/$(echo -e "${GREEN}[FRONTEND]${NC}") /"
) &

# Wait for background processes
wait
