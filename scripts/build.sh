#!/bin/bash
# Build Script - Build production Docker images

set -e

source "$(dirname "${BASH_SOURCE[0]}")/compose.sh"
require_docker_compose || exit 1

# Colors for output
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${BLUE}🏗️  Building Production Image${NC}"
echo "=========================================="
echo ""

# Production configuration lives in .env.prod, never in the development .env
if [ ! -f .env.prod ]; then
    echo -e "${YELLOW}.env.prod not found: copy .env.prod.example to .env.prod and set its values${NC}"
    exit 1
fi

# Build production image
echo -e "${BLUE}📦 Building production Docker image...${NC}"
"${DOCKER_COMPOSE[@]}" --env-file .env.prod -f docker-compose.prod.yml build

echo ""
echo -e "${GREEN}✅ Production image built successfully${NC}"
echo ""
echo "To start production environment:"
echo "  ${DOCKER_COMPOSE[*]} --env-file .env.prod -f docker-compose.prod.yml up -d"
echo ""

