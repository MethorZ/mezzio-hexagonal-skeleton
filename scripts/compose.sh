# Docker Compose detection, sourced by setup.sh and scripts/*.sh
#
# Sets the array DOCKER_COMPOSE to the Compose v2 plugin (docker compose) when
# available, otherwise to the standalone v1 binary (docker-compose). The array
# stays empty when neither is installed. Use it as: "${DOCKER_COMPOSE[@]}" up -d

if docker compose version > /dev/null 2>&1; then
    DOCKER_COMPOSE=(docker compose)
elif command -v docker-compose > /dev/null 2>&1; then
    DOCKER_COMPOSE=(docker-compose)
else
    DOCKER_COMPOSE=()
fi

# Fails with an install hint when no Compose command was found
require_docker_compose() {
    if [ ${#DOCKER_COMPOSE[@]} -eq 0 ]; then
        echo -e "\033[0;31mDocker Compose is not installed\033[0m" >&2
        echo "Please install Docker Compose from: https://docs.docker.com/compose/install/" >&2
        return 1
    fi
}
