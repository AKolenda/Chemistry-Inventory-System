#!/bin/bash

# Make initialization script executable
chmod +x ./sql/00-check-and-initialize.sh

# Copy configuration files with explanatory message
if [ ! -f .env ]; then
    echo "Creating environment file..."
    cp initial.env .env
else
    echo "Environment file already exists."
fi

if [ ! -f ./www/.htaccess ]; then
    echo "Creating .htaccess file..."
    cp initial.htaccess ./www/.htaccess
else
    echo "htaccess file already exists."
fi

if [ ! -f ./package-lock.json ]
then
npm install
fi

# Start Docker containers with rebuild
echo "Starting Docker containers..."
docker compose down
docker compose up -d --build

# Show running containers
docker ps

sudo apt-get -y update && sudo apt-get -y --no-install-recommends install default-mysql-client

clear

echo "Finally! We're good to go. Have at it. 🔰"