# PharmacyPortal2

# Pharmacy Portal 2.0 - CIS 344 Final Project (Fall 2026)

## My Setup (Mac)

- XAMPP for Mac: 8.2.4-0
- PHP: 8.2.4
- Database: MariaDB 10.4.28 (XAMPP calls it MySQL)
- Ports: Apache 80, MySQL 3306 (defaults)
- Project folder: `/Applications/XAMPP/xamppfiles/htdocs/PharmacyPortal2/`

### How to set up the database
Open phpMyAdmin (http://localhost/phpmyadmin), click the SQL tab, and run these files in this order:

1. `sql/schema.sql` - creates the pharmacy_portal_db database and the 5 tables
2. `sql/seed.sql` - adds the fictional sample data
3. `sql/procedures.sql` - creates the ProcessSale and AddOrUpdateUser stored procedures
4. `sql/triggers.sql` - creates the 2 views and the triggers that stop inventory from going negative

### How to run the website
Start Apache and MySQL in XAMPP, then open http://localhost/PharmacyPortal2/ in your browser.
