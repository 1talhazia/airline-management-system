#!/bin/bash
# import_db.sh - Database Initialization Script for XAMPP MySQL

echo "============================================="
echo "AMS Database Importer for XAMPP"
echo "============================================="

# Check if MySQL is running
/Applications/XAMPP/xamppfiles/bin/mysqladmin -u root ping &>/dev/null
if [ $? -ne 0 ]; then
    echo "ERROR: XAMPP MySQL is NOT running."
    echo "Please open the XAMPP Control Panel (Manager-OSX) and start the MySQL database server first."
    exit 1
fi

echo "Importing schema and seed data..."
/Applications/XAMPP/xamppfiles/bin/mysql -u root < /Users/macbookpro/Downloads/airline/schema.sql

if [ $? -eq 0 ]; then
    echo "SUCCESS: Database 'airline_management_system' successfully imported!"
    echo "Access your app at: http://localhost/airline/"
else
    echo "ERROR: Database import failed."
fi
