-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: arova_db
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
-- Current Database: `arova_db`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `arova_db` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `arova_db`;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_logs_user` (`user_id`),
  KEY `idx_logs_action` (`action`),
  CONSTRAINT `activity_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=48 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
INSERT INTO `activity_logs` VALUES (1,1,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 03:26:09'),(2,1,'logout','تسجيل خروج','127.0.0.1','Unknown','2026-11-10 03:31:40'),(3,1,'logout','تسجيل خروج','127.0.0.1','Unknown','2026-11-10 03:31:53'),(4,1,'update_settings','تحديث وتطبيق إعدادات المنصة والهيرو والعملة','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 03:36:12'),(5,1,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 03:43:53'),(6,1,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Linux; Android 14; SM-A556B) AppleWebKit/537.36 (KHTML, like Gecko) Edg/157.0.0.0 Mobile Safari/537.36','2026-11-10 03:52:37'),(7,1,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 03:53:17'),(8,1,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 03:54:49'),(9,1,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 03:54:52'),(10,30,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 03:55:01'),(11,30,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 03:55:39'),(12,1,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 23:38:29'),(13,1,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 23:39:02'),(14,34,'register','تسجيل عميلة جديدة بالرقم: 2010','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 23:39:50'),(15,34,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 23:40:03'),(16,34,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-10 23:40:42'),(17,1,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-11 05:14:42'),(18,1,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-11 05:14:48'),(19,1,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-11 05:20:00'),(20,1,'update_profile','تحديث الملف الإداري الشخصي','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-11 05:21:20'),(21,1,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-11 05:21:27'),(22,1,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-11 21:31:40'),(23,1,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-11 21:44:19'),(24,35,'register','تسجيل عميلة جديدة بالرقم: 2011','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:19:30'),(25,35,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:19:41'),(26,35,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:26:57'),(27,35,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:33:51'),(28,35,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:34:03'),(29,30,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:34:56'),(30,30,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:35:34'),(31,35,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:35:37'),(32,35,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:36:27'),(33,30,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:36:29'),(34,30,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:36:58'),(35,35,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:37:00'),(36,35,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:37:25'),(37,30,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:37:27'),(38,30,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:39:58'),(39,27,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:40:32'),(40,27,'edit_fabric','تعديل بيانات القماش \'شيفون حريري مطرز أطراف\' بالمعرف #16','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:41:03'),(41,27,'stock_adjust','تعديل رصيد القماش #13 إلى 25 متر','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:41:20'),(42,27,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:42:34'),(43,1,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:43:06'),(44,1,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:45:26'),(45,35,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:45:30'),(46,35,'logout','تسجيل خروج','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:45:57'),(47,1,'login','تسجيل دخول ناجح','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/157.0.0.0 Safari/537.36 Edg/157.0.0.0','2026-11-13 23:46:06');
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alteration_images`
--

DROP TABLE IF EXISTS `alteration_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alteration_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `alteration_id` int(10) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `alteration_id` (`alteration_id`),
  CONSTRAINT `alteration_images_ibfk_1` FOREIGN KEY (`alteration_id`) REFERENCES `alteration_requests` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alteration_images`
--

LOCK TABLES `alteration_images` WRITE;
/*!40000 ALTER TABLE `alteration_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `alteration_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `alteration_requests`
--

DROP TABLE IF EXISTS `alteration_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `alteration_requests` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `description` text NOT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `status` enum('pending','accepted','in_progress','resolved','rejected') DEFAULT 'pending',
  `tailor_response` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `resolved_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `alteration_requests_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `alteration_requests_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `alteration_requests`
--

LOCK TABLES `alteration_requests` WRITE;
/*!40000 ALTER TABLE `alteration_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `alteration_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `appointment_slots`
--

DROP TABLE IF EXISTS `appointment_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointment_slots` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tailor_id` int(10) unsigned NOT NULL,
  `slot_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_booked` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_slots_tailor_date` (`tailor_id`,`slot_date`),
  CONSTRAINT `appointment_slots_ibfk_1` FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointment_slots`
--

LOCK TABLES `appointment_slots` WRITE;
/*!40000 ALTER TABLE `appointment_slots` DISABLE KEYS */;
INSERT INTO `appointment_slots` VALUES (1,1,'2026-11-11','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(2,1,'2026-11-11','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(3,1,'2026-11-11','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(4,1,'2026-11-12','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(5,1,'2026-11-12','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(6,1,'2026-11-12','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(7,1,'2026-11-13','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(8,1,'2026-11-13','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(9,1,'2026-11-13','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(10,1,'2026-11-14','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(11,1,'2026-11-14','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(12,1,'2026-11-14','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(13,1,'2026-11-15','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(14,1,'2026-11-15','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(15,1,'2026-11-15','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(16,2,'2026-11-11','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(17,2,'2026-11-11','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(18,2,'2026-11-11','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(19,2,'2026-11-12','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(20,2,'2026-11-12','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(21,2,'2026-11-12','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(22,2,'2026-11-13','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(23,2,'2026-11-13','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(24,2,'2026-11-13','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(25,2,'2026-11-14','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(26,2,'2026-11-14','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(27,2,'2026-11-14','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(28,2,'2026-11-15','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(29,2,'2026-11-15','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(30,2,'2026-11-15','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(31,3,'2026-11-11','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(32,3,'2026-11-11','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(33,3,'2026-11-11','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(34,3,'2026-11-12','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(35,3,'2026-11-12','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(36,3,'2026-11-12','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(37,3,'2026-11-13','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(38,3,'2026-11-13','16:00:00','17:00:00',1,'2026-11-10 02:57:23'),(39,3,'2026-11-13','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(40,3,'2026-11-14','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(41,3,'2026-11-14','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(42,3,'2026-11-14','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(43,3,'2026-11-15','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(44,3,'2026-11-15','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(45,3,'2026-11-15','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(46,4,'2026-11-11','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(47,4,'2026-11-11','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(48,4,'2026-11-11','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(49,4,'2026-11-12','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(50,4,'2026-11-12','16:00:00','17:00:00',0,'2026-11-10 02:57:23'),(51,4,'2026-11-12','18:00:00','19:00:00',0,'2026-11-10 02:57:23'),(52,4,'2026-11-13','10:00:00','11:00:00',0,'2026-11-10 02:57:23'),(53,4,'2026-11-13','16:00:00','17:00:00',0,'2026-11-10 02:57:24'),(54,4,'2026-11-13','18:00:00','19:00:00',0,'2026-11-10 02:57:24'),(55,4,'2026-11-14','10:00:00','11:00:00',0,'2026-11-10 02:57:24'),(56,4,'2026-11-14','16:00:00','17:00:00',0,'2026-11-10 02:57:24'),(57,4,'2026-11-14','18:00:00','19:00:00',0,'2026-11-10 02:57:24'),(58,4,'2026-11-15','10:00:00','11:00:00',0,'2026-11-10 02:57:24'),(59,4,'2026-11-15','16:00:00','17:00:00',0,'2026-11-10 02:57:24'),(60,4,'2026-11-15','18:00:00','19:00:00',0,'2026-11-10 02:57:24');
/*!40000 ALTER TABLE `appointment_slots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `appointments`
--

DROP TABLE IF EXISTS `appointments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `appointments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `slot_id` int(10) unsigned DEFAULT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `tailor_id` int(10) unsigned NOT NULL,
  `appointment_date` datetime NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `cancellation_reason` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `slot_id` (`slot_id`),
  KEY `customer_id` (`customer_id`),
  KEY `tailor_id` (`tailor_id`),
  CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`slot_id`) REFERENCES `appointment_slots` (`id`) ON DELETE SET NULL,
  CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `appointments_ibfk_4` FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `appointments`
--

LOCK TABLES `appointments` WRITE;
/*!40000 ALTER TABLE `appointments` DISABLE KEYS */;
INSERT INTO `appointments` VALUES (1,1,38,4,3,'2026-11-13 16:00:00','completed',NULL,'2026-11-13 23:36:22');
/*!40000 ALTER TABLE `appointments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaint_updates`
--

DROP TABLE IF EXISTS `complaint_updates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `complaint_updates` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `complaint_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `message` text NOT NULL,
  `is_internal_admin` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `complaint_id` (`complaint_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `complaint_updates_ibfk_1` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaint_updates_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complaint_updates`
--

LOCK TABLES `complaint_updates` WRITE;
/*!40000 ALTER TABLE `complaint_updates` DISABLE KEYS */;
INSERT INTO `complaint_updates` VALUES (1,1,35,'لم يتم التسليم في الوقت المحدد!',0,'2026-11-13 23:45:54');
/*!40000 ALTER TABLE `complaint_updates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `complaints`
--

DROP TABLE IF EXISTS `complaints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `complaints` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `complaint_number` varchar(30) NOT NULL,
  `order_id` int(10) unsigned DEFAULT NULL,
  `complainant_user_id` int(10) unsigned NOT NULL,
  `against_user_id` int(10) unsigned DEFAULT NULL,
  `subject` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `status` enum('open','under_review','action_taken','resolved','closed') DEFAULT 'open',
  `admin_notes` text DEFAULT NULL,
  `resolution` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `complaint_number` (`complaint_number`),
  KEY `order_id` (`order_id`),
  KEY `complainant_user_id` (`complainant_user_id`),
  KEY `against_user_id` (`against_user_id`),
  CONSTRAINT `complaints_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL,
  CONSTRAINT `complaints_ibfk_2` FOREIGN KEY (`complainant_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `complaints_ibfk_3` FOREIGN KEY (`against_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `complaints`
--

LOCK TABLES `complaints` WRITE;
/*!40000 ALTER TABLE `complaints` DISABLE KEYS */;
INSERT INTO `complaints` VALUES (1,'CMP-20261113-602',1,35,30,'تأخر في التسليم!','لم يتم التسليم في الوقت المحدد!','',NULL,NULL,'2026-11-13 23:45:54','2026-11-13 23:45:54');
/*!40000 ALTER TABLE `complaints` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_settings`
--

DROP TABLE IF EXISTS `customer_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_customer_key` (`customer_id`,`setting_key`),
  KEY `idx_customer_id` (`customer_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_settings`
--

LOCK TABLES `customer_settings` WRITE;
/*!40000 ALTER TABLE `customer_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customers` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `city` varchar(100) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `customers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (1,32,'صنعاء','حدة - الحي الدبلوماسي',NULL,'2026-11-10 02:57:24'),(2,33,'عدن','خور مكسر - حي السفارات',NULL,'2026-11-10 02:57:24'),(3,34,NULL,NULL,NULL,'2026-11-10 23:39:50'),(4,35,NULL,NULL,NULL,'2026-11-13 23:19:30');
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `design_images`
--

DROP TABLE IF EXISTS `design_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `design_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `design_id` int(10) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `design_id` (`design_id`),
  CONSTRAINT `design_images_ibfk_1` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `design_images`
--

LOCK TABLES `design_images` WRITE;
/*!40000 ALTER TABLE `design_images` DISABLE KEYS */;
INSERT INTO `design_images` VALUES (1,1,'design_1_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:23'),(2,1,'design_1_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:23'),(3,2,'design_2_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:23'),(4,2,'design_2_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:23'),(5,3,'design_3_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:23'),(6,3,'design_3_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:23'),(7,4,'design_4_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:23'),(8,4,'design_4_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:23'),(9,5,'design_5_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:23'),(10,5,'design_5_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:23'),(11,6,'design_6_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:23'),(12,6,'design_6_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:23'),(13,7,'design_7_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:23'),(14,7,'design_7_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:23'),(15,8,'design_8_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:23'),(16,8,'design_8_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:23'),(17,9,'design_9_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:23'),(18,9,'design_9_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:23'),(19,10,'design_10_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:24'),(20,10,'design_10_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:24'),(21,11,'design_11_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:24'),(22,11,'design_11_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:24'),(23,12,'design_12_gal1.png','صورة إضافية للتصميم','2026-11-10 02:57:24'),(24,12,'design_12_gal2.png','صورة تفاصيل القماش والخياطة','2026-11-10 02:57:24');
/*!40000 ALTER TABLE `design_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `designs`
--

DROP TABLE IF EXISTS `designs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `designs` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tailor_id` int(10) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL,
  `description` text NOT NULL,
  `primary_image` varchar(255) NOT NULL,
  `estimated_days` int(10) unsigned DEFAULT 7,
  `base_price` decimal(10,2) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_designs_tailor` (`tailor_id`),
  KEY `idx_designs_category` (`category`),
  CONSTRAINT `designs_ibfk_1` FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `designs`
--

LOCK TABLES `designs` WRITE;
/*!40000 ALTER TABLE `designs` DISABLE KEYS */;
INSERT INTO `designs` VALUES (1,1,'فستان سهرة كوتور أميرات بذيل انسيابي','فساتين سهرة','قصة كوتور ملوكية انسيابية مع تطريز يدوي فاخر بالصدر والأكمام، يناسب حفلات السهرة الراقية وحفلات الملكة.','design_1.png',8,65000.00,1,'2026-11-10 02:57:23'),(2,1,'فستان زفاف ملكي كلاسيكي مطرز لؤلؤ','فساتين زفاف','تصميم زفاف استثنائي بقصة سندريلا الملكية وطبقات التول الفرنسي المطرز بكريستال شواروفسكي واللؤلؤ الطبيعي.','design_2.png',18,140000.00,1,'2026-11-10 02:57:23'),(3,1,'فستان سهرة حورية البحر كريب فرنسي','فساتين سهرة','قصة الميرميد الجذابة المنحوتة بإتقان من قماش الكريب الفرنسي الثقيل بفتحة ساق مدروسة وتفاصيل كتف راقية.','design_3.png',7,55000.00,1,'2026-11-10 02:57:23'),(4,2,'فستان خطوبة زمردي مطرز بالخرز الزجاجي','فساتين سهرة','لون أخضر زمردي ملكي بأكمام شيفون مطرزة وشك يدوي دقيق يعكس الفخامة في المناسبات السعيدة.','design_4.png',9,58000.00,1,'2026-11-10 02:57:23'),(5,2,'قفطان مغربي مخملي فخم بصقلي ذهبي','قفاطين','قفطان ملكي من المخمل الإيطالي مزين بالسفيفة والعقد اليدوية وحزام مضمة مطرز بصقلي حر مطلي ذهبياً.','design_5.png',12,75000.00,1,'2026-11-10 02:57:23'),(6,2,'فستان ناعم بليسيه راقي للمناسبات','فساتين ناعمة','تصميم ناعم خفيف يجمع بين الكسرات البليسيه الدقيقة وحزام الخصر المرصع لإطلالة مفعمة بالأنوثة.','design_6.png',6,42000.00,1,'2026-11-10 02:57:23'),(7,3,'فستان عروس دريم مع طرحة تول مطرزة','فساتين زفاف','فستان زفاف الأحلام بتنورة ملكية متدرجة، كورسيه داخلي داعم للقوام، وطرحة تول إيطالية بطول 3 أمتار.','design_7.png',20,160000.00,1,'2026-11-10 02:57:23'),(8,3,'جلابية مناسبات ملكية حرير بتطريز خليجي','جلابيات','جلابية استقبال فاخرة مصنوعة من الحرير الخالص مع تطريز قصب ذهبي وأحجار كريستالية براقة.','design_8.png',7,48000.00,1,'2026-11-10 02:57:23'),(9,3,'فستان سهرة أوف شولدر شيفون دانتيل','فساتين سهرة','قصة أوف شولدر عصرية تكشف الأكتاف برقة مع تداخل دانتيل فرنسي وتدرجات شيفون انسيابية.','design_9.png',8,52000.00,1,'2026-11-10 02:57:23'),(10,4,'عباية بشت فاخرة بقصة ملكية وأكمام جاكار','عبايات','عباية مناسبات مصممة على طراز البشت الفاخر من قماش صالونة ياباني مع إضافات جاكار منسوج بدقة.','design_10.png',5,38000.00,1,'2026-11-10 02:57:24'),(11,4,'فستان سهرة دانتيل فرنسي كشكش عصري','فساتين سهرة','إطلالة درامية جذابة بتنورة كشكش مدرجة وكورسيه دانتيل كلاسيكي يبرز جمال القوام في الحفلات.','design_11.png',9,62000.00,1,'2026-11-10 02:57:24'),(12,4,'فستان ميدي سواريه أنيق بياقة لؤلؤية','فساتين سهرة','فستان ميدي عصري يناسب المناسبات الخاصة وحفلات العشاء الفاخرة بياقة مرصعة باللؤلؤ العاجي.','design_12.png',6,46000.00,1,'2026-11-10 02:57:24');
/*!40000 ALTER TABLE `designs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `job_title` varchar(100) NOT NULL DEFAULT 'مسؤول متابعة وتشغيل',
  `department` varchar(100) NOT NULL DEFAULT 'خدمة العملاء والشكاوى',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `employees_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fabric_categories`
--

DROP TABLE IF EXISTS `fabric_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fabric_categories` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fabric_categories`
--

LOCK TABLES `fabric_categories` WRITE;
/*!40000 ALTER TABLE `fabric_categories` DISABLE KEYS */;
INSERT INTO `fabric_categories` VALUES (1,'حرير طبيعي وصناعي','أقمشة حريرية ناعمة وفاخرة للمناسبات'),(2,'شيفون وكريب','أقمشة خفيفة وانسيابية للفساتين والعبايات'),(3,'دانتيل وتل وتطريز','أقمشة مشغولة ومزخرفة للسهرات'),(4,'قطن ولينن وكتان','أقمشة صيفية مريحة وباردة'),(5,'مخمل وجوخ وصوف','أقمشة شتوية فخمة ودافئة');
/*!40000 ALTER TABLE `fabric_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fabric_images`
--

DROP TABLE IF EXISTS `fabric_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fabric_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `fabric_id` int(10) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fabric_id` (`fabric_id`),
  CONSTRAINT `fabric_images_ibfk_1` FOREIGN KEY (`fabric_id`) REFERENCES `fabrics` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fabric_images`
--

LOCK TABLES `fabric_images` WRITE;
/*!40000 ALTER TABLE `fabric_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `fabric_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fabric_order_status_history`
--

DROP TABLE IF EXISTS `fabric_order_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fabric_order_status_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_fabric_id` int(10) unsigned NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `notes` text DEFAULT NULL,
  `changed_by` int(10) unsigned NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_fabric_id` (`order_fabric_id`),
  KEY `changed_by` (`changed_by`),
  CONSTRAINT `fabric_order_status_history_ibfk_1` FOREIGN KEY (`order_fabric_id`) REFERENCES `order_fabrics` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fabric_order_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fabric_order_status_history`
--

LOCK TABLES `fabric_order_status_history` WRITE;
/*!40000 ALTER TABLE `fabric_order_status_history` DISABLE KEYS */;
/*!40000 ALTER TABLE `fabric_order_status_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fabric_shop_settings`
--

DROP TABLE IF EXISTS `fabric_shop_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fabric_shop_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` int(10) unsigned NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_shop_setting` (`shop_id`,`setting_key`),
  CONSTRAINT `fk_fss_shop` FOREIGN KEY (`shop_id`) REFERENCES `fabric_shops` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fabric_shop_settings`
--

LOCK TABLES `fabric_shop_settings` WRITE;
/*!40000 ALTER TABLE `fabric_shop_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `fabric_shop_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fabric_shops`
--

DROP TABLE IF EXISTS `fabric_shops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fabric_shops` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `shop_name` varchar(150) NOT NULL,
  `city` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `shop_image` varchar(255) DEFAULT NULL,
  `contact_person` varchar(100) DEFAULT NULL,
  `rating_avg` decimal(3,2) DEFAULT 0.00,
  `rating_count` int(10) unsigned DEFAULT 0,
  `is_verified` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `fabric_shops_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fabric_shops`
--

LOCK TABLES `fabric_shops` WRITE;
/*!40000 ALTER TABLE `fabric_shops` DISABLE KEYS */;
INSERT INTO `fabric_shops` VALUES (1,24,'متجر الحرير الملكي للأقمشة الفاخرة','صنعاء','شارع حدة - تقاطع بيروت التجاري','shop_1.png','الأستاذ نبيل الشامي',4.90,18,1,'2026-11-10 02:57:23'),(2,25,'بوتيك الأقمشة المخملية والدانتيل','صنعاء','شارع الجزائر - مقابل المركز التجاري','shop_2.png','المهندس طارق الوادعي',4.85,14,1,'2026-11-10 02:57:23'),(3,26,'قصر أقمشة عدن كوتور','عدن','كريتر - شارع أروى التجاري','shop_3.png','الأستاذة إيمان بن بريك',4.95,22,1,'2026-11-10 02:57:23'),(4,27,'مركز الأصالة للأقمشة والتطاريز','تعز','شارع جمال - برج الذهب','shop_4.png','السيد عبدالحكيم الشرجبي',4.80,12,1,'2026-11-10 02:57:23');
/*!40000 ALTER TABLE `fabric_shops` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fabrics`
--

DROP TABLE IF EXISTS `fabrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fabrics` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `shop_id` int(10) unsigned NOT NULL,
  `category_id` int(10) unsigned DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `fabric_type` varchar(100) NOT NULL,
  `color` varchar(50) NOT NULL,
  `price_per_meter` decimal(10,2) NOT NULL,
  `available_meters` decimal(8,2) DEFAULT 0.00,
  `image_path` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `is_available` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `category_id` (`category_id`),
  KEY `idx_fabrics_shop` (`shop_id`),
  CONSTRAINT `fabrics_ibfk_1` FOREIGN KEY (`shop_id`) REFERENCES `fabric_shops` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fabrics_ibfk_2` FOREIGN KEY (`category_id`) REFERENCES `fabric_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fabrics`
--

LOCK TABLES `fabrics` WRITE;
/*!40000 ALTER TABLE `fabrics` DISABLE KEYS */;
INSERT INTO `fabrics` VALUES (1,1,NULL,'حرير شيفون إيطالي بيور','شيفون','عنابي خمري',18500.00,45.00,'fab_1.png',NULL,1,'2026-11-10 02:57:23'),(2,1,NULL,'كريب ملكي فرنسي ناعم','كريب','أسود ملكي',14000.00,60.00,'fab_2.png',NULL,1,'2026-11-10 02:57:23'),(3,1,NULL,'دانتيل كوردوني مطرز يدوي','دانتيل','عاجي لؤلؤي',28000.00,25.00,'fab_3.png',NULL,1,'2026-11-10 02:57:23'),(4,1,NULL,'ستان دوق فاخر لامع','ستان','كحلي أندلسي',16500.00,40.00,'fab_4.png',NULL,1,'2026-11-10 02:57:23'),(5,2,NULL,'مخمل كوري استرتش فاخر','مخمل','زمردي ملكي',19000.00,35.00,'fab_5.png',NULL,1,'2026-11-10 02:57:23'),(6,2,NULL,'شانتون هندي حريري أصلي','شانتون','ذهبي باهت',17500.00,30.00,'fab_6.png',NULL,1,'2026-11-10 02:57:23'),(7,2,NULL,'تول مطرز خرز وشك سواريه','تول','وردي بودري',24000.00,28.00,'fab_7.png',NULL,1,'2026-11-10 02:57:23'),(8,2,NULL,'كريب جورجيت انسيابي هفهاف','جورجيت','ليلكي موف',13500.00,50.00,'fab_8.png',NULL,1,'2026-11-10 02:57:23'),(9,3,NULL,'حرير تفتا هندي ميتاليك','تفتا','برونزي مشرق',21000.00,32.00,'fab_9.png',NULL,1,'2026-11-10 02:57:23'),(10,3,NULL,'كريب روز كلاسيك ثقيل','كريب','أوف وايت سكري',15000.00,55.00,'fab_10.png',NULL,1,'2026-11-10 02:57:23'),(11,3,NULL,'دانتيل فرنسي شانتيلي أصلي','دانتيل','أسود سواريه',32000.00,20.00,'fab_11.png',NULL,1,'2026-11-10 02:57:23'),(12,3,NULL,'أورجانزا حريرية بلمعة زجاجية','أورجانزا','فضي سماوي',16000.00,45.00,'fab_12.png',NULL,1,'2026-11-10 02:57:23'),(13,4,NULL,'بروكار دمشقي بنقوش ملكية','بروكار','ذهبي مع زيتي',22500.00,25.00,'fab_13.png',NULL,1,'2026-11-10 02:57:23'),(14,4,NULL,'حرير كريب صيني طبيعي','حرير','خردلي هادئ',19500.00,38.00,'fab_14.png',NULL,1,'2026-11-10 02:57:23'),(15,4,NULL,'كتان أوروبي معالج فاخر','كتان','بيج ترابي',12000.00,65.00,'fab_15.png',NULL,1,'2026-11-10 02:57:23'),(16,4,1,'شيفون حريري مطرز أطراف','شيفون','ياقوتي أحمر',17000.00,30.00,'fab_16.png','',1,'2026-11-10 02:57:23');
/*!40000 ALTER TABLE `fabrics` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feedback`
--

DROP TABLE IF EXISTS `feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `feedback` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `customer_id` int(10) unsigned NOT NULL,
  `target_type` enum('tailor','fabric_shop','platform') NOT NULL,
  `target_id` int(10) unsigned DEFAULT NULL,
  `rating` tinyint(3) unsigned NOT NULL COMMENT 'من 1 إلى 5 نجوم',
  `comment` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_order_feedback_target` (`order_id`,`target_type`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `feedback_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `feedback_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feedback`
--

LOCK TABLES `feedback` WRITE;
/*!40000 ALTER TABLE `feedback` DISABLE KEYS */;
/*!40000 ALTER TABLE `feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `login_attempts`
--

DROP TABLE IF EXISTS `login_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `login_attempts` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `identifier` varchar(100) NOT NULL,
  `ip_address` varchar(45) NOT NULL,
  `attempted_at` datetime DEFAULT current_timestamp(),
  `is_successful` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_attempts_ip` (`ip_address`,`attempted_at`),
  KEY `idx_attempts_user` (`identifier`,`attempted_at`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_attempts`
--

LOCK TABLES `login_attempts` WRITE;
/*!40000 ALTER TABLE `login_attempts` DISABLE KEYS */;
INSERT INTO `login_attempts` VALUES (1,'3001','::1','2026-11-10 03:26:06',0),(2,'1001','::1','2026-11-10 03:26:09',1),(3,'2009','::1','2026-11-10 03:43:58',0),(4,'1001','::1','2026-11-10 03:52:37',1),(5,'3003','::1','2026-11-10 03:53:20',0),(6,'3003','::1','2026-11-10 03:53:24',0),(7,'1001','::1','2026-11-10 03:54:49',1),(8,'3003','::1','2026-11-10 03:55:01',1),(9,'1001','::1','2026-11-10 23:38:29',1),(10,'3003','::1','2026-11-10 23:39:08',0),(11,'1003','::1','2026-11-10 23:39:17',0),(12,'2010','::1','2026-11-10 23:40:03',1),(13,'1001','::1','2026-11-11 05:14:42',1),(14,'1001','::1','2026-11-11 05:20:00',1),(15,'1001','::1','2026-11-11 21:31:40',1),(16,'1003','::1','2026-11-13 23:18:43',0),(17,'2011','::1','2026-11-13 23:19:41',1),(18,'3003','::1','2026-11-13 23:27:01',0),(19,'3003','::1','2026-11-13 23:27:17',0),(20,'3003','::1','2026-11-13 23:27:36',0),(21,'3003','::1','2026-11-13 23:28:53',0),(22,'3003','::1','2026-11-13 23:30:59',0),(23,'3003','::1','2026-11-13 23:31:05',0),(24,'3001','::1','2026-11-13 23:31:10',0),(25,'1001','::1','2026-11-13 23:33:46',0),(26,'2011','::1','2026-11-13 23:33:51',1),(27,'3003','::1','2026-11-13 23:34:13',0),(28,'3003','::1','2026-11-13 23:34:19',0),(29,'3003','::1','2026-11-13 23:34:24',0),(30,'3003','::1','2026-11-13 23:34:56',1),(31,'2011','::1','2026-11-13 23:35:37',1),(32,'3003','::1','2026-11-13 23:36:29',1),(33,'2011','::1','2026-11-13 23:37:00',1),(34,'3003','::1','2026-11-13 23:37:27',1),(35,'4004','::1','2026-11-13 23:40:32',1),(36,'1001','::1','2026-11-13 23:42:37',0),(37,'1001','::1','2026-11-13 23:42:47',0),(38,'1001','::1','2026-11-13 23:43:06',1),(39,'2011','::1','2026-11-13 23:45:30',1),(40,'1001','::1','2026-11-13 23:46:06',1);
/*!40000 ALTER TABLE `login_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `measurements`
--

DROP TABLE IF EXISTS `measurements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `measurements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` int(10) unsigned NOT NULL,
  `title` varchar(100) DEFAULT 'المقاس الأساسي',
  `chest` decimal(5,2) DEFAULT NULL COMMENT 'محيط الصدر بالسم',
  `waist` decimal(5,2) DEFAULT NULL COMMENT 'محيط الخصر بالسم',
  `hips` decimal(5,2) DEFAULT NULL COMMENT 'محيط الورك بالسم',
  `shoulder_width` decimal(5,2) DEFAULT NULL COMMENT 'عرض الكتفين بالسم',
  `sleeve_length` decimal(5,2) DEFAULT NULL COMMENT 'طول الكم بالسم',
  `dress_length` decimal(5,2) DEFAULT NULL COMMENT 'الطول الكلي بالسم',
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `measurements_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `measurements`
--

LOCK TABLES `measurements` WRITE;
/*!40000 ALTER TABLE `measurements` DISABLE KEYS */;
INSERT INTO `measurements` VALUES (1,1,'مقاساتي الأساسية لفساتين السهرة',88.00,68.00,96.00,38.00,58.00,148.00,'قياسات موثقة حديثاً ومضبوطة تماماً','2026-11-10 02:57:24','2026-11-10 02:57:24',NULL),(2,2,'قياسات فساتين الزفاف والمناسبات',92.00,72.00,100.00,40.00,59.00,152.00,'قياسات موثقة حديثاً ومضبوطة تماماً','2026-11-10 02:57:24','2026-11-10 02:57:24',NULL),(3,4,'المقاس الموثق بالزيارة',0.00,0.00,0.00,0.00,0.00,0.00,'','2026-11-13 23:36:52','2026-11-13 23:36:52',NULL);
/*!40000 ALTER TABLE `measurements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_reads`
--

DROP TABLE IF EXISTS `notification_reads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_reads` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `notification_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `read_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `notification_id` (`notification_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notification_reads_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `notification_reads_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_reads`
--

LOCK TABLES `notification_reads` WRITE;
/*!40000 ALTER TABLE `notification_reads` DISABLE KEYS */;
/*!40000 ALTER TABLE `notification_reads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `link` varchar(255) DEFAULT NULL,
  `type` varchar(50) DEFAULT 'system',
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notif_user_read` (`user_id`,`is_read`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,34,'مرحباً بكِ في منصة AROVA!','أهلاً بكِ يا kkkkkk. تم إنشاء حسابكِ بنجاح برقمكِ التسلسلي الخاص (2010). يمكنكِ الآن استكشاف التصاميم وحجز طلبات التفصيل.',NULL,'welcome',0,'2026-11-10 23:39:50'),(2,35,'مرحباً بكِ في منصة AROVA!','أهلاً بكِ يا تجريبي. تم إنشاء حسابكِ بنجاح برقمكِ التسلسلي الخاص (2011). يمكنكِ الآن استكشاف التصاميم وحجز طلبات التفصيل.',NULL,'welcome',0,'2026-11-13 23:19:30'),(3,25,'طلب توريد قماش جديد','تم اختيار قماش من متجركِ (شانتون هندي حريري أصلي) للطلب رقم (AVR-2026-0001).','modules/fabric-shop/orders.php','order',0,'2026-11-13 23:23:23'),(4,30,'طلب تفصيل جديد بانتظار موافقتك','وصلكِ طلب تفصيل جديد برقم AVR-2026-0001 للقطعة (فستان زفاف) من العميلة تجريبي.','modules/tailor/order-details.php?id=1','order',0,'2026-11-13 23:23:23'),(5,35,'تم قبول طلب التفصيل مبدئياً','وافق الخياط على طلبكِ رقم (AVR-2026-0001) مبدئياً بتكلفة تقديرية (46,000.00 ر.ي) وموعد تسليم مبدئي: 2026-12-01. يرجى حجز موعد الزيارة والقياس.','modules/customer/book-appointment.php?order_id=1','order',0,'2026-11-13 23:35:26'),(6,30,'تم تأكيد موعد زيارة جديد','قامت العميلة تجريبي بتأكيد موعد زيارة للخياط بتاريخ 2026-11-13 16:00:00 للطلب AVR-2026-0001.','modules/tailor/appointments.php','appointment',0,'2026-11-13 23:36:22'),(7,35,'تم توثيق مقاساتكِ وتحديد التكلفة النهائية','قام الخياط بتوثيق مقاساتكِ الدقيقة وسعر التفصيل النهائي (46,000.00 ر.ي) وموعد التسليم المتوقع (2026-12-01) للطلب رقم (AVR-2026-0001). يُرجى الدخول لمراجعتها واعتماد الطلب للبدء.','modules/customer/order-approval.php?id=1','order',0,'2026-11-13 23:36:52'),(8,30,'تم اعتماد تفاصيل وتسعير الطلب','اعتمدت العميلة تجريبي المقاسات والتسعير وموعد التسليم للطلب رقم (AVR-2026-0001). الطلب الآن جاهز للبدء في مرحلة القص والتنفيذ.','modules/tailor/execution.php?order_id=1','order',0,'2026-11-13 23:37:22'),(9,35,'تم استلام وفحص قماش الفستان','أكد الخياط استلام قماش الفستان وفحصه بنجاح للطلب رقم (AVR-2026-0001). الطلب الآن جاهز للبدء في مرحلة القص والتنفيذ.','modules/customer/order-tracking.php?id=1','order',0,'2026-11-13 23:37:36'),(10,35,'تحديث مرحلة تفصيل الفستان','بدأ الخياط مرحلة قص وتجهيز أقمشة فستانكِ للطلب رقم (AVR-2026-0001).','modules/customer/order-tracking.php?id=1','order',0,'2026-11-13 23:37:39'),(11,35,'تحديث مرحلة تفصيل الفستان','طلبكِ رقم (AVR-2026-0001) الآن في مرحلة الخياطة الحرفية والتطريز والتجميع.','modules/customer/order-tracking.php?id=1','order',0,'2026-11-13 23:37:45'),(12,1,'بلاغ شكوى جديدة من عميلة','تم فتح تذكرة شكوى جديدة برقم CMP-20261113-602 بخصوص: تأخر في التسليم!.','modules/admin/complaint-details.php?id=1','complaint',0,'2026-11-13 23:45:54');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_approvals`
--

DROP TABLE IF EXISTS `order_approvals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_approvals` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `user_id` int(10) unsigned NOT NULL,
  `approval_type` enum('final_details_approval','revision_request') NOT NULL,
  `status` enum('approved','rejected') NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `order_approvals_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_approvals_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_approvals`
--

LOCK TABLES `order_approvals` WRITE;
/*!40000 ALTER TABLE `order_approvals` DISABLE KEYS */;
INSERT INTO `order_approvals` VALUES (1,1,35,'','approved','تم اعتماد التسعير والمواصفات من قبل العميلة','2026-11-13 23:37:22');
/*!40000 ALTER TABLE `order_approvals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_details`
--

DROP TABLE IF EXISTS `order_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_details` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `design_description` text DEFAULT NULL,
  `tailoring_specs` text DEFAULT NULL,
  `agreed_alterations` text DEFAULT NULL,
  `fabric_type_required` varchar(100) DEFAULT NULL,
  `meters_required` decimal(5,2) DEFAULT NULL,
  `special_instructions` text DEFAULT NULL,
  `updated_by` int(10) unsigned NOT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  KEY `updated_by` (`updated_by`),
  CONSTRAINT `order_details_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_details_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_details`
--

LOCK TABLES `order_details` WRITE;
/*!40000 ALTER TABLE `order_details` DISABLE KEYS */;
INSERT INTO `order_details` VALUES (1,1,'فستان ميدي عصري يناسب المناسبات الخاصة وحفلات العشاء الفاخرة بياقة مرصعة باللؤلؤ العاجي.','الموديل: فستان زفاف | مصدر القماش: شراء من متجر بالمنصة',NULL,'',3.50,'',30,'2026-11-13 23:36:52');
/*!40000 ALTER TABLE `order_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_fabrics`
--

DROP TABLE IF EXISTS `order_fabrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_fabrics` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `fabric_id` int(10) unsigned DEFAULT NULL,
  `shop_id` int(10) unsigned DEFAULT NULL,
  `meters_ordered` decimal(5,2) NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `total_price` decimal(10,2) NOT NULL,
  `status` varchar(50) NOT NULL DEFAULT 'awaiting_shop_review',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  KEY `fabric_id` (`fabric_id`),
  KEY `shop_id` (`shop_id`),
  CONSTRAINT `order_fabrics_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_fabrics_ibfk_2` FOREIGN KEY (`fabric_id`) REFERENCES `fabrics` (`id`) ON DELETE SET NULL,
  CONSTRAINT `order_fabrics_ibfk_3` FOREIGN KEY (`shop_id`) REFERENCES `fabric_shops` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_fabrics`
--

LOCK TABLES `order_fabrics` WRITE;
/*!40000 ALTER TABLE `order_fabrics` DISABLE KEYS */;
INSERT INTO `order_fabrics` VALUES (1,1,6,2,3.50,17500.00,61250.00,'requested','2026-11-13 23:23:23','2026-11-13 23:23:23');
/*!40000 ALTER TABLE `order_fabrics` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_images`
--

DROP TABLE IF EXISTS `order_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(150) DEFAULT NULL,
  `stage` enum('initial_design','customer_reference','tailor_progress','final_piece') DEFAULT 'initial_design',
  `uploaded_by` int(10) unsigned NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  KEY `uploaded_by` (`uploaded_by`),
  CONSTRAINT `order_images_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_images_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_images`
--

LOCK TABLES `order_images` WRITE;
/*!40000 ALTER TABLE `order_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_measurements`
--

DROP TABLE IF EXISTS `order_measurements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_measurements` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `chest` decimal(5,2) DEFAULT NULL,
  `waist` decimal(5,2) DEFAULT NULL,
  `hips` decimal(5,2) DEFAULT NULL,
  `shoulder_width` decimal(5,2) DEFAULT NULL,
  `sleeve_length` decimal(5,2) DEFAULT NULL,
  `dress_length` decimal(5,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `agreed_at_visit` tinyint(1) DEFAULT 0,
  `is_locked` tinyint(1) DEFAULT 0,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `custom_fields` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`custom_fields`)),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  CONSTRAINT `order_measurements_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_measurements`
--

LOCK TABLES `order_measurements` WRITE;
/*!40000 ALTER TABLE `order_measurements` DISABLE KEYS */;
INSERT INTO `order_measurements` VALUES (1,1,0.00,0.00,0.00,0.00,0.00,0.00,'',1,0,'2026-11-13 23:36:52',NULL);
/*!40000 ALTER TABLE `order_measurements` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `order_status_history`
--

DROP TABLE IF EXISTS `order_status_history`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `order_status_history` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `old_status` varchar(50) DEFAULT NULL,
  `new_status` varchar(50) NOT NULL,
  `action_title` varchar(100) NOT NULL,
  `notes` text DEFAULT NULL,
  `changed_by` int(10) unsigned NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `changed_by` (`changed_by`),
  KEY `idx_history_order` (`order_id`),
  CONSTRAINT `order_status_history_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `order_status_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `order_status_history`
--

LOCK TABLES `order_status_history` WRITE;
/*!40000 ALTER TABLE `order_status_history` DISABLE KEYS */;
INSERT INTO `order_status_history` VALUES (1,1,NULL,'pending_tailor_review','إنشاء طلب تفصيل جديد','تم إنشاء الطلب بنجاح وهو بانتظار مراجعة وموافقة الخياط',35,'2026-11-13 23:23:23'),(2,1,'pending_tailor_review','accepted','قبول الطلب مبدئياً وتحديد الشروط والموعد','تم قبول الطلب بتكلفة تقديرية 46,000.00 ر.ي وموعد تسليم مبدئي: 2026-12-01. ملاحظات: ',30,'2026-11-13 23:35:26'),(3,1,'accepted','appointment_confirmed','تأكيد حجز موعد الزيارة','تم حجز وتأكيد موعد الزيارة بتاريخ: 2026-11-13 16:00:00',35,'2026-11-13 23:36:22'),(4,1,'none','awaiting_customer_approval','توثيق الزيارة والمقاسات التفصيلية وتحديد السعر النهائي','تم توثيق مقاسات الزيارة وسعر تفصيل نهائي: 46,000.00 ر.ي، والأمتار المطلوبة: 3.5 متر، وموعد التسليم: 2026-12-01. بانتظار اعتماد العميلة.',30,'2026-11-13 23:36:52'),(5,1,'awaiting_customer_approval','awaiting_fabric','اعتماد بنود الخياطة والتسعير من العميلة','وافقت العميلة على بنود الخياطة والتسعير وموعد التسليم، والطلب جاهز للبدء في القص والتنفيذ.',35,'2026-11-13 23:37:22'),(6,1,'awaiting_fabric','ready_to_start','تأكيد استلام وفحص القماش في الخياط','تم تأكيد استلام القماش في الخياط وفحص الأمتار (3.5 متر). التقييم: حالة ممتازة وخالٍ من العيوب. ملاحظات: ',30,'2026-11-13 23:37:36'),(7,1,'ready_to_start','in_progress','تحديث مرحلة الخياطة إلى: 1. مرحلة القص وتجهيز القماش','تم تحديث مرحلة الإنجاز بنجاح من قبل الخياط.',30,'2026-11-13 23:37:39'),(8,1,'in_progress','in_progress','تحديث مرحلة الخياطة إلى: 2. مرحلة الخياطة والتجميع والتطريز','تم تحديث مرحلة الإنجاز بنجاح من قبل الخياط.',30,'2026-11-13 23:37:45');
/*!40000 ALTER TABLE `order_status_history` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_number` varchar(30) NOT NULL COMMENT 'رمز تتبع فريد e.g. ORD-2026-0001',
  `customer_id` int(10) unsigned NOT NULL,
  `tailor_id` int(10) unsigned NOT NULL,
  `design_id` int(10) unsigned DEFAULT NULL,
  `design_source` enum('platform_design','custom_upload') NOT NULL,
  `item_type` varchar(50) NOT NULL,
  `fabric_source` enum('customer_provided','shop_purchase') NOT NULL,
  `status` enum('draft','pending_tailor_review','rejected','accepted','awaiting_appointment','appointment_confirmed','visit_completed','awaiting_customer_approval','revision_requested','approved','awaiting_fabric','ready_to_start','in_progress','ready_for_fitting','alteration_requested','ready_for_delivery','completed','cancelled') NOT NULL DEFAULT 'pending_tailor_review',
  `execution_stage` enum('none','cutting','sewing','fitting','final_finishing') DEFAULT 'none',
  `tailoring_price` decimal(10,2) DEFAULT NULL,
  `delivery_date` date DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  KEY `design_id` (`design_id`),
  KEY `idx_orders_customer` (`customer_id`),
  KEY `idx_orders_tailor` (`tailor_id`),
  KEY `idx_orders_status` (`status`),
  CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`),
  CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`),
  CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`design_id`) REFERENCES `designs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (1,'AVR-2026-0001',4,3,12,'platform_design','فستان زفاف','shop_purchase','in_progress','sewing',46000.00,'2026-12-01',NULL,'',NULL,'2026-11-13 23:23:23','2026-11-13 23:37:45');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int(10) unsigned NOT NULL,
  `payment_for` enum('tailoring','fabric') NOT NULL,
  `payer_user_id` int(10) unsigned NOT NULL,
  `receiver_user_id` int(10) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `status` enum('unpaid','paid','not_required') DEFAULT 'unpaid',
  `payment_method_note` varchar(150) DEFAULT 'استلام نقدي / تحويل يدوي خارج المنصة',
  `recorded_by_user_id` int(10) unsigned NOT NULL,
  `recorded_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `payer_user_id` (`payer_user_id`),
  KEY `receiver_user_id` (`receiver_user_id`),
  KEY `recorded_by_user_id` (`recorded_by_user_id`),
  KEY `idx_payments_order` (`order_id`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`payer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_ibfk_3` FOREIGN KEY (`receiver_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_ibfk_4` FOREIGN KEY (`recorded_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(100) NOT NULL,
  `name` varchar(150) NOT NULL,
  `category` varchar(50) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'users.manage','إدارة المستخدمين والاعتمادات','admin','2026-11-09 03:09:45'),(2,'orders.view_all','مشاهدة كافة الطلبات إدارياً','admin','2026-11-09 03:09:45'),(3,'complaints.manage','معالجة الشكاوى والنزاعات','admin','2026-11-09 03:09:45'),(4,'reports.view','عرض التقارير التشغيلية والإحصائيات','admin','2026-11-09 03:09:45'),(5,'settings.manage','إدارة إعدادات النظام العامة','admin','2026-11-09 03:09:45'),(6,'employees.manage','إدارة الموظفين والصلاحيات','admin','2026-11-09 03:09:45');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portfolio_images`
--

DROP TABLE IF EXISTS `portfolio_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portfolio_images` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `portfolio_id` int(10) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(150) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `portfolio_id` (`portfolio_id`),
  CONSTRAINT `portfolio_images_ibfk_1` FOREIGN KEY (`portfolio_id`) REFERENCES `portfolios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portfolio_images`
--

LOCK TABLES `portfolio_images` WRITE;
/*!40000 ALTER TABLE `portfolio_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `portfolio_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `portfolios`
--

DROP TABLE IF EXISTS `portfolios`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `portfolios` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tailor_id` int(10) unsigned NOT NULL,
  `title` varchar(150) NOT NULL,
  `category` varchar(50) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_portfolio_tailor` (`tailor_id`),
  CONSTRAINT `portfolios_ibfk_1` FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `portfolios`
--

LOCK TABLES `portfolios` WRITE;
/*!40000 ALTER TABLE `portfolios` DISABLE KEYS */;
/*!40000 ALTER TABLE `portfolios` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `role_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `role_permissions_ibfk_1` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `roles`
--

DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `roles` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `display_name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `roles`
--

LOCK TABLES `roles` WRITE;
/*!40000 ALTER TABLE `roles` DISABLE KEYS */;
INSERT INTO `roles` VALUES (1,'admin','مدير النظام','صلاحيات كاملة لإدارة المنصة والمستخدمين والإعدادات','2026-11-09 03:09:45'),(2,'employee','موظف المنصة','صلاحيات إدارية وتشغيلية محددة لمتابعة الطلبات والشكاوى','2026-11-09 03:09:45'),(3,'customer','عميلة','صلاحيات إنشاء الطلبات وتصفح التصاميم وحجز المواعيد والاعتماد','2026-11-09 03:09:45'),(4,'tailor','خياط / مشغل','صلاحيات استقبال الطلبات، إدارة المقاسات والمواعيد والتنفيذ','2026-11-09 03:09:45'),(5,'fabric_shop','متجر أقمشة','صلاحيات إدارة الأقمشة واستقبال طلبات القماش وتجهيزها','2026-11-09 03:09:45');
/*!40000 ALTER TABLE `roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `specialties`
--

DROP TABLE IF EXISTS `specialties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `specialties` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `specialties`
--

LOCK TABLES `specialties` WRITE;
/*!40000 ALTER TABLE `specialties` DISABLE KEYS */;
INSERT INTO `specialties` VALUES (1,'فساتين سهرة ومناسبات','تصميم وخياطة فساتين السهرة والأعراس بتطريز متقن'),(2,'عبايات وشيلات راقية','تفصيل العبايات الخليجية والعملية بمختلف القصات'),(3,'جلابيات واستقبال','أزياء تراثية وعصرية للمناسبات العائلية والاستقبال'),(4,'أطقم رسمية وبدلات','أطقم نسائية راقية للعمل والمؤتمرات'),(5,'خياطة وتعديل عام','كافة أعمال التفصيل والتعديل الدقيق');
/*!40000 ALTER TABLE `specialties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `setting_group` varchar(50) DEFAULT 'general',
  `description` varchar(255) DEFAULT NULL,
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `setting_key` (`setting_key`)
) ENGINE=InnoDB AUTO_INCREMENT=90 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
INSERT INTO `system_settings` VALUES (1,'site_name','AVORA','general','اسم المنصة الرسمي','2026-11-10 03:36:12'),(2,'site_tagline','المنصة الرائدة لإدارة وتفصيل الأزياء النسائية','general','الشعار اللفظي للمنصة','2026-11-10 03:36:12'),(3,'max_login_attempts','5','security','الحد الأقصى لمحاولات تسجيل الدخول الخاطئة قبل القفل','2026-11-10 03:36:12'),(4,'lockout_time_minutes','15','security','مدة قفل الحساب المؤقت عند تجاوز محاولات الدخول (دقائق)','2026-11-10 03:36:12'),(5,'customer_auto_active','1','security','تفعيل حسابات العميلات الجديدة تلقائياً عند التسجيل (1 = نعم، 0 = لا)','2026-11-10 03:36:12'),(8,'contact_email','support@avora.fashion','general','البريد الإلكتروني الرسمي لخدمة العملاء','2026-11-10 03:36:12'),(9,'contact_phone','+967 777 000 111','general','هاتف الدعم الفني والعمليات','2026-11-10 03:36:12'),(10,'default_currency','ر.ي','financial','العملة الأساسية للمعاملات والتقارير','2026-11-10 03:36:12'),(11,'maintenance_mode','0','general','وضع الصيانة المؤقت للمنصة (1 = مفعّل، 0 = معطل)','2026-11-10 03:36:12'),(12,'tailor_commission_percentage','5.0','financial','نسبة عمولة المنصة من أتعاب الخياطة والمشاغل (%)','2026-11-10 03:36:12'),(13,'fabric_shop_commission_percentage','7.0','financial','نسبة عمولة المنصة من مبيعات متاجر الأقمشة (%)','2026-11-10 03:36:12'),(14,'minimum_order_price','5000','financial','الحد الأدنى المقبول لقيمة طلب التفصيل (ر.ي)','2026-11-10 03:36:12'),(15,'deposit_percentage_required','30','financial','نسبة العربون المالي الإلزامية لبدء التفصيل (%)','2026-11-10 03:36:12'),(16,'payout_holding_days','3','financial','مهلة حجز مستحقات المشغل بعد تسليم القطعة (أيام)','2026-11-10 03:36:12'),(17,'tax_percentage','0.0','financial','نسبة الضريبة أو الرسوم التشغيلية المضافة (%)','2026-11-10 03:36:12'),(18,'max_alterations_allowed','2','tailoring','الحد الأقصى لطلبات التعديل بعد التجربة','2026-11-10 03:36:12'),(19,'auto_cancel_unapproved_days','7','tailoring','مهلة الإلغاء التلقائي للطلبات المعلقة غير المعتمدة (أيام)','2026-11-10 03:36:12'),(20,'allow_external_fabric','1','tailoring','السماح للعميلة بتوفير قماش خاص من خارج المنصة (1 = نعم، 0 = لا)','2026-11-10 03:36:12'),(21,'max_active_orders_per_customer','5','tailoring','الحد الأقصى للطلبات النشطة المتزامنة للعميلة الواحدة','2026-11-10 03:36:12'),(22,'default_appointment_duration','30','appointments','مدة جلسة البروفة والمعاينة الافتراضية (بالدقائق)','2026-11-10 03:36:12'),(23,'max_appointment_booking_days','30','appointments','الحد الأقصى لأفق حجز المواعيد المستقبلي (أيام)','2026-11-10 03:36:12'),(24,'min_appointment_notice_hours','12','appointments','الحد الأدنى لطلب موعد قبل توقيته الفعلي (ساعات)','2026-11-10 03:36:12'),(25,'allow_home_measurements','1','appointments','إتاحة خيار أخذ القياسات منزلياً (1 = متاح، 0 = غير متاح)','2026-11-10 03:36:12'),(27,'force_change_default_password','1','security','إلزام الخياطين والمتاجر بتغيير كلمة المرور الافتراضية فور الدخول (1 = نعم، 0 = لا)','2026-11-10 03:36:12'),(30,'session_lifetime_minutes','120','security','مدة بقاء جلسة المشرف والمستخدم نشطة قبل انتهاء الصلاحية (دقائق)','2026-11-10 03:36:12'),(31,'complaint_max_days_after_delivery','7','support','الحد الأقصى لتقديم شكوى أو نزاع بعد تسليم القطعة (أيام)','2026-11-10 03:36:12'),(32,'dispute_sla_hours','24','support','الحد الأقصى لاتفاقية مستوى الخدمة (SLA) للرد على النزاع (ساعات)','2026-11-10 03:36:12'),(33,'auto_close_resolved_complaints_days','3','support','مهلة الإغلاق النهائي للشكوى بعد تقديم الحل دون اعتراض العميل (أيام)','2026-11-10 03:36:12'),(34,'hero_badge','تجربة استثنائية في تفصيل الأزياء النسائية','hero','نص الشارة الترويجية العلوية في واجهة الهيرو','2026-11-10 03:36:12'),(35,'hero_title','إبداع في التصميم، <span class=\"text-gradient\">ودقة متناهية</span> في التفصيل','hero','العنوان الرئيسي لواجهة الهيرو بالصفحة الرئيسية','2026-11-10 03:36:12'),(36,'hero_description','تربط منصة AVORA بين نخبة الخياطين المحترفين ومتاجر الأقمشة الفاخرة والعميلات، لتقديم دورة طلب متكاملة ومحمية تبدأ من اختيار التصميم والقماش وحتى تسليم القطعة بأعلى مقاييس الإتقان.','hero','الفقرة التعريفية والوصف الترويجي في واجهة الهيرو','2026-11-10 03:36:12'),(37,'hero_btn1_text','استعراض التصاميم','hero','نص زر الإجراء الأول في الهيرو','2026-11-10 03:36:12'),(38,'hero_btn1_url','designs.php','hero','رابط زر الإجراء الأول في الهيرو','2026-11-10 03:36:12'),(39,'hero_btn2_text','دليل الخياطين','hero','نص زر الإجراء الثاني في الهيرو','2026-11-10 03:36:12'),(40,'hero_btn2_url','tailors.php','hero','رابط زر الإجراء الثاني في الهيرو','2026-11-10 03:36:12'),(41,'hero_image','hero_fashion.png','hero','صورة العرض الرئيسية لواجهة الهيرو','2026-11-10 03:36:12'),(42,'hero_slide2_badge','حرفية وإتقان بأعلى المقاييس','hero','نص شارة الشريحة الثانية في الهيرو','2026-11-10 03:36:12'),(43,'hero_slide2_title','خياطة يدوية فاخرة، <span class=\"text-gradient\">بإشراف نخبة الخياطين</span>','hero','عنوان الشريحة الثانية في الهيرو','2026-11-10 03:36:12'),(44,'hero_slide2_description','تصاميم حصرية تنفذ بأيدي أمهر الخياطين ومصممي الأزياء، مع عناية فائقة بأدق تفاصيل القياسات، التطريز، والقصات الملكية.','hero','وصف الشريحة الثانية في الهيرو','2026-11-10 03:36:12'),(45,'hero_slide2_image','hero_fashion2.png','hero','صورة الشريحة الثانية في الهيرو','2026-11-10 03:36:12'),(46,'currency_name','ريال يمني','financial','الاسم الكامل لعملة المنصة الرسمية','2026-11-10 03:36:12'),(47,'currency_position','after','financial','موضع رمز العملة (after بعد الرقم، before قبل الرقم)','2026-11-10 03:36:12');
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tailor_settings`
--

DROP TABLE IF EXISTS `tailor_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tailor_settings` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `tailor_id` int(10) unsigned NOT NULL,
  `setting_key` varchar(50) NOT NULL,
  `setting_value` text DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_tailor_key` (`tailor_id`,`setting_key`),
  KEY `idx_tailor_id` (`tailor_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tailor_settings`
--

LOCK TABLES `tailor_settings` WRITE;
/*!40000 ALTER TABLE `tailor_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `tailor_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tailor_specialties`
--

DROP TABLE IF EXISTS `tailor_specialties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tailor_specialties` (
  `tailor_id` int(10) unsigned NOT NULL,
  `specialty_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`tailor_id`,`specialty_id`),
  KEY `specialty_id` (`specialty_id`),
  CONSTRAINT `tailor_specialties_ibfk_1` FOREIGN KEY (`tailor_id`) REFERENCES `tailors` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tailor_specialties_ibfk_2` FOREIGN KEY (`specialty_id`) REFERENCES `specialties` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tailor_specialties`
--

LOCK TABLES `tailor_specialties` WRITE;
/*!40000 ALTER TABLE `tailor_specialties` DISABLE KEYS */;
/*!40000 ALTER TABLE `tailor_specialties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tailors`
--

DROP TABLE IF EXISTS `tailors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tailors` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `shop_name` varchar(150) NOT NULL,
  `city` varchar(100) NOT NULL,
  `address` text NOT NULL,
  `specialization` varchar(150) NOT NULL DEFAULT 'فساتين وعبايات',
  `years_of_experience` int(10) unsigned DEFAULT 0,
  `bio` text DEFAULT NULL,
  `shop_image` varchar(255) DEFAULT NULL,
  `rating_avg` decimal(3,2) DEFAULT 0.00,
  `rating_count` int(10) unsigned DEFAULT 0,
  `is_verified` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `tailors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tailors`
--

LOCK TABLES `tailors` WRITE;
/*!40000 ALTER TABLE `tailors` DISABLE KEYS */;
INSERT INTO `tailors` VALUES (1,28,'دار خياطة وتصميم حلاوة','صنعاء','شارع حدة - جوار مركز الكميم التجاري','فساتين سهرة وأعراس وكوتور راقي',12,'دار متخصصة في أرقى تصاميم فساتين السهرة والأعراس وموديلات الكوتور بأدق تفاصيل الخياطة اليدوية والتطريز المتقن.','tailor_1.png',4.95,34,1,'2026-11-10 02:57:23'),(2,29,'مشغل أروى الملكي للخياطة الراقية','صنعاء','ميدان السبعين - برج الأناقة النسائية','فساتين خطوبة وسواريهات وقفاطين',10,'إبداع حرفي متجدد في تفصيل فساتين الخطوبة والسهرة الراقية بقصات عصرية تناسب كل قوام مع عناية تامة بالتشطيب الداخلي.','tailor_2.png',4.90,28,1,'2026-11-10 02:57:23'),(3,30,'أتيليه روعة الشرق للأزياء','عدن','المنصورة - ريمي - شارع التسعين الرئيسي','فساتين أعراس وجلابيات مناسبات كشخة',15,'خبرة خمسة عشر عاماً في عالم الخياطة الرفيعة للعرائس والسيدات، تميز فريد في ضبط المقاسات وابتكار القصات الخليجية والغربية.','tailor_3.png',4.88,25,1,'2026-11-10 02:57:23'),(4,31,'مشغل لمسات حريرية للتفصيل المبتكر','تعز','شارع التحرير الأسفل - عمارة الشروق','عبايات كوتور وفساتين ميدي ناعمة',9,'نصنع من القماش تحفاً فنية تلبي ذوق المرأة العصرية؛ دقة متناهية في المواعيد، التزام كامل بالقياسات، وتطريز حرفي عالي الجودة.','tailor_4.png',4.85,19,1,'2026-11-10 02:57:23');
/*!40000 ALTER TABLE `tailors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_permissions`
--

DROP TABLE IF EXISTS `user_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_permissions` (
  `user_id` int(10) unsigned NOT NULL,
  `permission_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`user_id`,`permission_id`),
  KEY `permission_id` (`permission_id`),
  CONSTRAINT `user_permissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_permissions_ibfk_2` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_permissions`
--

LOCK TABLES `user_permissions` WRITE;
/*!40000 ALTER TABLE `user_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_sequences`
--

DROP TABLE IF EXISTS `user_sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_sequences` (
  `role_type` varchar(30) NOT NULL,
  `current_number` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`role_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_sequences`
--

LOCK TABLES `user_sequences` WRITE;
/*!40000 ALTER TABLE `user_sequences` DISABLE KEYS */;
INSERT INTO `user_sequences` VALUES ('admin_employee',1002,'2026-11-09 00:09:46'),('customer',2011,'2026-11-13 20:19:30'),('fabric_shop',4002,'2026-11-09 23:24:52'),('tailor',3003,'2026-11-09 19:55:08');
/*!40000 ALTER TABLE `user_sequences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL COMMENT 'الرقم التسلسلي الفريد للدخول',
  `full_name` varchar(100) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','employee','customer','tailor','fabric_shop') NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive','pending_approval','suspended') DEFAULT 'active',
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `username` (`username`),
  UNIQUE KEY `phone_number` (`phone_number`),
  UNIQUE KEY `email` (`email`),
  KEY `idx_users_role` (`role`),
  KEY `idx_users_phone` (`phone_number`),
  KEY `idx_users_status` (`status`)
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'1001','المدير','774718164',NULL,'$2y$10$PQPlClhq2KVinZbxbcrdUuQpczHit/3CwsOg5zucfSHBg0Zfvn.XW','admin',NULL,'active','2026-11-09 22:20:39','2026-11-13 23:42:59'),(24,'4001','دار الحرير الملكي','771122331','silk.palace@avora.ye','$2y$10$CPsnjmgZPr/0mcW04vCKV.krX/yuZeJ/dSS1PDn9wweRXt1w7j5bW','fabric_shop','shop_1.png','active','2026-11-10 02:57:23','2026-11-10 02:57:23'),(25,'4002','أقمشة لمسات مخملية','772233442','velvet.touch@avora.ye','$2y$10$CPsnjmgZPr/0mcW04vCKV.krX/yuZeJ/dSS1PDn9wweRXt1w7j5bW','fabric_shop','shop_2.png','active','2026-11-10 02:57:23','2026-11-10 02:57:23'),(26,'4003','أقمشة عدن كوتور','773344553','aden.couture@avora.ye','$2y$10$CPsnjmgZPr/0mcW04vCKV.krX/yuZeJ/dSS1PDn9wweRXt1w7j5bW','fabric_shop','shop_3.png','active','2026-11-10 02:57:23','2026-11-10 02:57:23'),(27,'4004','مركز خامات الأصالة','774455664','asala.fabrics@avora.ye','$2y$10$PQPlClhq2KVinZbxbcrdUuQpczHit/3CwsOg5zucfSHBg0Zfvn.XW','fabric_shop','shop_4.png','active','2026-11-10 02:57:23','2026-11-13 23:40:19'),(28,'3001','خياطة حلاوة للأزياء','770112201','halawa@avora.ye','$2y$10$CPsnjmgZPr/0mcW04vCKV.krX/yuZeJ/dSS1PDn9wweRXt1w7j5bW','tailor','tailor_1.png','active','2026-11-10 02:57:23','2026-11-10 02:57:23'),(29,'3002','مشغل أروى الملكي','770223302','arwa.tailor@avora.ye','$2y$10$CPsnjmgZPr/0mcW04vCKV.krX/yuZeJ/dSS1PDn9wweRXt1w7j5bW','tailor','tailor_2.png','active','2026-11-10 02:57:23','2026-11-10 02:57:23'),(30,'3003','أتيليه روعة الشرق للأزياء','770334403','rawaa@avora.ye','$2y$10$PQPlClhq2KVinZbxbcrdUuQpczHit/3CwsOg5zucfSHBg0Zfvn.XW','tailor','tailor_3.png','active','2026-11-10 02:57:23','2026-11-13 23:34:50'),(31,'3004','مشغل لمسات حريرية للتفصيل','770445504','lamasat@avora.ye','$2y$10$CPsnjmgZPr/0mcW04vCKV.krX/yuZeJ/dSS1PDn9wweRXt1w7j5bW','tailor','tailor_4.png','active','2026-11-10 02:57:23','2026-11-10 02:57:23'),(32,'2001','سارة أحمد الشامي','777111222','sara@avora.ye','$2y$10$CPsnjmgZPr/0mcW04vCKV.krX/yuZeJ/dSS1PDn9wweRXt1w7j5bW','customer','fashion.png','active','2026-11-10 02:57:24','2026-11-10 02:57:24'),(33,'2002','نورة صالح العولقي','777333444','noura@avora.ye','$2y$10$CPsnjmgZPr/0mcW04vCKV.krX/yuZeJ/dSS1PDn9wweRXt1w7j5bW','customer','fashion.png','active','2026-11-10 02:57:24','2026-11-10 02:57:24'),(34,'2010','kkkkkk','777777777',NULL,'$2y$10$CW0BKML173Ovj3uKmhmqz.Gf0aG5JNpS7hdIhvsekdpOXwXAsuuvO','customer',NULL,'active','2026-11-10 23:39:50','2026-11-10 23:39:50'),(35,'2011','تجريبي','777111333',NULL,'$2y$10$PQPlClhq2KVinZbxbcrdUuQpczHit/3CwsOg5zucfSHBg0Zfvn.XW','customer',NULL,'active','2026-11-13 23:19:30','2026-11-13 23:19:30');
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

-- Dump completed on 2026-12-18 21:49:43
