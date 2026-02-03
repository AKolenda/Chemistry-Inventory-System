#!/bin/bash
# This script checks if essential tables exist in the database
# If not, it runs the createTables.sql script to initialize them

# Wait for MySQL to be fully available
echo "Waiting for MySQL to be available..."
while ! mysqladmin ping -h"localhost" --silent; do
    sleep 1
done
echo "MySQL is available, proceeding with initialization check"

# Check if tables already exist by looking for the 'chemicals' table
table_count=$(mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" -h"localhost" "$MYSQL_DATABASE" -e "SHOW TABLES LIKE 'chemicals'" 2>/dev/null | wc -l)

# If chemicals table doesn't exist (count is 0), run the initialization script
if [ "$table_count" -le 1 ]; then
    echo "Database tables not found. Initializing with createTables.sql..."
    
    # Use the database name from environment variable in the SQL file
    sed "s/USE docker;/USE $MYSQL_DATABASE;/" /sql/createTables.sql > /tmp/modified_createTables.sql
    
    # Execute the initialization script
    mysql -u"$MYSQL_USER" -p"$MYSQL_PASSWORD" -h"localhost" "$MYSQL_DATABASE" < /tmp/modified_createTables.sql
    
    if [ $? -eq 0 ]; then
        echo "Database initialization completed successfully!"
    else
        echo "Error: Database initialization failed!"
        exit 1
    fi
else
    echo "Database tables already exist. Skipping initialization."
fi