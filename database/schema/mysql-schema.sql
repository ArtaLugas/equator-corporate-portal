/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `about_contents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `about_contents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `section_id` bigint unsigned NOT NULL,
  `key` varchar(100) DEFAULT NULL,
  `title` varchar(191) DEFAULT NULL,
  `title_en` varchar(191) DEFAULT NULL,
  `title_id` varchar(191) DEFAULT NULL,
  `content` longtext,
  `content_en` longtext,
  `content_id` longtext,
  `image` varchar(500) DEFAULT NULL,
  `display_order` smallint NOT NULL DEFAULT '1',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `about_contents_section_id_display_order_unique` (`section_id`,`display_order`),
  UNIQUE KEY `about_contents_section_id_key_unique` (`section_id`,`key`),
  KEY `about_contents_section_id_index` (`section_id`),
  KEY `about_contents_status_display_order_index` (`status`,`display_order`),
  CONSTRAINT `about_contents_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `about_sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `about_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `about_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `year` year NOT NULL,
  `title` varchar(191) DEFAULT NULL,
  `title_en` varchar(191) DEFAULT NULL,
  `title_id` varchar(191) DEFAULT NULL,
  `description` text,
  `description_en` text,
  `description_id` text,
  `image` varchar(500) DEFAULT NULL,
  `display_order` smallint NOT NULL DEFAULT '1',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `about_histories_display_order_unique` (`display_order`),
  KEY `about_histories_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `about_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `about_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) DEFAULT NULL,
  `name_en` varchar(191) DEFAULT NULL,
  `name_id` varchar(191) DEFAULT NULL,
  `slug` varchar(191) NOT NULL,
  `display_order` smallint NOT NULL DEFAULT '1',
  `status` enum('active','inactive') NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `about_sections_display_order_unique` (`display_order`),
  KEY `about_sections_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint unsigned DEFAULT NULL,
  `module` varchar(100) DEFAULT NULL,
  `description` varchar(255) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `activity_logs_admin_id_foreign` (`admin_id`),
  KEY `activity_logs_module_index` (`module`),
  KEY `activity_logs_created_at_index` (`created_at`),
  CONSTRAINT `activity_logs_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admins` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `email` varchar(191) NOT NULL,
  `password` varchar(255) NOT NULL,
  `two_factor_secret` text,
  `two_factor_recovery_codes` text,
  `two_factor_confirmed_at` timestamp NULL DEFAULT NULL,
  `avatar` varchar(500) DEFAULT NULL,
  `role` varchar(50) NOT NULL DEFAULT 'admin',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `remember_token` varchar(100) DEFAULT NULL,
  `last_login_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_email_unique` (`email`),
  KEY `admins_role_index` (`role`),
  KEY `admins_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `company_credential_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_credential_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `credential_id` bigint unsigned NOT NULL,
  `title_en` varchar(191) NOT NULL,
  `title_id` varchar(191) DEFAULT NULL,
  `description_en` text,
  `description_id` text,
  `display_order` smallint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `company_credential_items_credential_id_display_order_index` (`credential_id`,`display_order`),
  CONSTRAINT `company_credential_items_credential_id_foreign` FOREIGN KEY (`credential_id`) REFERENCES `company_credentials` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `company_credentials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_credentials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category` varchar(50) NOT NULL,
  `title_en` varchar(191) NOT NULL,
  `title_id` varchar(191) DEFAULT NULL,
  `issuer_en` varchar(191) DEFAULT NULL,
  `issuer_id` varchar(191) DEFAULT NULL,
  `description_en` longtext,
  `description_id` longtext,
  `credential_number` varchar(191) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `attachment` varchar(500) DEFAULT NULL,
  `verification_url` varchar(500) DEFAULT NULL,
  `featured` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `display_order` smallint NOT NULL DEFAULT '1',
  `slug` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_credentials_slug_unique` (`slug`),
  KEY `company_credentials_slug_index` (`slug`),
  KEY `company_credentials_category_index` (`category`),
  KEY `company_credentials_expiry_date_index` (`expiry_date`),
  KEY `company_credentials_status_featured_index` (`status`,`featured`),
  KEY `company_credentials_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `company_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `company_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(191) DEFAULT NULL,
  `title_en` varchar(191) DEFAULT NULL,
  `title_id` varchar(191) DEFAULT NULL,
  `slug` varchar(191) NOT NULL,
  `file` varchar(500) NOT NULL,
  `thumbnail` varchar(500) DEFAULT NULL,
  `document_type` varchar(100) DEFAULT NULL,
  `description` text,
  `description_en` text,
  `description_id` text,
  `file_size` int DEFAULT NULL,
  `download_count` int NOT NULL DEFAULT '0',
  `display_order` smallint NOT NULL DEFAULT '0',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `active_order` smallint GENERATED ALWAYS AS ((case when (`deleted_at` is null) then `display_order` else NULL end)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `company_documents_slug_unique` (`slug`),
  UNIQUE KEY `company_documents_active_order_unique` (`active_order`),
  KEY `company_documents_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `core_values`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `core_values` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(191) DEFAULT NULL,
  `title_en` varchar(191) DEFAULT NULL,
  `title_id` varchar(191) DEFAULT NULL,
  `description` text,
  `description_en` text,
  `description_id` text,
  `icon` varchar(100) DEFAULT NULL,
  `display_order` smallint NOT NULL DEFAULT '0',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `core_values_display_order_unique` (`display_order`),
  KEY `core_values_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `faqs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `faqs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question` text,
  `question_en` text,
  `question_id` text,
  `answer` text,
  `answer_en` text,
  `answer_id` text,
  `display_order` smallint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `faqs_display_order_unique` (`display_order`),
  KEY `faqs_display_order_index` (`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `hero_banners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `hero_banners` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(191) DEFAULT NULL,
  `title_en` varchar(191) DEFAULT NULL,
  `title_id` varchar(191) DEFAULT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `subtitle_en` varchar(255) DEFAULT NULL,
  `subtitle_id` varchar(255) DEFAULT NULL,
  `image` varchar(500) DEFAULT NULL,
  `button_text` varchar(100) DEFAULT NULL,
  `button_text_en` varchar(100) DEFAULT NULL,
  `button_text_id` varchar(100) DEFAULT NULL,
  `button_link` varchar(500) DEFAULT NULL,
  `display_order` smallint NOT NULL DEFAULT '1',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hero_banners_display_order_unique` (`display_order`),
  KEY `hero_banners_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `key_metrics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `key_metrics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `icon` varchar(100) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `value` varchar(50) NOT NULL,
  `label` varchar(191) DEFAULT NULL,
  `label_en` varchar(191) DEFAULT NULL,
  `label_id` varchar(191) DEFAULT NULL,
  `display_order` smallint NOT NULL DEFAULT '0',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `key_metrics_display_order_unique` (`display_order`),
  KEY `key_metrics_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `message_replies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `message_replies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `message_id` bigint unsigned NOT NULL,
  `admin_id` bigint unsigned DEFAULT NULL,
  `subject` varchar(191) NOT NULL,
  `reply_message` text NOT NULL,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `message_replies_admin_id_foreign` (`admin_id`),
  KEY `message_replies_message_id_index` (`message_id`),
  CONSTRAINT `message_replies_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`id`) ON DELETE SET NULL,
  CONSTRAINT `message_replies_message_id_foreign` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(32) DEFAULT NULL,
  `name` varchar(191) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `company` varchar(191) DEFAULT NULL,
  `subject` varchar(191) DEFAULT NULL,
  `message` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `landing_page` varchar(500) DEFAULT NULL,
  `referrer` varchar(500) DEFAULT NULL,
  `locale` varchar(8) DEFAULT NULL,
  `utm_source` varchar(191) DEFAULT NULL,
  `utm_medium` varchar(191) DEFAULT NULL,
  `utm_campaign` varchar(191) DEFAULT NULL,
  `utm_content` varchar(191) DEFAULT NULL,
  `utm_term` varchar(191) DEFAULT NULL,
  `gclid` varchar(255) DEFAULT NULL,
  `fbclid` varchar(255) DEFAULT NULL,
  `status` enum('unread','read','replied','archived','spam') NOT NULL DEFAULT 'unread',
  `replied_at` timestamp NULL DEFAULT NULL,
  `archived_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `messages_reference_unique` (`reference`),
  KEY `messages_status_index` (`status`),
  KEY `messages_email_index` (`email`),
  KEY `messages_utm_campaign_index` (`utm_campaign`),
  KEY `messages_locale_index` (`locale`),
  KEY `messages_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`model_id`,`model_type`),
  KEY `model_has_permissions_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `model_has_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `model_has_roles` (
  `role_id` bigint unsigned NOT NULL,
  `model_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`role_id`,`model_id`,`model_type`),
  KEY `model_has_roles_model_id_model_type_index` (`model_id`,`model_type`),
  CONSTRAINT `model_has_roles_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `news`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `news` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `title` varchar(191) DEFAULT NULL,
  `title_en` varchar(191) DEFAULT NULL,
  `title_id` varchar(191) DEFAULT NULL,
  `slug` varchar(191) NOT NULL,
  `content` longtext,
  `content_en` longtext,
  `content_id` longtext,
  `image` varchar(500) DEFAULT NULL,
  `meta_title` varchar(191) DEFAULT NULL,
  `meta_title_en` varchar(191) DEFAULT NULL,
  `meta_title_id` varchar(191) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `meta_description_en` varchar(320) DEFAULT NULL,
  `meta_description_id` varchar(320) DEFAULT NULL,
  `meta_keywords` varchar(255) DEFAULT NULL,
  `meta_keywords_en` varchar(255) DEFAULT NULL,
  `meta_keywords_id` varchar(255) DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `published_at` timestamp NULL DEFAULT NULL,
  `views_count` int NOT NULL DEFAULT '0',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `news_slug_unique` (`slug`),
  KEY `news_category_id_foreign` (`category_id`),
  KEY `news_slug_index` (`slug`),
  KEY `news_status_published_at_index` (`status`,`published_at`),
  KEY `news_status_is_featured_index` (`status`,`is_featured`),
  CONSTRAINT `news_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `news_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `news_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `news_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) DEFAULT NULL,
  `name_en` varchar(191) DEFAULT NULL,
  `name_id` varchar(191) DEFAULT NULL,
  `slug` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `news_categories_slug_unique` (`slug`),
  KEY `news_categories_slug_index` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `news_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `news_tag` (
  `news_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`news_id`,`tag_id`),
  KEY `news_tag_tag_id_foreign` (`tag_id`),
  CONSTRAINT `news_tag_news_id_foreign` FOREIGN KEY (`news_id`) REFERENCES `news` (`id`) ON DELETE CASCADE,
  CONSTRAINT `news_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` char(36) NOT NULL,
  `type` varchar(255) NOT NULL,
  `notifiable_type` varchar(255) NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` text NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `office_locations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `office_locations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) DEFAULT NULL,
  `name_en` varchar(191) DEFAULT NULL,
  `name_id` varchar(191) DEFAULT NULL,
  `address` text,
  `address_en` text,
  `address_id` text,
  `phone` varchar(191) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `map_embed` text,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `display_order` smallint NOT NULL DEFAULT '1',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `office_locations_status_display_order_index` (`status`,`display_order`),
  KEY `office_locations_is_primary_index` (`is_primary`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `partners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `partners` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `logo` varchar(500) DEFAULT NULL,
  `website` varchar(500) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `display_order` smallint NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `active_order` smallint GENERATED ALWAYS AS ((case when (`deleted_at` is null) then `display_order` else NULL end)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `partners_active_order_unique` (`active_order`),
  KEY `partners_display_order_index` (`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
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
DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `permissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `permissions_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `project_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_images` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint unsigned NOT NULL,
  `image` varchar(500) DEFAULT NULL,
  `caption` varchar(191) DEFAULT NULL,
  `display_order` smallint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `project_images_project_id_display_order_unique` (`project_id`,`display_order`),
  CONSTRAINT `project_images_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `project_service`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `project_service` (
  `project_id` bigint unsigned NOT NULL,
  `service_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`project_id`,`service_id`),
  KEY `project_service_service_id_foreign` (`service_id`),
  CONSTRAINT `project_service_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`) ON DELETE CASCADE,
  CONSTRAINT `project_service_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) DEFAULT NULL,
  `name_en` varchar(191) DEFAULT NULL,
  `name_id` varchar(191) DEFAULT NULL,
  `slug` varchar(191) NOT NULL,
  `short_description` varchar(255) DEFAULT NULL,
  `short_description_en` varchar(255) DEFAULT NULL,
  `short_description_id` varchar(255) DEFAULT NULL,
  `description` longtext,
  `description_en` longtext,
  `description_id` longtext,
  `client_name` varchar(191) DEFAULT NULL,
  `partner` varchar(191) DEFAULT NULL,
  `location` varchar(191) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `status` enum('planned','ongoing','completed') NOT NULL DEFAULT 'planned',
  `featured_image` varchar(500) DEFAULT NULL,
  `meta_title` varchar(191) DEFAULT NULL,
  `meta_title_en` varchar(191) DEFAULT NULL,
  `meta_title_id` varchar(191) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `meta_description_en` varchar(320) DEFAULT NULL,
  `meta_description_id` varchar(320) DEFAULT NULL,
  `meta_keywords` varchar(255) DEFAULT NULL,
  `meta_keywords_en` varchar(255) DEFAULT NULL,
  `meta_keywords_id` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `projects_slug_unique` (`slug`),
  KEY `projects_slug_index` (`slug`),
  KEY `projects_country_index` (`country`),
  KEY `projects_status_is_featured_index` (`status`,`is_featured`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `role_has_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `role_has_permissions` (
  `permission_id` bigint unsigned NOT NULL,
  `role_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`permission_id`,`role_id`),
  KEY `role_has_permissions_role_id_foreign` (`role_id`),
  CONSTRAINT `role_has_permissions_permission_id_foreign` FOREIGN KEY (`permission_id`) REFERENCES `permissions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `role_has_permissions_role_id_foreign` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `guard_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `roles_name_guard_name_unique` (`name`,`guard_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `service_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `service_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) DEFAULT NULL,
  `name_en` varchar(191) DEFAULT NULL,
  `name_id` varchar(191) DEFAULT NULL,
  `slug` varchar(191) NOT NULL,
  `description` text,
  `description_en` text,
  `description_id` text,
  `image` varchar(500) DEFAULT NULL,
  `meta_title` varchar(191) DEFAULT NULL,
  `meta_title_en` varchar(191) DEFAULT NULL,
  `meta_title_id` varchar(191) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `meta_description_en` varchar(320) DEFAULT NULL,
  `meta_description_id` varchar(320) DEFAULT NULL,
  `meta_keywords` varchar(255) DEFAULT NULL,
  `meta_keywords_en` varchar(255) DEFAULT NULL,
  `meta_keywords_id` varchar(255) DEFAULT NULL,
  `display_order` smallint NOT NULL DEFAULT '1',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `service_categories_slug_unique` (`slug`),
  UNIQUE KEY `service_categories_display_order_unique` (`display_order`),
  KEY `service_categories_slug_index` (`slug`),
  KEY `service_categories_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `services` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `category_id` bigint unsigned NOT NULL,
  `name` varchar(191) DEFAULT NULL,
  `name_en` varchar(191) DEFAULT NULL,
  `name_id` varchar(191) DEFAULT NULL,
  `slug` varchar(191) NOT NULL,
  `short_description` varchar(255) DEFAULT NULL,
  `short_description_en` varchar(255) DEFAULT NULL,
  `short_description_id` varchar(255) DEFAULT NULL,
  `description` longtext,
  `description_en` longtext,
  `description_id` longtext,
  `image` varchar(500) DEFAULT NULL,
  `meta_title` varchar(191) DEFAULT NULL,
  `meta_title_en` varchar(191) DEFAULT NULL,
  `meta_title_id` varchar(191) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `meta_description_en` varchar(320) DEFAULT NULL,
  `meta_description_id` varchar(320) DEFAULT NULL,
  `meta_keywords` varchar(255) DEFAULT NULL,
  `meta_keywords_en` varchar(255) DEFAULT NULL,
  `meta_keywords_id` varchar(255) DEFAULT NULL,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `services_slug_unique` (`slug`),
  KEY `services_category_id_foreign` (`category_id`),
  KEY `services_slug_index` (`slug`),
  KEY `services_status_is_featured_index` (`status`,`is_featured`),
  CONSTRAINT `services_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `service_categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text,
  `payload` longtext NOT NULL,
  `last_activity` int NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `company_name` varchar(191) DEFAULT NULL,
  `tagline` varchar(255) DEFAULT NULL,
  `logo` varchar(500) DEFAULT NULL,
  `favicon` varchar(500) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `phone` varchar(191) DEFAULT NULL,
  `address` text,
  `google_maps_embed` text,
  `meta_title` varchar(191) DEFAULT NULL,
  `meta_description` varchar(320) DEFAULT NULL,
  `meta_keywords` varchar(255) DEFAULT NULL,
  `ga4_measurement_id` varchar(32) DEFAULT NULL,
  `gsc_verification` varchar(191) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `mail_host` varchar(191) DEFAULT NULL,
  `mail_port` varchar(10) DEFAULT NULL,
  `mail_username` varchar(191) DEFAULT NULL,
  `mail_password` text,
  `mail_encryption` varchar(10) DEFAULT NULL,
  `mail_from_address` varchar(191) DEFAULT NULL,
  `mail_from_name` varchar(191) DEFAULT NULL,
  `office_email` varchar(191) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `social_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `social_links` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `platform` varchar(50) DEFAULT NULL,
  `url` varchar(500) DEFAULT NULL,
  `icon_class` varchar(100) DEFAULT NULL,
  `display_order` smallint NOT NULL DEFAULT '0',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `social_links_display_order_unique` (`display_order`),
  KEY `social_links_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `slug` varchar(100) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tags_slug_unique` (`slug`),
  KEY `tags_slug_index` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `teams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `teams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `position` varchar(191) DEFAULT NULL,
  `position_en` varchar(191) DEFAULT NULL,
  `position_id` varchar(191) DEFAULT NULL,
  `photo` varchar(500) DEFAULT NULL,
  `bio` text,
  `bio_en` text,
  `bio_id` text,
  `email` varchar(191) DEFAULT NULL,
  `linkedin_url` varchar(500) DEFAULT NULL,
  `display_order` smallint NOT NULL DEFAULT '1',
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `active_order` smallint GENERATED ALWAYS AS ((case when (`deleted_at` is null) then `display_order` else NULL end)) STORED,
  PRIMARY KEY (`id`),
  UNIQUE KEY `teams_active_order_unique` (`active_order`),
  KEY `teams_status_display_order_index` (`status`,`display_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `visitors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `visitors` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `ip_address` varchar(45) DEFAULT NULL,
  `url` varchar(500) DEFAULT NULL,
  `referer` varchar(500) DEFAULT NULL,
  `user_agent` text,
  `session_id` varchar(100) DEFAULT NULL,
  `visited_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `visitors_visited_at_index` (`visited_at`),
  KEY `visitors_session_id_index` (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'2026_05_19_073723_create_admins_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'2026_05_19_073737_create_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (3,'2026_05_19_073743_create_social_links_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2026_05_19_073749_create_hero_banners_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2026_05_19_073828_create_core_values_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2026_05_19_073834_create_service_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2026_05_19_073838_create_services_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2026_05_19_073844_create_projects_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2026_05_19_073849_create_project_images_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2026_05_19_073855_create_news_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2026_05_19_073901_create_news_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2026_05_19_073905_create_tags_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2026_05_19_073910_create_news_tag_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2026_05_19_073916_create_teams_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (16,'2026_05_19_073927_create_partners_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (17,'2026_05_19_073933_create_faqs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (18,'2026_05_19_073938_create_messages_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'2026_05_19_073942_create_activity_logs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (20,'2026_05_19_093317_create_sessions_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'2026_05_21_042214_add_unique_display_order_to_service_categories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (22,'2026_05_26_073612_create_about_sections_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (23,'2026_05_26_074042_create_about_histories_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (24,'2026_05_26_075247_create_about_contents_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'2026_05_26_084836_create_company_documents_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (26,'2026_06_02_113258_rename_icon_class_to_icon_on_core_values_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'2026_06_05_000000_update_teams_table_for_team_feature',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (28,'2026_06_05_000001_update_partners_table_for_partner_feature',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (29,'2026_06_05_000002_add_service_id_to_projects_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (30,'2026_06_05_000003_update_messages_table_for_messages_module',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (31,'2026_06_05_000004_create_message_replies_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (32,'2026_06_05_000005_add_mail_settings_to_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (33,'2026_06_05_104144_create_jobs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (34,'2026_06_05_000006_create_visitors_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (35,'2026_06_05_000007_create_notifications_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (36,'2026_06_05_000008_create_key_metrics_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (37,'2026_06_05_000009_add_unique_display_order_to_about_sections_table',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (38,'2026_06_05_000010_enforce_unique_display_order_across_tables',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (39,'2026_06_08_000000_add_key_to_about_contents_table',7);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (40,'2026_06_08_070951_add_is_featured_to_key_metrics_table',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (41,'2026_06_08_120000_convert_icons_to_lucide',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (42,'2026_06_08_130000_create_office_locations_table',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (43,'2026_06_09_000000_create_project_service_pivot',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (44,'2026_06_09_100000_backfill_primary_office_from_settings',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (45,'2026_06_15_000001_drop_testimonials_table',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (46,'2026_06_19_000000_drop_excerpt_from_news_table',14);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (47,'2026_06_19_000001_add_soft_deletes_to_about_tables',15);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (48,'2026_06_22_000001_i18n_expand_add_localized_columns',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (49,'2026_06_22_000002_i18n_backfill_default_locale',16);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (50,'2026_06_22_000003_i18n_expand_faqs_localized_columns',17);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (51,'2026_06_22_000004_i18n_backfill_faqs_default_locale',17);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (52,'2026_06_22_000005_i18n_expand_core_values_localized_columns',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (53,'2026_06_22_000006_i18n_backfill_core_values_default_locale',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (54,'2026_06_22_000007_i18n_expand_teams_localized_columns',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (55,'2026_06_22_000008_i18n_backfill_teams_default_locale',18);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (56,'2026_06_22_000010_i18n_expand_service_categories_localized_columns',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (57,'2026_06_22_000011_i18n_backfill_service_categories_default_locale',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (58,'2026_06_22_000012_i18n_expand_hero_banners_localized_columns',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (59,'2026_06_22_000013_i18n_backfill_hero_banners_default_locale',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (60,'2026_06_22_000014_i18n_expand_key_metrics_localized_columns',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (61,'2026_06_22_000015_i18n_backfill_key_metrics_default_locale',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (62,'2026_06_22_000016_i18n_expand_about_histories_localized_columns',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (63,'2026_06_22_000017_i18n_backfill_about_histories_default_locale',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (64,'2026_06_22_000018_i18n_expand_company_documents_localized_columns',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (65,'2026_06_22_000019_i18n_backfill_company_documents_default_locale',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (66,'2026_06_22_000020_i18n_expand_office_locations_localized_columns',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (67,'2026_06_22_000021_i18n_backfill_office_locations_default_locale',19);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (68,'2026_06_22_100000_add_seo_analytics_to_settings',20);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (69,'2026_06_22_110000_add_reference_to_messages',21);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (70,'2026_06_22_120000_add_lead_source_to_messages',22);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (71,'2026_06_22_130000_add_created_at_index_to_messages',23);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (72,'2026_06_23_000001_create_company_credentials_table',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (73,'2026_06_23_000002_create_company_credential_items_table',24);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (74,'2026_06_24_000001_add_partner_to_projects_table',25);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (75,'2026_07_06_000010_i18n_expand_news_categories_localized_columns',26);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (76,'2026_07_06_000011_i18n_backfill_news_categories_default_locale',26);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (77,'2026_07_06_000020_create_failed_jobs_table',27);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (78,'2026_07_06_000030_create_password_reset_tokens_table',28);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (79,'2026_07_06_000040_add_two_factor_columns_to_admins_table',29);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (80,'2026_08_05_145040_create_permission_tables',30);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (81,'2026_08_05_155007_change_admins_role_to_string',31);
