-- MySQL initialisation script
-- Runs once on first container start

-- Create the main database if not exists
CREATE DATABASE IF NOT EXISTS `aicommerce` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

-- Grant full privileges to the app user
GRANT ALL PRIVILEGES ON `aicommerce`.* TO 'aicommerce'@'%';

-- Create a read-only analytics user (optional)
CREATE USER IF NOT EXISTS 'aicommerce_ro'@'%' IDENTIFIED BY 'readonly_secret';
GRANT SELECT ON `aicommerce`.* TO 'aicommerce_ro'@'%';

FLUSH PRIVILEGES;
