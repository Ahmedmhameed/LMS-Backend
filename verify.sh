#!/usr/bin/env bash

set -e

# ANSI Color Codes
GREEN='\033[0;32m'
RED='\033[0;31m'
BLUE='\033[0;34m'
BOLD='\033[1m'
NC='\033[0m' # No Color

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

# Resolve backend and frontend directory paths
if [ -d "${SCRIPT_DIR}/LMS Backend" ]; then
    BACKEND_DIR="${SCRIPT_DIR}/LMS Backend"
    FRONTEND_DIR="${LMS_FRONTEND_DIR:-${SCRIPT_DIR}/LMS Front}"
elif [ -f "${SCRIPT_DIR}/artisan" ]; then
    BACKEND_DIR="${SCRIPT_DIR}"
    FRONTEND_DIR="${LMS_FRONTEND_DIR:-${SCRIPT_DIR}/../LMS Front}"
else
    BACKEND_DIR="${SCRIPT_DIR}"
    FRONTEND_DIR="${LMS_FRONTEND_DIR:-${SCRIPT_DIR}}"
fi

echo -e "${BLUE}${BOLD}====================================================${NC}"
echo -e "${BLUE}${BOLD}   LMS — Full System Verification Runner      ${NC}"
echo -e "${BLUE}${BOLD}====================================================${NC}"

# 1. Backend Pest Tests
echo -e "\n${BLUE}${BOLD}[1/5] Running Backend Pest Test Suite...${NC}"
if [ -d "${BACKEND_DIR}" ]; then
    cd "${BACKEND_DIR}"
    ./vendor/bin/pest --fail-on-risky
else
    echo -e "${RED}Backend directory not found at ${BACKEND_DIR}${NC}"
    exit 1
fi

# 2. Backend PHPStan Static Analysis
echo -e "\n${BLUE}${BOLD}[2/5] Running Backend PHPStan Analysis...${NC}"
cd "${BACKEND_DIR}"
./vendor/bin/phpstan analyse

# 3. Frontend TypeScript Check
echo -e "\n${BLUE}${BOLD}[3/5] Checking Frontend TypeScript Types (tsc -b)...${NC}"
if [ -d "${FRONTEND_DIR}" ]; then
    cd "${FRONTEND_DIR}"
    ./node_modules/.bin/tsc -b
else
    echo -e "${RED}Frontend directory not found at ${FRONTEND_DIR}${NC}"
    exit 1
fi

# 4. Frontend ESLint
echo -e "\n${BLUE}${BOLD}[4/5] Running Frontend ESLint...${NC}"
cd "${FRONTEND_DIR}"
npm run lint

# 5. Frontend Vite Production Build
echo -e "\n${BLUE}${BOLD}[5/5] Running Frontend Vite Production Build...${NC}"
cd "${FRONTEND_DIR}"
npm run build

echo -e "\n${GREEN}${BOLD}====================================================${NC}"
echo -e "${GREEN}${BOLD}   ✓ ALL VERIFICATION CHECKS PASSED SUCCESSFULLY!   ${NC}"
echo -e "${GREEN}${BOLD}====================================================${NC}"
