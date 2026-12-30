-- Restaurant Management System (rms_mvc) database schema
-- XAMPP / MariaDB (MySQLi procedural)

CREATE DATABASE IF NOT EXISTS rms_mvc CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE rms_mvc;

CREATE TABLE IF NOT EXISTS users (
  id INT NOT NULL AUTO_INCREMENT,
  user_code VARCHAR(20) NOT NULL,
  username VARCHAR(50) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  role VARCHAR(20) NOT NULL DEFAULT 'Customer',
  outlet VARCHAR(30) NOT NULL DEFAULT 'Gulshan',
  status VARCHAR(20) NOT NULL DEFAULT 'Active',
  customer_code VARCHAR(20) NOT NULL DEFAULT '',
  password VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_users_user_code (user_code),
  KEY idx_users_login (username, email, phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS customers (
  id INT NOT NULL AUTO_INCREMENT,
  customer_code VARCHAR(20) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  email VARCHAR(100) NOT NULL DEFAULT '',
  outlet VARCHAR(30) NOT NULL,
  order_option VARCHAR(50) NOT NULL,
  address_or_token VARCHAR(255) NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_customers_code (customer_code),
  KEY idx_customers_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS foods (
  id INT NOT NULL AUTO_INCREMENT,
  food_code VARCHAR(20) NOT NULL,
  name VARCHAR(100) NOT NULL,
  category VARCHAR(50) NOT NULL,
  price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  availability VARCHAR(20) NOT NULL DEFAULT 'Available',
  PRIMARY KEY (id),
  UNIQUE KEY uq_foods_code (food_code)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
  id INT NOT NULL AUTO_INCREMENT,
  order_code VARCHAR(20) NOT NULL,
  slip_id VARCHAR(20) NOT NULL,
  customer_code VARCHAR(20) DEFAULT NULL,
  customer_name VARCHAR(100) NOT NULL,
  phone VARCHAR(20) NOT NULL,
  outlet VARCHAR(30) NOT NULL,
  order_option VARCHAR(50) NOT NULL,
  payment_option VARCHAR(60) NOT NULL,
  mock_trx_id VARCHAR(40) NOT NULL DEFAULT '',
  fulfillment_detail VARCHAR(255) NOT NULL DEFAULT '',
  items LONGTEXT NULL,
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  vat DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  settlement_status VARCHAR(60) NOT NULL,
  order_status VARCHAR(60) NOT NULL DEFAULT 'Pending Confirmation',
  staff_note VARCHAR(255) NOT NULL DEFAULT '',
  created_at DATETIME NOT NULL,
  updated_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_orders_code (order_code),
  UNIQUE KEY uq_orders_slip (slip_id),
  KEY idx_orders_customer (customer_code),
  KEY idx_orders_phone (phone),
  KEY idx_orders_status (order_status),
  CONSTRAINT fk_orders_customer FOREIGN KEY (customer_code) REFERENCES customers (customer_code) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS invoices (
  id INT NOT NULL AUTO_INCREMENT,
  slip_id VARCHAR(20) NOT NULL,
  order_code VARCHAR(20) NOT NULL,
  order_option VARCHAR(50) NOT NULL,
  payment_option VARCHAR(60) NOT NULL,
  mock_trx_id VARCHAR(40) NOT NULL DEFAULT '',
  subtotal DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  discount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  vat DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  total_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  settlement_status VARCHAR(60) NOT NULL,
  issued_at DATETIME NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_invoices_order (order_code),
  KEY idx_invoices_slip (slip_id),
  CONSTRAINT fk_invoices_order FOREIGN KEY (order_code) REFERENCES orders (order_code) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
