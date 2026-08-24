/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `admin_accesses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_accesses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `username` varchar(255) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admin_accesses_username_unique` (`username`),
  KEY `admin_accesses_created_by_foreign` (`created_by`),
  CONSTRAINT `admin_accesses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `admin_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `admin_id` bigint unsigned NOT NULL,
  `module` varchar(255) NOT NULL,
  `action` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `target_id` bigint unsigned DEFAULT NULL,
  `data` json DEFAULT NULL,
  `laporan_pembayaran_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admin_logs_admin_id_foreign` (`admin_id`),
  KEY `admin_logs_laporan_pembayaran_id_foreign` (`laporan_pembayaran_id`),
  KEY `admin_logs_module_index` (`module`),
  CONSTRAINT `admin_logs_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `admin_logs_laporan_pembayaran_id_foreign` FOREIGN KEY (`laporan_pembayaran_id`) REFERENCES `laporan_pembayaran` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` int NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `laporan_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `laporan_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `laporan_pembayaran_id` bigint unsigned NOT NULL,
  `loan_id` varchar(255) NOT NULL,
  `item_code` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `loan_date` timestamp NULL DEFAULT NULL,
  `due_date` timestamp NULL DEFAULT NULL,
  `return_date` timestamp NULL DEFAULT NULL,
  `keterlambatan` int NOT NULL,
  `denda_asli` int NOT NULL,
  `denda_final` int NOT NULL,
  `diskon_per_item` int NOT NULL,
  `keterangan` text,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `laporan_items_laporan_pembayaran_id_foreign` (`laporan_pembayaran_id`),
  CONSTRAINT `laporan_items_laporan_pembayaran_id_foreign` FOREIGN KEY (`laporan_pembayaran_id`) REFERENCES `laporan_pembayaran` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `laporan_pembayaran`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `laporan_pembayaran` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `member_id` varchar(255) NOT NULL,
  `member_name` varchar(255) NOT NULL,
  `metode_pembayaran` varchar(255) NOT NULL,
  `status_pembayaran` varchar(255) NOT NULL,
  `invoice_id` varchar(255) DEFAULT NULL,
  `total_denda_asli` int NOT NULL,
  `total_diskon` int NOT NULL DEFAULT '0',
  `total_denda_final` int NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `loan_return_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `loan_return_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `laporan_pembayaran_id` bigint unsigned DEFAULT NULL,
  `laporan_item_id` bigint unsigned DEFAULT NULL,
  `loan_id` varchar(255) NOT NULL,
  `member_id` varchar(255) DEFAULT NULL,
  `member_name` varchar(255) DEFAULT NULL,
  `item_code` varchar(255) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `payment_method` varchar(255) DEFAULT NULL,
  `source` varchar(255) DEFAULT NULL,
  `success` tinyint(1) NOT NULL DEFAULT '0',
  `http_status` smallint unsigned DEFAULT NULL,
  `request_payload` json DEFAULT NULL,
  `response_body` text,
  `error_message` text,
  `attempted_by` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `loan_return_logs_laporan_pembayaran_id_foreign` (`laporan_pembayaran_id`),
  KEY `loan_return_logs_laporan_item_id_foreign` (`laporan_item_id`),
  KEY `loan_return_logs_loan_id_index` (`loan_id`),
  KEY `loan_return_logs_member_id_index` (`member_id`),
  KEY `loan_return_logs_payment_method_index` (`payment_method`),
  KEY `loan_return_logs_source_index` (`source`),
  KEY `loan_return_logs_success_index` (`success`),
  CONSTRAINT `loan_return_logs_laporan_item_id_foreign` FOREIGN KEY (`laporan_item_id`) REFERENCES `laporan_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `loan_return_logs_laporan_pembayaran_id_foreign` FOREIGN KEY (`laporan_pembayaran_id`) REFERENCES `laporan_pembayaran` (`id`) ON DELETE SET NULL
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
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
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
  `key` varchar(255) NOT NULL,
  `value` text,
  `file_data` longtext,
  `file_mime` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `status` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `laporan_pembayaran_id` bigint unsigned DEFAULT NULL,
  `member_id` varchar(255) NOT NULL,
  `member_name` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `id_periode` varchar(255) DEFAULT NULL,
  `total_denda` decimal(15,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `status_member_id_index` (`member_id`),
  KEY `status_laporan_pembayaran_id_foreign` (`laporan_pembayaran_id`),
  CONSTRAINT `status_laporan_pembayaran_id_foreign` FOREIGN KEY (`laporan_pembayaran_id`) REFERENCES `laporan_pembayaran` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `surat_bebas_pustaka`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `surat_bebas_pustaka` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `urutan` int DEFAULT NULL,
  `nomor_surat` varchar(255) DEFAULT NULL,
  `nomor_b` varchar(255) DEFAULT NULL,
  `nomor_surat_assigned_at` timestamp NULL DEFAULT NULL,
  `nomor_surat_assigned_by` varchar(255) DEFAULT NULL,
  `nim` varchar(255) NOT NULL,
  `nama` varchar(255) NOT NULL,
  `prodi` varchar(255) NOT NULL,
  `no_anggota` varchar(255) NOT NULL,
  `alamat` text,
  `admin_pencetak` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `surat_bebas_pustaka_nim_unique` (`nim`),
  UNIQUE KEY `surat_bebas_pustaka_nomor_surat_unique` (`nomor_surat`),
  KEY `surat_bebas_pustaka_nim_index` (`nim`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `keycloak_id` varchar(255) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `username` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '0',
  `kc_payload` json DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_keycloak_id_unique` (`keycloak_id`),
  UNIQUE KEY `users_username_unique` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'0001_01_01_000000_create_users_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (2,'0001_01_01_000001_create_cache_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (4,'2025_11_12_073634_create_statuses_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (5,'2025_11_13_081602_create_laporan_pembayarans_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (6,'2025_11_13_092206_modify_laporan_pembayaran_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (7,'2025_11_13_092231_create_laporan_items_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (8,'2025_11_13_095754_create_admin_logs_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (9,'2026_01_05_152719_create_settings_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (10,'2026_01_13_195141_add_periode_and_total_to_statuses_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (11,'2026_01_13_195242_add_periode_and_total_to_statuses_table',1);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (12,'2026_01_14_144517_create_surat_bebas_pustakas_table',2);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (13,'2026_01_14_153352_add_urutan_to_surat_bebas_pustaka_table',3);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (14,'2026_01_14_222750_upgrade_admin_logs_table',4);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (15,'2026_01_14_224438_cleanup_admin_logs_table',5);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (17,'2026_01_16_215825_normalize_status_pembayaran_case',6);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (19,'2026_06_29_000001_add_laporan_pembayaran_id_to_status_table',8);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (20,'2026_06_29_000002_add_file_fields_to_settings_table',9);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (21,'2026_06_30_000001_make_surat_nomor_manual',10);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (22,'2026_06_30_000002_add_unique_nim_to_surat_bebas_pustaka',11);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (24,'2026_07_08_000001_create_admin_accesses_table',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (25,'2026_07_08_000002_add_surat_penomoran_settings',12);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (26,'2026_07_09_135030_add_keterangan_to_laporan_items_table',13);
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (27,'2026_07_12_000003_create_loan_return_logs_table',14);
