CREATE DATABASE IF NOT EXISTS kahuna;

USE kahuna;

CREATE TABLE Product(
    id          INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
    serial      VARCHAR(255) NOT NULL UNIQUE,
    name        VARCHAR(255) NOT NULL,
    warranty   INT(11) NOT NULL
);



USE kahuna;
ALTER TABLE Product DROP INDEX serial;

USE kahuna;
SELECT * FROM Product;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('client','admin') DEFAULT 'client',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

--products from assignment
INSERT INTO Product (serial, name, warranty) VALUES
('KHWM8199911', 'CombiSpin Washing Machine', 2),
('KHWM8199912', 'CombiSpin + Dry Washing Machine', 2),
('KHMW789991', 'CombiGrill Microwave', 1),
('KHWP890001', 'K5 Water Pump', 5),
('KHWP890002', 'K5 Heated Water Pump', 5),
('KHSS988881', 'Smart Switch Lite', 2),
('KHSS988882', 'Smart Switch Pro', 2),
('KHSS988883', 'Smart Switch Pro V2', 2),
('KHHM89762', 'Smart Heated Mug', 1),
('KHSB0001', 'Smart Bulb 001', 1);

SELECT * FROM Product;

CREATE TABLE IF NOT EXISTS user_products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    purchase_date DATE DEFAULT CURRENT_DATE,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES Product(id) ON DELETE CASCADE
);

SHOW TABLES;

SELECT * FROM user_products;

DELETE FROM Product
WHERE id IN (1, 3, 4, 6, 8, 9, 21, 26, 27, 29, 31, 32, 34, 35, 36, 27, 28);

DELETE FROM Product
WHERE id IN (37, 38);