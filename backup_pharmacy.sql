-- MySQL dump 10.13  Distrib 26.7.0, for Win64 (x86_64)
--
-- Host: localhost    Database: pharmacy
-- ------------------------------------------------------
-- Server version	26.7.0

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
SET @MYSQLDUMP_TEMP_LOG_BIN = @@SESSION.SQL_LOG_BIN;
SET @@SESSION.SQL_LOG_BIN= 0;

--
-- GTID state at the beginning of the backup 
--

SET @@GLOBAL.GTID_PURGED=/*!80000 '+'*/ 'af3f9f20-9c1d-11f1-b5ee-f80dac0ae923:1-13765';

--
-- Current Database: `pharmacy`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `pharmacy` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `pharmacy`;

--
-- Table structure for table `batches`
--

DROP TABLE IF EXISTS `batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `expiry_date` date NOT NULL,
  `quantity_received` int unsigned NOT NULL,
  `quantity_remaining` int unsigned NOT NULL,
  `received_at` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `batches_product_id_foreign` (`product_id`),
  CONSTRAINT `batches_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=328 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `batches`
--

LOCK TABLES `batches` WRITE;
/*!40000 ALTER TABLE `batches` DISABLE KEYS */;
INSERT INTO `batches` VALUES (266,101,'2026-11-30',120,2,'2026-11-04','2026-11-25 10:22:10','2026-11-25 10:22:10'),(267,101,'2027-06-30',20,10,'2026-09-12','2026-11-25 10:22:10','2026-11-25 10:22:10'),(268,101,'2027-07-31',20,20,'2026-09-30','2026-11-25 10:22:10','2026-11-25 10:22:10'),(269,102,'2027-06-30',20,10,'2026-10-12','2026-11-25 10:22:10','2026-11-25 10:22:10'),(270,102,'2027-07-31',50,50,'2026-09-23','2026-11-25 10:22:10','2026-11-25 10:22:10'),(271,103,'2027-07-31',120,120,'2026-09-14','2026-11-25 10:22:10','2026-11-25 10:22:10'),(272,103,'2027-08-31',180,180,'2026-09-22','2026-11-25 10:22:10','2026-11-25 10:22:10'),(273,103,'2027-09-30',210,210,'2026-10-03','2026-11-25 10:22:10','2026-11-25 10:22:10'),(274,104,'2027-08-31',80,78,'2026-10-26','2026-11-25 10:22:10','2026-11-25 10:22:10'),(275,105,'2027-09-30',40,30,'2026-10-02','2026-11-25 10:22:10','2026-11-25 10:22:10'),(276,105,'2027-10-31',60,60,'2026-10-08','2026-11-25 10:22:10','2026-11-25 10:22:10'),(277,106,'2027-10-31',30,30,'2026-10-07','2026-11-25 10:22:10','2026-11-25 10:22:10'),(278,107,'2027-11-30',100,88,'2026-09-22','2026-11-25 10:22:10','2026-11-25 10:22:10'),(279,108,'2026-12-31',100,100,'2026-11-04','2026-11-25 10:22:10','2026-11-25 10:22:10'),(280,108,'2028-01-31',120,120,'2026-10-30','2026-11-25 10:22:10','2026-11-25 10:22:10'),(281,109,'2028-01-31',120,5,'2026-09-24','2026-11-25 10:22:10','2026-11-25 10:22:10'),(282,109,'2028-02-29',100,100,'2026-10-10','2026-11-25 10:22:10','2026-11-25 10:22:10'),(283,109,'2028-03-31',100,100,'2026-09-12','2026-11-25 10:22:10','2026-11-25 10:22:10'),(284,110,'2026-11-30',100,80,'2026-09-20','2026-11-25 10:22:10','2026-11-25 10:22:10'),(285,110,'2028-03-31',100,100,'2026-09-18','2026-11-25 10:22:10','2026-11-25 10:22:10'),(286,111,'2028-03-31',30,30,'2026-10-19','2026-11-25 10:22:10','2026-11-25 10:22:10'),(287,112,'2028-04-30',150,150,'2026-10-19','2026-11-25 10:22:10','2026-11-25 10:22:10'),(288,112,'2027-05-31',150,150,'2026-09-16','2026-11-25 10:22:10','2026-11-25 10:22:10'),(289,112,'2027-06-30',150,150,'2026-11-02','2026-11-25 10:22:10','2026-11-25 10:22:10'),(290,113,'2027-05-31',80,80,'2026-10-16','2026-11-25 10:22:10','2026-11-25 10:22:10'),(291,114,'2027-06-30',30,30,'2026-09-07','2026-11-25 10:22:10','2026-11-25 10:22:10'),(292,114,'2027-07-31',30,30,'2026-09-29','2026-11-25 10:22:10','2026-11-25 10:22:10'),(293,115,'2026-12-31',50,50,'2026-10-25','2026-11-25 10:22:10','2026-11-25 10:22:10'),(294,115,'2027-08-31',30,30,'2026-09-20','2026-11-25 10:22:10','2026-11-25 10:22:10'),(295,115,'2027-09-30',50,50,'2026-09-08','2026-11-25 10:22:10','2026-11-25 10:22:10'),(296,116,'2027-08-31',20,20,'2026-10-02','2026-11-25 10:22:10','2026-11-25 10:22:10'),(297,117,'2027-09-30',60,2,'2026-09-13','2026-11-25 10:22:10','2026-11-25 10:22:10'),(298,117,'2027-10-31',60,60,'2026-10-09','2026-11-25 10:22:10','2026-11-25 10:22:10'),(299,117,'2027-11-30',70,70,'2026-10-01','2026-11-25 10:22:10','2026-11-25 10:22:10'),(300,118,'2027-10-31',50,50,'2026-09-20','2026-11-25 10:22:10','2026-11-25 10:22:10'),(301,118,'2027-11-30',60,60,'2026-10-17','2026-11-25 10:22:10','2026-11-25 10:22:10'),(302,118,'2027-12-31',40,40,'2026-09-22','2026-11-25 10:22:10','2026-11-25 10:22:10'),(303,119,'2026-11-30',100,100,'2026-10-14','2026-11-25 10:22:10','2026-11-25 10:22:10'),(304,119,'2027-12-31',60,60,'2026-09-06','2026-11-25 10:22:10','2026-11-25 10:22:10'),(305,120,'2027-12-31',60,60,'2026-11-03','2026-11-25 10:22:10','2026-11-25 10:22:10'),(306,120,'2028-01-31',80,80,'2026-10-21','2026-11-25 10:22:10','2026-11-25 10:22:10'),(307,121,'2028-01-31',30,30,'2026-10-08','2026-11-25 10:22:10','2026-11-25 10:22:10'),(308,122,'2026-12-31',40,40,'2026-09-28','2026-11-25 10:22:10','2026-11-25 10:22:10'),(309,123,'2028-03-31',60,60,'2026-10-18','2026-11-25 10:22:10','2026-11-25 10:22:10'),(310,123,'2028-04-30',120,120,'2026-10-25','2026-11-25 10:22:10','2026-11-25 10:22:10'),(311,124,'2028-04-30',60,60,'2026-10-10','2026-11-25 10:22:10','2026-11-25 10:22:10'),(312,124,'2027-05-31',60,60,'2026-11-02','2026-11-25 10:22:10','2026-11-25 10:22:10'),(313,124,'2027-06-30',80,80,'2026-10-09','2026-11-25 10:22:10','2026-11-25 10:22:10'),(314,125,'2027-05-31',120,5,'2026-09-07','2026-11-25 10:22:10','2026-11-25 10:22:10'),(315,125,'2027-06-30',60,60,'2026-09-21','2026-11-25 10:22:10','2026-11-25 10:22:10'),(316,125,'2027-07-31',140,140,'2026-10-18','2026-11-25 10:22:10','2026-11-25 10:22:10'),(317,126,'2027-06-30',30,30,'2026-10-02','2026-11-25 10:22:10','2026-11-25 10:22:10'),(318,127,'2027-07-31',150,150,'2026-11-04','2026-11-25 10:22:10','2026-11-25 10:22:10'),(319,127,'2027-08-31',150,150,'2026-11-03','2026-11-25 10:22:10','2026-11-25 10:22:10'),(320,127,'2027-09-30',210,210,'2026-10-19','2026-11-25 10:22:10','2026-11-25 10:22:10'),(321,128,'2026-11-30',100,100,'2026-09-26','2026-11-25 10:22:10','2026-11-25 10:22:10'),(322,128,'2027-09-30',80,80,'2026-10-27','2026-11-25 10:22:10','2026-11-25 10:22:10'),(323,129,'2026-12-31',30,30,'2026-10-08','2026-11-25 10:22:10','2026-11-25 10:22:10'),(324,129,'2027-10-31',40,40,'2026-10-18','2026-11-25 10:22:10','2026-11-25 10:22:10'),(325,130,'2027-10-31',60,60,'2026-10-01','2026-11-25 10:22:10','2026-11-25 10:22:10'),(326,130,'2027-11-30',180,180,'2026-10-20','2026-11-25 10:22:10','2026-11-25 10:22:10'),(327,130,'2027-12-31',210,210,'2026-09-14','2026-11-25 10:22:10','2026-11-25 10:22:10');
/*!40000 ALTER TABLE `batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `debt_payments`
--

DROP TABLE IF EXISTS `debt_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `debt_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `debt_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `paid_at` datetime NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `debt_payments_debt_id_foreign` (`debt_id`),
  KEY `debt_payments_user_id_foreign` (`user_id`),
  CONSTRAINT `debt_payments_debt_id_foreign` FOREIGN KEY (`debt_id`) REFERENCES `debts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `debt_payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=58 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `debt_payments`
--

LOCK TABLES `debt_payments` WRITE;
/*!40000 ALTER TABLE `debt_payments` DISABLE KEYS */;
INSERT INTO `debt_payments` VALUES (56,43,1,1.49,'2026-11-25 14:22:10',NULL,'2026-11-25 11:22:10','2026-11-25 11:22:10'),(57,43,1,1.49,'2026-11-25 14:22:10',NULL,'2026-11-25 11:22:10','2026-11-25 11:22:10');
/*!40000 ALTER TABLE `debt_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `debts`
--

DROP TABLE IF EXISTS `debts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `debts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `sale_id` bigint unsigned DEFAULT NULL,
  `visit_id` bigint unsigned DEFAULT NULL,
  `source` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sale',
  `amount` decimal(12,2) NOT NULL,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `debts_patient_id_foreign` (`patient_id`),
  KEY `debts_sale_id_foreign` (`sale_id`),
  KEY `debts_visit_id_foreign` (`visit_id`),
  CONSTRAINT `debts_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `debts_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `debts_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=44 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `debts`
--

LOCK TABLES `debts` WRITE;
/*!40000 ALTER TABLE `debts` DISABLE KEYS */;
INSERT INTO `debts` VALUES (42,112,109,NULL,'sale',9.50,0.00,'unpaid',NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(43,113,110,NULL,'sale',5.95,2.98,'partial',NULL,'2026-11-25 10:22:10','2026-11-25 11:22:10');
/*!40000 ALTER TABLE `debts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` smallint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_10_171707_create_products_table',2),(5,'2026_11_10_171709_create_batches_table',2),(6,'2026_11_10_171711_create_patients_table',2),(7,'2026_11_10_171713_create_visits_table',2),(8,'2026_11_10_171714_create_sales_table',2),(9,'2026_11_10_171716_create_sale_items_table',2),(10,'2026_11_10_171718_create_debts_table',2),(11,'2026_11_10_171720_create_debt_payments_table',2),(12,'2026_11_10_171721_create_stock_movements_table',2),(13,'2026_11_16_000001_add_visit_id_and_source_to_debts_table',3),(14,'2026_11_16_000002_add_consultation_fields_to_visits_table',3),(15,'2026_11_17_000001_convert_unstarted_in_progress_visits_to_waiting',4),(16,'2026_11_17_000002_add_role_to_users_table',5),(17,'2026_11_17_000003_add_soft_deletes_to_users_table',5),(18,'2026_11_17_000004_make_oldest_user_admin',5),(19,'2026_11_21_000001_add_consultation_paid_at_to_visits_table',6),(20,'2026_11_21_000002_backfill_consultation_paid_at',6),(21,'2026_11_25_124106_add_independent_prices_to_products_and_sale_items',7),(22,'2026_11_28_122610_create_trust_tables',8),(23,'2026_11_28_124802_add_balance_to_trust_holders_table',9);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
INSERT INTO `password_reset_tokens` VALUES ('ali@gmail.com','$2y$12$EVfr9RalPMWpVyv2Zlane.iN73hbt/SaEyBpwGMsEIf9nJugj95wy','2026-11-26 15:20:19');
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `patients`
--

DROP TABLE IF EXISTS `patients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `patients` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `age` tinyint unsigned DEFAULT NULL,
  `allergies` text COLLATE utf8mb4_unicode_ci,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=124 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `patients`
--

LOCK TABLES `patients` WRITE;
/*!40000 ALTER TABLE `patients` DISABLE KEYS */;
INSERT INTO `patients` VALUES (108,'Abdirahman Mohamed','+252665165575',NULL,'Sulfa drugs','2026-11-24 10:22:10','2026-10-08 09:49:00','2026-10-08 09:49:00'),(109,'Mohamed Ahmed','+252656843965',78,NULL,NULL,'2026-10-18 15:46:00','2026-10-18 15:46:00'),(110,'Ahmed Ali','+252621030601',35,NULL,NULL,'2026-10-09 11:20:00','2026-10-09 11:20:00'),(111,'Hassan Hassan','+252612758930',25,NULL,NULL,'2026-10-12 10:27:00','2026-10-12 10:27:00'),(112,'Hussein Farah','+252664903396',37,'Penicillin',NULL,'2026-10-10 12:47:00','2026-10-10 12:47:00'),(113,'Ali Warsame','+252651316884',52,NULL,NULL,'2026-09-27 13:10:00','2026-09-27 13:10:00'),(114,'Omar Abdi','+252613413302',NULL,NULL,NULL,'2026-11-05 11:57:00','2026-11-05 11:57:00'),(115,'Fatima Nur','+252618255339',16,NULL,NULL,'2026-11-04 09:47:00','2026-11-04 09:47:00'),(116,'Aisha Osman','+252654659004',76,'Penicillin',NULL,'2026-10-10 11:09:00','2026-10-10 11:09:00'),(117,'Halima Jama','+252669158475',76,NULL,NULL,'2026-11-10 14:35:00','2026-11-10 14:35:00'),(118,'Amina Yusuf','+252659650473',51,NULL,NULL,'2026-09-30 13:53:00','2026-09-30 13:53:00'),(119,'Maryan Ibrahim','+252621665675',29,NULL,NULL,'2026-10-06 08:59:00','2026-10-06 08:59:00'),(120,'Sahra Omar','+252628319480',NULL,'Penicillin',NULL,'2026-10-15 15:17:00','2026-10-15 15:17:00'),(121,'Khadija Elmi','+252653827276',31,NULL,NULL,'2026-10-19 05:24:00','2026-10-19 05:24:00'),(122,'Deqa Gedi','+252623514340',21,NULL,NULL,'2026-11-03 10:27:00','2026-11-03 10:27:00'),(123,'amina mohammed ali','0324232453',14,'headache',NULL,'2026-11-25 17:44:48','2026-11-25 17:44:48');
/*!40000 ALTER TABLE `patients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `units_per_pack` int unsigned NOT NULL,
  `units_per_strip` int unsigned DEFAULT NULL,
  `pack_price` decimal(12,2) DEFAULT NULL,
  `strip_price` decimal(12,2) DEFAULT NULL,
  `unit_price` decimal(12,2) DEFAULT NULL,
  `reorder_level` int unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `products_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=131 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (101,'Paracetamol 500mg Tablets',20,10,19.38,4.00,0.85,40,1,NULL,'2026-09-26 10:22:10','2026-09-26 10:22:10'),(102,'Paracetamol 250mg Syrup',10,NULL,12.08,NULL,1.57,14,1,NULL,'2026-09-25 10:22:10','2026-09-25 10:22:10'),(103,'Amoxicillin 250mg Capsules',30,NULL,23.96,NULL,NULL,29,1,NULL,'2026-09-24 10:22:10','2026-09-24 10:22:10'),(104,'Amoxicillin 500mg Capsules',20,10,18.84,6.61,0.54,10,1,NULL,'2026-09-23 10:22:10','2026-09-23 10:22:10'),(105,'Amoxicillin 125mg Syrup',10,NULL,17.92,NULL,0.67,15,1,NULL,'2026-09-22 10:22:10','2026-09-22 10:22:10'),(106,'Ibuprofen 400mg Tablets',30,NULL,NULL,NULL,1.95,8,1,NULL,'2026-09-21 10:22:10','2026-09-21 10:22:10'),(107,'Ibuprofen 200mg Tablets',20,10,13.78,8.09,1.91,13,1,NULL,'2026-09-20 10:22:10','2026-09-20 10:22:10'),(108,'Ibuprofen 100mg/5ml Syrup',20,NULL,12.79,NULL,1.06,40,1,NULL,'2026-09-19 10:22:10','2026-09-19 10:22:10'),(109,'Cetirizine 10mg Tablets',20,NULL,16.06,NULL,NULL,8,1,NULL,'2026-09-18 10:22:10','2026-09-18 10:22:10'),(110,'Loratadine 10mg Tablets',20,10,16.10,3.56,1.88,19,1,NULL,'2026-09-17 10:22:10','2026-09-17 10:22:10'),(111,'Omeprazole 20mg Capsules',30,NULL,13.64,NULL,0.56,37,1,NULL,'2026-09-16 10:22:10','2026-09-16 10:22:10'),(112,'Omeprazole 40mg Capsules',30,NULL,NULL,NULL,0.98,35,1,NULL,'2026-09-15 10:22:10','2026-09-15 10:22:10'),(113,'Ranitidine 150mg Tablets',20,10,17.16,4.41,1.17,5,1,NULL,'2026-09-14 10:22:10','2026-09-14 10:22:10'),(114,'Metformin 500mg Tablets',10,NULL,23.10,NULL,1.09,38,1,NULL,'2026-09-13 10:22:10','2026-09-13 10:22:10'),(115,'Metformin 850mg Tablets',10,NULL,24.54,NULL,NULL,20,1,NULL,'2026-09-12 10:22:10','2026-09-12 10:22:10'),(116,'Glibenclamide 5mg Tablets',20,10,16.52,7.26,0.43,19,1,NULL,'2026-09-11 10:22:10','2026-09-11 10:22:10'),(117,'Amlodipine 5mg Tablets',10,NULL,12.11,NULL,0.51,35,1,NULL,'2026-09-10 10:22:10','2026-09-10 10:22:10'),(118,'Amlodipine 10mg Tablets',10,5,4.80,2.50,0.71,39,1,NULL,'2026-09-09 10:22:10','2026-11-25 10:41:57'),(119,'Losartan 50mg Tablets',20,10,19.26,4.49,1.25,33,1,NULL,'2026-09-08 10:22:10','2026-09-08 10:22:10'),(120,'Lisinopril 10mg Tablets',20,NULL,22.50,NULL,1.08,9,1,NULL,'2026-09-07 10:22:10','2026-09-07 10:22:10'),(121,'Atorvastatin 20mg Tablets',30,NULL,15.25,NULL,NULL,19,1,NULL,'2026-09-06 10:22:10','2026-09-06 10:22:10'),(122,'Simvastatin 20mg Tablets',20,10,17.56,7.76,1.44,40,1,NULL,'2026-09-05 10:22:10','2026-09-05 10:22:10'),(123,'Aspirin 75mg Tablets',20,NULL,21.92,NULL,1.49,6,1,NULL,'2026-09-04 10:22:10','2026-09-04 10:22:10'),(124,'Clopidogrel 75mg Tablets',20,NULL,NULL,NULL,0.68,15,1,NULL,'2026-09-03 10:22:10','2026-09-03 10:22:10'),(125,'Warfarin 5mg Tablets',20,10,20.45,6.03,0.99,13,1,NULL,'2026-09-02 10:22:10','2026-09-02 10:22:10'),(126,'Furosemide 40mg Tablets',30,NULL,11.87,NULL,1.87,35,1,NULL,'2026-09-01 10:22:10','2026-09-01 10:22:10'),(127,'Hydrochlorothiazide 25mg Tablets',30,NULL,21.99,NULL,NULL,11,1,NULL,'2026-08-31 10:22:10','2026-08-31 10:22:10'),(128,'Salbutamol Inhaler 100mcg',20,10,22.31,3.23,1.23,28,1,NULL,'2026-08-30 10:22:10','2026-08-30 10:22:10'),(129,'Prednisolone 5mg Tablets',10,NULL,19.29,NULL,0.95,20,1,NULL,'2026-08-29 10:22:10','2026-08-29 10:22:10'),(130,'ORS Sachets',30,NULL,NULL,NULL,1.11,25,1,NULL,'2026-08-28 10:22:10','2026-08-28 10:22:10');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sale_items`
--

DROP TABLE IF EXISTS `sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sale_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sale_id` bigint unsigned NOT NULL,
  `product_id` bigint unsigned NOT NULL,
  `batch_id` bigint unsigned NOT NULL,
  `unit_type` varchar(16) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `quantity` int unsigned NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `line_total` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sale_items_sale_id_foreign` (`sale_id`),
  KEY `sale_items_product_id_foreign` (`product_id`),
  KEY `sale_items_batch_id_foreign` (`batch_id`),
  CONSTRAINT `sale_items_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sale_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sale_items_sale_id_foreign` FOREIGN KEY (`sale_id`) REFERENCES `sales` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=269 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sale_items`
--

LOCK TABLES `sale_items` WRITE;
/*!40000 ALTER TABLE `sale_items` DISABLE KEYS */;
INSERT INTO `sale_items` VALUES (261,106,101,266,'unit',3,0.85,2.55,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(262,107,101,267,'strip',1,4.00,4.00,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(263,108,102,269,'pack',1,12.08,12.08,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(264,109,104,274,'unit',2,0.54,1.08,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(265,109,105,275,'pack',1,17.92,17.92,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(266,110,107,278,'strip',1,8.09,8.09,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(267,110,107,278,'unit',2,1.91,3.82,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(268,111,110,284,'pack',1,16.10,16.10,'2026-11-25 10:22:10','2026-11-25 10:22:10');
/*!40000 ALTER TABLE `sale_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sales`
--

DROP TABLE IF EXISTS `sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sales` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned DEFAULT NULL,
  `visit_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sold_at` datetime NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sales_patient_id_foreign` (`patient_id`),
  KEY `sales_visit_id_foreign` (`visit_id`),
  KEY `sales_user_id_foreign` (`user_id`),
  CONSTRAINT `sales_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sales_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `sales_visit_id_foreign` FOREIGN KEY (`visit_id`) REFERENCES `visits` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=112 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sales`
--

LOCK TABLES `sales` WRITE;
/*!40000 ALTER TABLE `sales` DISABLE KEYS */;
INSERT INTO `sales` VALUES (106,NULL,NULL,1,2.55,2.55,'2026-11-25 13:22:10',NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(107,NULL,NULL,1,4.00,4.00,'2026-11-25 13:22:10',NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(108,NULL,NULL,1,12.08,12.08,'2026-11-25 13:22:10',NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(109,112,NULL,1,19.00,9.50,'2026-11-25 13:22:10',NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(110,113,NULL,1,11.91,5.96,'2026-11-25 13:22:10',NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(111,NULL,NULL,1,16.10,16.10,'2026-11-25 13:22:10',NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10');
/*!40000 ALTER TABLE `sales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
INSERT INTO `sessions` VALUES ('0cdQ32h3Hoalr03gKB72umUdhp7VyDUkmUuIKY1g',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJzNGRndjB0dlByb3J6M0VuRFJHZThaamxSRVJDcjd0a2FYNGM3eFVXIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL3Byb2ZpbGUifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1796931067),('1BpATox28BxEcSerofAoRiGokcKMqL4DCkkY8zVd',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJpSWpTajIzUHZCWXdVaUVENFN4Y2wwU3lQNGVHaWRVdXZVcElFQ0t2IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2Rhc2hib2FyZD9yYW5nZT0zMCJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1796752226),('6WcA9G3HTKVRY90OvRO7RvrED2eh6RhphhTOUQpW',2,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJsdE5ZUDhOSXNjbVFGYTFWSW9oN05mNWdZZklVdjRMYjQwN2ZSTjFBIiwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL3NhbGVzXC9jcmVhdGUiLCJyb3V0ZSI6InNhbGVzLmNyZWF0ZSJ9LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MiwicGFzc3dvcmRfaGFzaF93ZWIiOiI0ODJhZTU5MWM5YThjMjIyOTZkYTAzZWJjNGUzM2JkMWQ2ZTJjNGVjZTAzZGEyYjk1ZjNlNjQyZmZkMDg3ZmVlIn0=',1797013996),('7c8xNAT930wS3K2Mj40YutmtFd3vZYrPlLGCxAlm',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJ4M3JsSUZvY0pKWDlVS1BGeUh5U1BNdDMyckR4MUdoMFhHWVpzUlJIIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9hbWFuYXQiLCJyb3V0ZSI6ImFtYW5hdC5pbmRleCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6IjMyM2RiZTcxNzY3ZGU1MzljN2FkNzAxYTNjMDQ5NzJiYTJjZjI3ODQ0ODUwMjJmZGI4MTM2ZTQyYWQwZGNlN2YifQ==',1796541424),('faSbMTBvygYuJBBHc157zsIN3JlN35QxEv20A69s',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiIwa3ljcE1nSG43enRRRjB1NGpLaHNtRklWeGgzNUNpVjhQRlZaamlDIiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9wcm9maWxlIiwicm91dGUiOiJwcm9maWxlLmVkaXQifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MSwicGFzc3dvcmRfaGFzaF93ZWIiOiIzMjNkYmU3MTc2N2RlNTM5YzdhZDcwMWEzYzA0OTcyYmEyY2YyNzg0NDg1MDIyZmRiODEzNmU0MmFkMGRjZTdmIn0=',1796917664),('FQbjpTXfmqd3O2UQEkZCEHpxgjqZe3jDBvi290KZ',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiI4b1FleUVXRmxWTEdaNUVYZFE5ZlVBa0ZJQkpoOG5sZFRvVUV3enBWIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJ1cmwiOnsiaW50ZW5kZWQiOiJodHRwOlwvXC8xMjcuMC4wLjE6ODAwMFwvc2FsZXNcL2NyZWF0ZSJ9fQ==',1797077650),('ILaEoKKNg9fPjArSSD8x0J4ZbjLt2Inr1b29bjIp',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiIwTGE3em5sWExlRHBmcmlzS1Vuc0d3aVNsSHg2TEs5RGhsMGJVaTM4IiwidXJsIjpbXSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9kYXNoYm9hcmQ/cmFuZ2U9MzAiLCJyb3V0ZSI6ImRhc2hib2FyZCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6IjMyM2RiZTcxNzY3ZGU1MzljN2FkNzAxYTNjMDQ5NzJiYTJjZjI3ODQ0ODUwMjJmZGI4MTM2ZTQyYWQwZGNlN2YifQ==',1796569847),('NJiU2kBrzPv04mO0ye70Lvl5wzN50pG3zYz55WWq',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJUSUJxRGtJaVJmN21MVG9aT3JDellJVHRsU1JsYm5rNm9VSFZXOHRpIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1796804348),('OeZqNx3twqCwIkzds5Dogu724bLLATAuDnAPdUU8',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJXWU5NMU5nblNyTHJJa2xNVnpjaTZWa1M3T1p6bkxHUE9vaWNVNTh2IiwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjEsInBhc3N3b3JkX2hhc2hfd2ViIjoiMzIzZGJlNzE3NjdkZTUzOWM3YWQ3MDFhM2MwNDk3MmJhMmNmMjc4NDQ4NTAyMmZkYjgxMzZlNDJhZDBkY2U3ZiIsIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9hbWFuYXRcLzgiLCJyb3V0ZSI6ImFtYW5hdC5zaG93In19',1796296028),('qn9ffVrms16kSHtcRv5SrXC1Ebun2C3sdi4Tc8gg',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.147.0 Chrome/150.0.7871.250 Electron/43.8.9 Safari/537.36','eyJfdG9rZW4iOiJ2VVZIZTRTMHVaUHFYN0pibndaQ0xUUDhuVmlPNHBsU0R2bFlmejNkIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797013996),('RiI04lyA4xIaOTdZYCs304Xc93hdLGlP9of6N5Zu',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.147.0 Chrome/150.0.7871.250 Electron/43.8.9 Safari/537.36','eyJfdG9rZW4iOiJhRVp5ZUoxSTY4aDlROG42RVRrT0tHZmNlM1dua2lZbmV2UW8wU3dvIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1796293000),('SuEkegtj5OrBpvuaH8TCEmRZaaHDxkkQtdPpKHhU',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiIyZHF0UXZjeXY1Q3A3bHpWZG9KamdjcGMzSWlhaEtQb2JOdnVxRm9FIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1796454997),('VN04Xy69kvv61q06FYdzahidariCCWNSbCt2fy5F',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJmZ05teTFiMFBVQXI0RWJqa0N5OU9JTldpZktBUUtEU2pGaEs3NEdJIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9kYXNoYm9hcmQiLCJyb3V0ZSI6ImRhc2hib2FyZCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6IjMyM2RiZTcxNzY3ZGU1MzljN2FkNzAxYTNjMDQ5NzJiYTJjZjI3ODQ0ODUwMjJmZGI4MTM2ZTQyYWQwZGNlN2YifQ==',1796825869),('vQLeVmYfF3tXtYl77HhkooV5fM6kdp4UT0b3cX1g',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJNNExOSlQxRjllcWpuREFSdHp1eGF5Q2tYQkI5a1BIRkdleWV5YTBsIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2RlYnRzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwOlwvXC8xMjcuMC4wLjE6ODAwMFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1796110153),('xhWW9On5Dx5sYosYkaCAwnSLCwker0ElkdjjuPmO',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJpMFdrZjdhRHl0S3FxeGJPWWNGcVdFbDVjQzBMOTZQc2RXcDV0NEV3IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2FtYW5hdFwvOCJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cDpcL1wvMTI3LjAuMC4xOjgwMDBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1796314148),('XzBzN50cMeNYX5E1zB8aBMyHHOwz6uh88hIPP8E1',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.147.0 Chrome/150.0.7871.250 Electron/43.8.9 Safari/537.36','eyJfdG9rZW4iOiJlUkU2aVFFdGJrQ291UWI2TDhQZGVHYkxJWlN6ZlBUVFNDQ2JLenRjIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cL2xvY2FsaG9zdDo4MDAwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1796295944);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_movements`
--

DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `product_id` bigint unsigned NOT NULL,
  `batch_id` bigint unsigned DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `sale_item_id` bigint unsigned DEFAULT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` int NOT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `stock_movements_product_id_foreign` (`product_id`),
  KEY `stock_movements_batch_id_foreign` (`batch_id`),
  KEY `stock_movements_user_id_foreign` (`user_id`),
  KEY `stock_movements_sale_item_id_foreign` (`sale_item_id`),
  CONSTRAINT `stock_movements_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `stock_movements_sale_item_id_foreign` FOREIGN KEY (`sale_item_id`) REFERENCES `sale_items` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=619 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_movements`
--

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
INSERT INTO `stock_movements` VALUES (545,101,266,1,NULL,'received',120,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(546,101,266,1,NULL,'damaged',-115,'Damaged stock removed','2026-11-25 10:22:10','2026-11-25 10:22:10'),(547,101,267,1,NULL,'received',20,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(548,101,268,1,NULL,'received',20,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(549,102,269,1,NULL,'received',20,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(550,102,270,1,NULL,'received',50,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(551,103,271,1,NULL,'received',120,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(552,103,272,1,NULL,'received',180,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(553,103,273,1,NULL,'received',210,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(554,104,274,1,NULL,'received',80,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(555,105,275,1,NULL,'received',40,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(556,105,276,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(557,106,277,1,NULL,'received',30,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(558,107,278,1,NULL,'received',100,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(559,108,279,1,NULL,'received',100,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(560,108,280,1,NULL,'received',120,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(561,109,281,1,NULL,'received',120,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(562,109,281,1,NULL,'damaged',-115,'Damaged stock removed','2026-11-25 10:22:10','2026-11-25 10:22:10'),(563,109,282,1,NULL,'received',100,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(564,109,283,1,NULL,'received',100,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(565,110,284,1,NULL,'received',100,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(566,110,285,1,NULL,'received',100,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(567,111,286,1,NULL,'received',30,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(568,112,287,1,NULL,'received',150,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(569,112,288,1,NULL,'received',150,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(570,112,289,1,NULL,'received',150,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(571,113,290,1,NULL,'received',80,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(572,114,291,1,NULL,'received',30,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(573,114,292,1,NULL,'received',30,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(574,115,293,1,NULL,'received',50,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(575,115,294,1,NULL,'received',30,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(576,115,295,1,NULL,'received',50,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(577,116,296,1,NULL,'received',20,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(578,117,297,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(579,117,297,1,NULL,'damaged',-58,'Damaged stock removed','2026-11-25 10:22:10','2026-11-25 10:22:10'),(580,117,298,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(581,117,299,1,NULL,'received',70,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(582,118,300,1,NULL,'received',50,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(583,118,301,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(584,118,302,1,NULL,'received',40,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(585,119,303,1,NULL,'received',100,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(586,119,304,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(587,120,305,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(588,120,306,1,NULL,'received',80,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(589,121,307,1,NULL,'received',30,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(590,122,308,1,NULL,'received',40,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(591,123,309,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(592,123,310,1,NULL,'received',120,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(593,124,311,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(594,124,312,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(595,124,313,1,NULL,'received',80,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(596,125,314,1,NULL,'received',120,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(597,125,314,1,NULL,'damaged',-115,'Damaged stock removed','2026-11-25 10:22:10','2026-11-25 10:22:10'),(598,125,315,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(599,125,316,1,NULL,'received',140,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(600,126,317,1,NULL,'received',30,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(601,127,318,1,NULL,'received',150,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(602,127,319,1,NULL,'received',150,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(603,127,320,1,NULL,'received',210,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(604,128,321,1,NULL,'received',100,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(605,128,322,1,NULL,'received',80,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(606,129,323,1,NULL,'received',30,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(607,129,324,1,NULL,'received',40,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(608,130,325,1,NULL,'received',60,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(609,130,326,1,NULL,'received',180,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(610,130,327,1,NULL,'received',210,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(611,101,266,1,261,'dispensed',-3,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(612,101,267,1,262,'dispensed',-10,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(613,102,269,1,263,'dispensed',-10,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(614,104,274,1,264,'dispensed',-2,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(615,105,275,1,265,'dispensed',-10,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(616,107,278,1,266,'dispensed',-10,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(617,107,278,1,267,'dispensed',-2,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10'),(618,110,284,1,268,'dispensed',-20,NULL,'2026-11-25 10:22:10','2026-11-25 10:22:10');
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `trust_holders`
--

DROP TABLE IF EXISTS `trust_holders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `trust_holders` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trust_holders`
--

LOCK TABLES `trust_holders` WRITE;
/*!40000 ALTER TABLE `trust_holders` DISABLE KEYS */;
INSERT INTO `trust_holders` VALUES (5,'ali ahmed','0324232453','dfdxg',0.00,'2026-11-28 09:51:46','2026-11-28 10:08:15'),(7,'ali ahmed','2344234','fdfds',20.00,'2026-11-28 10:08:35','2026-11-28 10:08:35'),(8,'ali ahmed','0324232453',NULL,100.00,'2026-12-03 11:06:22','2026-12-03 11:07:01');
/*!40000 ALTER TABLE `trust_holders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `trust_transactions`
--

DROP TABLE IF EXISTS `trust_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `trust_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `trust_holder_id` bigint unsigned NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `transacted_at` date NOT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `trust_transactions_trust_holder_id_transacted_at_index` (`trust_holder_id`,`transacted_at`),
  CONSTRAINT `trust_transactions_trust_holder_id_foreign` FOREIGN KEY (`trust_holder_id`) REFERENCES `trust_holders` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `trust_transactions`
--

LOCK TABLES `trust_transactions` WRITE;
/*!40000 ALTER TABLE `trust_transactions` DISABLE KEYS */;
INSERT INTO `trust_transactions` VALUES (1,5,'deposit',10.00,'2026-11-28','sfdsdf','2026-11-28 09:52:03','2026-11-28 09:52:03'),(2,5,'withdrawal',10.00,'2026-11-28',NULL,'2026-11-28 10:08:15','2026-11-28 10:08:15'),(3,7,'deposit',20.00,'2026-11-28','Opening deposit','2026-11-28 10:08:35','2026-11-28 10:08:35'),(4,8,'deposit',100.00,'2026-12-03','Opening deposit','2026-12-03 11:06:22','2026-12-03 11:06:22'),(5,8,'withdrawal',50.00,'2026-12-03',NULL,'2026-12-03 11:06:48','2026-12-03 11:06:48'),(6,8,'deposit',50.00,'2026-12-03',NULL,'2026-12-03 11:07:01','2026-12-03 11:07:01');
/*!40000 ALTER TABLE `trust_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'user',
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'yaser','yaser@gmail.com',NULL,'$2y$12$eNpqcR4Oy4NpOSFWUmQlHuQFCUukS92zvuW.l/KaBT4r2Uxt7ER3G','admin','FEh3BbqUUC0H5Mhlgj4ytGQbj6xNmZ1WMJcATeVf9x4yWfS60vxqELouH0yS','2026-11-11 07:25:57','2026-11-11 07:25:57',NULL),(2,'ali','ali@gmail.com',NULL,'$2y$12$1uQhB9fVpzP.xXSspmO2/OlAJHyBFsOA9WLvlEgPC5sTZUwBlm4W6','user',NULL,'2026-11-17 11:51:49','2026-11-17 11:51:49',NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `visits`
--

DROP TABLE IF EXISTS `visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `patient_id` bigint unsigned NOT NULL,
  `doctor_id` bigint unsigned DEFAULT NULL,
  `visit_date` date NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `complaint` text COLLATE utf8mb4_unicode_ci,
  `diagnosis` text COLLATE utf8mb4_unicode_ci,
  `prescription_text` text COLLATE utf8mb4_unicode_ci,
  `consultation_fee` decimal(12,2) DEFAULT NULL,
  `consultation_paid` decimal(12,2) DEFAULT NULL,
  `consultation_paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `visits_patient_id_foreign` (`patient_id`),
  KEY `visits_doctor_id_foreign` (`doctor_id`),
  CONSTRAINT `visits_doctor_id_foreign` FOREIGN KEY (`doctor_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `visits_patient_id_foreign` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB AUTO_INCREMENT=168 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `visits`
--

LOCK TABLES `visits` WRITE;
/*!40000 ALTER TABLE `visits` DISABLE KEYS */;
INSERT INTO `visits` VALUES (158,109,1,'2026-11-25','finished','Headache',NULL,'dfsfsd dfdfd',0.00,0.00,NULL,'2026-11-25 06:00:00','2026-11-25 17:45:37'),(159,110,1,'2026-11-25','finished','Fever and chills',NULL,'dsdfs',12.00,12.00,'2026-11-25 17:45:45','2026-11-25 07:00:00','2026-11-25 17:45:45'),(160,111,NULL,'2026-11-19','finished','Dry cough','Gastroenteritis','Paracetamol 500mg, one tablet three times daily for three days.',NULL,NULL,NULL,'2026-11-19 08:00:00','2026-11-19 08:00:00'),(161,112,NULL,'2026-11-16','finished','Abdominal pain','Allergic rhinitis','Paracetamol 500mg, one tablet three times daily for three days.',NULL,NULL,NULL,'2026-11-16 09:00:00','2026-11-16 09:00:00'),(162,113,NULL,'2026-11-13','finished','Joint pain','Malaria','Paracetamol 500mg, one tablet three times daily for three days.',NULL,NULL,NULL,'2026-11-13 10:00:00','2026-11-13 10:00:00'),(163,114,NULL,'2026-11-10','finished','Skin rash','Upper respiratory tract infection','Paracetamol 500mg, one tablet three times daily for three days.',NULL,NULL,NULL,'2026-11-10 11:00:00','2026-11-10 11:00:00'),(164,115,NULL,'2026-11-07','finished','Headache','Gastroenteritis','Paracetamol 500mg, one tablet three times daily for three days.',NULL,NULL,NULL,'2026-11-07 12:00:00','2026-11-07 12:00:00'),(165,116,NULL,'2026-11-04','finished','Fever and chills','Allergic rhinitis','Paracetamol 500mg, one tablet three times daily for three days.',NULL,NULL,NULL,'2026-11-04 13:00:00','2026-11-04 13:00:00'),(166,110,1,'2026-11-28','finished','jooiok',NULL,'ll;l;',0.00,0.00,NULL,'2026-11-28 09:18:37','2026-11-28 09:18:58'),(167,110,1,'2026-12-03','finished','houh',NULL,'uyikgu',10.00,10.00,'2026-12-03 10:20:23','2026-12-03 10:20:06','2026-12-03 10:20:23');
/*!40000 ALTER TABLE `visits` ENABLE KEYS */;
UNLOCK TABLES;
SET @@SESSION.SQL_LOG_BIN = @MYSQLDUMP_TEMP_LOG_BIN;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-20  9:34:32
