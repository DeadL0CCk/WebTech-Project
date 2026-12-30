-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: rms_mvc
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;

--
-- Current Database: `rms_mvc`
--

/*!40000 DROP DATABASE IF EXISTS `rms_mvc`*/;

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `rms_mvc` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci */;

USE `rms_mvc`;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_code` varchar(20) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `email` varchar(100) NOT NULL DEFAULT '',
  `outlet` varchar(30) NOT NULL,
  `order_option` varchar(50) NOT NULL,
  `address_or_token` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customers_code` (`customer_code`),
  KEY `idx_customers_phone` (`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,'CUST-101','Rahim Uddin','01711000111','rahim@example.com','Gulshan','Delivery','House 12, Road 55, Gulshan 2'),(2,'CUST-102','Nusrat Jahan','01812000222','nusrat@example.com','Dhanmondi','Pre-order / Pickup','Pickup Token-14 (7:30 PM)'),(3,'CUST-103','Tanvir Ahmed','01915000333','tanvir@example.com','Bailey Road','Dine-in Reservation','Table 05 (4 Guests, 8:00 PM)');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `foods`
--

DROP TABLE IF EXISTS `foods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `foods` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `food_code` varchar(20) NOT NULL,
  `name` varchar(100) NOT NULL,
  `category` varchar(50) NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `availability` varchar(20) NOT NULL DEFAULT 'Available',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_foods_code` (`food_code`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `foods`
--

LOCK TABLES `foods` WRITE;
/*!40000 ALTER TABLE `foods` DISABLE KEYS */;
INSERT INTO `foods` VALUES (1,'MENU-01','Kacchi Biryani (Half)','Main Platter',320.00,'Available'),(2,'MENU-02','Chicken Roast Pulao','Main Platter',280.00,'Available'),(3,'MENU-03','Borhani (Glass)','Beverage',90.00,'Available'),(4,'MENU-04','Firni Cup','Dessert',100.00,'Available'),(5,'MENU-05','Chicken Burger','Fast Food',150.00,'Available'),(6,'MENU-06','Beef Pizza','Pizza',250.00,'Available'),(7,'MENU-07','French Fries','Snacks',100.00,'Available'),(8,'MENU-08','Cold Coffee','Beverage',120.00,'Unavailable');
/*!40000 ALTER TABLE `foods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `slip_id` varchar(20) NOT NULL,
  `order_code` varchar(20) NOT NULL,
  `order_option` varchar(50) NOT NULL,
  `payment_option` varchar(60) NOT NULL,
  `mock_trx_id` varchar(40) NOT NULL DEFAULT '',
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `vat` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `settlement_status` varchar(60) NOT NULL,
  `issued_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_invoices_order` (`order_code`),
  KEY `idx_invoices_slip` (`slip_id`),
  CONSTRAINT `fk_invoices_order` FOREIGN KEY (`order_code`) REFERENCES `orders` (`order_code`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES (1,'INV-501','ORD-501','Delivery','Cash on Delivery (COD)','',820.00,0.00,41.00,861.00,'Pending (COD / Pay at Outlet)','2026-12-20 12:15:00'),(2,'INV-502','ORD-502','Pre-order / Pickup','bKash (External Gateway)','TRX882910',400.00,0.00,20.00,420.00,'Pre-paid via External Gateway','2026-12-20 15:10:00'),(3,'INV-503','ORD-503','Dine-in Reservation','Pay at Outlet (Dine-in)','',560.00,0.00,28.00,588.00,'Pending (COD / Pay at Outlet)','2026-12-20 18:05:00');
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_code` varchar(20) NOT NULL,
  `slip_id` varchar(20) NOT NULL,
  `customer_code` varchar(20) DEFAULT NULL,
  `customer_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `outlet` varchar(30) NOT NULL,
  `order_option` varchar(50) NOT NULL,
  `payment_option` varchar(60) NOT NULL,
  `mock_trx_id` varchar(40) NOT NULL DEFAULT '',
  `fulfillment_detail` varchar(255) NOT NULL DEFAULT '',
  `items` longtext DEFAULT NULL,
  `subtotal` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `vat` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `settlement_status` varchar(60) NOT NULL,
  `order_status` varchar(60) NOT NULL DEFAULT 'Pending Confirmation',
  `staff_note` varchar(255) NOT NULL DEFAULT '',
  `created_at` datetime NOT NULL,
  `updated_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_orders_code` (`order_code`),
  UNIQUE KEY `uq_orders_slip` (`slip_id`),
  KEY `idx_orders_customer` (`customer_code`),
  KEY `idx_orders_phone` (`phone`),
  KEY `idx_orders_status` (`order_status`),
  CONSTRAINT `fk_orders_customer` FOREIGN KEY (`customer_code`) REFERENCES `customers` (`customer_code`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'ORD-501','INV-501','CUST-101','Rahim Uddin','01711000111','Gulshan','Delivery','Cash on Delivery (COD)','','House 12, Road 55, Gulshan 2','[{\"food_code\":\"MENU-01\",\"food_item\":\"Kacchi Biryani (Half)\",\"unit_price\":320,\"quantity\":2,\"special_note\":\"Extra salad\",\"line_total\":640},{\"food_code\":\"MENU-03\",\"food_item\":\"Borhani (Glass)\",\"unit_price\":90,\"quantity\":2,\"special_note\":\"Chilled\",\"line_total\":180}]',820.00,0.00,41.00,861.00,'Pending (COD / Pay at Outlet)','Confirmed (Locked)','Preparing in kitchen','2026-12-20 12:15:00','2026-12-20 12:20:00'),(2,'ORD-502','INV-502','CUST-102','Nusrat Jahan','01812000222','Dhanmondi','Pre-order / Pickup','bKash (External Gateway)','TRX882910','Pickup Token-14 (7:30 PM)','[{\"food_code\":\"MENU-04\",\"food_item\":\"Firni Cup\",\"unit_price\":100,\"quantity\":4,\"special_note\":\"Packed cold\",\"line_total\":400}]',400.00,0.00,20.00,420.00,'Pre-paid via External Gateway','Ready for Pickup / Dispatch','Pickup notification sent to customer','2026-12-20 15:10:00','2026-12-20 15:45:00'),(3,'ORD-503','INV-503','CUST-103','Tanvir Ahmed','01915000333','Bailey Road','Dine-in Reservation','Pay at Outlet (Dine-in)','','Table 05 (4 Guests, 8:00 PM)','[{\"food_code\":\"MENU-02\",\"food_item\":\"Chicken Roast Pulao\",\"unit_price\":280,\"quantity\":2,\"special_note\":\"Less oil\",\"line_total\":560}]',560.00,0.00,28.00,588.00,'Pending (COD / Pay at Outlet)','Confirmed (Locked)','Table 05 reserved (no payment collected)','2026-12-20 18:05:00','2026-12-20 18:10:00');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_code` varchar(20) NOT NULL,
  `username` varchar(50) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'Customer',
  `outlet` varchar(30) NOT NULL DEFAULT 'Gulshan',
  `status` varchar(20) NOT NULL DEFAULT 'Active',
  `customer_code` varchar(20) NOT NULL DEFAULT '',
  `password` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_user_code` (`user_code`),
  KEY `idx_users_login` (`username`,`email`,`phone`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'U001','admin','Shahin Ahmed','admin@rms.com','01711111111','Admin','Gulshan','Active','','$2y$10$2S4Dsr.Vrs/4yOiMIY6j7O.U50DMf8oD7hudBOT.JRUW5mLOWYtci'),(2,'U002','nabila','Nabila Islam','nabila@rms.com','01722222222','Manager','Dhanmondi','Active','','$2y$10$jeDrNoq.nEfvoGt76Gf4UOCAn3PzObx5BSF01o4Jza2uSwqxqw.Pi'),(3,'STF-101','STF-101','Rakib Hasan','staff@aiub.edu','01733333333','Staff','Gulshan','Active','','$2y$10$gGJ7TkJT5fBfDJJunKB/BOeHfYSK9SCT3T8gHZH1EIg/PovLQeCfG'),(4,'STF-102','STF-102','Farhana Akter','staff2@aiub.edu','01744444444','Staff','Dhanmondi','Active','','$2y$10$DgB7Q7TCBkKEMPe/Dz5j4ehjxsw650UmiyLIG6azfu6ouxAuElJq6'),(5,'STF-103','STF-103','Imran Kabir','staff3@aiub.edu','01755555555','Staff','Bailey Road','Active','','$2y$10$dFM5CXYFv2AkGcIryiXLle4ilLMLKaePvW1dvsDVSKqZSH6uWF8mS'),(6,'CUST-101','01711000111','Rahim Uddin','rahim@example.com','01711000111','Customer','Gulshan','Active','CUST-101','$2y$10$2zpzf7XTFeozv/d3FvJs7ONv9c9mDTk0iqdutt7GhbGygHlR59NUG'),(7,'CUST-102','01812000222','Nusrat Jahan','nusrat@example.com','01812000222','Customer','Dhanmondi','Active','CUST-102','$2y$10$Y02QtUuXVscpSvS9tJX9dO7Wy6E7XY3RYsAD4/hdJP.5Zr8HsvZfG'),(8,'CUST-103','01915000333','Tanvir Ahmed','tanvir@example.com','01915000333','Customer','Bailey Road','Active','CUST-103','$2y$10$RyFHqCXskOfWxrRlD9.41OL5lG1a6Nx2lJx.XY00Qv5NmKbafGJ.6');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-31  5:43:40
