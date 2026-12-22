-- MySQL dump 10.13  Distrib 8.0.46, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: forum_khoa
-- ------------------------------------------------------
-- Server version	8.0.46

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

--
-- Current Database: `forum_khoa`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `forum_khoa` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `forum_khoa`;

--
-- Table structure for table `answers`
--

DROP TABLE IF EXISTS `answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `score` int NOT NULL DEFAULT '0',
  `is_hidden` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `answers_question_id_id_unique` (`question_id`,`id`),
  KEY `answers_user_id_foreign` (`user_id`),
  KEY `answers_question_id_is_hidden_score_index` (`question_id`,`is_hidden`,`score`),
  CONSTRAINT `answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `answers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=40 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `answers`
--

LOCK TABLES `answers` WRITE;
/*!40000 ALTER TABLE `answers` DISABLE KEYS */;
INSERT INTO `answers` VALUES (1,3,2,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(3,3,5,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-12-02 17:33:31'),(4,5,11,'Bạn có thể bắt đầu bằng cách kiểm tra tài liệu chính thức và thử trên một ví dụ nhỏ.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(5,5,11,'Trường hợp này phụ thuộc vào cấu trúc dữ liệu; bạn có thể chia sẻ thêm ví dụ cụ thể.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(6,5,5,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(7,6,1,'Trường hợp này phụ thuộc vào cấu trúc dữ liệu; bạn có thể chia sẻ thêm ví dụ cụ thể.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(8,6,4,'Trường hợp này phụ thuộc vào cấu trúc dữ liệu; bạn có thể chia sẻ thêm ví dụ cụ thể.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(9,6,12,'Bạn có thể bắt đầu bằng cách kiểm tra tài liệu chính thức và thử trên một ví dụ nhỏ.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(10,8,11,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(11,8,4,'Bạn có thể bắt đầu bằng cách kiểm tra tài liệu chính thức và thử trên một ví dụ nhỏ.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(12,9,6,'Bạn có thể bắt đầu bằng cách kiểm tra tài liệu chính thức và thử trên một ví dụ nhỏ.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(13,9,2,'Trường hợp này phụ thuộc vào cấu trúc dữ liệu; bạn có thể chia sẻ thêm ví dụ cụ thể.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(14,9,2,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(15,10,6,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(16,10,9,'Bạn có thể bắt đầu bằng cách kiểm tra tài liệu chính thức và thử trên một ví dụ nhỏ.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(17,11,12,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(18,11,11,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(19,11,10,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(20,12,12,'Bạn có thể bắt đầu bằng cách kiểm tra tài liệu chính thức và thử trên một ví dụ nhỏ.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(21,12,12,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(23,13,11,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(24,14,10,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(25,15,6,'Bạn có thể bắt đầu bằng cách kiểm tra tài liệu chính thức và thử trên một ví dụ nhỏ.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(26,15,9,'Trường hợp này phụ thuộc vào cấu trúc dữ liệu; bạn có thể chia sẻ thêm ví dụ cụ thể.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(27,16,1,'Trường hợp này phụ thuộc vào cấu trúc dữ liệu; bạn có thể chia sẻ thêm ví dụ cụ thể.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(28,16,12,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(31,18,5,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(32,18,2,'Nên tách phần xử lý này thành từng bước để dễ kiểm thử và bảo trì.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(33,18,1,'Trường hợp này phụ thuộc vào cấu trúc dữ liệu; bạn có thể chia sẻ thêm ví dụ cụ thể.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(36,21,9,'Bạn có thể bắt đầu bằng cách kiểm tra tài liệu chính thức và thử trên một ví dụ nhỏ.',0,0,'2026-11-19 19:11:09','2026-11-19 19:11:09'),(38,1,15,'wwwwww',0,1,'2026-12-18 09:21:23','2026-12-18 09:21:30'),(39,31,16,'GitHub là website lưu trữ code trên mạng, dùng công cụ Git để ghi lại lịch sử mọi thay đổi. Bạn cần nó vì có thể sao lưu code (máy hỏng vẫn còn), quay lại phiên bản cũ khi sửa bị lỗi, và làm việc nhóm mà không ghi đè lên nhau, thay vì gửi file qua lại bằng Zalo. Ngoài ra nó còn giúp bạn có portfolio để nhà tuyển dụng xem.',0,0,'2026-12-18 10:26:37','2026-12-18 10:26:37');
/*!40000 ALTER TABLE `answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `actor_id` bigint unsigned DEFAULT NULL,
  `action` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `target_id` bigint unsigned DEFAULT NULL,
  `target_label` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_actor_id_foreign` (`actor_id`),
  KEY `audit_logs_action_created_at_index` (`action`,`created_at`),
  KEY `audit_logs_target_type_target_id_index` (`target_type`,`target_id`),
  CONSTRAINT `audit_logs_actor_id_foreign` FOREIGN KEY (`actor_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,'account.deleted',NULL,NULL,'Jovan Miller (billy.osinski@example.org)','Xóa vĩnh viễn tài khoản',NULL,'2026-12-11 07:33:38','2026-12-11 07:33:38'),(2,1,'moderation.restored','App\\Models\\Question',28,'Bài viết: Giới thiệu Bản Thân','Khôi phục nội dung','{\"reputation_refund\": 0, \"accepted_answer_restored\": false}','2026-12-11 07:34:55','2026-12-11 07:34:55'),(3,1,'account.role_changed','App\\Models\\User',15,'Nguyễn Nam (nam@gmail.com)','Đổi vai trò từ Chưa gán sang Sinh viên','{\"to\": \"student\", \"from\": null}','2026-12-11 07:57:30','2026-12-11 07:57:30'),(4,1,'moderation.hidden','App\\Models\\Question',30,'Bài viết: eeeeeeeeeeeeeee','daaaaa','{\"reputation_penalty\": 20}','2026-12-11 08:04:47','2026-12-11 08:04:47'),(5,1,'moderation.restored','App\\Models\\Question',30,'Bài viết: eeeeeeeeeeeeeee','Khôi phục nội dung','{\"reputation_refund\": 20, \"accepted_answer_restored\": false}','2026-12-18 10:34:45','2026-12-18 10:34:45'),(6,2,'moderation.vote_removed','App\\Models\\Vote',33,'Phiếu #33','Đã loại bỏ phiếu nghi vấn, không tính điểm.','{\"value\": 1, \"voter_id\": 16, \"votable_id\": 33, \"votable_type\": \"App\\\\Models\\\\Question\", \"suspicion_reasons\": [\"author_concentration\"]}','2026-12-18 11:01:13','2026-12-18 11:01:13'),(7,3,'content.withdrawn','App\\Models\\Question',29,'Bài viết #29','Đồng bộ điểm uy tín theo trạng thái bài đã thu hồi.','{\"reconciled\": true, \"vote_reputation_change\": -5}','2026-12-18 11:15:08','2026-12-18 11:15:08'),(8,3,'content.withdrawn','App\\Models\\Question',34,'Bài viết #34','Đồng bộ điểm uy tín theo trạng thái bài đã thu hồi.','{\"reconciled\": true, \"vote_reputation_change\": -5}','2026-12-18 11:15:08','2026-12-18 11:15:08'),(9,3,'content.withdrawn','App\\Models\\Question',35,'Bài viết #35','Đồng bộ điểm uy tín theo trạng thái bài đã thu hồi.','{\"reconciled\": true, \"vote_reputation_change\": -5}','2026-12-18 11:15:08','2026-12-18 11:15:08'),(10,3,'content.withdrawn','App\\Models\\Question',36,'Bài viết: g','Tác giả thu hồi bài viết.','{\"vote_reputation_change\": 0}','2026-12-18 11:35:12','2026-12-18 11:35:12');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookmarks`
--

DROP TABLE IF EXISTS `bookmarks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bookmarks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned DEFAULT NULL,
  `answer_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bookmarks_user_id_question_id_unique` (`user_id`,`question_id`),
  UNIQUE KEY `bookmarks_user_id_answer_id_unique` (`user_id`,`answer_id`),
  KEY `bookmarks_question_id_foreign` (`question_id`),
  KEY `bookmarks_answer_id_foreign` (`answer_id`),
  CONSTRAINT `bookmarks_answer_id_foreign` FOREIGN KEY (`answer_id`) REFERENCES `answers` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookmarks_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookmarks_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookmarks`
--

LOCK TABLES `bookmarks` WRITE;
/*!40000 ALTER TABLE `bookmarks` DISABLE KEYS */;
INSERT INTO `bookmarks` VALUES (2,3,28,NULL,'2026-11-29 15:46:56','2026-11-29 15:46:56');
/*!40000 ALTER TABLE `bookmarks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `books`
--

DROP TABLE IF EXISTS `books`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `books` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `author` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `condition` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'used',
  `price` int unsigned DEFAULT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sale',
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'available',
  `is_hidden` tinyint(1) NOT NULL DEFAULT '0',
  `contact` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `image_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `books_user_id_foreign` (`user_id`),
  KEY `books_status_type_created_at_index` (`status`,`type`,`created_at`),
  CONSTRAINT `books_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `books`
--

LOCK TABLES `books` WRITE;
/*!40000 ALTER TABLE `books` DISABLE KEYS */;
INSERT INTO `books` VALUES (1,3,'Khoa học máy tính','kim dung',NULL,'used',NULL,'giveaway','available',0,NULL,'2026-11-29 15:53:05','2026-11-29 15:53:05',NULL),(2,16,'d',NULL,NULL,'new',NULL,'sale','available',1,NULL,'2026-12-18 10:05:16','2026-12-18 10:05:26',NULL),(3,16,'fg',NULL,NULL,'used',NULL,'sale','available',1,'dddddddddđ','2026-12-18 10:05:37','2026-12-18 10:05:50',NULL);
/*!40000 ALTER TABLE `books` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('hoi-dap-khoa-cache-356a192b7913b04c54574d18c28d46e6395428ab','i:2;',1796978958),('hoi-dap-khoa-cache-356a192b7913b04c54574d18c28d46e6395428ab:timer','i:1796978958;',1796978958),('hoi-dap-khoa-cache-5c785c036466adea360111aa28563bfd556b5fba','i:1;',1797612199),('hoi-dap-khoa-cache-5c785c036466adea360111aa28563bfd556b5fba:timer','i:1797612199;',1797612199),('hoi-dap-khoa-cache-77de68daecd823babbb58edb1c8e14d7106e83bb','i:7;',1796288889),('hoi-dap-khoa-cache-77de68daecd823babbb58edb1c8e14d7106e83bb:timer','i:1796288889;',1796288889),('hoi-dap-khoa-cache-admin@forum.com|127.0.0.1','i:1;',1797613932),('hoi-dap-khoa-cache-admin@forum.com|127.0.0.1:timer','i:1797613932;',1797613932),('hoi-dap-khoa-cache-an@gmail.com|127.0.0.1','i:1;',1795692836),('hoi-dap-khoa-cache-an@gmail.com|127.0.0.1:timer','i:1795692836;',1795692836),('hoi-dap-khoa-cache-answers1574bddb75c78a6fd2251d61e2993b5146201319','i:1;',1797614857),('hoi-dap-khoa-cache-answers1574bddb75c78a6fd2251d61e2993b5146201319:timer','i:1797614857;',1797614857),('hoi-dap-khoa-cache-answersf1abd670358e036c31296e66b3b66c382ac00812','i:1;',1797610943),('hoi-dap-khoa-cache-answersf1abd670358e036c31296e66b3b66c382ac00812:timer','i:1797610943;',1797610943),('hoi-dap-khoa-cache-books1574bddb75c78a6fd2251d61e2993b5146201319','i:3;',1797613552),('hoi-dap-khoa-cache-books1574bddb75c78a6fd2251d61e2993b5146201319:timer','i:1797613552;',1797613552),('hoi-dap-khoa-cache-f1abd670358e036c31296e66b3b66c382ac00812','i:1;',1796975039),('hoi-dap-khoa-cache-f1abd670358e036c31296e66b3b66c382ac00812:timer','i:1796975039;',1796975039),('hoi-dap-khoa-cache-forum-vote-burst:1','i:1;',1797615361),('hoi-dap-khoa-cache-forum-vote-burst:1:timer','i:1797615361;',1797615361),('hoi-dap-khoa-cache-forum-vote-burst:15','i:1;',1797612021),('hoi-dap-khoa-cache-forum-vote-burst:15:timer','i:1797612021;',1797612021),('hoi-dap-khoa-cache-forum-vote-burst:16','i:1;',1797616624),('hoi-dap-khoa-cache-forum-vote-burst:16:timer','i:1797616624;',1797616624),('hoi-dap-khoa-cache-forum-vote-burst:2','i:1;',1797616327),('hoi-dap-khoa-cache-forum-vote-burst:2:timer','i:1797616327;',1797616327),('hoi-dap-khoa-cache-forum-vote-burst:3','i:4;',1797615623),('hoi-dap-khoa-cache-forum-vote-burst:3:timer','i:1797615622;',1797615622),('hoi-dap-khoa-cache-forum-vote:1','i:2;',1797618467),('hoi-dap-khoa-cache-forum-vote:1:timer','i:1797618467;',1797618467),('hoi-dap-khoa-cache-forum-vote:15','i:3;',1797614464),('hoi-dap-khoa-cache-forum-vote:15:timer','i:1797614464;',1797614464),('hoi-dap-khoa-cache-forum-vote:16','i:13;',1797617342),('hoi-dap-khoa-cache-forum-vote:16:timer','i:1797617342;',1797617342),('hoi-dap-khoa-cache-forum-vote:2','i:1;',1797619867),('hoi-dap-khoa-cache-forum-vote:2:timer','i:1797619867;',1797619867),('hoi-dap-khoa-cache-forum-vote:3','i:4;',1797619162),('hoi-dap-khoa-cache-forum-vote:3:timer','i:1797619162;',1797619162),('hoi-dap-khoa-cache-friend-requestf1abd670358e036c31296e66b3b66c382ac00812','i:2;',1797618828),('hoi-dap-khoa-cache-friend-requestf1abd670358e036c31296e66b3b66c382ac00812:timer','i:1797618828;',1797618828),('hoi-dap-khoa-cache-ngocj@gmail.com|127.0.0.1','i:1;',1797612159),('hoi-dap-khoa-cache-ngocj@gmail.com|127.0.0.1:timer','i:1797612159;',1797612159),('hoi-dap-khoa-cache-questions77de68daecd823babbb58edb1c8e14d7106e83bb','i:1;',1797619391),('hoi-dap-khoa-cache-questions77de68daecd823babbb58edb1c8e14d7106e83bb:timer','i:1797619391;',1797619391),('hoi-dap-khoa-cache-questionsf1abd670358e036c31296e66b3b66c382ac00812','i:1;',1797615410),('hoi-dap-khoa-cache-questionsf1abd670358e036c31296e66b3b66c382ac00812:timer','i:1797615410;',1797615410),('hoi-dap-khoa-cache-test@forum.test|127.0.0.1','i:1;',1796233173),('hoi-dap-khoa-cache-test@forum.test|127.0.0.1:timer','i:1796233173;',1796233173),('hoi-dap-khoa-cache-votes1574bddb75c78a6fd2251d61e2993b5146201319','i:13;',1797617342),('hoi-dap-khoa-cache-votes1574bddb75c78a6fd2251d61e2993b5146201319:timer','i:1797617342;',1797617342),('hoi-dap-khoa-cache-votes356a192b7913b04c54574d18c28d46e6395428ab','i:2;',1797618467),('hoi-dap-khoa-cache-votes356a192b7913b04c54574d18c28d46e6395428ab:timer','i:1797618467;',1797618467),('hoi-dap-khoa-cache-votes77de68daecd823babbb58edb1c8e14d7106e83bb','i:4;',1797619162),('hoi-dap-khoa-cache-votes77de68daecd823babbb58edb1c8e14d7106e83bb:timer','i:1797619162;',1797619162),('hoi-dap-khoa-cache-votesda4b9237bacccdf19c0760cab7aec4a8359010b0','i:1;',1797619867),('hoi-dap-khoa-cache-votesda4b9237bacccdf19c0760cab7aec4a8359010b0:timer','i:1797619867;',1797619867),('hoi-dap-khoa-cache-votesf1abd670358e036c31296e66b3b66c382ac00812','i:4;',1797614462),('hoi-dap-khoa-cache-votesf1abd670358e036c31296e66b3b66c382ac00812:timer','i:1797614462;',1797614462);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` int NOT NULL,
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
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `comments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `commentable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `commentable_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_hidden` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `comments_commentable_type_commentable_id_index` (`commentable_type`,`commentable_id`),
  KEY `comments_user_id_foreign` (`user_id`),
  CONSTRAINT `comments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments`
--

LOCK TABLES `comments` WRITE;
/*!40000 ALTER TABLE `comments` DISABLE KEYS */;
/*!40000 ALTER TABLE `comments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `direct_messages`
--

DROP TABLE IF EXISTS `direct_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `direct_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `sender_id` bigint unsigned NOT NULL,
  `receiver_id` bigint unsigned NOT NULL,
  `body` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `is_hidden` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `direct_messages_sender_id_receiver_id_index` (`sender_id`,`receiver_id`),
  KEY `direct_messages_receiver_id_read_at_index` (`receiver_id`,`read_at`),
  KEY `direct_messages_created_at_index` (`created_at`),
  CONSTRAINT `direct_messages_receiver_id_foreign` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `direct_messages_sender_id_foreign` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `direct_messages`
--

LOCK TABLES `direct_messages` WRITE;
/*!40000 ALTER TABLE `direct_messages` DISABLE KEYS */;
INSERT INTO `direct_messages` VALUES (1,3,4,'hello','2026-11-29 14:02:30','2026-11-29 13:56:43','2026-11-29 14:02:30',0),(2,4,3,'lo','2026-11-29 14:46:33','2026-11-29 14:02:33','2026-11-29 14:46:33',0),(3,4,3,'chào','2026-11-29 15:19:19','2026-11-29 14:47:34','2026-11-29 15:19:19',0),(4,4,3,'chỗ này có nhiều lỗi nè','2026-11-29 15:19:19','2026-11-29 14:47:52','2026-11-29 15:19:19',0),(5,4,3,'Chỗ nào nhiều lỗi nè','2026-12-18 11:16:26','2026-11-29 15:20:54','2026-12-18 11:16:26',0),(6,4,3,'chỗ này có nhiều lỗi nè','2026-12-18 11:16:26','2026-11-29 15:21:31','2026-12-18 11:16:26',0),(7,1,15,'chào em, anh thấy em rất có tiềm năng, nạp cho anh 2 củ đi','2026-12-11 07:42:47','2026-12-11 07:37:48','2026-12-11 07:42:47',0),(8,15,1,'nạp cái cc','2026-12-11 07:49:24','2026-12-11 07:42:59','2026-12-11 07:49:24',0);
/*!40000 ALTER TABLE `direct_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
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
-- Table structure for table `friendships`
--

DROP TABLE IF EXISTS `friendships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `friendships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `friend_id` bigint unsigned NOT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `friendships_user_id_friend_id_unique` (`user_id`,`friend_id`),
  KEY `friendships_user_id_status_index` (`user_id`,`status`),
  KEY `friendships_friend_id_status_index` (`friend_id`,`status`),
  CONSTRAINT `friendships_friend_id_foreign` FOREIGN KEY (`friend_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `friendships_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `friendships`
--

LOCK TABLES `friendships` WRITE;
/*!40000 ALTER TABLE `friendships` DISABLE KEYS */;
INSERT INTO `friendships` VALUES (3,15,1,'accepted','2026-12-18 10:33:48','2026-12-18 10:34:38'),(4,15,16,'accepted','2026-12-18 10:33:52','2026-12-18 10:34:14');
/*!40000 ALTER TABLE `friendships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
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
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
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
  `migration` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=33 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000000_create_forum_tables',1),(5,'2026_02_01_000000_add_indexes_and_views',1),(6,'2026_03_01_000000_add_profile_fields_to_users',1),(7,'2026_03_01_000001_create_books_table',1),(8,'2026_03_01_000002_add_academic_year_to_users',1),(9,'2026_03_01_000003_normalize_graduation_experience',1),(10,'2026_11_06_000000_add_image_path_to_books_table',1),(11,'2026_11_10_000000_normalize_accepted_answers_and_reputation_relations',1),(12,'2026_11_10_000001_allow_optional_question_subjects_and_attachments',1),(13,'2026_11_10_000002_add_post_type_to_questions_table',1),(14,'2026_11_28_000000_create_bookmarks_table',2),(15,'2026_11_29_000000_create_notifications_table',3),(16,'2026_11_29_000001_add_pinned_and_anonymous_to_questions_table',4),(17,'2026_11_29_000002_create_direct_messages_table',5),(18,'2026_11_29_000003_create_friendships_table',6),(19,'2026_12_02_000000_sync_scores_after_removing_yes_no',7),(20,'2026_12_02_100000_create_audit_logs_and_user_blocks_tables',8),(21,'2026_12_03_000001_add_hidden_state_to_direct_messages',9),(22,'2026_12_03_000002_exclude_suspicious_votes_from_scores',9),(23,'2026_12_03_000003_add_accepted_at_to_questions',9),(24,'2026_12_03_000004_create_moderation_appeals_table',9),(25,'2026_12_03_000005_add_vote_suspicion_reasons',10),(26,'2026_12_11_000001_track_assigned_account_roles',11),(27,'2026_12_11_000002_expand_question_text_columns',12),(28,'2026_12_14_000001_fix_top_contributors_accepted_count',13),(29,'2026_12_15_000001_sync_reputation_for_updated_point_rules',13),(30,'2026_12_15_000002_add_is_hidden_to_books_table',13),(31,'2026_12_15_000003_add_original_name_to_question_media_table',13),(32,'2026_12_18_000001_create_question_views_table',14);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `moderation_appeals`
--

DROP TABLE IF EXISTS `moderation_appeals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `moderation_appeals` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `moderation_log_id` bigint unsigned DEFAULT NULL,
  `appealable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `appealable_id` bigint unsigned NOT NULL,
  `reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `handled_by` bigint unsigned DEFAULT NULL,
  `decision_reason` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `moderation_appeals_user_id_foreign` (`user_id`),
  KEY `moderation_appeals_moderation_log_id_foreign` (`moderation_log_id`),
  KEY `moderation_appeals_appealable_type_appealable_id_index` (`appealable_type`,`appealable_id`),
  KEY `moderation_appeals_handled_by_foreign` (`handled_by`),
  KEY `moderation_appeals_status_created_at_index` (`status`,`created_at`),
  CONSTRAINT `moderation_appeals_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `moderation_appeals_moderation_log_id_foreign` FOREIGN KEY (`moderation_log_id`) REFERENCES `audit_logs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `moderation_appeals_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `moderation_appeals`
--

LOCK TABLES `moderation_appeals` WRITE;
/*!40000 ALTER TABLE `moderation_appeals` DISABLE KEYS */;
/*!40000 ALTER TABLE `moderation_appeals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES ('019843d2-28d6-4687-a8c2-0f7021d3cedc','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Gi\\u1edbi Thi\\u1ec7u B\\u1ea3n Th\\u00e2n\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/29\"}','2026-12-18 11:02:20','2026-12-02 17:28:51','2026-12-18 11:02:20'),('0547a0a4-6a04-42f7-b819-898c484bf769','App\\Notifications\\AcceptedAnswerNotification','App\\Models\\User',16,'{\"type\":\"accepted\",\"title\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi c\\u1ee7a b\\u1ea1n \\u0111\\u01b0\\u1ee3c ch\\u1ea5p nh\\u1eadn! (+10 \\u0111i\\u1ec3m)\",\"message\":\"Nguy\\u1ec5n Nam \\u0111\\u00e3 \\u0111\\u00e1nh d\\u1ea5u c\\u00e2u tr\\u1ea3 l\\u1eddi c\\u1ee7a b\\u1ea1n l\\u00e0 c\\u00e2u tr\\u1ea3 l\\u1eddi \\u0111\\u00fang cho \\\"Github l\\u00e0 g\\u00ec ?\\\"\",\"user_id\":15,\"user_name\":\"Nguy\\u1ec5n Nam\",\"user_avatar\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/avatars\\/AF9T1NsGL2tmaoRJ0f5IlVRCLwz7ZcGYFI93ehE9.jpg\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/31#answer-39\",\"question_id\":31,\"answer_id\":39}','2026-12-18 10:34:22','2026-12-18 10:29:26','2026-12-18 10:34:22'),('055131de-c55b-4063-a915-9a79b3197da0','App\\Notifications\\ForumActivityNotification','App\\Models\\User',1,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"TCP kh\\u00e1c UDP \\u1edf \\u0111i\\u1ec3m n\\u00e0o?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/18\"}','2026-12-18 10:27:57','2026-12-18 10:09:04','2026-12-18 10:27:57'),('0f9c7ed5-6dc9-46a0-ab95-579f268d3d86','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Kh\\u00e1c nhau gi\\u1eefa INNER JOIN v\\u00e0 LEFT JOIN l\\u00e0 g\\u00ec?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/1\"}','2026-12-18 11:02:20','2026-12-18 10:54:00','2026-12-18 11:02:20'),('117eec52-a95d-4b6b-bd35-ee479680fedc','App\\Notifications\\FriendRequestNotification','App\\Models\\User',1,'{\"type\":\"friend_request\",\"title\":\"L\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n m\\u1edbi\",\"message\":\"Nguy\\u1ec5n Nam \\u0111\\u00e3 g\\u1eedi cho b\\u1ea1n m\\u1ed9t l\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n.\",\"user_id\":15,\"user_name\":\"Nguy\\u1ec5n Nam\",\"user_avatar\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/avatars\\/AF9T1NsGL2tmaoRJ0f5IlVRCLwz7ZcGYFI93ehE9.jpg\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/friends?tab=requests\"}',NULL,'2026-12-18 10:33:48','2026-12-18 10:33:48'),('230c0be9-01bf-45c5-8298-eb70a130de32','App\\Notifications\\ForumActivityNotification','App\\Models\\User',2,'{\"type\":\"moderation_report\",\"title\":\"C\\u00f3 b\\u00e1o c\\u00e1o vi ph\\u1ea1m m\\u1edbi (B\\u00e0i vi\\u1ebft)\",\"message\":\"N\\u1ed9i dung \\\"eeeeeeeeeeeeeee\\\" b\\u1ecb b\\u00e1o c\\u00e1o: daaaaa\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/moderation\"}','2026-12-18 10:55:43','2026-12-11 08:04:42','2026-12-18 10:55:43'),('2b3e087b-c095-4e1c-867c-14b5d8c6d2b7','App\\Notifications\\ForumActivityNotification','App\\Models\\User',10,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"C\\u00e1ch ch\\u1ed1ng SQL injection khi d\\u00f9ng PHP?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/11\"}',NULL,'2026-12-18 10:39:46','2026-12-18 10:39:46'),('2cb599d9-3865-4af0-be88-6fe2c528fc2f','App\\Notifications\\ForumActivityNotification','App\\Models\\User',15,'{\"type\":\"content_removed\",\"title\":\"B\\u00e0i vi\\u1ebft c\\u1ee7a b\\u1ea1n b\\u1ecb \\u1ea9n do vi ph\\u1ea1m\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"eeeeeeeeeeeeeee\\\" \\u0111\\u00e3 b\\u1ecb ki\\u1ec3m duy\\u1ec7t vi\\u00ean \\u1ea9n v\\u00e0 tr\\u1eeb 20 \\u0111i\\u1ec3m uy t\\u00edn.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/appeals\"}','2026-12-18 09:18:58','2026-12-11 08:04:47','2026-12-18 09:18:58'),('38f5795a-d386-4697-8c11-84b2838bc2ef','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"6\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/35\"}','2026-12-18 11:02:20','2026-12-18 10:55:00','2026-12-18 11:02:20'),('3b1d491f-5bfb-470f-aee7-79e9c14cb119','App\\Notifications\\NewAnswerNotification','App\\Models\\User',3,'{\"type\":\"answer\",\"title\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi m\\u1edbi cho b\\u00e0i vi\\u1ebft c\\u1ee7a b\\u1ea1n\",\"message\":\"Nguy\\u1ec5n Nam \\u0111\\u00e3 tr\\u1ea3 l\\u1eddi c\\u00e2u h\\u1ecfi: \\\"Kh\\u00e1c nhau gi\\u1eefa INNER JOIN v\\u00e0 LEFT JOIN l\\u00e0 g\\u00ec?\\\"\",\"user_id\":15,\"user_name\":\"Nguy\\u1ec5n Nam\",\"user_avatar\":null,\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/1#answer-38\",\"question_id\":1,\"answer_id\":38}','2026-12-18 11:02:20','2026-12-18 09:21:23','2026-12-18 11:02:20'),('3e92be29-cc7d-41b0-a873-33fe5edd7c98','App\\Notifications\\ForumActivityNotification','App\\Models\\User',1,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"TCP kh\\u00e1c UDP \\u1edf \\u0111i\\u1ec3m n\\u00e0o?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/18\"}','2026-12-18 10:28:08','2026-12-18 09:39:21','2026-12-18 10:28:08'),('40bebc2e-d250-4c7b-901b-181c8c47c429','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Kh\\u00e1c nhau gi\\u1eefa INNER JOIN v\\u00e0 LEFT JOIN l\\u00e0 g\\u00ec?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/1\"}','2026-12-18 11:02:20','2026-12-02 17:28:53','2026-12-18 11:02:20'),('46b3c74a-11be-4b2f-8ee5-a37ded2086cf','App\\Notifications\\ForumActivityNotification','App\\Models\\User',15,'{\"type\":\"content_restored\",\"title\":\"B\\u00e0i vi\\u1ebft c\\u1ee7a b\\u1ea1n \\u0111\\u00e3 \\u0111\\u01b0\\u1ee3c kh\\u00f4i ph\\u1ee5c\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"eeeeeeeeeeeeeee\\\" \\u0111\\u00e3 \\u0111\\u01b0\\u1ee3c kh\\u00f4i ph\\u1ee5c; 20 \\u0111i\\u1ec3m uy t\\u00edn b\\u1ecb tr\\u1eeb \\u0111\\u00e3 \\u0111\\u01b0\\u1ee3c ho\\u00e0n l\\u1ea1i.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/30\"}','2026-12-18 10:35:32','2026-12-18 10:34:45','2026-12-18 10:35:32'),('4fb5b940-e2b4-452d-b7c0-763ffb52b308','App\\Notifications\\FriendAcceptedNotification','App\\Models\\User',15,'{\"type\":\"friend_accepted\",\"title\":\"\\u0110\\u00e3 ch\\u1ea5p nh\\u1eadn l\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n\",\"message\":\"Qu\\u1ea3n tr\\u1ecb \\u0111\\u00e3 \\u0111\\u1ed3ng \\u00fd l\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n. Gi\\u1edd \\u0111\\u00e2y hai b\\u1ea1n \\u0111\\u00e3 l\\u00e0 b\\u1ea1n b\\u00e8!\",\"user_id\":1,\"user_name\":\"Qu\\u1ea3n tr\\u1ecb\",\"user_avatar\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/avatars\\/zGZEZ2gYcw6z7IPtnWtaicBLyvOU4xXQExSozqtR.jpg\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/users\\/1\"}','2026-12-18 10:35:32','2026-12-18 10:34:38','2026-12-18 10:35:32'),('5145295a-c0d3-4856-8a22-64a6a240f0ae','App\\Notifications\\ForumActivityNotification','App\\Models\\User',1,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"TCP kh\\u00e1c UDP \\u1edf \\u0111i\\u1ec3m n\\u00e0o?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/18\"}',NULL,'2026-12-18 10:40:14','2026-12-18 10:40:14'),('587378a5-5d2d-484c-afec-b951696f8a69','App\\Notifications\\FriendRequestNotification','App\\Models\\User',3,'{\"type\":\"friend_request\",\"title\":\"L\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n m\\u1edbi\",\"message\":\"Nguy\\u1ec5n Nam \\u0111\\u00e3 g\\u1eedi cho b\\u1ea1n m\\u1ed9t l\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n.\",\"user_id\":15,\"user_name\":\"Nguy\\u1ec5n Nam\",\"user_avatar\":null,\"url\":\"http:\\/\\/127.0.0.1:8000\\/friends?tab=requests\"}','2026-12-18 11:02:20','2026-12-18 09:23:16','2026-12-18 11:02:20'),('5ff3f6b0-2f01-4b3b-94a0-3f9771e67abe','App\\Notifications\\NewAnswerNotification','App\\Models\\User',15,'{\"type\":\"answer\",\"title\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi m\\u1edbi cho b\\u00e0i vi\\u1ebft c\\u1ee7a b\\u1ea1n\",\"message\":\"Ng\\u1ecdc \\u0111\\u00e3 tr\\u1ea3 l\\u1eddi c\\u00e2u h\\u1ecfi: \\\"Github l\\u00e0 g\\u00ec ?\\\"\",\"user_id\":16,\"user_name\":\"Ng\\u1ecdc\",\"user_avatar\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/avatars\\/siBxIhzatgTjeaF698IttPKVQPqDh0dlOzaegDGy.png\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/31#answer-39\",\"question_id\":31,\"answer_id\":39}','2026-12-18 10:33:26','2026-12-18 10:26:37','2026-12-18 10:33:26'),('6fc09ed1-dbc6-46eb-83fe-059061d9d3b1','App\\Notifications\\ForumActivityNotification','App\\Models\\User',5,'{\"type\":\"reputation_up\",\"title\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+10 \\u0111i\\u1ec3m)\",\"message\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi \\\"N\\u00ean t\\u00e1ch ph\\u1ea7n x\\u1eed l\\u00fd n\\u00e0y th\\u00e0nh t\\u1eebng b\\u01b0\\u1edbc \\u0111\\u1ec3 d\\u1ec5...\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/3#answer-3\"}',NULL,'2026-12-02 17:33:27','2026-12-02 17:33:27'),('73fcaaac-936e-4a9b-be2e-eaf9448d8fbb','App\\Notifications\\ForumActivityNotification','App\\Models\\User',1,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"S\\u1ef1 kh\\u00e1c nhau gi\\u1eefa GET v\\u00e0 POST?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/12\"}',NULL,'2026-12-18 10:39:51','2026-12-18 10:39:51'),('74c38bc6-3ca2-482c-91cc-44a07d4287e0','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+10 \\u0111i\\u1ec3m)\",\"message\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi \\\"B\\u1ea1n c\\u00f3 th\\u1ec3 b\\u1eaft \\u0111\\u1ea7u b\\u1eb1ng c\\u00e1ch ki\\u1ec3m tra t\\u00e0i li\\u1ec7...\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/22#answer-37\"}','2026-12-02 17:10:55','2026-12-02 17:10:20','2026-12-02 17:10:55'),('79ea214c-2128-4c2f-8e67-b9f060d15938','App\\Notifications\\ForumActivityNotification','App\\Models\\User',15,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Github l\\u00e0 g\\u00ec ?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/31\"}',NULL,'2026-12-18 10:39:23','2026-12-18 10:39:23'),('7a88a55d-c6f9-4ae8-a17a-4799ea085814','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Kh\\u00e1c nhau gi\\u1eefa INNER JOIN v\\u00e0 LEFT JOIN l\\u00e0 g\\u00ec?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/1\"}','2026-12-18 11:02:20','2026-12-18 10:09:13','2026-12-18 11:02:20'),('81d040af-f2aa-475d-ab9d-dbadaa231d5f','App\\Notifications\\ForumActivityNotification','App\\Models\\User',6,'{\"type\":\"reputation_deducted\",\"title\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi b\\u1ecb b\\u1ecf ch\\u1ea5p nh\\u1eadn (\\u221215 \\u0111i\\u1ec3m)\",\"message\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi c\\u1ee7a b\\u1ea1n cho \\\"Thu\\u1eadt to\\u00e1n t\\u00ecm ki\\u1ebfm nh\\u1ecb ph\\u00e2n c\\u00f3 \\u0111i\\u1ec1u ki\\u1ec7n g\\u00ec?\\\" kh\\u00f4ng c\\u00f2n \\u0111\\u01b0\\u1ee3c \\u0111\\u00e1nh d\\u1ea5u l\\u00e0 \\u0111\\u00e1p \\u00e1n chu\\u1ea9n.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/9#answer-12\"}',NULL,'2026-12-02 17:39:21','2026-12-02 17:39:21'),('a0213561-69e3-43b0-bf6c-5f5de54c43a5','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"5\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/34\"}','2026-12-18 11:02:20','2026-12-18 10:55:02','2026-12-18 11:02:20'),('a1511031-7261-40f4-9645-a1c290b7f419','App\\Notifications\\ForumActivityNotification','App\\Models\\User',15,'{\"type\":\"reported\",\"title\":\"B\\u00e0i vi\\u1ebft c\\u1ee7a b\\u1ea1n v\\u1eeba b\\u1ecb b\\u00e1o c\\u00e1o\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"eeeeeeeeeeeeeee\\\" b\\u1ecb b\\u00e1o c\\u00e1o v\\u1edbi l\\u00fd do: daaaaa\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/30\"}','2026-12-18 09:19:06','2026-12-11 08:04:42','2026-12-18 09:19:06'),('a2c33db7-cb03-4b8f-9449-3564ae3cd6f2','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Kh\\u00e1c nhau gi\\u1eefa INNER JOIN v\\u00e0 LEFT JOIN l\\u00e0 g\\u00ec?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/1\"}','2026-12-18 11:02:20','2026-12-18 09:21:04','2026-12-18 11:02:20'),('a8026ce6-0754-4a37-9fd2-737efa6dc281','App\\Notifications\\ForumActivityNotification','App\\Models\\User',15,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Github l\\u00e0 g\\u00ec ?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/31\"}',NULL,'2026-12-18 10:51:07','2026-12-18 10:51:07'),('b0d7f62b-6a0e-42fb-b222-d32af699b4d6','App\\Notifications\\FriendRequestNotification','App\\Models\\User',16,'{\"type\":\"friend_request\",\"title\":\"L\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n m\\u1edbi\",\"message\":\"Nguy\\u1ec5n Nam \\u0111\\u00e3 g\\u1eedi cho b\\u1ea1n m\\u1ed9t l\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n.\",\"user_id\":15,\"user_name\":\"Nguy\\u1ec5n Nam\",\"user_avatar\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/avatars\\/AF9T1NsGL2tmaoRJ0f5IlVRCLwz7ZcGYFI93ehE9.jpg\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/friends?tab=requests\"}','2026-12-18 10:34:22','2026-12-18 10:33:52','2026-12-18 10:34:22'),('b36a6ef6-8e75-4c2d-832c-c8eec35e9e59','App\\Notifications\\ForumActivityNotification','App\\Models\\User',15,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Github l\\u00e0 g\\u00ec ?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/31\"}','2026-12-18 10:33:26','2026-12-18 10:27:47','2026-12-18 10:33:26'),('b396f65f-b7ba-4537-880f-c126f9cd8856','App\\Notifications\\ForumActivityNotification','App\\Models\\User',15,'{\"type\":\"role_changed\",\"title\":\"Vai tr\\u00f2 t\\u00e0i kho\\u1ea3n c\\u1ee7a b\\u1ea1n \\u0111\\u00e3 \\u0111\\u01b0\\u1ee3c c\\u1eadp nh\\u1eadt\",\"message\":\"Qu\\u1ea3n tr\\u1ecb vi\\u00ean \\u0111\\u00e3 c\\u1eadp nh\\u1eadt vai tr\\u00f2 c\\u1ee7a b\\u1ea1n t\\u1eeb Ch\\u01b0a g\\u00e1n sang Sinh vi\\u00ean.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/users\\/15\"}','2026-12-18 09:19:09','2026-12-11 07:57:30','2026-12-18 09:19:09'),('b67e40b3-9905-45ec-9e32-9c8843f165d6','App\\Notifications\\AcceptedAnswerNotification','App\\Models\\User',6,'{\"type\":\"accepted\",\"title\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi c\\u1ee7a b\\u1ea1n \\u0111\\u01b0\\u1ee3c ch\\u1ea5p nh\\u1eadn! (+15 \\u0111i\\u1ec3m)\",\"message\":\"Sinh vi\\u00ean A \\u0111\\u00e3 \\u0111\\u00e1nh d\\u1ea5u c\\u00e2u tr\\u1ea3 l\\u1eddi c\\u1ee7a b\\u1ea1n l\\u00e0 c\\u00e2u tr\\u1ea3 l\\u1eddi \\u0111\\u00fang cho \\\"Thu\\u1eadt to\\u00e1n t\\u00ecm ki\\u1ebfm nh\\u1ecb ph\\u00e2n c\\u00f3 \\u0111i\\u1ec1u ki\\u1ec7...\\\"\",\"user_id\":3,\"user_name\":\"Sinh vi\\u00ean A\",\"user_avatar\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/avatars\\/v69Jy0gqbnVX990uxhtf1QBmsP3036rQIgYPXfvr.png\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/9#answer-12\",\"question_id\":9,\"answer_id\":12}',NULL,'2026-12-02 17:39:24','2026-12-02 17:39:24'),('c2f02fe3-ea91-4406-8251-7fd7540e8b76','App\\Notifications\\ForumActivityNotification','App\\Models\\User',15,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"eeeeeeeeeeeeeee\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/30\"}','2026-12-11 07:50:13','2026-12-11 07:49:18','2026-12-11 07:50:13'),('ccd8e724-1f9a-4583-9bdf-5d2b42ee2e11','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Thu\\u1eadt to\\u00e1n t\\u00ecm ki\\u1ebfm nh\\u1ecb ph\\u00e2n c\\u00f3 \\u0111i\\u1ec1u ki\\u1ec7n g\\u00ec?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/9\"}','2026-12-18 11:02:20','2026-12-18 10:53:51','2026-12-18 11:02:20'),('d33aca1d-0d08-4c67-9a71-5821a515dd46','App\\Notifications\\ForumActivityNotification','App\\Models\\User',11,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"L\\u00e0m th\\u1ebf n\\u00e0o t\\u1ed1i \\u01b0u truy v\\u1ea5n c\\u00f3 nhi\\u1ec1u JOIN?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/19\"}',NULL,'2026-12-18 10:09:02','2026-12-18 10:09:02'),('db9865f7-743b-497c-a9d8-320f1c076ee9','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"content_restored\",\"title\":\"B\\u00e0i vi\\u1ebft c\\u1ee7a b\\u1ea1n \\u0111\\u00e3 \\u0111\\u01b0\\u1ee3c kh\\u00f4i ph\\u1ee5c\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Gi\\u1edbi thi\\u1ec7u B\\u1ea3n Th\\u00e2n\\\" \\u0111\\u00e3 \\u0111\\u01b0\\u1ee3c ki\\u1ec3m duy\\u1ec7t vi\\u00ean m\\u1edf hi\\u1ec3n th\\u1ecb tr\\u1edf l\\u1ea1i.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/28\"}','2026-12-18 11:02:20','2026-12-11 07:34:55','2026-12-18 11:02:20'),('e63ad2b4-834e-4f96-ac95-ec48b044995d','App\\Notifications\\ForumActivityNotification','App\\Models\\User',2,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"C\\u00e1ch c\\u00e0i \\u0111\\u1eb7t PHP tr\\u00ean Windows?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/3\"}','2026-12-18 10:55:43','2026-12-03 08:09:33','2026-12-18 10:55:43'),('f4f48ac2-ac11-479f-a4f1-5bb43b24a61a','App\\Notifications\\ForumActivityNotification','App\\Models\\User',15,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Github l\\u00e0 g\\u00ec ?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/31\"}','2026-12-18 10:33:26','2026-12-18 10:26:10','2026-12-18 10:33:26'),('f5c4bf0f-dcd1-4bcd-a339-511de912cb91','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Chu\\u1ea9n h\\u00f3a d\\u1eef li\\u1ec7u \\u0111\\u1ebfn d\\u1ea1ng chu\\u1ea9n 3NF nh\\u01b0 th\\u1ebf...\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/2\"}','2026-12-18 11:02:20','2026-12-18 10:53:39','2026-12-18 11:02:20'),('f6a9aa95-43aa-4863-bfb5-febba4b05776','App\\Notifications\\FriendAcceptedNotification','App\\Models\\User',15,'{\"type\":\"friend_accepted\",\"title\":\"\\u0110\\u00e3 ch\\u1ea5p nh\\u1eadn l\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n\",\"message\":\"Ng\\u1ecdc \\u0111\\u00e3 \\u0111\\u1ed3ng \\u00fd l\\u1eddi m\\u1eddi k\\u1ebft b\\u1ea1n. Gi\\u1edd \\u0111\\u00e2y hai b\\u1ea1n \\u0111\\u00e3 l\\u00e0 b\\u1ea1n b\\u00e8!\",\"user_id\":16,\"user_name\":\"Ng\\u1ecdc\",\"user_avatar\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/avatars\\/siBxIhzatgTjeaF698IttPKVQPqDh0dlOzaegDGy.png\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/users\\/16\"}','2026-12-18 10:35:32','2026-12-18 10:34:14','2026-12-18 10:35:32'),('ff1c3678-92c4-4342-9db5-4b3586fa7ecb','App\\Notifications\\ForumActivityNotification','App\\Models\\User',3,'{\"type\":\"reputation_up\",\"title\":\"B\\u00e0i vi\\u1ebft \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn l\\u00ean (+5 \\u0111i\\u1ec3m)\",\"message\":\"B\\u00e0i vi\\u1ebft \\\"Kh\\u00e1c nhau gi\\u1eefa INNER JOIN v\\u00e0 LEFT JOIN l\\u00e0 g\\u00ec?\\\" v\\u1eeba nh\\u1eadn \\u0111\\u01b0\\u1ee3c b\\u00ecnh ch\\u1ecdn h\\u1eefu \\u00edch.\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/1\"}','2026-12-18 11:02:20','2026-12-02 17:33:02','2026-12-18 11:02:20'),('ff4bcf22-7969-4296-9218-107d76b41291','App\\Notifications\\AcceptedAnswerNotification','App\\Models\\User',6,'{\"type\":\"accepted\",\"title\":\"C\\u00e2u tr\\u1ea3 l\\u1eddi c\\u1ee7a b\\u1ea1n \\u0111\\u01b0\\u1ee3c ch\\u1ea5p nh\\u1eadn! (+15 \\u0111i\\u1ec3m)\",\"message\":\"Sinh vi\\u00ean A \\u0111\\u00e3 \\u0111\\u00e1nh d\\u1ea5u c\\u00e2u tr\\u1ea3 l\\u1eddi c\\u1ee7a b\\u1ea1n l\\u00e0 c\\u00e2u tr\\u1ea3 l\\u1eddi \\u0111\\u00fang cho \\\"Thu\\u1eadt to\\u00e1n t\\u00ecm ki\\u1ebfm nh\\u1ecb ph\\u00e2n c\\u00f3 \\u0111i\\u1ec1u ki\\u1ec7...\\\"\",\"user_id\":3,\"user_name\":\"Sinh vi\\u00ean A\",\"user_avatar\":\"http:\\/\\/127.0.0.1:8000\\/storage\\/avatars\\/v69Jy0gqbnVX990uxhtf1QBmsP3036rQIgYPXfvr.png\",\"url\":\"http:\\/\\/127.0.0.1:8000\\/questions\\/9#answer-12\",\"question_id\":9,\"answer_id\":12}',NULL,'2026-12-02 17:39:17','2026-12-02 17:39:17');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `question_media`
--

DROP TABLE IF EXISTS `question_media`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `question_media` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `mime_type` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `question_media_question_id_created_at_index` (`question_id`,`created_at`),
  CONSTRAINT `question_media_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `question_media`
--

LOCK TABLES `question_media` WRITE;
/*!40000 ALTER TABLE `question_media` DISABLE KEYS */;
INSERT INTO `question_media` VALUES (1,26,'questions/26/AoDhP701hvBcx660phwnuhAFoWlOGX38lzBXvlnL.png','image/png',NULL,'2026-11-29 09:14:28','2026-11-29 09:14:28'),(2,27,'questions/27/EipdHIf2gRjDCligtt8qtMIXioOxM3WLAounASRy.png','image/png',NULL,'2026-11-29 09:15:06','2026-11-29 09:15:06'),(3,28,'questions/28/LviBHYW69mrYyf4o1gzZUjLlWBJvnaUH4CoW7TNp.png','image/png',NULL,'2026-11-29 15:46:34','2026-11-29 15:46:34'),(4,29,'questions/29/TQpbLJUtMHlXBCY4Qu2wsanaEcNfiesDvmaa42Rd.png','image/png',NULL,'2026-11-29 15:51:26','2026-11-29 15:51:26'),(5,30,'questions/30/oSRydr1C25lKaR14GbeSYw0PQUiFD1XXyMMj3cll.mp4','video/mp4',NULL,'2026-12-11 07:31:27','2026-12-11 07:31:27'),(6,32,'questions/32/jxOXZr8ptIt4RfvMH2fZeTc4fEIA2nSS7C945OsO.jpg','image/jpeg','1797614057838_2061778867044005051_5330360069263099102_d0468e724bd4a6375bd988409aa93bbb.jpg','2026-12-18 10:35:50','2026-12-18 10:35:50'),(7,32,'questions/32/6Zhwq8aE8sruaqwk15dgNragiSGs5aZyCNIf0Jzi.jpg','image/jpeg','1797614108572_2061778867044005051_5330360069263099102_acc2c4d90c0be0afb1394ce58f7ca724.jpg','2026-12-18 10:35:50','2026-12-18 10:35:50'),(8,32,'questions/32/o1loQsoACiVDAGi3Ub8vcWR1BwKyMEyvpij3ysQm.jpg','image/jpeg','1797614108671_2061778867044005051_5330360069263099102_0359cebab1f2a8c1e661fd4bfd36a12b.jpg','2026-12-18 10:35:50','2026-12-18 10:35:50'),(9,32,'questions/32/LzzzNQ7PW4SdlxnGvSW0wRaLDcSzZGSwYn7uzAAn.pdf','application/pdf','20261209090910B_2026_12_Phancong_GV_Cham_nienluan_MMT_AN_2026_2027_cntt23b-cs.pdf','2026-12-18 10:35:50','2026-12-18 10:35:50'),(10,36,'questions/36/0uGxahe5VuZAdpQItnkJxTAgR48k97wlrb3PfORh.mp4','video/mp4','1797247450892_2061778867044005051_5330360069263099102.mp4','2026-12-18 11:34:42','2026-12-18 11:34:42');
/*!40000 ALTER TABLE `question_media` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `question_tag`
--

DROP TABLE IF EXISTS `question_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `question_tag` (
  `question_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`question_id`,`tag_id`),
  KEY `question_tag_tag_id_foreign` (`tag_id`),
  CONSTRAINT `question_tag_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `question_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `question_tag`
--

LOCK TABLES `question_tag` WRITE;
/*!40000 ALTER TABLE `question_tag` DISABLE KEYS */;
INSERT INTO `question_tag` VALUES (3,1),(4,1),(5,1),(8,1),(11,1),(6,2),(7,2),(9,2),(13,2),(14,2),(18,2),(1,3),(2,3),(9,3),(14,3),(16,3),(19,3),(21,3),(6,4),(7,4),(10,4),(12,4),(13,4),(15,4),(16,4),(21,4),(3,5),(8,5),(18,5),(4,6),(5,6),(10,6),(11,6),(12,6),(15,6),(19,6),(26,7),(27,7),(28,8),(29,8);
/*!40000 ALTER TABLE `question_tag` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `question_views`
--

DROP TABLE IF EXISTS `question_views`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `question_views` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `question_views_question_id_user_id_unique` (`question_id`,`user_id`),
  KEY `question_views_user_id_foreign` (`user_id`),
  CONSTRAINT `question_views_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `questions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `question_views_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=57 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `question_views`
--

LOCK TABLES `question_views` WRITE;
/*!40000 ALTER TABLE `question_views` DISABLE KEYS */;
INSERT INTO `question_views` VALUES (1,1,15,'2026-12-18 09:37:28','2026-12-18 09:37:28'),(2,2,15,'2026-12-18 09:37:56','2026-12-18 09:37:56'),(3,4,15,'2026-12-18 09:38:16','2026-12-18 09:38:16'),(4,11,15,'2026-12-18 09:38:52','2026-12-18 09:38:52'),(5,12,15,'2026-12-18 09:38:56','2026-12-18 09:38:56'),(6,13,15,'2026-12-18 09:39:01','2026-12-18 09:39:01'),(7,14,15,'2026-12-18 09:39:05','2026-12-18 09:39:05'),(8,15,15,'2026-12-18 09:39:09','2026-12-18 09:39:09'),(9,16,15,'2026-12-18 09:39:15','2026-12-18 09:39:15'),(10,18,15,'2026-12-18 09:39:19','2026-12-18 09:39:19'),(11,19,15,'2026-12-18 09:39:25','2026-12-18 09:39:25'),(12,21,15,'2026-12-18 09:39:29','2026-12-18 09:39:29'),(13,3,15,'2026-12-18 09:39:43','2026-12-18 09:39:43'),(14,5,15,'2026-12-18 09:40:41','2026-12-18 09:40:41'),(15,6,15,'2026-12-18 09:40:47','2026-12-18 09:40:47'),(16,7,15,'2026-12-18 09:40:51','2026-12-18 09:40:51'),(17,8,15,'2026-12-18 09:40:54','2026-12-18 09:40:54'),(18,9,15,'2026-12-18 09:41:02','2026-12-18 09:41:02'),(19,10,15,'2026-12-18 09:41:06','2026-12-18 09:41:06'),(21,4,16,'2026-12-18 10:06:33','2026-12-18 10:06:33'),(22,5,16,'2026-12-18 10:06:36','2026-12-18 10:06:36'),(23,6,16,'2026-12-18 10:06:40','2026-12-18 10:06:40'),(24,7,16,'2026-12-18 10:06:45','2026-12-18 10:06:45'),(25,8,16,'2026-12-18 10:06:48','2026-12-18 10:06:48'),(26,9,16,'2026-12-18 10:06:58','2026-12-18 10:06:58'),(27,10,16,'2026-12-18 10:07:04','2026-12-18 10:07:04'),(28,11,16,'2026-12-18 10:07:09','2026-12-18 10:07:09'),(29,12,16,'2026-12-18 10:07:12','2026-12-18 10:07:12'),(30,13,16,'2026-12-18 10:07:15','2026-12-18 10:07:15'),(31,14,16,'2026-12-18 10:07:25','2026-12-18 10:07:25'),(32,15,16,'2026-12-18 10:07:28','2026-12-18 10:07:28'),(33,16,16,'2026-12-18 10:07:32','2026-12-18 10:07:32'),(39,18,16,'2026-12-18 10:08:15','2026-12-18 10:08:15'),(40,19,16,'2026-12-18 10:08:22','2026-12-18 10:08:22'),(41,21,16,'2026-12-18 10:08:25','2026-12-18 10:08:25'),(42,1,16,'2026-12-18 10:09:17','2026-12-18 10:09:17'),(43,3,16,'2026-12-18 10:09:26','2026-12-18 10:09:26'),(44,31,16,'2026-12-18 10:26:45','2026-12-18 10:26:45'),(45,31,1,'2026-12-18 10:27:47','2026-12-18 10:27:47'),(46,5,3,'2026-12-18 10:38:55','2026-12-18 10:38:55'),(47,6,3,'2026-12-18 10:39:08','2026-12-18 10:39:08'),(48,31,3,'2026-12-18 10:39:20','2026-12-18 10:39:20'),(49,11,3,'2026-12-18 10:39:41','2026-12-18 10:39:41'),(50,12,3,'2026-12-18 10:39:52','2026-12-18 10:39:52'),(51,18,3,'2026-12-18 10:40:15','2026-12-18 10:40:15'),(52,31,2,'2026-12-18 10:51:17','2026-12-18 10:51:17'),(53,1,2,'2026-12-18 10:51:23','2026-12-18 10:51:23'),(55,2,16,'2026-12-18 10:53:54','2026-12-18 10:53:54');
/*!40000 ALTER TABLE `question_views` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `questions`
--

DROP TABLE IF EXISTS `questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `title` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `body` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `post_type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'question',
  `accepted_answer_id` bigint unsigned DEFAULT NULL,
  `view_count` int unsigned NOT NULL DEFAULT '0',
  `score` int NOT NULL DEFAULT '0',
  `is_pinned` tinyint(1) NOT NULL DEFAULT '0',
  `is_anonymous` tinyint(1) NOT NULL DEFAULT '0',
  `is_hidden` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `accepted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `questions_user_id_foreign` (`user_id`),
  KEY `questions_is_hidden_created_at_index` (`is_hidden`,`created_at`),
  KEY `questions_subject_id_is_hidden_index` (`subject_id`,`is_hidden`),
  KEY `questions_score_index` (`score`),
  KEY `questions_accepted_answer_same_question_foreign` (`id`,`accepted_answer_id`),
  KEY `questions_is_pinned_index` (`is_pinned`),
  KEY `questions_accepted_at_index` (`accepted_at`),
  FULLTEXT KEY `questions_title_body_fulltext` (`title`,`body`),
  CONSTRAINT `questions_accepted_answer_same_question_foreign` FOREIGN KEY (`id`, `accepted_answer_id`) REFERENCES `answers` (`question_id`, `id`),
  CONSTRAINT `questions_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`),
  CONSTRAINT `questions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `questions`
--

LOCK TABLES `questions` WRITE;
/*!40000 ALTER TABLE `questions` DISABLE KEYS */;
INSERT INTO `questions` VALUES (1,3,71,'Khác nhau giữa INNER JOIN và LEFT JOIN là gì?','Em chưa hiểu rõ khi nào dùng INNER JOIN và khi nào dùng LEFT JOIN, mong anh chị giải thích kèm ví dụ.','question',NULL,3,2,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:54:00',NULL),(2,3,71,'Chuẩn hóa dữ liệu đến dạng chuẩn 3NF như thế nào?','Em có một bảng đơn hàng chứa cả thông tin khách hàng, nên tách ra sao để đạt 3NF?','question',NULL,2,2,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:53:54',NULL),(3,2,56,'Cách cài đặt PHP trên Windows?','Em cần cài môi trường PHP để thực hành lập trình trên Windows.','question',NULL,2,1,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:09:26',NULL),(4,5,116,'Laravel middleware hoạt động như thế nào?','Middleware kiểm tra request ở những bước nào trước khi tới controller?','question',NULL,2,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:06:33',NULL),(5,10,56,'Khi nào nên dùng Eloquent relationship?','Em đang phân vân giữa truy vấn Eloquent và Query Builder cho quan hệ giữa các bảng.','question',NULL,3,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:38:55',NULL),(6,11,56,'Cách viết truy vấn tìm bản ghi trùng trong SQL?','Em muốn tìm các email bị trùng trong một bảng người dùng.','question',NULL,3,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:39:08',NULL),(7,5,129,'Phân biệt interface và abstract class trong Java','Trong bài tập Java, trường hợp nào nên chọn interface thay vì abstract class?','question',NULL,2,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:06:45',NULL),(8,1,129,'Subnet mask dùng để làm gì?','Em muốn hiểu cách subnet mask xác định phần mạng và phần host của địa chỉ IP.','question',NULL,2,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:06:48',NULL),(9,3,71,'Thuật toán tìm kiếm nhị phân có điều kiện gì?','Dữ liệu cần được tổ chức ra sao để áp dụng tìm kiếm nhị phân?','question',12,2,1,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:53:51','2026-12-02 17:39:24'),(10,11,129,'Làm sao tạo migration trong Laravel?','Em muốn thêm một cột mới vào bảng hiện có bằng migration.','question',NULL,2,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:07:04',NULL),(11,10,56,'Cách chống SQL injection khi dùng PHP?','Nên truyền tham số cho câu truy vấn như thế nào để an toàn?','question',NULL,3,1,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:39:45',NULL),(12,1,129,'Sự khác nhau giữa GET và POST?','Em cần chọn phương thức HTTP phù hợp cho form gửi dữ liệu.','question',NULL,3,1,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:39:52',NULL),(13,8,116,'Làm sao phân trang dữ liệu với Laravel?','Một trang danh sách có nhiều bản ghi thì nên triển khai pagination ra sao?','question',NULL,2,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:07:15',NULL),(14,6,129,'Khóa ngoại trong cơ sở dữ liệu có tác dụng gì?','Em muốn hiểu lợi ích của foreign key và các kiểu xóa liên đới.','question',NULL,2,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:07:25',NULL),(15,10,56,'Độ phức tạp O(n log n) thường gặp ở đâu?','Những thuật toán sắp xếp phổ biến nào có độ phức tạp này?','question',NULL,2,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:07:28',NULL),(16,2,129,'Java xử lý ngoại lệ như thế nào?','Em nên dùng try-catch và khai báo throws trong tình huống nào?','question',NULL,2,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:07:32',NULL),(18,1,71,'TCP khác UDP ở điểm nào?','Em cần so sánh hai giao thức này trong tình huống truyền dữ liệu thực tế.','question',NULL,3,3,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:40:15',NULL),(19,11,116,'Làm thế nào tối ưu truy vấn có nhiều JOIN?','Một truy vấn báo cáo đang chậm, em nên kiểm tra những yếu tố nào?','question',NULL,2,1,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:09:02',NULL),(21,5,116,'Cách thiết kế bảng lưu lịch sử thay đổi?','Em muốn lưu lại các lần cập nhật trạng thái của một bản ghi.','question',NULL,2,0,0,0,0,'2026-11-19 19:11:09','2026-12-18 10:08:25',NULL),(26,3,NULL,'sdadwswadas','ưdawdqdqadwqadaqdwdqadaa11111111111111111111111111111111111111111','question',NULL,0,0,0,0,1,'2026-11-29 09:14:28','2026-11-29 09:14:37',NULL),(27,3,NULL,'éefưeewđsffs','sfsfsfsfsfsfsfsfsfsfsfsfsfsfsfsfsfsfsfsfsssssssssssssssssssssssssssssssssssssssssssssssss','question',NULL,0,0,0,0,1,'2026-11-29 09:15:05','2026-11-29 09:15:13',NULL),(28,3,NULL,'Giới thiệu Bản Thân','Xin chào, tôi là sinh viên trường đại học đồng Tháp .','share',NULL,0,0,0,0,1,'2026-11-29 15:46:34','2026-12-11 08:03:18',NULL),(29,3,NULL,'Giới Thiệu Bản Thân','Xin chào, tôi là sinh viên trường đại học đông tháp.','share',NULL,0,1,0,0,1,'2026-11-29 15:51:26','2026-12-11 07:35:15',NULL),(30,15,NULL,'eeeeeeeeeeeeeee','eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee','share',NULL,0,0,0,0,1,'2026-12-11 07:31:27','2026-12-18 10:35:22',NULL),(31,15,NULL,'Github là gì ?','Cho mình hỏi github là gì, vì sao cần dùng nó?','question',39,4,4,0,0,0,'2026-12-18 10:25:43','2026-12-18 10:51:17','2026-12-18 10:29:26'),(32,15,NULL,'f','f','question',NULL,0,0,0,0,1,'2026-12-18 10:35:50','2026-12-18 10:36:00',NULL),(33,3,NULL,'4','4','question',NULL,0,0,0,0,1,'2026-12-18 10:54:25','2026-12-18 11:01:57',NULL),(34,3,NULL,'5','5','question',NULL,0,1,0,0,1,'2026-12-18 10:54:36','2026-12-18 11:02:04',NULL),(35,3,NULL,'6','6','question',NULL,0,1,0,0,1,'2026-12-18 10:54:44','2026-12-18 11:01:47',NULL),(36,3,NULL,'g','g','question',NULL,0,0,0,0,1,'2026-12-18 11:34:40','2026-12-18 11:35:12',NULL);
/*!40000 ALTER TABLE `questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reports`
--

DROP TABLE IF EXISTS `reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reports` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reporter_id` bigint unsigned NOT NULL,
  `reportable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `reportable_id` bigint unsigned NOT NULL,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `handled_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reports_reporter_id_reportable_type_reportable_id_unique` (`reporter_id`,`reportable_type`,`reportable_id`),
  KEY `reports_reportable_type_reportable_id_index` (`reportable_type`,`reportable_id`),
  KEY `reports_status_index` (`status`),
  KEY `reports_handled_by_foreign` (`handled_by`),
  CONSTRAINT `reports_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reports_reporter_id_foreign` FOREIGN KEY (`reporter_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reports`
--

LOCK TABLES `reports` WRITE;
/*!40000 ALTER TABLE `reports` DISABLE KEYS */;
INSERT INTO `reports` VALUES (1,1,'App\\Models\\Question',30,'daaaaa','resolved',1,'2026-12-11 08:04:42','2026-12-11 08:04:47');
/*!40000 ALTER TABLE `reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reputation_logs`
--

DROP TABLE IF EXISTS `reputation_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `reputation_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `action` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `points` int NOT NULL,
  `source_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reputation_logs_source_type_source_id_index` (`source_type`,`source_id`),
  KEY `reputation_logs_user_id_created_at_index` (`user_id`,`created_at`),
  CONSTRAINT `reputation_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reputation_logs`
--

LOCK TABLES `reputation_logs` WRITE;
/*!40000 ALTER TABLE `reputation_logs` DISABLE KEYS */;
INSERT INTO `reputation_logs` VALUES (1,3,'vote',5,'App\\Models\\Question',1,'2026-11-30 14:16:56','2026-11-30 14:16:56'),(2,3,'vote',0,'App\\Models\\Question',29,'2026-11-30 14:17:05','2026-11-30 14:17:05'),(3,3,'vote_cancelled',0,'App\\Models\\Question',29,'2026-11-30 14:17:10','2026-11-30 14:17:10'),(4,3,'vote',0,'App\\Models\\Question',29,'2026-11-30 14:17:18','2026-11-30 14:17:18'),(5,3,'vote_cancelled',0,'App\\Models\\Question',29,'2026-11-30 14:18:12','2026-11-30 14:18:12'),(6,3,'vote',0,'App\\Models\\Question',29,'2026-11-30 14:18:15','2026-11-30 14:18:15'),(7,3,'vote',5,'App\\Models\\Question',2,'2026-11-30 14:18:51','2026-11-30 14:18:51'),(8,3,'vote_cancelled',-5,'App\\Models\\Question',29,'2026-12-02 12:45:29','2026-12-02 12:45:29'),(9,3,'vote',5,'App\\Models\\Question',29,'2026-12-02 12:45:40','2026-12-02 12:45:40'),(10,3,'vote_cancelled',-5,'App\\Models\\Question',29,'2026-12-02 12:45:42','2026-12-02 12:45:42'),(11,3,'vote_cancelled',-5,'App\\Models\\Question',1,'2026-12-02 12:45:51','2026-12-02 12:45:51'),(12,3,'vote',-5,'App\\Models\\Question',29,'2026-12-02 12:46:48','2026-12-02 12:46:48'),(13,3,'vote_changed',10,'App\\Models\\Question',29,'2026-12-02 12:46:51','2026-12-02 12:46:51'),(14,3,'vote',0,'App\\Models\\Answer',37,'2026-12-02 17:10:17','2026-12-02 17:10:17'),(15,3,'vote_cancelled',-5,'App\\Models\\Question',29,'2026-12-02 17:28:48','2026-12-02 17:28:48'),(16,3,'vote',5,'App\\Models\\Question',29,'2026-12-02 17:28:51','2026-12-02 17:28:51'),(17,3,'vote',5,'App\\Models\\Question',1,'2026-12-02 17:28:53','2026-12-02 17:28:53'),(18,3,'vote_cancelled',-5,'App\\Models\\Question',1,'2026-12-02 17:33:01','2026-12-02 17:33:01'),(19,3,'vote',5,'App\\Models\\Question',1,'2026-12-02 17:33:02','2026-12-02 17:33:02'),(20,5,'vote',5,'App\\Models\\Answer',3,'2026-12-02 17:33:27','2026-12-02 17:33:27'),(21,5,'vote_cancelled',-5,'App\\Models\\Answer',3,'2026-12-02 17:33:31','2026-12-02 17:33:31'),(22,6,'accepted',10,'App\\Models\\Answer',12,'2026-12-02 17:39:17','2026-12-02 17:39:17'),(23,3,'accept',0,'App\\Models\\Answer',12,'2026-12-02 17:39:17','2026-12-02 17:39:17'),(24,6,'unaccept',-10,'App\\Models\\Answer',12,'2026-12-02 17:39:21','2026-12-02 17:39:21'),(25,3,'unaccept',0,'App\\Models\\Answer',12,'2026-12-02 17:39:21','2026-12-02 17:39:21'),(26,6,'accepted',10,'App\\Models\\Answer',12,'2026-12-02 17:39:24','2026-12-02 17:39:24'),(27,3,'accept',0,'App\\Models\\Answer',12,'2026-12-02 17:39:24','2026-12-02 17:39:24'),(28,2,'vote',5,'App\\Models\\Question',3,'2026-12-03 08:09:33','2026-12-03 08:09:33'),(29,15,'vote',5,'App\\Models\\Question',30,'2026-12-11 07:49:18','2026-12-11 07:49:18'),(30,15,'content_removed',-20,'App\\Models\\Question',30,'2026-12-11 08:04:47','2026-12-11 08:04:47'),(31,3,'vote',5,'App\\Models\\Question',29,'2026-12-02 17:28:51','2026-12-02 17:28:51'),(32,3,'vote',5,'App\\Models\\Question',1,'2026-12-18 09:21:04','2026-12-18 09:21:04'),(33,3,'vote_cancelled',-5,'App\\Models\\Question',1,'2026-12-18 09:38:00','2026-12-18 09:38:00'),(34,1,'vote',5,'App\\Models\\Question',18,'2026-12-18 09:39:21','2026-12-18 09:39:21'),(35,11,'vote',5,'App\\Models\\Question',19,'2026-12-18 10:09:02','2026-12-18 10:09:02'),(36,1,'vote',5,'App\\Models\\Question',18,'2026-12-18 10:09:04','2026-12-18 10:09:04'),(37,3,'vote',5,'App\\Models\\Question',1,'2026-12-18 10:09:13','2026-12-18 10:09:13'),(38,15,'vote',5,'App\\Models\\Question',31,'2026-12-18 10:26:10','2026-12-18 10:26:10'),(39,15,'vote',5,'App\\Models\\Question',31,'2026-12-18 10:27:47','2026-12-18 10:27:47'),(40,16,'accepted',10,'App\\Models\\Answer',39,'2026-12-18 10:29:26','2026-12-18 10:29:26'),(41,15,'content_restored',20,'App\\Models\\Question',30,'2026-12-18 10:34:45','2026-12-18 10:34:45'),(42,15,'vote_cancelled',-5,'App\\Models\\Question',30,'2026-12-18 10:35:01','2026-12-18 10:35:01'),(43,15,'vote',5,'App\\Models\\Question',31,'2026-12-18 10:39:23','2026-12-18 10:39:23'),(44,10,'vote',5,'App\\Models\\Question',11,'2026-12-18 10:39:45','2026-12-18 10:39:45'),(45,1,'vote',5,'App\\Models\\Question',12,'2026-12-18 10:39:51','2026-12-18 10:39:51'),(46,1,'vote',5,'App\\Models\\Question',18,'2026-12-18 10:40:14','2026-12-18 10:40:14'),(47,15,'vote',5,'App\\Models\\Question',31,'2026-12-18 10:51:07','2026-12-18 10:51:07'),(48,3,'vote_cancelled',-5,'App\\Models\\Question',1,'2026-12-18 10:53:28','2026-12-18 10:53:28'),(49,3,'vote',5,'App\\Models\\Question',2,'2026-12-18 10:53:39','2026-12-18 10:53:39'),(50,3,'vote',5,'App\\Models\\Question',9,'2026-12-18 10:53:51','2026-12-18 10:53:51'),(51,3,'vote',5,'App\\Models\\Question',1,'2026-12-18 10:54:00','2026-12-18 10:54:00'),(52,3,'vote',5,'App\\Models\\Question',35,'2026-12-18 10:55:00','2026-12-18 10:55:00'),(53,3,'vote',5,'App\\Models\\Question',34,'2026-12-18 10:55:02','2026-12-18 10:55:02'),(54,3,'vote',0,'App\\Models\\Question',33,'2026-12-18 10:55:03','2026-12-18 10:55:03'),(55,3,'vote_cancelled',0,'App\\Models\\Question',33,'2026-12-18 10:55:10','2026-12-18 10:55:10'),(56,3,'vote',0,'App\\Models\\Question',33,'2026-12-18 10:56:04','2026-12-18 10:56:04'),(57,3,'content_withdrawn',-5,'App\\Models\\Question',29,'2026-12-18 11:15:08','2026-12-18 11:15:08'),(58,3,'content_withdrawn',-5,'App\\Models\\Question',34,'2026-12-18 11:15:08','2026-12-18 11:15:08'),(59,3,'content_withdrawn',-5,'App\\Models\\Question',35,'2026-12-18 11:15:08','2026-12-18 11:15:08');
/*!40000 ALTER TABLE `reputation_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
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
INSERT INTO `sessions` VALUES ('Hfx9FBR8Rvm3raVzUEwOBBSMn1SpNCsV5V6C9jxj',NULL,'127.0.0.1','curl/8.23.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiMnd2Sk1GZVdPVXJTRU56cjFXelNPZmladGgxRkNQMjZ5OVBzSjF6NSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMSI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797666739),('HhaWd47wOAQdgsoMqSD8vok6euN2y3u7SaQ0yyqa',3,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiMlBiaEF0bFFwckRRUkw2bmd1Sjl5RGs5Sm83Rjd5cTZNQXBmc0NZdCI7czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjk6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC91c2Vycy8zIjtzOjU6InJvdXRlIjtzOjEwOiJ1c2Vycy5zaG93Ijt9czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MztzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiNmY5MjIyMTkyY2VjYjhjMTc1Njg1NzU4YmIwYzdjODUwNzg1MzI3NGEyZDRkZTI1ZDM2NWEyYzVmMmJmMmZmNCI7fQ==',1797619647),('HLQuJNneBBBlxlKscgpEBBA28cHNYcc6juf0Uyvi',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiNHVWZUFyRG12NGc4cmdVZ0laRzJ2VXJpRlczSmdkc3lmMnY3TWdqQSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMSI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797667084),('ROb5ZvUjy74WOWd4nfgT2hu7XViyDvwG0Hzs0f8o',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.151.0 Chrome/150.0.7871.250 Electron/43.8.13 Safari/537.36','YTozOntzOjY6Il90b2tlbiI7czo0MDoidzY2dFMxQTl6bVg2dDNrN29nTWtzY0xYTFozQkVpNzRXaG5tQjNYTCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMSI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797667059),('t4NfR71WnaTua2m7MAOiAXY7MyKSKYFSk6wEY4ng',3,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/156.0.0.0 Safari/537.36','YTo1OntzOjY6Il90b2tlbiI7czo0MDoiQ1E2MjBCRExVaDFuVWc3TTc4Z2tlNW1FVjRseURrZXU5M05DdFI4cSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6NDA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMS9jaGF0L3VucmVhZC1jb3VudHMiO3M6NToicm91dGUiO3M6MTg6ImNoYXQudW5yZWFkLWNvdW50cyI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6NTA6ImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjtpOjM7czoxNzoicGFzc3dvcmRfaGFzaF93ZWIiO3M6NjQ6IjZmOTIyMjE5MmNlY2I4YzE3NTY4NTc1OGJiMGM3Yzg1MDc4NTMyNzRhMmQ0ZGUyNWQzNjVhMmM1ZjJiZjJmZjQiO30=',1797667742),('tDd3GqMc6AUI1T3euuv2MOkCNoQ1PuCi6hwXDayu',NULL,'127.0.0.1','curl/8.23.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiUVJCYTV2Q1h0R2gzM3FvZFQ0RE9Za0F3QnNMNXNtZXdhV0czdjVtdiI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6Mjc6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9sb2dpbiI7czo1OiJyb3V0ZSI7czo1OiJsb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797618600),('VIGQplQJ8TPsASfojc5aPesgI4bifaiTLPWawRhB',NULL,'127.0.0.1','curl/8.23.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoidTBkaDN6YXR0bGtNblRxZnpQMnhhRTYzWWNhcHllaXlzVkNNR2RyWSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797666733),('VJkdfd1iAeNy0R0s7KZno0JiXSlPVZ4hUAzDU3cT',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiQUhhaWowZHM2YVVhWUpLTExaejY1VFlId0tQajlheXRJYkVyclpSTCI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MzA6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMC9yZWdpc3RlciI7czo1OiJyb3V0ZSI7czo4OiJyZWdpc3RlciI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797615634),('yo3KM6YNymaaypaNFwvLCbceeyhZSYrQkDmRqpaP',NULL,'127.0.0.1','curl/8.23.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoib0cwdUZCNWdDQTRvQ21MYWdVWFQzcmlYTk9nejdveHZOclJKcFBpVSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797618598),('ZEFCWfZSghtEpTZnGuXwX9BbKvSkfrrtowLeDcs6',NULL,'127.0.0.1','curl/8.23.0','YTozOntzOjY6Il90b2tlbiI7czo0MDoiNDJSVlpTdldiU0pkTTBhM2g4OVhaQjBkM0J5U0w0WHNpNEZvMGlaeSI7czo5OiJfcHJldmlvdXMiO2E6Mjp7czozOiJ1cmwiO3M6MjE6Imh0dHA6Ly8xMjcuMC4wLjE6ODAwMCI7czo1OiJyb3V0ZSI7czo0OiJob21lIjt9czo2OiJfZmxhc2giO2E6Mjp7czozOiJvbGQiO2E6MDp7fXM6MzoibmV3IjthOjA6e319fQ==',1797618595);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `subjects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subjects_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=159 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subjects`
--

LOCK TABLES `subjects` WRITE;
/*!40000 ALTER TABLE `subjects` DISABLE KEYS */;
INSERT INTO `subjects` VALUES (6,'GE4039','Pháp luật Việt Nam đại cương','2026-11-19 19:11:07','2026-11-19 19:11:07'),(8,'GE4056','Tư tưởng Hồ Chí Minh','2026-11-19 19:11:07','2026-11-19 19:11:07'),(10,'GE4091','Triết học Mác - Lênin','2026-11-19 19:11:07','2026-11-19 19:11:07'),(11,'GE4092','Kinh tế chính trị Mác - Lênin','2026-11-19 19:11:07','2026-11-19 19:11:07'),(12,'GE4093','Chủ nghĩa xã hội khoa học','2026-11-19 19:11:07','2026-11-19 19:11:07'),(13,'GE4094','Lịch sử Đảng Cộng sản Việt Nam','2026-11-19 19:11:07','2026-11-19 19:11:07'),(16,'GE4150','Công tác quốc phòng, an ninh','2026-11-19 19:11:07','2026-11-19 19:11:07'),(18,'GE4165','Đường lối quốc phòng và an ninh của Đảng Cộng sản Việt Nam','2026-11-19 19:11:07','2026-11-19 19:11:07'),(19,'GE4166','Quân sự chung','2026-11-19 19:11:07','2026-11-19 19:11:07'),(20,'GE4167','Kỹ thuật chiến đấu bộ binh và chiến thuật','2026-11-19 19:11:07','2026-11-19 19:11:07'),(21,'GE4306','Giáo dục thể chất 1','2026-11-19 19:11:07','2026-11-19 19:11:07'),(35,'GE4334','Giáo dục thể chất 2 (Bơi lội)','2026-11-19 19:11:07','2026-11-19 19:11:07'),(36,'GE4335','Bóng đá','2026-11-19 19:11:07','2026-11-19 19:11:07'),(37,'GE4336','Bóng chuyền','2026-11-19 19:11:07','2026-11-19 19:11:07'),(38,'GE4337','Cầu lông','2026-11-19 19:11:07','2026-11-19 19:11:07'),(39,'GE4338','Võ thuật Vovinam','2026-11-19 19:11:07','2026-11-19 19:11:07'),(40,'GE4339','Võ thuật Karatedo','2026-11-19 19:11:07','2026-11-19 19:11:07'),(41,'GE4340','Cờ vua','2026-11-19 19:11:07','2026-11-19 19:11:07'),(42,'GE4341','Bóng bàn','2026-11-19 19:11:08','2026-11-19 19:11:08'),(43,'GE4342','Bóng ném','2026-11-19 19:11:08','2026-11-19 19:11:08'),(44,'GE4343','Bóng rổ','2026-11-19 19:11:08','2026-11-19 19:11:08'),(45,'GE4344','Tennis (Quần vợt)','2026-11-19 19:11:08','2026-11-19 19:11:08'),(46,'GE4345','Đá cầu','2026-11-19 19:11:08','2026-11-19 19:11:08'),(50,'IN4002','Cấu trúc dữ liệu và Giải thuật','2026-11-19 19:11:08','2026-11-19 19:11:08'),(52,'IN4005N','Hệ điều hành','2026-11-19 19:11:08','2026-11-19 19:11:08'),(53,'IN4008','Kế toán đại cương','2026-11-19 19:11:08','2026-11-19 19:11:08'),(54,'IN4009N','Kiến trúc máy tính và hợp ngữ','2026-11-19 19:11:08','2026-11-19 19:11:08'),(56,'IN4012N','Lập trình căn bản','2026-11-19 19:11:08','2026-11-19 19:11:08'),(57,'IN4014','Phương pháp tính','2026-11-19 19:11:08','2026-11-19 19:11:08'),(58,'IN4017','Toán rời rạc','2026-11-19 19:11:08','2026-11-19 19:11:08'),(61,'IN4019N','Lý thuyết đồ thị','2026-11-19 19:11:08','2026-11-19 19:11:08'),(64,'IN4101','Bảo mật thông tin','2026-11-19 19:11:08','2026-11-19 19:11:08'),(66,'IN4102N','Bảo trì hệ thống máy tính','2026-11-19 19:11:08','2026-11-19 19:11:08'),(69,'IN4105','Hệ quản trị CSDL SQL Server','2026-11-19 19:11:08','2026-11-19 19:11:08'),(71,'IN4107','Cơ sở dữ liệu','2026-11-19 19:11:08','2026-11-19 19:11:08'),(76,'IN4119N','Lập trình .NET (C#)','2026-11-19 19:11:08','2026-11-19 19:11:08'),(77,'IN4121','Lập trình hướng đối tượng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(80,'IN4126N','Lý thuyết thông tin','2026-11-19 19:11:08','2026-11-19 19:11:08'),(81,'IN4128P','Ngôn ngữ lập trình JAVA','2026-11-19 19:11:08','2026-11-28 07:31:57'),(82,'IN4130','Nguyên lý ngôn ngữ lập trình','2026-11-19 19:11:08','2026-11-19 19:11:08'),(84,'IN4142P','Quản trị hệ thống mạng Windows','2026-11-19 19:11:08','2026-11-19 19:11:08'),(86,'IN4146','Thiết kế và cài đặt mạng máy tính','2026-11-19 19:11:08','2026-11-19 19:11:08'),(87,'IN4147','Thiết kế và tích hợp giao diện','2026-11-19 19:11:08','2026-11-19 19:11:08'),(89,'IN4150N','Nhập môn trí tuệ nhân tạo','2026-11-19 19:11:08','2026-11-19 19:11:08'),(90,'IN4151','Xây dựng ứng dụng phân tán','2026-11-19 19:11:08','2026-11-19 19:11:08'),(92,'IN4152N','Xử lý ảnh','2026-11-19 19:11:08','2026-11-19 19:11:08'),(94,'IN4163N','Khởi nghiệp','2026-11-19 19:11:08','2026-11-19 19:11:08'),(95,'IN4164','Kỹ năng tìm kiếm việc làm','2026-11-19 19:11:08','2026-11-19 19:11:08'),(98,'IN4167','Lập trình mạng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(99,'IN4168','Chuyên đề Luật CNTT, An ninh mạng, Sở hữu trí tuệ','2026-11-19 19:11:08','2026-11-19 19:11:08'),(100,'IN4170','Mô phỏng và đánh giá hiệu năng mạng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(101,'IN4171N','Thị giác máy tính','2026-11-19 19:11:08','2026-11-19 19:11:08'),(102,'IN4174N','Hệ thống thông tin địa lý (GIS)','2026-11-19 19:11:08','2026-11-19 19:11:08'),(103,'IN4175N','Máy học ứng dụng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(105,'IN4201P','Khai phá dữ liệu','2026-11-19 19:11:08','2026-11-19 19:11:08'),(107,'IN4203','Lập trình cho thiết bị di động','2026-11-19 19:11:08','2026-11-19 19:11:08'),(108,'IN4205','Phát triển phần mềm mã nguồn mở','2026-11-19 19:11:08','2026-11-19 19:11:08'),(109,'IN4206','Thương mại điện tử','2026-11-19 19:11:08','2026-11-19 19:11:08'),(110,'IN4208','Tính toán song song','2026-11-19 19:11:08','2026-11-19 19:11:08'),(111,'IN4209','Truyền thông đa phương tiện','2026-11-19 19:11:08','2026-11-19 19:11:08'),(112,'IN4211','Phát triển phần mềm hướng đối tượng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(114,'IN4219','Xác suất thống kê cho tin học','2026-11-19 19:11:08','2026-11-19 19:11:08'),(116,'IN4227','Nhập môn Mạng máy tính','2026-11-19 19:11:08','2026-11-19 19:11:08'),(118,'IN4228N','BlockChain và ứng dụng','2026-11-19 19:11:08','2026-11-28 07:31:57'),(119,'IN4229','Phân tích và thiết kế hệ thống thông tin','2026-11-19 19:11:08','2026-11-19 19:11:08'),(122,'IN4299N','Khóa luận tốt nghiệp','2026-11-19 19:11:08','2026-11-19 19:11:08'),(123,'IN4300','Ngoại ngữ chuyên ngành','2026-11-19 19:11:08','2026-11-19 19:11:08'),(124,'IN4303','Lắp ráp và cài đặt máy tính','2026-11-19 19:11:08','2026-11-19 19:11:08'),(125,'IN4304','Lập trình Python và ứng dụng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(126,'IN4305','Kỹ nghệ phần mềm','2026-11-19 19:11:08','2026-11-19 19:11:08'),(127,'IN4307','Đại số tuyến tính','2026-11-19 19:11:08','2026-11-19 19:11:08'),(128,'IN4308','IoT và ứng dụng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(129,'IN4309N','Lập trình Web ASPX','2026-11-19 19:11:08','2026-11-19 19:11:08'),(131,'IN4408','Thực tập tốt nghiệp','2026-11-19 19:11:08','2026-11-19 19:11:08'),(132,'IN4421','Thực tế ngành CNTT','2026-11-19 19:11:08','2026-11-28 07:31:57'),(134,'IN4491','Thực tập cơ sở','2026-11-19 19:11:08','2026-11-19 19:11:08'),(135,'IN4493','Thực tế ngành Mạng máy tính và an ninh','2026-11-19 19:11:08','2026-11-19 19:11:08'),(136,'IN4500','Nhập môn ngành Khoa học máy tính','2026-11-19 19:11:08','2026-11-19 19:11:08'),(137,'IN4502N','Lập Trình Web PHP','2026-11-19 19:11:08','2026-11-28 07:31:57'),(138,'IN4503','Quản trị hệ thống mạng Linux','2026-11-19 19:11:08','2026-11-19 19:11:08'),(139,'IN4504','An ninh mạng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(140,'IN4505','Hệ quản trị CSDL My SQL và PostgreSQL','2026-11-19 19:11:08','2026-11-28 07:31:57'),(141,'IN4506','Thiết kế đồ họa','2026-11-19 19:11:08','2026-11-19 19:11:08'),(142,'IN4514N','Lập trình Web MVC','2026-11-19 19:11:08','2026-11-19 19:11:08'),(143,'IN4516','Hệ quản trị CSDL Oracle','2026-11-19 19:11:08','2026-11-19 19:11:08'),(144,'IN4517','Kỹ thuật phát hiện tấn công mạng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(145,'IN4518','Bảo mật Website','2026-11-19 19:11:08','2026-11-19 19:11:08'),(146,'IN4519','Tường lửa','2026-11-19 19:11:08','2026-11-19 19:11:08'),(147,'IN4520','Giải quyết sự cố mạng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(148,'IN4521','Mạng không dây và di động','2026-11-19 19:11:08','2026-11-19 19:11:08'),(149,'IN4523','Cơ sở dữ liệu phân tán','2026-11-19 19:11:08','2026-11-19 19:11:08'),(150,'IN4524','Cơ sở dữ liệu thời gian','2026-11-19 19:11:08','2026-11-19 19:11:08'),(151,'IN4525','Định tuyến mạng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(152,'IN4526','Điện toán đám mây','2026-11-19 19:11:08','2026-11-19 19:11:08'),(153,'IN4527','Niên luận công nghệ thông tin','2026-11-19 19:11:08','2026-11-28 07:31:57'),(154,'IN4528','Văn bản và lưu trữ học đại cương','2026-11-19 19:11:08','2026-11-19 19:11:08'),(155,'IN4530','Nhập môn ngành Công nghệ thông tin','2026-11-19 19:11:08','2026-11-19 19:11:08'),(156,'IN4531','Niên luận mạng máy tính và an ninh','2026-11-19 19:11:08','2026-11-28 07:31:57'),(157,'IN4532','Bảo trì hệ thống máy tính và mạng','2026-11-19 19:11:08','2026-11-19 19:11:08'),(158,'IN4040','Phương pháp nghiên cứu khoa học','2026-11-28 07:31:57','2026-11-28 07:31:57');
/*!40000 ALTER TABLE `subjects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tags`
--

DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tags_name_unique` (`name`),
  UNIQUE KEY `tags_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tags`
--

LOCK TABLES `tags` WRITE;
/*!40000 ALTER TABLE `tags` DISABLE KEYS */;
INSERT INTO `tags` VALUES (1,'php','php','2026-11-19 19:11:08','2026-11-19 19:11:08'),(2,'laravel','laravel','2026-11-19 19:11:09','2026-11-19 19:11:09'),(3,'sql','sql','2026-11-19 19:11:09','2026-11-19 19:11:09'),(4,'java','java','2026-11-19 19:11:09','2026-11-19 19:11:09'),(5,'mạng','mang','2026-11-19 19:11:09','2026-11-19 19:11:09'),(6,'thuật toán','thuat-toan','2026-11-19 19:11:09','2026-11-19 19:11:09'),(7,'s','s','2026-11-29 09:14:28','2026-11-29 09:14:28'),(8,'giới thiệu','gioi-thieu','2026-11-29 15:46:34','2026-11-29 15:46:34');
/*!40000 ALTER TABLE `tags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_blocks`
--

DROP TABLE IF EXISTS `user_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_blocks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `blocker_id` bigint unsigned NOT NULL,
  `blocked_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_blocks_blocker_id_blocked_id_unique` (`blocker_id`,`blocked_id`),
  KEY `user_blocks_blocked_id_foreign` (`blocked_id`),
  CONSTRAINT `user_blocks_blocked_id_foreign` FOREIGN KEY (`blocked_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `user_blocks_blocker_id_foreign` FOREIGN KEY (`blocker_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_blocks`
--

LOCK TABLES `user_blocks` WRITE;
/*!40000 ALTER TABLE `user_blocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_blocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `role` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'student',
  `reputation` int NOT NULL DEFAULT '0',
  `is_banned` tinyint(1) NOT NULL DEFAULT '0',
  `avatar_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `academic_title` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `class_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `study_year` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `academic_year` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `role_assigned` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Quản trị','admin@gmail.com',NULL,'$2y$12$KWN9L9brfIkyfvYNgtstmerhoiqlQdhJ0GUvdOjDXjBVu1txZiuFa',NULL,'2026-11-19 19:11:06','2026-12-18 10:40:14','admin',20,0,'avatars/zGZEZ2gYcw6z7IPtnWtaicBLyvOU4xXQExSozqtR.jpg','Tiến sĩ',NULL,'Đồng Tháp','Năm 5',NULL,1),(2,'Kiểm duyệt viên','mod@forum.test',NULL,'$2y$12$13pngcMkTNeX8hRtf/ze7eF5gnT8B4RLFYfsCRLpXWnpbf6LmHxf6',NULL,'2026-11-19 19:11:07','2026-12-18 10:52:29','moderator',5,0,'avatars/0yhrtS9rozpANzzIC8QXvWJvwW9jf5RRDqe1Ihqm.jpg','Thạc sĩ',NULL,'Đồng Tháp','Năm 3',NULL,1),(3,'Duy','a@forum.test',NULL,'$2y$12$XkFzkdS.qCS08KNycIpO2uaNm.bNs7JaFHdzoTcrtx.8lA7CzvvEi','uxcqBAvFGQE66KfUhKBLwW6PGGeNEwUK7PdDfH3CsxlLmXwabbFJDYPoQPG6','2026-11-19 19:11:07','2026-12-18 11:15:08','student',25,0,'avatars/7quaowUoBlKwupRU3TW1YKPylXMx9lWYggnnlPhq.png','Sinh viên',NULL,'DHCNTT23B-CS','Năm 4',NULL,0),(4,'Sinh viên B','b@forum.test',NULL,'$2y$12$Q3HYipwTB4gIHgmL5wgtpuoMl90d7E0gns5XS0chGX9uVfZiAx6de',NULL,'2026-11-19 19:11:07','2026-11-19 19:11:07','student',0,0,NULL,NULL,NULL,NULL,NULL,NULL,0),(5,'Nguyễn Minh Anh','schneider.precious@example.com','2026-11-19 19:11:07','$2y$12$qUVQi.fFbY0A9vVPjFTZEOh9dCgqvAHE7b2HC522g1e/.0gorucea','vbf9PfiYIL','2026-11-19 19:11:07','2026-12-18 10:22:31','student',0,0,NULL,NULL,NULL,NULL,NULL,NULL,0),(6,'Trần Quốc Bảo','gia80@example.com','2026-11-19 19:11:07','$2y$12$qUVQi.fFbY0A9vVPjFTZEOh9dCgqvAHE7b2HC522g1e/.0gorucea','q1s7pec4RA','2026-11-19 19:11:07','2026-12-18 10:22:31','student',10,0,NULL,NULL,NULL,NULL,NULL,NULL,0),(8,'Lê Hoàng Nam','mueller.ona@example.org','2026-11-19 19:11:07','$2y$12$qUVQi.fFbY0A9vVPjFTZEOh9dCgqvAHE7b2HC522g1e/.0gorucea','BIykvmtaP9','2026-11-19 19:11:07','2026-12-18 10:22:31','student',0,0,NULL,NULL,NULL,NULL,NULL,NULL,0),(9,'Phạm Ngọc Hà','jessyca.shanahan@example.org','2026-11-19 19:11:07','$2y$12$qUVQi.fFbY0A9vVPjFTZEOh9dCgqvAHE7b2HC522g1e/.0gorucea','EsbutgZy0P','2026-11-19 19:11:07','2026-12-18 10:22:31','student',0,0,NULL,NULL,NULL,NULL,NULL,NULL,0),(10,'Võ Thanh Tùng','sophie.emmerich@example.com','2026-11-19 19:11:07','$2y$12$qUVQi.fFbY0A9vVPjFTZEOh9dCgqvAHE7b2HC522g1e/.0gorucea','bxoM6hjMc6','2026-11-19 19:11:07','2026-12-18 10:39:46','student',5,0,NULL,NULL,NULL,NULL,NULL,NULL,0),(11,'Đặng Thu Trang','humberto17@example.net','2026-11-19 19:11:07','$2y$12$qUVQi.fFbY0A9vVPjFTZEOh9dCgqvAHE7b2HC522g1e/.0gorucea','dTXBWvyIGB','2026-11-19 19:11:07','2026-12-18 10:22:31','student',5,0,NULL,NULL,NULL,NULL,NULL,NULL,0),(12,'Bùi Gia Huy','kertzmann.haven@example.org','2026-11-19 19:11:07','$2y$12$qUVQi.fFbY0A9vVPjFTZEOh9dCgqvAHE7b2HC522g1e/.0gorucea','5F3RrxOxq2','2026-11-19 19:11:07','2026-12-18 10:22:31','student',0,0,NULL,NULL,NULL,NULL,NULL,NULL,0),(15,'Nguyễn Nam','nam@gmail.com',NULL,'$2y$12$pn3ZFU2BELD.PVDNd40ZKe3OizRVPVBZyK4e7jf86FfHvOwFrNt8i','fvTyrqGmmYELg9YceBRKilkjvn8kahhCNFZAKzROdcdgGApWxn5iUIZQk5In','2026-12-11 07:18:33','2026-12-18 10:51:07','student',20,0,'avatars/AF9T1NsGL2tmaoRJ0f5IlVRCLwz7ZcGYFI93ehE9.jpg','Sinh viên',NULL,'DHCNTT23A-CS','Năm 4',NULL,1),(16,'Ngọc','ngoc@gmail.com',NULL,'$2y$12$RkPSreN88jNIJGSFZfiQWevLTUXXgZ1XKDqleT0Kc/5fzpiORAp.G',NULL,'2026-12-18 09:42:20','2026-12-18 10:29:26','student',10,0,'avatars/siBxIhzatgTjeaF698IttPKVQPqDh0dlOzaegDGy.png','Sinh viên',NULL,'DDHCNTT23A-CS','Năm 4',NULL,0);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary view structure for view `v_subject_stats`
--

DROP TABLE IF EXISTS `v_subject_stats`;
/*!50001 DROP VIEW IF EXISTS `v_subject_stats`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_subject_stats` AS SELECT 
 1 AS `id`,
 1 AS `code`,
 1 AS `name`,
 1 AS `total_questions`,
 1 AS `answered_questions`,
 1 AS `unanswered_questions`*/;
SET character_set_client = @saved_cs_client;

--
-- Temporary view structure for view `v_top_contributors`
--

DROP TABLE IF EXISTS `v_top_contributors`;
/*!50001 DROP VIEW IF EXISTS `v_top_contributors`*/;
SET @saved_cs_client     = @@character_set_client;
/*!50503 SET character_set_client = utf8mb4 */;
/*!50001 CREATE VIEW `v_top_contributors` AS SELECT 
 1 AS `id`,
 1 AS `name`,
 1 AS `reputation`,
 1 AS `display_reputation`,
 1 AS `questions`,
 1 AS `answers`,
 1 AS `accepted`*/;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `votes`
--

DROP TABLE IF EXISTS `votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `votes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `votable_type` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `votable_id` bigint unsigned NOT NULL,
  `value` tinyint NOT NULL,
  `is_suspicious` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `suspicion_reasons` json DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `votes_user_id_votable_type_votable_id_unique` (`user_id`,`votable_type`,`votable_id`),
  KEY `votes_votable_type_votable_id_index` (`votable_type`,`votable_id`),
  KEY `votes_user_id_updated_at_index` (`user_id`,`updated_at`),
  CONSTRAINT `votes_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `votes`
--

LOCK TABLES `votes` WRITE;
/*!40000 ALTER TABLE `votes` DISABLE KEYS */;
INSERT INTO `votes` VALUES (5,1,'App\\Models\\Question',2,1,0,'2026-11-30 14:18:51','2026-11-30 14:18:51',NULL),(9,1,'App\\Models\\Question',29,1,0,'2026-12-02 17:28:51','2026-12-02 17:28:51',NULL),(11,1,'App\\Models\\Question',1,1,0,'2026-12-02 17:33:02','2026-12-02 17:33:02',NULL),(13,3,'App\\Models\\Question',3,1,0,'2026-12-03 08:09:33','2026-12-03 08:09:33',NULL),(16,15,'App\\Models\\Question',18,1,0,'2026-12-18 09:39:21','2026-12-18 09:39:21',NULL),(17,16,'App\\Models\\Question',19,1,0,'2026-12-18 10:09:02','2026-12-18 10:09:02',NULL),(18,16,'App\\Models\\Question',18,1,0,'2026-12-18 10:09:04','2026-12-18 10:09:04',NULL),(20,16,'App\\Models\\Question',31,1,0,'2026-12-18 10:26:10','2026-12-18 10:26:10',NULL),(21,1,'App\\Models\\Question',31,1,0,'2026-12-18 10:27:47','2026-12-18 10:27:47',NULL),(22,3,'App\\Models\\Question',31,1,0,'2026-12-18 10:39:23','2026-12-18 10:39:23',NULL),(23,3,'App\\Models\\Question',11,1,0,'2026-12-18 10:39:45','2026-12-18 10:39:45',NULL),(24,3,'App\\Models\\Question',12,1,0,'2026-12-18 10:39:51','2026-12-18 10:39:51',NULL),(25,3,'App\\Models\\Question',18,1,0,'2026-12-18 10:40:14','2026-12-18 10:40:14',NULL),(26,2,'App\\Models\\Question',31,1,0,'2026-12-18 10:51:07','2026-12-18 10:51:07',NULL),(27,16,'App\\Models\\Question',2,1,0,'2026-12-18 10:53:39','2026-12-18 10:53:39',NULL),(28,16,'App\\Models\\Question',9,1,0,'2026-12-18 10:53:51','2026-12-18 10:53:51',NULL),(29,16,'App\\Models\\Question',1,1,0,'2026-12-18 10:54:00','2026-12-18 10:54:00',NULL),(30,16,'App\\Models\\Question',35,1,0,'2026-12-18 10:55:00','2026-12-18 10:55:00',NULL),(31,16,'App\\Models\\Question',34,1,0,'2026-12-18 10:55:02','2026-12-18 10:55:02',NULL);
/*!40000 ALTER TABLE `votes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'forum_khoa'
--

--
-- Dumping routines for database 'forum_khoa'
--

--
-- Current Database: `forum_khoa`
--

USE `forum_khoa`;

--
-- Final view structure for view `v_subject_stats`
--

/*!50001 DROP VIEW IF EXISTS `v_subject_stats`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `v_subject_stats` AS select `s`.`id` AS `id`,`s`.`code` AS `code`,`s`.`name` AS `name`,count(`q`.`id`) AS `total_questions`,coalesce(sum((`q`.`accepted_answer_id` is not null)),0) AS `answered_questions`,coalesce(sum((`q`.`accepted_answer_id` is null)),0) AS `unanswered_questions` from (`subjects` `s` left join `questions` `q` on(((`q`.`subject_id` = `s`.`id`) and (`q`.`is_hidden` = 0)))) group by `s`.`id`,`s`.`code`,`s`.`name` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_top_contributors`
--

/*!50001 DROP VIEW IF EXISTS `v_top_contributors`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_unicode_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY INVOKER */
/*!50001 VIEW `v_top_contributors` AS select `u`.`id` AS `id`,`u`.`name` AS `name`,`u`.`reputation` AS `reputation`,(case when (`u`.`reputation` > 0) then `u`.`reputation` else 0 end) AS `display_reputation`,count(distinct `q`.`id`) AS `questions`,count(distinct `a`.`id`) AS `answers`,count(distinct `aq`.`id`) AS `accepted` from (((`users` `u` left join `questions` `q` on(((`q`.`user_id` = `u`.`id`) and (`q`.`is_hidden` = 0)))) left join `answers` `a` on(((`a`.`user_id` = `u`.`id`) and (`a`.`is_hidden` = 0)))) left join `questions` `aq` on(((`aq`.`id` = `a`.`question_id`) and (`aq`.`accepted_answer_id` = `a`.`id`) and (`aq`.`is_hidden` = 0)))) group by `u`.`id`,`u`.`name`,`u`.`reputation` */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-21 21:04:48
