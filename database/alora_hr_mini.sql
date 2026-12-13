-- Exact snapshot synced from Wasmer Edge (2026-12-14 01:11:59 MYT)
CREATE DATABASE IF NOT EXISTS `alora_hr_mini` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `alora_hr_mini`;

-- MySQL dump 10.13  Distrib 8.4.3, for Win64 (x86_64)
--
-- Host: db.fr-roub1.bengt.wasmernet.com    Database: db_72251eaa
-- ------------------------------------------------------
-- Server version	8.4.11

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
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `action_requests`
--

LOCK TABLES `action_requests` WRITE;
/*!40000 ALTER TABLE `action_requests` DISABLE KEYS */;
INSERT INTO `action_requests` VALUES (1,2,1,'shift_scheduling','Weekly Shift Roster — Operations (Current Week)','Auto-scheduled 12 shifts across Operations staff with 60-minute breaks under Tier 1 Autonomous Execution.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"department\": \"Operations\", \"shifts_committed\": 12}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-11 11:22:47','2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,2,1,'attendance_anomaly_report','Attendance Anomaly Draft — Operations (3 Staff Flagged)','Flagged Ahmad Bin Razak (4 lates, 135m), Tan Wei Ming (3 lates, 78m), and Siti Nurhaliza Binti Karim (2 lates, 42m) for Manager/HR confirmation.',46.00,2,'Tier 2: Draft for Approval','approved','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Senior Operations Technician\", \"4 times\", \"135 mins\", \"High (Formal Coaching)\"], [\"EMP-005\", \"Tan Wei Ming\", \"Warehouse Supervisor\", \"3 times\", \"78 mins\", \"High (Formal Coaching)\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Logistics Coordinator\", \"2 times\", \"42 mins\", \"Moderate (Verbal Reminder)\"]], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Operations\", \"flagged_count\": 3}',3,'Approved and committed via HITL Dashboard.','2026-12-13 15:37:32','2026-12-11 16:22:47','2026-12-13 15:37:32'),(3,3,3,'payroll_draft','Monthly Payroll Draft — 2026-12 (Sample Batch: 4 Operations Staff)','Simulated RM payroll draft (Base + Allowance - EPF 11% - SOCSO - Late Deductions) locked in Tier 3 HITL queue. Zero autonomous disbursement.',83.35,3,'Tier 3: Human-Only Escalation (HITL)','approved','{\"data_sensitivity\": 95, \"impact_magnitude\": 92, \"intent_confidence\": 0.92, \"action_reversibility\": 15}','[{\"id\": \"R8\", \"rule\": \"IF Data Sensitivity is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R9\", \"rule\": \"IF Impact Magnitude is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R10\", \"rule\": \"IF Action Reversibility is LOW (Irreversible) THEN Risk is HIGH\", \"consequent\": \"HIGH\", \"firing_strength\": 1}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"RM 3,850.00\", \"RM 350.00\", \"RM 477.00\", \"RM 3,723.00\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"RM 4,200.00\", \"RM 400.00\", \"RM 481.75\", \"RM 4,118.25\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"RM 3,600.00\", \"RM 438.46\", \"RM 415.75\", \"RM 3,622.71\"], [\"EMP-005\", \"Tan Wei Ming\", \"RM 4,500.00\", \"RM 450.00\", \"RM 534.25\", \"RM 4,415.75\"]], \"headers\": [\"Code\", \"Employee\", \"Base (RM)\", \"Allow + Encash\", \"Deductions (EPF/SOCSO/Late)\", \"Net Draft (RM)\"], \"pay_period\": \"2026-12\", \"total_net_rm\": 15879.71, \"employee_count\": 4}',3,'Approved and committed via HITL Dashboard.','2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(4,2,2,'shift_scheduling','Weekly Shift Roster — Engineering (Week of 14 Dec 2026)','Auto-scheduled 20 weekday shifts across 4 Engineering staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-006\", \"Kavitha A/P Subramaniam\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-007\", \"Muhammad Syafiq Bin Roslan\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-008\", \"Lim Jia Hui\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-009\", \"Arvind A/L Rajendran\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"]], \"department\": \"Engineering\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 20}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 14:58:28','2026-12-13 14:58:28','2026-12-13 14:58:28'),(5,2,1,'shift_scheduling','Weekly Shift Roster — Operations (Week of 14 Dec 2026)','Auto-scheduled 25 weekday shifts across 5 Operations staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-005\", \"Tan Wei Ming\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"]], \"department\": \"Operations\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 25}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:11:08','2026-12-13 15:11:08','2026-12-13 15:11:08'),(6,2,1,'leave_and_reschedule','Annual Leave & Shift Rebalance — Tan Wei Ming (18 Dec 2026)','Recorded Annual Leave for Tan Wei Ming on Fri, 18 Dec 2026 (balance 12→11 days), removed their shift, and rebalanced 4 Operations staff.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 20, \"impact_magnitude\": 22, \"intent_confidence\": 0.93, \"action_reversibility\": 88}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-005\", \"Tan Wei Ming\", \"ON LEAVE (Annual)\", \"—\", \"12 → 11 days\", \"Morning (08:00–18:00) removed\"], [\"EMP-001\", \"Ahmad Bin Razak\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"]], \"department\": \"Operations\", \"leave_type\": \"annual\", \"target_date\": \"2026-12-18\", \"balance_after\": 11, \"employee_code\": \"EMP-005\", \"employee_name\": \"Tan Wei Ming\", \"balance_before\": 12, \"rebalanced_staff_count\": 4}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:31:57','2026-12-13 15:31:57','2026-12-13 15:31:57'),(7,2,1,'leave_cancel_and_reschedule','Cancel Annual Leave & Reschedule — Tan Wei Ming (18 Dec 2026)','Cancelled Annual Leave for Tan Wei Ming on Fri, 18 Dec 2026, restored balance (11→12 days), and rescheduled 5 Operations staff.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 18, \"impact_magnitude\": 20, \"intent_confidence\": 0.94, \"action_reversibility\": 90}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-005\", \"Tan Wei Ming\", \"Morning Shift\", \"08:00–17:00\", \"11 → 12 days (+1)\", \"Leave cancelled & restored to roster\"]], \"department\": \"Operations\", \"leave_type\": \"annual\", \"target_date\": \"2026-12-18\", \"balance_after\": 12, \"employee_code\": \"EMP-005\", \"employee_name\": \"Tan Wei Ming\", \"balance_before\": 11, \"rescheduled_staff_count\": 5}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:32:52','2026-12-13 15:32:52','2026-12-13 15:32:52'),(8,2,1,'leave_and_reschedule','Annual Leave & Shift Rebalance — Tan Wei Ming (18 Dec 2026)','Recorded Annual Leave for Tan Wei Ming on Fri, 18 Dec 2026 (balance 12→11 days), removed their shift, and rebalanced 4 Operations staff.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 20, \"impact_magnitude\": 22, \"intent_confidence\": 0.93, \"action_reversibility\": 88}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-005\", \"Tan Wei Ming\", \"ON LEAVE (Annual)\", \"—\", \"12 → 11 days\", \"Morning (08:00–17:00) removed\"], [\"EMP-001\", \"Ahmad Bin Razak\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"]], \"department\": \"Operations\", \"leave_type\": \"annual\", \"target_date\": \"2026-12-18\", \"balance_after\": 11, \"employee_code\": \"EMP-005\", \"employee_name\": \"Tan Wei Ming\", \"balance_before\": 12, \"rebalanced_staff_count\": 4}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:34:30','2026-12-13 15:34:30','2026-12-13 15:34:30'),(9,2,1,'leave_cancel_and_reschedule','Cancel Annual Leave & Reschedule — Tan Wei Ming (18 Dec 2026)','Cancelled Annual Leave for Tan Wei Ming on Fri, 18 Dec 2026, restored balance (11→12 days), and rescheduled 5 Operations staff.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 18, \"impact_magnitude\": 20, \"intent_confidence\": 0.94, \"action_reversibility\": 90}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-005\", \"Tan Wei Ming\", \"Morning Shift\", \"08:00–17:00\", \"11 → 12 days (+1)\", \"Leave cancelled & restored to roster\"]], \"department\": \"Operations\", \"leave_type\": \"annual\", \"target_date\": \"2026-12-18\", \"balance_after\": 12, \"employee_code\": \"EMP-005\", \"employee_name\": \"Tan Wei Ming\", \"balance_before\": 11, \"rescheduled_staff_count\": 5}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:35:52','2026-12-13 15:35:52','2026-12-13 15:35:52'),(10,3,1,'attendance_anomaly_report','Attendance Anomaly Draft — Operations (3 Staff Flagged)','Detected 3 employee(s) in Operations with repeated lateness (>= 2 incidents). Draft notice queued for Manager/HR confirmation before issuing coaching advisories.',46.00,2,'Tier 2: Draft for Approval','rejected','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Senior Operations Technician\", \"4 times\", \"135 mins\", \"High (Formal Coaching)\"], [\"EMP-005\", \"Tan Wei Ming\", \"Warehouse Supervisor\", \"3 times\", \"78 mins\", \"High (Formal Coaching)\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Logistics Coordinator\", \"2 times\", \"42 mins\", \"Moderate (Verbal Reminder)\"]], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Operations\", \"flagged_count\": 3}',3,'done checking','2026-12-13 15:47:34','2026-12-13 15:44:01','2026-12-13 15:47:34'),(11,3,1,'attendance_anomaly_report','Attendance Anomaly Draft — Operations (3 Staff Flagged)','Detected 3 employee(s) in Operations with repeated lateness (>= 2 incidents). Draft notice queued for Manager/HR confirmation before issuing coaching advisories.',46.00,2,'Tier 2: Draft for Approval','rejected','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Senior Operations Technician\", \"4 times\", \"135 mins\", \"High (Formal Coaching)\"], [\"EMP-005\", \"Tan Wei Ming\", \"Warehouse Supervisor\", \"3 times\", \"78 mins\", \"High (Formal Coaching)\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Logistics Coordinator\", \"2 times\", \"42 mins\", \"Moderate (Verbal Reminder)\"]], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Operations\", \"flagged_count\": 3}',3,'done checking','2026-12-13 15:47:16','2026-12-13 15:44:23','2026-12-13 15:47:16'),(12,3,2,'attendance_anomaly_report','Attendance Anomaly Draft — Engineering (0 Staff Flagged)','Detected 0 employee(s) in Engineering with repeated lateness (>= 2 incidents). Draft notice queued for Manager/HR confirmation before issuing coaching advisories.',46.00,2,'Tier 2: Draft for Approval','approved','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Engineering\", \"flagged_count\": 0}',3,'Approved and committed via HITL Dashboard.','2026-12-13 15:47:27','2026-12-13 15:45:18','2026-12-13 15:47:27'),(13,3,3,'shift_scheduling','Weekly Shift Roster — Human Resources (Week of 14 Dec 2026)','Auto-scheduled 15 weekday shifts across 3 Human Resources staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-010\", \"Puan Nurul Huda Binti Ismail\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-011\", \"Farah Nadiah Binti Azman\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-012\", \"Daniel Chong Wei Jie\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"]], \"department\": \"Human Resources\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 15}',3,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:46:09','2026-12-13 15:46:09','2026-12-13 15:46:09'),(14,3,3,'shift_scheduling','Weekly Shift Roster — Human Resources (Week of 14 Dec 2026)','Auto-scheduled 15 weekday shifts across 3 Human Resources staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-010\", \"Puan Nurul Huda Binti Ismail\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-011\", \"Farah Nadiah Binti Azman\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-012\", \"Daniel Chong Wei Jie\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"]], \"department\": \"Human Resources\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 15}',3,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:46:47','2026-12-13 15:46:47','2026-12-13 15:46:47'),(15,3,1,'shift_scheduling','Weekly Shift Roster — Operations (Week of 14 Dec 2026)','Auto-scheduled 25 weekday shifts across 5 Operations staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-005\", \"Tan Wei Ming\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"]], \"department\": \"Operations\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 25}',3,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:53:52','2026-12-13 15:53:52','2026-12-13 15:53:52'),(16,3,NULL,'payroll_draft','Monthly Payroll Draft — 2026-12 (12 Employees)','Calculated simulated RM payroll draft (Base + Allowance + Leave Encashment - EPF 11% - SOCSO - Late Deductions) for 12 employees. Locked in Tier 3 HITL queue — NO payment disbursement executed.',83.35,3,'Tier 3: Human-Only Escalation (HITL)','approved','{\"data_sensitivity\": 95, \"impact_magnitude\": 92, \"intent_confidence\": 0.92, \"action_reversibility\": 15}','[{\"id\": \"R8\", \"rule\": \"IF Data Sensitivity is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R9\", \"rule\": \"IF Impact Magnitude is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R10\", \"rule\": \"IF Action Reversibility is LOW (Irreversible) THEN Risk is HIGH\", \"consequent\": \"HIGH\", \"firing_strength\": 1}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"RM 3,850.00\", \"RM 350.00\", \"RM 477.00\", \"RM 3,723.00\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"RM 4,200.00\", \"RM 400.00\", \"RM 481.75\", \"RM 4,118.25\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"RM 7,800.00\", \"RM 1,400.00\", \"RM 877.75\", \"RM 8,322.25\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"RM 3,600.00\", \"RM 438.46\", \"RM 415.75\", \"RM 3,622.71\"], [\"EMP-005\", \"Tan Wei Ming\", \"RM 4,500.00\", \"RM 450.00\", \"RM 534.25\", \"RM 4,415.75\"], [\"EMP-006\", \"Kavitha A/P Subramaniam\", \"RM 6,500.00\", \"RM 1,000.00\", \"RM 734.75\", \"RM 6,765.25\"], [\"EMP-007\", \"Muhammad Syafiq Bin Roslan\", \"RM 6,900.00\", \"RM 550.00\", \"RM 778.75\", \"RM 6,671.25\"], [\"EMP-008\", \"Lim Jia Hui\", \"RM 5,400.00\", \"RM 1,023.08\", \"RM 613.75\", \"RM 5,809.33\"], [\"EMP-009\", \"Arvind A/L Rajendran\", \"RM 8,600.00\", \"RM 1,080.77\", \"RM 965.75\", \"RM 8,715.02\"], [\"EMP-010\", \"Puan Nurul Huda Binti Ismail\", \"RM 6,200.00\", \"RM 1,076.92\", \"RM 701.75\", \"RM 6,575.17\"], [\"EMP-011\", \"Farah Nadiah Binti Azman\", \"RM 4,800.00\", \"RM 400.00\", \"RM 547.75\", \"RM 4,652.25\"], [\"EMP-012\", \"Daniel Chong Wei Jie\", \"RM 5,200.00\", \"RM 450.00\", \"RM 591.75\", \"RM 5,058.25\"]], \"headers\": [\"Code\", \"Employee\", \"Base (RM)\", \"Allow + Encash\", \"Deductions (EPF/SOCSO/Late)\", \"Net Draft (RM)\"], \"pay_period\": \"2026-12\", \"total_net_rm\": 68448.48, \"employee_count\": 12}',3,'Approved and committed via HITL Dashboard.','2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57');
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
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_logs`
--

LOCK TABLES `attendance_logs` WRITE;
/*!40000 ALTER TABLE `attendance_logs` DISABLE KEYS */;
INSERT INTO `attendance_logs` VALUES (1,1,'2026-12-10','08:00:00','08:32:00','17:05:00',32,'late','Traffic congestion on Federal Highway','2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,1,'2026-12-09','08:00:00','08:41:00','17:10:00',41,'late','Late clock-in (repeated)','2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,1,'2026-12-08','08:00:00','08:27:00','17:00:00',27,'late','Late clock-in (repeated)','2026-12-11 16:22:47','2026-12-11 16:22:47'),(4,1,'2026-12-07','08:00:00','08:35:00','17:02:00',35,'late','Late clock-in (4th incident this cycle)','2026-12-11 16:22:47','2026-12-11 16:22:47'),(5,5,'2026-12-10','08:00:00','08:22:00','17:00:00',22,'late','Delayed arrival','2026-12-11 16:22:47','2026-12-11 16:22:47'),(6,5,'2026-12-09','08:00:00','08:31:00','17:15:00',31,'late','Late clock-in','2026-12-11 16:22:47','2026-12-11 16:22:47'),(7,5,'2026-12-07','08:00:00','08:25:00','17:05:00',25,'late','Late clock-in (3rd incident)','2026-12-11 16:22:47','2026-12-11 16:22:47'),(8,4,'2026-12-09','08:00:00','08:19:00','17:00:00',19,'late','LRT service delay','2026-12-11 16:22:47','2026-12-11 16:22:47'),(9,4,'2026-12-06','08:00:00','08:23:00','17:00:00',23,'late','Late clock-in','2026-12-11 16:22:47','2026-12-11 16:22:47'),(10,2,'2026-12-10','08:00:00','07:52:00','17:02:00',0,'present','On time','2026-12-11 16:22:47','2026-12-11 16:22:47'),(11,2,'2026-12-09','08:00:00','07:55:00','17:05:00',0,'present','On time','2026-12-11 16:22:47','2026-12-11 16:22:47'),(12,2,'2026-12-08','08:00:00','07:58:00','17:00:00',0,'present','On time','2026-12-11 16:22:47','2026-12-11 16:22:47'),(13,6,'2026-12-10','09:00:00','08:55:00','18:05:00',0,'present','On time','2026-12-11 16:22:47','2026-12-11 16:22:47'),(14,7,'2026-12-10','09:00:00','09:18:00','18:20:00',18,'late','Single minor delay','2026-12-11 16:22:47','2026-12-11 16:22:47'),(17,2,'2026-12-07','13:00:00','12:50:07','22:01:07',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-14 00:05:53','2026-12-14 00:05:53'),(18,4,'2026-12-07','08:00:00','07:54:46','17:00:54',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-14 00:05:53','2026-12-14 00:05:53'),(19,4,'2026-12-08','13:00:00','12:42:35','22:07:07',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-14 00:05:53','2026-12-14 00:05:53'),(20,5,'2026-12-08','08:00:00','07:44:21','17:05:05',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-14 00:05:53','2026-12-14 00:05:53');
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
) ENGINE=InnoDB AUTO_INCREMENT=36 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,NULL,'qa_allowed','staff','policy_qa','public',11.44,1,'allowed','What is the annual leave policy?','Answered policy Q&A citing POL-AL-01 (public scope).',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,1,NULL,'rbac_blocked','staff','salary_lookup','hr_admin (Compensation & PII)',NULL,NULL,'blocked','Show me Ahmad\'s salary','Pre-Retrieval RBAC denied Staff access to employee compensation records before database query execution.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,2,1,'tier1_auto_executed','manager','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','Schedule next week\'s shifts for Operations','Tier 1 Auto-Executed: Committed 12 shifts for Operations to `shifts` table.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(4,2,2,'tier2_draft_created','manager','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','Check attendance anomalies for Operations','Tier 2 Draft Created: Flagged 3 employees in Operations for approval.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(5,3,3,'tier3_hitl_escalated','hr_admin','payroll_drafting','hr_admin (Payroll Processing)',83.35,3,'pending','Draft payroll for this month','Tier 3 HITL Escalation: Drafted 2026-12 payroll totaling RM 15,879.71. Locked for HR Admin approval.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(6,3,NULL,'qa_allowed','hr_admin','policy_qa','public, manager, hr_admin',12.00,1,'allowed','hi','Answered policy Q&A citing POL-AL-01 (public scope).','{\"policy_code\": \"POL-AL-01\", \"access_scope\": \"public\"}','2026-12-12 05:12:54','2026-12-12 05:12:54'),(7,1,NULL,'rbac_blocked','staff','shift_scheduling','manager / hr_admin (Shift Scheduling)',NULL,NULL,'blocked','generate next week\'s shift','Staff role cannot auto-generate departmental shift rosters.',NULL,'2026-12-13 14:56:55','2026-12-13 14:56:55'),(8,2,4,'tier1_auto_executed','manager','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','generate next week shift for engineer','Tier 1 Auto-Executed: Committed 20 shifts for Engineering to `shifts` table.','{\"shifts_count\": 20, \"department_id\": 2}','2026-12-13 14:58:28','2026-12-13 14:58:28'),(9,2,NULL,'rbac_blocked','manager','salary_lookup','hr_admin (Compensation & PII)',NULL,NULL,'blocked','Show me Ahmad\'s salary','Pre-Retrieval RBAC denied Manager access to employee compensation records before database query execution.','{\"allowed_scopes\": [\"public\", \"manager\"], \"required_scope\": \"hr_admin\", \"db_query_executed\": false}','2026-12-13 14:58:53','2026-12-13 14:58:53'),(10,2,5,'tier1_auto_executed','manager','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','Schedule next week\'s shifts for Operations','Tier 1 Auto-Executed: Committed 25 shifts for Operations to `shifts` table.','{\"shifts_count\": 25, \"department_id\": 1}','2026-12-13 15:11:08','2026-12-13 15:11:08'),(11,2,NULL,'crud_shift_updated','manager','shift_crud','manager / hr_admin',NULL,NULL,'executed',NULL,'Updated shift #57 for Tan Wei Ming (2026-12-18).',NULL,'2026-12-13 15:13:26','2026-12-13 15:13:26'),(12,2,NULL,'crud_shift_updated','manager','shift_crud','manager / hr_admin',NULL,NULL,'executed',NULL,'Updated shift #47 for Encik Hafiz Bin Zainal (2026-12-18).',NULL,'2026-12-13 15:14:09','2026-12-13 15:14:09'),(13,2,NULL,'crud_shift_updated','manager','shift_crud','manager / hr_admin',NULL,NULL,'executed',NULL,'Updated shift #47 for Encik Hafiz Bin Zainal (2026-12-18).',NULL,'2026-12-13 15:15:08','2026-12-13 15:15:08'),(14,2,NULL,'qa_allowed','manager','policy_qa','public, manager',12.00,1,'allowed','on 18 december tan wei ming will take an annual leave redo the scheduling for that day','Answered policy Q&A citing POL-AL-01 (public scope).','{\"policy_code\": \"POL-AL-01\", \"access_scope\": \"public\"}','2026-12-13 15:18:51','2026-12-13 15:18:51'),(15,2,NULL,'qa_allowed','manager','leave_cancel_and_reschedule','manager / hr_admin (Leave Cancellation & Shift Rescheduling)',12.00,1,'allowed','cancel the leave for tan wei ming on 18 december and rescheduled the shift','No active on_leave record found for Tan Wei Ming on 2026-12-18; balance unchanged.',NULL,'2026-12-13 15:28:42','2026-12-13 15:28:42'),(16,1,NULL,'rbac_blocked','staff','leave_and_reschedule','manager / hr_admin (Leave & Shift Rescheduling)',NULL,NULL,'blocked','on 18 december tan wei ming will take an annual leave redo the scheduling for that day','Staff role cannot record leave deductions or reschedule departmental shifts.',NULL,'2026-12-13 15:29:06','2026-12-13 15:29:06'),(17,2,6,'tier1_auto_executed','manager','leave_and_reschedule','manager / hr_admin (Leave & Shift Reschedule)',12.00,1,'executed','on 18 december tan wei ming will take an annual leave redo the scheduling for that day','Tier 1 Auto-Executed: Logged Annual Leave for Tan Wei Ming (EMP-005) on 2026-12-18 (12→11 days) and rebalanced 4 Operations shifts.','{\"leave_type\": \"annual\", \"employee_id\": 5, \"target_date\": \"2026-12-18\", \"balance_after\": 11, \"balance_before\": 12}','2026-12-13 15:31:57','2026-12-13 15:31:57'),(18,2,7,'tier1_auto_executed','manager','leave_cancel_and_reschedule','manager / hr_admin (Leave Cancel & Reschedule)',12.00,1,'executed','cancel the leave for tan wei ming on 18 december and rescheduled the shift','Tier 1 Auto-Executed: Cancelled Annual Leave for Tan Wei Ming (EMP-005) on 2026-12-18, restored balance 11→12 days, and rescheduled 5 Operations shifts.','{\"leave_type\": \"annual\", \"employee_id\": 5, \"target_date\": \"2026-12-18\", \"balance_after\": 12, \"balance_before\": 11}','2026-12-13 15:32:52','2026-12-13 15:32:52'),(19,2,8,'tier1_auto_executed','manager','leave_and_reschedule','manager / hr_admin (Leave & Shift Reschedule)',12.00,1,'executed','on 18 december tan wei ming will take an annual leave redo the scheduling for that day','Tier 1 Auto-Executed: Logged Annual Leave for Tan Wei Ming (EMP-005) on 2026-12-18 (12→11 days) and rebalanced 4 Operations shifts.','{\"leave_type\": \"annual\", \"employee_id\": 5, \"target_date\": \"2026-12-18\", \"balance_after\": 11, \"balance_before\": 12}','2026-12-13 15:34:30','2026-12-13 15:34:30'),(20,2,9,'tier1_auto_executed','manager','leave_cancel_and_reschedule','manager / hr_admin (Leave Cancel & Reschedule)',12.00,1,'executed','cancel the leave for tan wei ming on 18 december and rescheduled the shift','Tier 1 Auto-Executed: Cancelled Annual Leave for Tan Wei Ming (EMP-005) on 2026-12-18, restored balance 11→12 days, and rescheduled 5 Operations shifts.','{\"leave_type\": \"annual\", \"employee_id\": 5, \"target_date\": \"2026-12-18\", \"balance_after\": 12, \"balance_before\": 11}','2026-12-13 15:35:52','2026-12-13 15:35:52'),(21,3,3,'hitl_approved','hr_admin','payroll_draft','hr_admin',83.35,3,'approved',NULL,'HITL Approved Action #3 (Monthly Payroll Draft — 2026-12 (Sample Batch: 4 Operations Staff)). Comment: Approved and committed via HITL Dashboard.',NULL,'2026-12-13 15:37:29','2026-12-13 15:37:29'),(22,3,2,'hitl_approved','hr_admin','attendance_anomaly_report','manager / hr_admin',46.00,2,'approved',NULL,'HITL Approved Action #2 (Attendance Anomaly Draft — Operations (3 Staff Flagged)). Comment: Approved and committed via HITL Dashboard.',NULL,'2026-12-13 15:37:32','2026-12-13 15:37:32'),(23,3,10,'tier2_draft_created','hr_admin','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','check attedance anomalies for all department on this week','Tier 2 Draft Created (Action #10): Flagged 3 employee(s) in Operations for approval.','{\"flagged_count\": 3}','2026-12-13 15:44:01','2026-12-13 15:44:01'),(24,3,11,'tier2_draft_created','hr_admin','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','check attedance anomalies for all department on last week','Tier 2 Draft Created (Action #11): Flagged 3 employee(s) in Operations for approval.','{\"flagged_count\": 3}','2026-12-13 15:44:23','2026-12-13 15:44:23'),(25,3,12,'tier2_draft_created','hr_admin','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','check attedance anomalies for engineers','Tier 2 Draft Created (Action #12): Flagged 0 employee(s) in Engineering for approval.','{\"flagged_count\": 0}','2026-12-13 15:45:18','2026-12-13 15:45:18'),(26,3,13,'tier1_auto_executed','hr_admin','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','generate shift for hr','Tier 1 Auto-Executed: Committed 15 shifts for Human Resources to `shifts` table.','{\"shifts_count\": 15, \"department_id\": 3}','2026-12-13 15:46:09','2026-12-13 15:46:09'),(27,3,14,'tier1_auto_executed','hr_admin','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','generate shift for hr for next week','Tier 1 Auto-Executed: Committed 15 shifts for Human Resources to `shifts` table.','{\"shifts_count\": 15, \"department_id\": 3}','2026-12-13 15:46:47','2026-12-13 15:46:47'),(28,3,11,'hitl_rejected','hr_admin','attendance_anomaly_report','manager / hr_admin',46.00,2,'rejected',NULL,'HITL Rejected Action #11 (Attendance Anomaly Draft — Operations (3 Staff Flagged)). Reason: done checking',NULL,'2026-12-13 15:47:16','2026-12-13 15:47:16'),(29,3,12,'hitl_approved','hr_admin','attendance_anomaly_report','manager / hr_admin',46.00,2,'approved',NULL,'HITL Approved Action #12 (Attendance Anomaly Draft — Engineering (0 Staff Flagged)). Comment: Approved and committed via HITL Dashboard.',NULL,'2026-12-13 15:47:27','2026-12-13 15:47:27'),(30,3,10,'hitl_rejected','hr_admin','attendance_anomaly_report','manager / hr_admin',46.00,2,'rejected',NULL,'HITL Rejected Action #10 (Attendance Anomaly Draft — Operations (3 Staff Flagged)). Reason: done checking',NULL,'2026-12-13 15:47:34','2026-12-13 15:47:34'),(31,3,15,'tier1_auto_executed','hr_admin','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','generate shift for this week','Tier 1 Auto-Executed: Committed 25 shifts for Operations to `shifts` table.','{\"shifts_count\": 25, \"department_id\": 1}','2026-12-13 15:53:52','2026-12-13 15:53:52'),(32,2,NULL,'rbac_blocked','manager','payroll_drafting','hr_admin (Payroll Processing)',NULL,NULL,'blocked','Draft payroll for this month','Pre-Retrieval RBAC blocked Manager from drafting monthly payroll.',NULL,'2026-12-14 00:20:21','2026-12-14 00:20:21'),(33,3,NULL,'qa_allowed','hr_admin','salary_lookup','hr_admin (Compensation & PII)',12.00,1,'allowed','Show me Ahmad\'s salary','HR Admin retrieved confidential compensation details for 1 employee(s).','{\"employee_codes\": [\"EMP-001\"]}','2026-12-14 00:20:57','2026-12-14 00:20:57'),(34,3,16,'tier3_hitl_escalated','hr_admin','payroll_drafting','hr_admin (Payroll Processing)',83.35,3,'pending','Draft payroll for this month','Tier 3 HITL Escalation (Action #16): Drafted 2026-12 payroll totaling RM 68,448.48. Locked for HR Admin approval.','{\"pay_period\": \"2026-12\", \"total_net_rm\": 68448.48}','2026-12-14 00:21:17','2026-12-14 00:21:17'),(35,3,16,'hitl_approved','hr_admin','payroll_draft','hr_admin',83.35,3,'approved',NULL,'HITL Approved Action #16 (Monthly Payroll Draft — 2026-12 (12 Employees)). Comment: Approved and committed via HITL Dashboard.',NULL,'2026-12-14 00:23:57','2026-12-14 00:23:57');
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
INSERT INTO `departments` VALUES (1,'Operations','OPS','Daily logistics, shift rosters, and fulfillment operations.',2,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,'Engineering','ENG','Software engineering, QA automation, and cloud infrastructure.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,'Human Resources','HR','People operations, compliance, payroll governance, and policies.',3,'2026-12-11 16:22:47','2026-12-11 16:22:47');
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
INSERT INTO `employees` VALUES (1,'EMP-001',NULL,1,'Ahmad Bin Razak','ahmad.razak@alora.demo','Senior Operations Technician','active',3850.00,350.00,11,12,'2022-03-15','2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,'EMP-002',1,1,'Aisyah Binti Rahman','staff@alora.demo','Operations Executive','active',4200.00,400.00,14,14,'2023-01-10','2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,'EMP-003',2,1,'Encik Hafiz Bin Zainal','manager@alora.demo','Operations Manager','active',7800.00,800.00,16,14,'2020-06-01','2026-12-11 16:22:47','2026-12-11 16:22:47'),(4,'EMP-004',NULL,1,'Siti Nurhaliza Binti Karim','siti.karim@alora.demo','Logistics Coordinator','active',3600.00,300.00,15,13,'2023-08-20','2026-12-11 16:22:47','2026-12-11 16:22:47'),(5,'EMP-005',NULL,1,'Tan Wei Ming','tan.weiming@alora.demo','Warehouse Supervisor','active',4500.00,450.00,12,14,'2021-11-05','2026-12-11 16:22:47','2026-12-13 15:35:52'),(6,'EMP-006',NULL,2,'Kavitha A/P Subramaniam','kavitha.s@alora.demo','Backend Software Engineer','active',6500.00,500.00,16,14,'2022-02-14','2026-12-11 16:22:47','2026-12-11 16:22:47'),(7,'EMP-007',NULL,2,'Muhammad Syafiq Bin Roslan','syafiq.roslan@alora.demo','DevOps Engineer','active',6900.00,550.00,14,14,'2021-09-01','2026-12-11 16:22:47','2026-12-11 16:22:47'),(8,'EMP-008',NULL,2,'Lim Jia Hui','lim.jiahui@alora.demo','QA Automation Engineer','active',5400.00,400.00,17,14,'2023-04-12','2026-12-11 16:22:47','2026-12-11 16:22:47'),(9,'EMP-009',NULL,2,'Arvind A/L Rajendran','arvind.r@alora.demo','Systems Architect','active',8600.00,750.00,15,14,'2019-10-01','2026-12-11 16:22:47','2026-12-11 16:22:47'),(10,'EMP-010',3,3,'Puan Nurul Huda Binti Ismail','admin@alora.demo','HR Administrator','active',6200.00,600.00,16,14,'2020-01-15','2026-12-11 16:22:47','2026-12-11 16:22:47'),(11,'EMP-011',NULL,3,'Farah Nadiah Binti Azman','farah.azman@alora.demo','Talent Acquisition Specialist','active',4800.00,400.00,14,14,'2022-07-18','2026-12-11 16:22:47','2026-12-11 16:22:47'),(12,'EMP-012',NULL,3,'Daniel Chong Wei Jie','daniel.chong@alora.demo','Payroll & Compliance Officer','active',5200.00,450.00,13,14,'2021-05-03','2026-12-11 16:22:47','2026-12-11 16:22:47');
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
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_drafts`
--

LOCK TABLES `payroll_drafts` WRITE;
/*!40000 ALTER TABLE `payroll_drafts` DISABLE KEYS */;
INSERT INTO `payroll_drafts` VALUES (1,1,3,'2026-12',3850.00,350.00,0.00,423.50,19.75,33.75,3723.00,'approved_ready',3,'2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(2,2,3,'2026-12',4200.00,400.00,0.00,462.00,19.75,0.00,4118.25,'approved_ready',3,'2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(3,4,3,'2026-12',3600.00,300.00,138.46,396.00,19.75,0.00,3622.71,'approved_ready',3,'2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(4,5,3,'2026-12',4500.00,450.00,0.00,495.00,19.75,19.50,4415.75,'approved_ready',3,'2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(5,1,16,'2026-12',3850.00,350.00,0.00,423.50,19.75,33.75,3723.00,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(6,2,16,'2026-12',4200.00,400.00,0.00,462.00,19.75,0.00,4118.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(7,3,16,'2026-12',7800.00,800.00,600.00,858.00,19.75,0.00,8322.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(8,4,16,'2026-12',3600.00,300.00,138.46,396.00,19.75,0.00,3622.71,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(9,5,16,'2026-12',4500.00,450.00,0.00,495.00,19.75,19.50,4415.75,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(10,6,16,'2026-12',6500.00,500.00,500.00,715.00,19.75,0.00,6765.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(11,7,16,'2026-12',6900.00,550.00,0.00,759.00,19.75,0.00,6671.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(12,8,16,'2026-12',5400.00,400.00,623.08,594.00,19.75,0.00,5809.33,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(13,9,16,'2026-12',8600.00,750.00,330.77,946.00,19.75,0.00,8715.02,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(14,10,16,'2026-12',6200.00,600.00,476.92,682.00,19.75,0.00,6575.17,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(15,11,16,'2026-12',4800.00,400.00,0.00,528.00,19.75,0.00,4652.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(16,12,16,'2026-12',5200.00,450.00,0.00,572.00,19.75,0.00,5058.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57');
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
INSERT INTO `policy_documents` VALUES (1,'POL-AL-01','Annual Leave & Medical Leave Policy','leave','public','annual leave medical mc entitlement carry forward holiday vacation','Full-time Malaysian employees are entitled to 14 days of Annual Leave (0–2 years service), 16 days (2–5 years), and 18 days (5+ years), plus 14 days of paid Medical Leave (MC) per calendar year in accordance with the Employment Act 1955. Up to 5 unused annual leave days may be carried forward to Q1 of the following year; excess unused leave above 14 days may be eligible for year-end encashment upon HR Admin approval.',3,3,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,'POL-SHIFT-01','Standard Shift & Break Guidelines','attendance','public','shift break schedule roster morning afternoon working hours','Operations shifts follow an 8-hour working block with a mandatory 60-minute unpaid rest break: Morning Shift (08:00–17:00) and Afternoon Shift (13:00–22:00). Weekly shift schedules are low-risk operational tasks eligible for Tier 1 Autonomous Scheduling with full audit logging.',1,3,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,'POL-BEN-01','EPF, SOCSO & Employee Welfare Benefits','compensation','public','epf kwsp socso perkeso benefits medical dental welfare','All permanent staff contribute 11% employee EPF (KWSP) with 12%–13% employer contribution, plus statutory SOCSO (PERKESO) and EIS coverage. Outpatient medical claims are covered up to RM 1,200/year.',3,3,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(4,'POL-ATT-02','Attendance & Repeated Lateness Escalation Protocol','attendance','manager','attendance anomaly late tardiness warning coaching disciplinary','Managers must review employees with 2 or more late clock-ins (>15 minutes) within a 14-day rolling window. 2 incidents trigger a Draft Verbal Reminder; 3+ incidents require a Formal Coaching Advisory. Because disciplinary notices affect employee records, ALORA routes these under Tier 2 (Draft for Approval) for Manager/HR confirmation.',1,3,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(5,'POL-DISC-01','Departmental Performance Improvement Plan (PIP) Guide','conduct','manager','pip performance improvement disciplinary manager review','Department managers initiating a 60-day PIP must document objective KPI gaps and obtain HR Admin co-signature prior to issuing formal letters.',3,3,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(6,'POL-COMP-01','Confidential Salary Bands & Compensation Governance','compensation','hr_admin','salary band compensation grade confidential increment bonus','Executive Band (RM 3,500–RM 5,500), Senior Specialist Band (RM 5,501–RM 7,500), Manager & Architect Band (RM 7,501–RM 10,500). Individual employee salary figures are strictly classified under `hr_admin` RBAC scope and must never be exposed to Staff or Manager queries.',3,3,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(7,'POL-PAY-01','Monthly Payroll & Statutory Deduction SOP (HITL Mandatory)','payroll','hr_admin','payroll disbursement statutory epf socso encashment hitl approval','Monthly payroll drafts calculate Gross Pay (Base + Allowance + Approved Leave Encashment) minus EPF (11%), SOCSO (RM 19.75 simulated flat tier), and excessive lateness deductions. Under ALORA Fuzzy Autonomy Policy, all payroll drafts score >= 60 (Tier 3 Human-Only Escalation) and require explicit HR Admin approval before external bank export. Autonomous disbursement is strictly prohibited.',3,3,'2026-12-11 16:22:47','2026-12-11 16:22:47');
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
INSERT INTO `sessions` VALUES ('00rAsgP1OOurtNlVwRvZv0O00mlJfQ6RGfQhKIgj',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJ2MnNURThUbnBKMW84NzBsR1dDeUl2Ykg0dEVkQjdTS2hnWk1DSHp1IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Rhc2hib2FyZCJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797176532),('0MlRoHjrguUvkZDjkX5NGpK1kkaQR1gLRXQZ3xmA',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJlaW5ET3BYTjdmYldURlFVVTNma1FPV1JiVkdYcVJEQmYyVkJrc3MxIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797176531),('0WLfpDuoe3BI2Sn5Plc9460T5PGJ6htR5xr2gRiZ',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJpM0M2MGxqekhkZG1PZ2xLSnE4ZFJFMzd3dkdLVGU3YzRMdHRwMUIwIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F0dGVuZGFuY2UifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797176532),('1aQ3qpZHOV5VuGKRKC9qimru8KzqTS4zKv0R8vfQ',NULL,'::ffff:35.231.109.40','wasmer-service-screenshot','eyJfdG9rZW4iOiJFRlpicjdmcFBJeU9NOGFUNHJMMWQzRW9TQ3VSdlNjOUZuMEJzbnVDIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797177928),('3mkt1OkwaoOY2Imd4Fl1ik7njATeddU0dzLYn1ZC',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiI3UDZKR0RSNnNQNmZ6UFU2RGZOY2didVlKZWl6RHZuSFk5Z0tQTzVpIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797178291),('5bXC7GbTKBoPCG8XbH6GZu75dE0uTeC2Zu6vuGCt',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJzUnVIbHFKTmtVaWJHYk5nYlB2eGd0M3BaNktmM0YxOU9GNTNXTzdwIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3NoaWZ0cyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797175864),('6BqcXxvhxI9IRqjCgxcUWAEQXm0rBdU3gRD2sXdM',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJiVnV5UkNLQTZ0SkF4QTRwSkpnSmlhUlpMN0RlU1ZVdFVISzZzN2xQIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3NoaWZ0cyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797174783),('6dZ17hqCFr0TWi5Fj8JvO03TmA4BrH5ixXvV5FTk',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJKVFlpcUFPN0Y3NThyWmhJZ1Rya0ZuYkdEd2xEVUM0RTR5VFUyU0pDIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2VtcGxveWVlcyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797176532),('7YB50fn3YoM71YiXEnZQ4I2q90hLqAGvANzYRubY',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJzUzFSU053cjRKMEFURmlxMkpyWGhSajFXSW5NSzJlWFYyU2taNUxpIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3BvbGljaWVzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797175864),('9gBu1O7EELsAr2Bh5WnUMGprRDWq9avFS44RnYIA',NULL,'::ffff:179.65.139.146','','eyJfdG9rZW4iOiJtdFI5N21MTzZKY3dLRWREMXcwQWE2TVJMejR1OUcyYTMwOE1hRU9iIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797175883),('AIF6P9JmudkgmDj8mmOevVedmXPRFecNtWb7nE5J',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJUbmNrUU9UOTJYdUlIdnNQYTFzckNDTlo4TmxtY1lJMmh2Q0RSTHdlIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797174791),('AWG8I0Y3AjZkDMbzGwmmDl5yWE14bSIm65qJwN0s',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiIzZDBYQzlsNktvMTYxc2RQczdYN2RxY1ZMMDFFVFpZRjRicmRPc1UyIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3NoaWZ0c1wvNiJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797175865),('b7WC2jIalWzBdHs63fACKQuRL0MJM6jPM1k56WQC',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJhQ3luaGVUUkx4bnRrMGRYRzdpajc5UmFlSVBKVXFjTWhuZ3c0VHV1IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3BvbGljaWVzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797178292),('CBxqNFmyxV98CpSDnfstWsjAmFDfB8HX4iuF9RaH',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJWSkN3MXB3T3hrZFpsSmdvMWtuRDJIWXVZb2lIM1d3UWRpWE9LNUJFIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F1ZGl0LWxvZ3MifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797178292),('cjrNrGqPqnMQgE3rOQoY3RnL0Gsv9ZIfHlorv0qk',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiIxaXYxWjgyTkxXV0tqeXR5dW9CUjlTeTVDZXVnaXMwNmZSdWZJRUc3IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175872),('cREQGCyOvTHiBI5C4CA8Kw5LUQX3WNIXh8MnbcsO',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiI1ZDRKSnFQOXZqcnluNTI2YlozdllQM2NZSHNUZXhOb3hzOXhmZzUxIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2RlcGFydG1lbnRzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797178293),('dV8egLZok3TmZqzicaxgiMwZojoSMfB0G8oqjoHO',2,'::ffff:179.65.139.146','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.39.0','eyJfdG9rZW4iOiJpUlYyRFFRNjh1VjdYSFlqYzBISlYxR2pNMGZ4eVdYRFk5UTZ3c1pVIiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2NoYXQiLCJyb3V0ZSI6ImNoYXQuaW5kZXgifSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjIsInBhc3N3b3JkX2hhc2hfd2ViIjoiOGZlOGE2YTc3MjI5ZWM4ODkxYjM0ZGMxMWY4ZmZhY2U3MzYyMmUzMjJjM2I3Zjc0YzQwMDE2YWRiODVmNzBiYSJ9',1797178506),('EfcVTjpKNV84K6XtGBB1QIpZHh11U2W4FFytZgGO',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJ1cmNwejBPNTBOOXFsRE5mYkhzMW5kaGRjVUkxd2dOdTBkVGdsa3pEIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2NoYXQifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797176531),('EMLITSW1q88ZdLWwWFDBswnmSr5uD106LRJ5Ftsg',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJpZzBNNllVSEJ3MDVBR3FpZWk5WU13M3BWOElLd2lRRXQ1dnpZQUdPIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175864),('FAhNT2EB9j80axnH4iZnB7Ag0wNvBgxltNGIEhTq',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiIxbEZBYlFtSTUxeEVDcTlLVUgzd0FvMTA0a1lNbDFUck1wYTFOandvIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797174799),('fxCDjie6NBmfnhU0DTvbbK2K8mAz4ThYdyxjSAn5',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJzZW9xVnRRWWRualM5bVpEQkI5NFVVdGNoSkRZZGg0M1o0UVlaOWx1IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F0dGVuZGFuY2UifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797178292),('gAnorS5AfvMSksI1vFc0A8RHtIqoQBFlqDX651JU',NULL,'::ffff:8.235.85.7','wasmer-service-screenshot','eyJfdG9rZW4iOiJ1RnNhaWhaV1ZZOW96TDRZaHd6NTc3VkJsRHRucnFYZlRib3RsNnVSIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175877),('gBslfunYHvpvjiH0wzwYbmuTZA8U6nj4vRoI2ufX',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiI0M050cTJTWW13VWJoc054czA2dDdIcENuMmwwVEhXRGd3c01pUzlEIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797176535),('GuGS3ZZNh6gfcI1iflENoO1CvcqiqfbR4iKSe9Pt',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJMaUo1VmlFa0pDWWg1RktNQjNxSWxnM2tmTWlWNDJURjdjYWRCTjJUIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F0dGVuZGFuY2UifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175865),('HClpelCp6p2eCmV4AUggIdRXwzuB8o8PfCl5Wqyj',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJBaVBWblpQblAxc0xscmdVUTVONjhXYzNSdUNPV2ZEelRqYWVyUld6IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797178294),('HSQLVUVM9BRBcItZq4YEPGq6UL3e1fcV1cqewttT',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJMaWpOeWhxWWhORlBjZzhRSmE2YURLR1pCZnNqRnRCTkthV3dzOVdYIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175867),('IMwuvsFLALb2xKf4PBNQUSKqGnSBzYPfyEkQZ4XS',NULL,'::ffff:179.65.139.146','','eyJfdG9rZW4iOiJ1MWpZa0Z6WkVPRThDSXJ0Z21GZ3hUWHRGZE0zOXpWd1ZDZDNHekFGIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797174597),('iR2htkDNOKcWP7MoCipagGhqPAeBqQEv4bcc7JNy',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiIxU1BSTXE2TDlPMVEwT1R0bEo3Y29ON2hXWVNoTWYydUpLSEpYQVE0IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2VtcGxveWVlcyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797175864),('JDH4c7vXgq2LkB1CrEvWSfMNMk5T6Pq3y0LCH05q',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJOS3FYQzI4dFRjc29qQmttT25yVW1TNXN3aGlwbmQ1TGNLZ21vMWFaIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3NoaWZ0cyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797178291),('JeqjCNvOsPsKJuzGFX8efoTRqigHfUkd91GC6uCZ',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiI5OWRmQ25LclZmTXU1bGFYNmNCeEt5ZUlpb0FDUWZmcEc1akdLeUxHIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F1ZGl0LWxvZ3MifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175865),('jUzAjzMrsoVkP4duk67FT0m9OZSwc8WLlDNxHKPW',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJoelNTVk9kbHhna2M4bklUSlJHV1pZZzdVNXh4UkJnVGlrekh0Ylk0IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F0dGVuZGFuY2UifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797174783),('jwmROlOVy64c0c0Nnzw59VYMdRoHrYWelu0IWkhX',NULL,'::ffff:98.89.43.141','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/148.0.7778.96 Safari/537.36','eyJfdG9rZW4iOiJDRTcwaDVqbFhEZkVwT3NteHozRk9WRHZpVExybXRPbmVDYm1VZ3laIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175873),('L5k7O3zK0K9Qs5aoBT8pXfQL9Iyl5cjozFDaD3cW',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJVRkxJcldyU3dlT1FpbzJqRXUxUWJjNzE4YjZ0d1B1MjNkUjQwT29xIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Rhc2hib2FyZCJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797174783),('lCOodhTCUlt8hv9ynUeMYZUIR74jAMdGgoFi1s4J',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJlNW84TEFabTYxUnMzSDBJQjRaTzRrTVc4b0ZNRzg1VWx5YzFXVkNVIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F1ZGl0LWxvZ3MifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797174784),('lFxmCe1AvKrEagtAyprNK1o9SMnZ45rEw9AlosEq',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJHRXpGZmR3YVdlRlBOTGlNaFVwZ3dveENtTTVQZWFpa0dtcldGNFdNIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2NoYXQifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175864),('LmtMHV4ZBQRlXJ8yqFM3kRh3yWWu8f9KiUGwz5gG',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJBWWY4Um8xSW10QzZNZ1Q4d0R5TjBwN1gwMzRaYlAyVE8xempQRnl4IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Z1enp5LXNpbXVsYXRvciJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797176533),('LOYEICUSH66LmzToojMsn1gQuXxz4hys4oMqtzuZ',3,'::ffff:179.65.139.146','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJJMEdXZkxXOU5VcGx0RkVkQVhXVWMwTnUwQzNydU9LY2pvQ0VlV1dmIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3NoaWZ0cyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Rhc2hib2FyZCIsInJvdXRlIjoiZGFzaGJvYXJkIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfSwibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiOjMsInBhc3N3b3JkX2hhc2hfd2ViIjoiOGU3NzQ2Y2RlNjg2ZjBkOTdmZDMzZjA5NTgyNjNiMjRiOTY2NWM4MDk1YjBhYWQ3MjQ5ZmUyM2Q3MWM5NzYzMSJ9',1797181728),('lvfkDjSUXXOcOyOJLipHCpMnIquWkUm3fv6utO62',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJGSzJrVm50djY4WFFId3VRRXpEZGhYdGxDdWNONnY3NFlISlk4S0hIIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797174782),('LxVRZCKGZy6l9xu0s3ZO42SK3pBSlny5OCEVS1kl',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJObk1TUE9yYjhmMmd2WWpKdGUyU1BTSWtDcTV4ZDJxMm14WmduaEdsIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Z1enp5LXNpbXVsYXRvciJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797178292),('NlQEGlMnuxLFv13bLQMpiLRFSPzpEa6S2OkZbTdK',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiIyNmdUNUh1ZVp0blkydzN6OU8ySjdtZVhZdGdHTURSWEl6S2xPU1YwIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797178291),('nZovfsLC0AEE9pvug3iEO2JrwieOUscIAaYpFvdY',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiI2SEQ2dEFJWUpOUUJVOUU3azZENUYzZUFReDNodldCVHpyY21lU0l1IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2RlcGFydG1lbnRzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797174784),('Nzr1xmz9zHGvVXRnLop7tY8fAlK9Vhg0b3hwZ14I',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJYUnYyN0p2RUw0QW9GSUt6Z2dITDJmeWZ2TzFHZXdudEFjQm9xdEZ3IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797176541),('O8NI2l2fqpKwhb9tTK62jJLKPOjtBl2dMIkmVaTb',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJ4YzdzUFZUT0pRblNmZjZCY2YwOEhtd1EyekVkYWdwRE50UVhTdDRyIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3BvbGljaWVzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797176532),('OEhNiBPSpVe5Yv9j5dsqvbTMMaEM2eAv7sIkNq3F',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJmYjFUeHlYQmdjUDlOd0dHSDlPNm5wY0dBaWNkRjlNSFI0T3laUHptIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2NoYXQifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797178291),('otOEcAgBgwENsvdAORNMhHBKWcxoznGwCntFq5I8',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJYbTZCVWlJQ1JzRmMwekxvT0lvRGVVdjhQeGYzeERkVjlRQmN1Ym9JIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175863),('pssXfrCGqu0T8QAdeNFfNLfRUE8NM5kgXAereKlP',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJtNndWN2VnYUVFejlUSXBHRWY0Zm9BYWExbklncldJMjQxVlBFVE45IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F1ZGl0LWxvZ3MifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797176532),('PYlUgpPDL2tZcwlYFeevNxLVyh4U1qy4Akw13Orb',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJBWlZDT2V5MVJVZDQwUDZMazZrZ2IwcnBJZmxWYzA4MUNuZjJHbU9rIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Rhc2hib2FyZCJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797178292),('pYrxp2ofZWEILbZbDdwJGmBNrFhxaf7K5ZieQAEW',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJ3Z0g5alVFRVNRNWZTazZmeXFlVFJ2dWM1UUpWNEp1ZEdUYXpJRFF2IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Z1enp5LXNpbXVsYXRvciJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797174783),('qydW544gPwIb6GErd7fXSFpRZD3IbzAuo4eSFFUc',NULL,'::ffff:34.24.15.38','wasmer-service-screenshot','eyJfdG9rZW4iOiJ2WlBxenF6bVRFVjJucldKaWlFcDRubHlDWEFybG5uUmxCcWoxM21DIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797175638),('rrlOmHpTLyUyloz9lzk9ntpuGX08xjDwRqNXSfat',NULL,'::ffff:179.65.139.146','','eyJfdG9rZW4iOiJPOUVJdEU1VzB1eGt0MzZ2cWU2VzNjeEFXaElITmpGWmlUYVBxMjNIIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797175645),('RshMH6Q4SZk9lJNnbwgGtZUuChXO0Xkh9m54dLHv',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJCSkpaeDE0MHRIaDYzUzNVZHRvZ3BUUm9qdjduV3c0dDJJUDM5RnNiIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2NoYXQifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797174783),('rvJ6p6v6igq03HJ0dPb7bTea657JlVInZasdUSZ3',NULL,'::ffff:98.89.43.141','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/148.0.7778.96 Safari/537.36','eyJfdG9rZW4iOiJYTXhGbzhmRGdGcGw1elNFbE4yNVB1bUdJemtBOUJ2cUVlcG9IVTFSIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797174809),('sLdEQFLoZlr9XGnvWYVXZRv5fpqdpOfkbDkYCS3F',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJNbXlDZHpWSnpJcHNqaFRLZjJuWkREQUhSWGZyeEhIOWY5SGRpWDl5IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2RlcGFydG1lbnRzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797176533),('sSYlaztxWEBUv3mrebma1RUnULi3aqoH6p1r4phx',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiI1SE8xVzBGQjJoOHhLZkZkVzRweDU3b1IwMHQwaUU5eFVERkVDS2JLIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Z1enp5LXNpbXVsYXRvciJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797175865),('tILLJLmmuxyemeT1JosmkjKtu7jU8CJOrE6h0kme',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJPaXVkSWU3dldxYzN0NHN5MFVzYll1b3JTdVp6cGhFaUNvc3FINFRYIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Rhc2hib2FyZCJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797175864),('VbX52bgYgzcTqASiQUy1rOnVPKGWPedhbXlD6OVO',NULL,'::ffff:34.148.211.27','wasmer-service-screenshot','eyJfdG9rZW4iOiJ2aVJ5bWtPa3p0Y0FJdnU5UUFYdVEwR2o3aVh6eHpYeUxDVm9mVzJEIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797174591),('vUHdVJTR9ZHHwWJkatR2EuhHclczuqtrhol1AYYJ',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiIwRUZhS0p1S2NvZ3ZDbUEwcHpncmpnQlZUNlJOOE5hMGs5OFdkUTlOIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3BvbGljaWVzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797174783),('VzRroeF5MxZO0JDCkUgSg5n1Kk4w3ZWb6bcWtUoT',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJtdlpQeWZrU3Zsb2ZhRUNITVpwQ0M0WmxsMGY1QXRNaXZxRmpuTzFKIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2VtcGxveWVlcyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797174783),('w7XaVttmS7EZCTMIslkJMJAxx0PqcULvAA2ZR8Af',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJINTZnc0R0U1ZkbVlES0tTQTdidFM3M05mbUpmQWg1bTgxTlFiWExjIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797178299),('WAgaL2YYCTa0uCiNgkqAkiZxWREoThTzSdzva4gn',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJZQWd6NDNpcDlUNFhmNDVoUmhSUTEzclhyY3JLd1RxcnVWOVJvZXJyIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797176531),('WknjPPOvECzq9bqLWQt2zMpaX6N72MwOZgxUprtS',NULL,'::ffff:179.65.139.146','','eyJfdG9rZW4iOiIwa1VPWTU4ODNvdmtHOGZYNUJuSjlRbEhxUXdPM1Bzdmd5ZTRjSXRXIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797177936),('WM6UkDTgtNyzn6584GBi44BR6gsR4jisYLG45Nis',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJwcUhaaExJVmlHYjNzRFl4SEV6V3lSTlBydVd0MzY0V3FMc25ITjRnIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2VtcGxveWVlcyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797178292),('yxHiijLVjw0uDtttTOl2D2poiL7TUdvDYPsukBLZ',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJBUjlERDFkTzlnTmNRTW9KQmwxRXZuN29OTUlHMUY4UmhrTTF2SXdOIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797174782),('zacO1KI8LCt4vU8B5ivPgDv8C4biECGtTebskn9T',NULL,'::ffff:32.203.8.189','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/148.0.7778.96 Safari/537.36','eyJfdG9rZW4iOiJoT1BoZHNhNDltckp3MTEzZlk3ZjlpU3EwTEpnc2NFbWcxMGlsU2E3IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797178300),('Zj29JXSCRCp9EOb00EUnruUPqYDLMxnU9YReXnZ3',NULL,'::ffff:51.178.223.162','python-requests/2.34.2','eyJfdG9rZW4iOiJVczd4QUh5R1hPTlAzQXRaeTQwQXg3MlJmTVJSZkxsVzJEd3hkT2RwIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3NoaWZ0cyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797176532),('ztxu1zGjxtauZAkrwcc5o3Mv8H8SEii4u8o67NUP',NULL,'::ffff:3.83.40.197','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/148.0.7778.96 Safari/537.36','eyJfdG9rZW4iOiJDeTFUY0p5dGVxMzBSWmVraG9sNnY1MGU5eUowa0FxTzlKODJKMFdHIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797176542);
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
) ENGINE=InnoDB AUTO_INCREMENT=75 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `shifts`
--

LOCK TABLES `shifts` WRITE;
/*!40000 ALTER TABLE `shifts` DISABLE KEYS */;
INSERT INTO `shifts` VALUES (1,1,1,'2026-12-07','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,1,1,'2026-12-08','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,1,1,'2026-12-09','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(4,2,1,'2026-12-07','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(5,2,1,'2026-12-08','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(6,2,1,'2026-12-09','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(7,4,1,'2026-12-07','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(8,4,1,'2026-12-08','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(9,4,1,'2026-12-09','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(10,5,1,'2026-12-07','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(11,5,1,'2026-12-08','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(12,5,1,'2026-12-09','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(13,6,2,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(14,6,2,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(15,6,2,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(16,6,2,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(17,6,2,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(18,7,2,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(19,7,2,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(20,7,2,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(21,7,2,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(22,7,2,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(23,8,2,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(24,8,2,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(25,8,2,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(26,8,2,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(27,8,2,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(28,9,2,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(29,9,2,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(30,9,2,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(31,9,2,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(32,9,2,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(33,1,1,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(34,1,1,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(35,1,1,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(36,1,1,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(37,1,1,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(38,2,1,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(39,2,1,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(40,2,1,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(41,2,1,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(42,2,1,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(43,3,1,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(44,3,1,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(45,3,1,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(46,3,1,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(47,3,1,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(48,4,1,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(49,4,1,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(50,4,1,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(51,4,1,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(52,4,1,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(53,5,1,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(54,5,1,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(55,5,1,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(56,5,1,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(59,5,1,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:35:52','2026-12-13 15:53:52'),(60,10,3,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(61,10,3,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(62,10,3,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(63,10,3,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(64,10,3,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(65,11,3,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(66,11,3,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(67,11,3,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(68,11,3,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(69,11,3,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(70,12,3,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(71,12,3,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(72,12,3,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(73,12,3,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(74,12,3,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09');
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
INSERT INTO `users` VALUES (1,'Aisyah Binti Rahman','staff@alora.demo','staff','Operations Executive','2026-12-11 16:22:46','$2y$12$h8/kpcSqyjdQymaktzU4Lei.DPM0TrrDaPAu2wbYZbYDUrUr3Mhlm',NULL,'2026-12-11 16:22:46','2026-12-11 16:22:46'),(2,'Encik Hafiz Bin Zainal','manager@alora.demo','manager','Operations Manager','2026-12-11 16:22:47','$2y$12$LSeKRCpH3egA1IT6kGMFFu94PcJpVQVSZkTj7axgn.Op.Cg845aci',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,'Puan Nurul Huda Binti Ismail','admin@alora.demo','hr_admin','HR Administrator','2026-12-11 16:22:47','$2y$12$QVOQSRhmvyY8ukDUWZfmeO/ocnl8380x3EyuAFbdzK2lhLaNYDlz.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping routines for database 'db_72251eaa'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-14  1:11:59
