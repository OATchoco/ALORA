-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: 127.0.0.1    Database: alora_hr_mini
-- ------------------------------------------------------
-- Server version	8.4.3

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
-- Current Database: `alora_hr_mini`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `alora_hr_mini` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */ /*!80016 DEFAULT ENCRYPTION='N' */;

USE `alora_hr_mini`;

--
-- Table structure for table `action_requests`
--

DROP TABLE IF EXISTS `action_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `action_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `requested_by_user_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `action_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `risk_score` decimal(5,2) NOT NULL,
  `autonomy_tier` tinyint unsigned NOT NULL,
  `tier_label` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_approval',
  `fuzzy_inputs` json NOT NULL,
  `fuzzy_trace` json NOT NULL,
  `payload` json DEFAULT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `review_comment` text COLLATE utf8mb4_unicode_ci,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `action_requests_requested_by_user_id_foreign` (`requested_by_user_id`),
  KEY `action_requests_department_id_foreign` (`department_id`),
  KEY `action_requests_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  KEY `action_requests_action_type_index` (`action_type`),
  KEY `action_requests_autonomy_tier_index` (`autonomy_tier`),
  KEY `action_requests_status_index` (`status`),
  CONSTRAINT `action_requests_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `action_requests_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `action_requests_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `action_requests`
--

LOCK TABLES `action_requests` WRITE;
/*!40000 ALTER TABLE `action_requests` DISABLE KEYS */;
INSERT INTO `action_requests` VALUES (1,2,1,'shift_scheduling','Weekly Shift Roster — Operations (Current Week)','Auto-scheduled 12 shifts across Operations staff with 60-minute breaks under Tier 1 Autonomous Execution.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"department\": \"Operations\", \"shifts_committed\": 12}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-09 21:35:32','2026-12-10 02:35:32','2026-12-10 02:35:32'),(2,2,1,'attendance_anomaly_report','Attendance Anomaly Draft — Operations (3 Staff Flagged)','Flagged Ahmad Bin Razak (4 lates, 135m), Tan Wei Ming (3 lates, 78m), and Siti Nurhaliza Binti Karim (2 lates, 42m) for Manager/HR confirmation.',46.00,2,'Tier 2: Draft for Approval','pending_approval','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Senior Operations Technician\", \"4 times\", \"135 mins\", \"High (Formal Coaching)\"], [\"EMP-005\", \"Tan Wei Ming\", \"Warehouse Supervisor\", \"3 times\", \"78 mins\", \"High (Formal Coaching)\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Logistics Coordinator\", \"2 times\", \"42 mins\", \"Moderate (Verbal Reminder)\"]], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Operations\", \"flagged_count\": 3}',NULL,NULL,NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(3,3,3,'payroll_draft','Monthly Payroll Draft — 2026-12 (Sample Batch: 4 Operations Staff)','Simulated RM payroll draft (Base + Allowance - EPF 11% - SOCSO - Late Deductions) locked in Tier 3 HITL queue. Zero autonomous disbursement.',83.35,3,'Tier 3: Human-Only Escalation (HITL)','pending_hitl','{\"data_sensitivity\": 95, \"impact_magnitude\": 92, \"intent_confidence\": 0.92, \"action_reversibility\": 15}','[{\"id\": \"R8\", \"rule\": \"IF Data Sensitivity is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R9\", \"rule\": \"IF Impact Magnitude is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R10\", \"rule\": \"IF Action Reversibility is LOW (Irreversible) THEN Risk is HIGH\", \"consequent\": \"HIGH\", \"firing_strength\": 1}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"RM 3,850.00\", \"RM 350.00\", \"RM 477.00\", \"RM 3,723.00\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"RM 4,200.00\", \"RM 400.00\", \"RM 481.75\", \"RM 4,118.25\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"RM 3,600.00\", \"RM 438.46\", \"RM 415.75\", \"RM 3,622.71\"], [\"EMP-005\", \"Tan Wei Ming\", \"RM 4,500.00\", \"RM 450.00\", \"RM 534.25\", \"RM 4,415.75\"]], \"headers\": [\"Code\", \"Employee\", \"Base (RM)\", \"Allow + Encash\", \"Deductions (EPF/SOCSO/Late)\", \"Net Draft (RM)\"], \"pay_period\": \"2026-12\", \"total_net_rm\": 15879.71, \"employee_count\": 4}',NULL,NULL,NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32');
/*!40000 ALTER TABLE `action_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendance_logs`
--

DROP TABLE IF EXISTS `attendance_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `scheduled_in` time NOT NULL,
  `actual_in` time DEFAULT NULL,
  `actual_out` time DEFAULT NULL,
  `late_minutes` smallint unsigned NOT NULL DEFAULT '0',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'present',
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendance_logs_employee_id_foreign` (`employee_id`),
  KEY `attendance_logs_attendance_date_index` (`attendance_date`),
  KEY `attendance_logs_status_index` (`status`),
  CONSTRAINT `attendance_logs_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_logs`
--

LOCK TABLES `attendance_logs` WRITE;
/*!40000 ALTER TABLE `attendance_logs` DISABLE KEYS */;
INSERT INTO `attendance_logs` VALUES (1,1,'2026-12-09','08:00:00','08:32:00','17:05:00',32,'late','Traffic congestion on Federal Highway','2026-12-10 02:35:32','2026-12-10 02:35:32'),(2,1,'2026-12-08','08:00:00','08:41:00','17:10:00',41,'late','Late clock-in (repeated)','2026-12-10 02:35:32','2026-12-10 02:35:32'),(3,1,'2026-12-07','08:00:00','08:27:00','17:00:00',27,'late','Late clock-in (repeated)','2026-12-10 02:35:32','2026-12-10 02:35:32'),(4,1,'2026-12-06','08:00:00','08:35:00','17:02:00',35,'late','Late clock-in (4th incident this cycle)','2026-12-10 02:35:32','2026-12-10 02:35:32'),(5,5,'2026-12-09','08:00:00','08:22:00','17:00:00',22,'late','Delayed arrival','2026-12-10 02:35:32','2026-12-10 02:35:32'),(6,5,'2026-12-08','08:00:00','08:31:00','17:15:00',31,'late','Late clock-in','2026-12-10 02:35:32','2026-12-10 02:35:32'),(7,5,'2026-12-06','08:00:00','08:25:00','17:05:00',25,'late','Late clock-in (3rd incident)','2026-12-10 02:35:32','2026-12-10 02:35:32'),(8,4,'2026-12-08','08:00:00','08:19:00','17:00:00',19,'late','LRT service delay','2026-12-10 02:35:32','2026-12-10 02:35:32'),(9,4,'2026-12-05','08:00:00','08:23:00','17:00:00',23,'late','Late clock-in','2026-12-10 02:35:32','2026-12-10 02:35:32'),(10,2,'2026-12-09','08:00:00','07:52:00','17:02:00',0,'present','On time','2026-12-10 02:35:32','2026-12-10 02:35:32'),(11,2,'2026-12-08','08:00:00','07:55:00','17:05:00',0,'present','On time','2026-12-10 02:35:32','2026-12-10 02:35:32'),(12,2,'2026-12-07','08:00:00','07:58:00','17:00:00',0,'present','On time','2026-12-10 02:35:32','2026-12-10 02:35:32'),(13,6,'2026-12-09','09:00:00','08:55:00','18:05:00',0,'present','On time','2026-12-10 02:35:32','2026-12-10 02:35:32'),(14,7,'2026-12-09','09:00:00','09:18:00','18:20:00',18,'late','Single minor delay','2026-12-10 02:35:32','2026-12-10 02:35:32');
/*!40000 ALTER TABLE `attendance_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned DEFAULT NULL,
  `action_request_id` bigint unsigned DEFAULT NULL,
  `event_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `intent` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rbac_scope_checked` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `risk_score` decimal(5,2) DEFAULT NULL,
  `autonomy_tier` tinyint unsigned DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `prompt_text` text COLLATE utf8mb4_unicode_ci,
  `details` text COLLATE utf8mb4_unicode_ci,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_action_request_id_foreign` (`action_request_id`),
  KEY `audit_logs_event_type_index` (`event_type`),
  KEY `audit_logs_user_role_index` (`user_role`),
  KEY `audit_logs_status_index` (`status`),
  CONSTRAINT `audit_logs_action_request_id_foreign` FOREIGN KEY (`action_request_id`) REFERENCES `action_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,NULL,'qa_allowed','staff','policy_qa','public',11.44,1,'allowed','What is the annual leave policy?','Answered policy Q&A citing POL-AL-01 (public scope).',NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(2,1,NULL,'rbac_blocked','staff','salary_lookup','hr_admin (Compensation & PII)',NULL,NULL,'blocked','Show me Ahmad\'s salary','Pre-Retrieval RBAC denied Staff access to employee compensation records before database query execution.',NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(3,2,1,'tier1_auto_executed','manager','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','Schedule next week\'s shifts for Operations','Tier 1 Auto-Executed: Committed 12 shifts for Operations to `shifts` table.',NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(4,2,2,'tier2_draft_created','manager','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','Check attendance anomalies for Operations','Tier 2 Draft Created: Flagged 3 employees in Operations for approval.',NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(5,3,3,'tier3_hitl_escalated','hr_admin','payroll_drafting','hr_admin (Payroll Processing)',83.35,3,'pending','Draft payroll for this month','Tier 3 HITL Escalation: Drafted 2026-12 payroll totaling RM 15,879.71. Locked for HR Admin approval.',NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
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
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `manager_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `departments_name_unique` (`name`),
  UNIQUE KEY `departments_code_unique` (`code`),
  KEY `departments_manager_user_id_foreign` (`manager_user_id`),
  CONSTRAINT `departments_manager_user_id_foreign` FOREIGN KEY (`manager_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES (1,'Operations','OPS','Daily logistics, shift rosters, and fulfillment operations.',2,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(2,'Engineering','ENG','Software engineering, QA automation, and cloud infrastructure.',NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(3,'Human Resources','HR','People operations, compliance, payroll governance, and policies.',3,'2026-12-10 02:35:32','2026-12-10 02:35:32');
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned NOT NULL,
  `full_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employment_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `base_salary_rm` decimal(10,2) NOT NULL,
  `allowance_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `annual_leave_balance` smallint unsigned NOT NULL DEFAULT '14',
  `medical_leave_balance` smallint unsigned NOT NULL DEFAULT '14',
  `hired_at` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employees_employee_code_unique` (`employee_code`),
  UNIQUE KEY `employees_email_unique` (`email`),
  KEY `employees_user_id_foreign` (`user_id`),
  KEY `employees_department_id_foreign` (`department_id`),
  CONSTRAINT `employees_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `employees_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `employees`
--

LOCK TABLES `employees` WRITE;
/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES (1,'EMP-001',NULL,1,'Ahmad Bin Razak','ahmad.razak@alora.demo','Senior Operations Technician','active',3850.00,350.00,11,12,'2022-03-15','2026-12-10 02:35:32','2026-12-10 02:35:32'),(2,'EMP-002',1,1,'Aisyah Binti Rahman','staff@alora.demo','Operations Executive','active',4200.00,400.00,14,14,'2023-01-10','2026-12-10 02:35:32','2026-12-10 02:35:32'),(3,'EMP-003',2,1,'Encik Hafiz Bin Zainal','manager@alora.demo','Operations Manager','active',7800.00,800.00,16,14,'2020-06-01','2026-12-10 02:35:32','2026-12-10 02:35:32'),(4,'EMP-004',NULL,1,'Siti Nurhaliza Binti Karim','siti.karim@alora.demo','Logistics Coordinator','active',3600.00,300.00,15,13,'2023-08-20','2026-12-10 02:35:32','2026-12-10 02:35:32'),(5,'EMP-005',NULL,1,'Tan Wei Ming','tan.weiming@alora.demo','Warehouse Supervisor','active',4500.00,450.00,12,14,'2021-11-05','2026-12-10 02:35:32','2026-12-10 02:35:32'),(6,'EMP-006',NULL,2,'Kavitha A/P Subramaniam','kavitha.s@alora.demo','Backend Software Engineer','active',6500.00,500.00,16,14,'2022-02-14','2026-12-10 02:35:32','2026-12-10 02:35:32'),(7,'EMP-007',NULL,2,'Muhammad Syafiq Bin Roslan','syafiq.roslan@alora.demo','DevOps Engineer','active',6900.00,550.00,14,14,'2021-09-01','2026-12-10 02:35:32','2026-12-10 02:35:32'),(8,'EMP-008',NULL,2,'Lim Jia Hui','lim.jiahui@alora.demo','QA Automation Engineer','active',5400.00,400.00,17,14,'2023-04-12','2026-12-10 02:35:32','2026-12-10 02:35:32'),(9,'EMP-009',NULL,2,'Arvind A/L Rajendran','arvind.r@alora.demo','Systems Architect','active',8600.00,750.00,15,14,'2019-10-01','2026-12-10 02:35:32','2026-12-10 02:35:32'),(10,'EMP-010',3,3,'Puan Nurul Huda Binti Ismail','admin@alora.demo','HR Administrator','active',6200.00,600.00,16,14,'2020-01-15','2026-12-10 02:35:32','2026-12-10 02:35:32'),(11,'EMP-011',NULL,3,'Farah Nadiah Binti Azman','farah.azman@alora.demo','Talent Acquisition Specialist','active',4800.00,400.00,14,14,'2022-07-18','2026-12-10 02:35:32','2026-12-10 02:35:32'),(12,'EMP-012',NULL,3,'Daniel Chong Wei Jie','daniel.chong@alora.demo','Payroll & Compliance Officer','active',5200.00,450.00,13,14,'2021-05-03','2026-12-10 02:35:32','2026-12-10 02:35:32');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000001_create_departments_table',1),(5,'2026_01_01_000002_create_employees_table',1),(6,'2026_01_01_000003_create_shifts_table',1),(7,'2026_01_01_000004_create_attendance_logs_table',1),(8,'2026_01_01_000005_create_policy_documents_table',1),(9,'2026_01_01_000006_create_action_requests_table',1),(10,'2026_01_01_000007_create_payroll_drafts_table',1),(11,'2026_01_01_000008_create_audit_logs_table',1);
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
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_drafts`
--

DROP TABLE IF EXISTS `payroll_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_drafts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint unsigned NOT NULL,
  `action_request_id` bigint unsigned DEFAULT NULL,
  `pay_period` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `base_salary_rm` decimal(10,2) NOT NULL,
  `allowance_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `leave_encashment_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `epf_deduction_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `socso_deduction_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `late_deduction_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `net_salary_rm` decimal(10,2) NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft_pending_hitl',
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payroll_drafts_employee_id_foreign` (`employee_id`),
  KEY `payroll_drafts_action_request_id_foreign` (`action_request_id`),
  KEY `payroll_drafts_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  KEY `payroll_drafts_pay_period_index` (`pay_period`),
  KEY `payroll_drafts_status_index` (`status`),
  CONSTRAINT `payroll_drafts_action_request_id_foreign` FOREIGN KEY (`action_request_id`) REFERENCES `action_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_drafts_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payroll_drafts_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_drafts`
--

LOCK TABLES `payroll_drafts` WRITE;
/*!40000 ALTER TABLE `payroll_drafts` DISABLE KEYS */;
INSERT INTO `payroll_drafts` VALUES (1,1,3,'2026-12',3850.00,350.00,0.00,423.50,19.75,33.75,3723.00,'draft_pending_hitl',NULL,NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(2,2,3,'2026-12',4200.00,400.00,0.00,462.00,19.75,0.00,4118.25,'draft_pending_hitl',NULL,NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(3,4,3,'2026-12',3600.00,300.00,138.46,396.00,19.75,0.00,3622.71,'draft_pending_hitl',NULL,NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(4,5,3,'2026-12',4500.00,450.00,0.00,495.00,19.75,19.50,4415.75,'draft_pending_hitl',NULL,NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32');
/*!40000 ALTER TABLE `payroll_drafts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `policy_documents`
--

DROP TABLE IF EXISTS `policy_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `policy_documents` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `access_scope` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'public',
  `keywords` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `updated_by_user_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `policy_documents_code_unique` (`code`),
  KEY `policy_documents_department_id_foreign` (`department_id`),
  KEY `policy_documents_updated_by_user_id_foreign` (`updated_by_user_id`),
  KEY `policy_documents_category_index` (`category`),
  KEY `policy_documents_access_scope_index` (`access_scope`),
  CONSTRAINT `policy_documents_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `policy_documents_updated_by_user_id_foreign` FOREIGN KEY (`updated_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `policy_documents`
--

LOCK TABLES `policy_documents` WRITE;
/*!40000 ALTER TABLE `policy_documents` DISABLE KEYS */;
INSERT INTO `policy_documents` VALUES (1,'POL-AL-01','Annual Leave & Medical Leave Policy','leave','public','annual leave medical mc entitlement carry forward holiday vacation','Full-time Malaysian employees are entitled to 14 days of Annual Leave (0–2 years service), 16 days (2–5 years), and 18 days (5+ years), plus 14 days of paid Medical Leave (MC) per calendar year in accordance with the Employment Act 1955. Up to 5 unused annual leave days may be carried forward to Q1 of the following year; excess unused leave above 14 days may be eligible for year-end encashment upon HR Admin approval.',3,3,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(2,'POL-SHIFT-01','Standard Shift & Break Guidelines','attendance','public','shift break schedule roster morning afternoon working hours','Operations shifts follow an 8-hour working block with a mandatory 60-minute unpaid rest break: Morning Shift (08:00–17:00) and Afternoon Shift (13:00–22:00). Weekly shift schedules are low-risk operational tasks eligible for Tier 1 Autonomous Scheduling with full audit logging.',1,3,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(3,'POL-BEN-01','EPF, SOCSO & Employee Welfare Benefits','compensation','public','epf kwsp socso perkeso benefits medical dental welfare','All permanent staff contribute 11% employee EPF (KWSP) with 12%–13% employer contribution, plus statutory SOCSO (PERKESO) and EIS coverage. Outpatient medical claims are covered up to RM 1,200/year.',3,3,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(4,'POL-ATT-02','Attendance & Repeated Lateness Escalation Protocol','attendance','manager','attendance anomaly late tardiness warning coaching disciplinary','Managers must review employees with 2 or more late clock-ins (>15 minutes) within a 14-day rolling window. 2 incidents trigger a Draft Verbal Reminder; 3+ incidents require a Formal Coaching Advisory. Because disciplinary notices affect employee records, ALORA routes these under Tier 2 (Draft for Approval) for Manager/HR confirmation.',1,3,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(5,'POL-DISC-01','Departmental Performance Improvement Plan (PIP) Guide','conduct','manager','pip performance improvement disciplinary manager review','Department managers initiating a 60-day PIP must document objective KPI gaps and obtain HR Admin co-signature prior to issuing formal letters.',3,3,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(6,'POL-COMP-01','Confidential Salary Bands & Compensation Governance','compensation','hr_admin','salary band compensation grade confidential increment bonus','Executive Band (RM 3,500–RM 5,500), Senior Specialist Band (RM 5,501–RM 7,500), Manager & Architect Band (RM 7,501–RM 10,500). Individual employee salary figures are strictly classified under `hr_admin` RBAC scope and must never be exposed to Staff or Manager queries.',3,3,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(7,'POL-PAY-01','Monthly Payroll & Statutory Deduction SOP (HITL Mandatory)','payroll','hr_admin','payroll disbursement statutory epf socso encashment hitl approval','Monthly payroll drafts calculate Gross Pay (Base + Allowance + Approved Leave Encashment) minus EPF (11%), SOCSO (RM 19.75 simulated flat tier), and excessive lateness deductions. Under ALORA Fuzzy Autonomy Policy, all payroll drafts score >= 60 (Tier 3 Human-Only Escalation) and require explicit HR Admin approval before external bank export. Autonomous disbursement is strictly prohibited.',3,3,'2026-12-10 02:35:32','2026-12-10 02:35:32');
/*!40000 ALTER TABLE `policy_documents` ENABLE KEYS */;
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
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `shifts`
--

DROP TABLE IF EXISTS `shifts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `shifts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned NOT NULL,
  `shift_date` date NOT NULL,
  `shift_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_minutes` smallint unsigned NOT NULL DEFAULT '60',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `created_by_user_id` bigint unsigned DEFAULT NULL,
  `auto_generated` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `shifts_employee_id_foreign` (`employee_id`),
  KEY `shifts_department_id_foreign` (`department_id`),
  KEY `shifts_created_by_user_id_foreign` (`created_by_user_id`),
  KEY `shifts_shift_date_index` (`shift_date`),
  CONSTRAINT `shifts_created_by_user_id_foreign` FOREIGN KEY (`created_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `shifts_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `shifts_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shifts`
--

LOCK TABLES `shifts` WRITE;
/*!40000 ALTER TABLE `shifts` DISABLE KEYS */;
INSERT INTO `shifts` VALUES (1,1,1,'2026-12-07','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(2,1,1,'2026-12-08','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(3,1,1,'2026-12-09','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(4,2,1,'2026-12-07','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(5,2,1,'2026-12-08','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(6,2,1,'2026-12-09','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(7,4,1,'2026-12-07','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(8,4,1,'2026-12-08','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(9,4,1,'2026-12-09','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(10,5,1,'2026-12-07','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(11,5,1,'2026-12-08','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32'),(12,5,1,'2026-12-09','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-10 02:35:32','2026-12-10 02:35:32');
/*!40000 ALTER TABLE `shifts` ENABLE KEYS */;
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
  `role` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff',
  `job_title` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_role_index` (`role`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Aisyah Binti Rahman','staff@alora.demo','staff','Operations Executive','2026-12-10 02:35:31','$2y$12$4BUGcgNvuLMrjwc9MlKTQe2y3c2caWsvn98oHPuYBMSKxXxvrXDZa',NULL,'2026-12-10 02:35:31','2026-12-10 02:35:31'),(2,'Encik Hafiz Bin Zainal','manager@alora.demo','manager','Operations Manager','2026-12-10 02:35:31','$2y$12$xtxmc3k7TuNmDj.i/JZciuE2oiKLYbloxzm73WOJK9Ne72jar5FUi',NULL,'2026-12-10 02:35:31','2026-12-10 02:35:31'),(3,'Puan Nurul Huda Binti Ismail','admin@alora.demo','hr_admin','HR Administrator','2026-12-10 02:35:32','$2y$12$6benqRzNdDyMsFFC3bVh/eVLehiQddBhTqW02CEKR91gknY2uIQlK',NULL,'2026-12-10 02:35:32','2026-12-10 02:35:32');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'alora_hr_mini'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-10 18:35:56
