-- Updated ALORA snapshot with Leave Requests, Notifications & Email Outbox (2026-12-14 09:14:33 MYT)
CREATE DATABASE IF NOT EXISTS `alora_hr_mini` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `alora_hr_mini`;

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
-- Table structure for table `action_requests`
--

DROP TABLE IF EXISTS `action_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `action_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `requested_by_user_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `action_type` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(180) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `summary` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `risk_score` decimal(5,2) NOT NULL,
  `autonomy_tier` tinyint unsigned NOT NULL,
  `tier_label` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_approval',
  `fuzzy_inputs` json NOT NULL,
  `fuzzy_trace` json NOT NULL,
  `payload` json DEFAULT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `review_comment` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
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
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `action_requests`
--

LOCK TABLES `action_requests` WRITE;
/*!40000 ALTER TABLE `action_requests` DISABLE KEYS */;
INSERT INTO `action_requests` VALUES (1,2,1,'shift_scheduling','Weekly Shift Roster — Operations (Current Week)','Auto-scheduled 12 shifts across Operations staff with 60-minute breaks under Tier 1 Autonomous Execution.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"department\": \"Operations\", \"shifts_committed\": 12}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-11 11:22:47','2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,2,1,'attendance_anomaly_report','Attendance Anomaly Draft — Operations (3 Staff Flagged)','Flagged Ahmad Bin Razak (4 lates, 135m), Tan Wei Ming (3 lates, 78m), and Siti Nurhaliza Binti Karim (2 lates, 42m) for Manager/HR confirmation.',46.00,2,'Tier 2: Draft for Approval','approved','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Senior Operations Technician\", \"4 times\", \"135 mins\", \"High (Formal Coaching)\"], [\"EMP-005\", \"Tan Wei Ming\", \"Warehouse Supervisor\", \"3 times\", \"78 mins\", \"High (Formal Coaching)\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Logistics Coordinator\", \"2 times\", \"42 mins\", \"Moderate (Verbal Reminder)\"]], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Operations\", \"flagged_count\": 3}',3,'Approved and committed via HITL Dashboard.','2026-12-13 15:37:32','2026-12-11 16:22:47','2026-12-13 15:37:32'),(3,3,3,'payroll_draft','Monthly Payroll Draft — 2026-12 (Sample Batch: 4 Operations Staff)','Simulated RM payroll draft (Base + Allowance - EPF 11% - SOCSO - Late Deductions) locked in Tier 3 HITL queue. Zero autonomous disbursement.',83.35,3,'Tier 3: Human-Only Escalation (HITL)','approved','{\"data_sensitivity\": 95, \"impact_magnitude\": 92, \"intent_confidence\": 0.92, \"action_reversibility\": 15}','[{\"id\": \"R8\", \"rule\": \"IF Data Sensitivity is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R9\", \"rule\": \"IF Impact Magnitude is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R10\", \"rule\": \"IF Action Reversibility is LOW (Irreversible) THEN Risk is HIGH\", \"consequent\": \"HIGH\", \"firing_strength\": 1}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"RM 3,850.00\", \"RM 350.00\", \"RM 477.00\", \"RM 3,723.00\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"RM 4,200.00\", \"RM 400.00\", \"RM 481.75\", \"RM 4,118.25\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"RM 3,600.00\", \"RM 438.46\", \"RM 415.75\", \"RM 3,622.71\"], [\"EMP-005\", \"Tan Wei Ming\", \"RM 4,500.00\", \"RM 450.00\", \"RM 534.25\", \"RM 4,415.75\"]], \"headers\": [\"Code\", \"Employee\", \"Base (RM)\", \"Allow + Encash\", \"Deductions (EPF/SOCSO/Late)\", \"Net Draft (RM)\"], \"pay_period\": \"2026-12\", \"total_net_rm\": 15879.71, \"employee_count\": 4}',3,'Approved and committed via HITL Dashboard.','2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(4,2,2,'shift_scheduling','Weekly Shift Roster — Engineering (Week of 14 Dec 2026)','Auto-scheduled 20 weekday shifts across 4 Engineering staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-006\", \"Kavitha A/P Subramaniam\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-007\", \"Muhammad Syafiq Bin Roslan\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-008\", \"Lim Jia Hui\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-009\", \"Arvind A/L Rajendran\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"]], \"department\": \"Engineering\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 20}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 14:58:28','2026-12-13 14:58:28','2026-12-13 14:58:28'),(5,2,1,'shift_scheduling','Weekly Shift Roster — Operations (Week of 14 Dec 2026)','Auto-scheduled 25 weekday shifts across 5 Operations staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-005\", \"Tan Wei Ming\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"]], \"department\": \"Operations\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 25}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:11:08','2026-12-13 15:11:08','2026-12-13 15:11:08'),(6,2,1,'leave_and_reschedule','Annual Leave & Shift Rebalance — Tan Wei Ming (18 Dec 2026)','Recorded Annual Leave for Tan Wei Ming on Fri, 18 Dec 2026 (balance 12→11 days), removed their shift, and rebalanced 4 Operations staff.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 20, \"impact_magnitude\": 22, \"intent_confidence\": 0.93, \"action_reversibility\": 88}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-005\", \"Tan Wei Ming\", \"ON LEAVE (Annual)\", \"—\", \"12 → 11 days\", \"Morning (08:00–18:00) removed\"], [\"EMP-001\", \"Ahmad Bin Razak\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"]], \"department\": \"Operations\", \"leave_type\": \"annual\", \"target_date\": \"2026-12-18\", \"balance_after\": 11, \"employee_code\": \"EMP-005\", \"employee_name\": \"Tan Wei Ming\", \"balance_before\": 12, \"rebalanced_staff_count\": 4}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:31:57','2026-12-13 15:31:57','2026-12-13 15:31:57'),(7,2,1,'leave_cancel_and_reschedule','Cancel Annual Leave & Reschedule — Tan Wei Ming (18 Dec 2026)','Cancelled Annual Leave for Tan Wei Ming on Fri, 18 Dec 2026, restored balance (11→12 days), and rescheduled 5 Operations staff.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 18, \"impact_magnitude\": 20, \"intent_confidence\": 0.94, \"action_reversibility\": 90}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-005\", \"Tan Wei Ming\", \"Morning Shift\", \"08:00–17:00\", \"11 → 12 days (+1)\", \"Leave cancelled & restored to roster\"]], \"department\": \"Operations\", \"leave_type\": \"annual\", \"target_date\": \"2026-12-18\", \"balance_after\": 12, \"employee_code\": \"EMP-005\", \"employee_name\": \"Tan Wei Ming\", \"balance_before\": 11, \"rescheduled_staff_count\": 5}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:32:52','2026-12-13 15:32:52','2026-12-13 15:32:52'),(8,2,1,'leave_and_reschedule','Annual Leave & Shift Rebalance — Tan Wei Ming (18 Dec 2026)','Recorded Annual Leave for Tan Wei Ming on Fri, 18 Dec 2026 (balance 12→11 days), removed their shift, and rebalanced 4 Operations staff.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 20, \"impact_magnitude\": 22, \"intent_confidence\": 0.93, \"action_reversibility\": 88}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-005\", \"Tan Wei Ming\", \"ON LEAVE (Annual)\", \"—\", \"12 → 11 days\", \"Morning (08:00–17:00) removed\"], [\"EMP-001\", \"Ahmad Bin Razak\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"]], \"department\": \"Operations\", \"leave_type\": \"annual\", \"target_date\": \"2026-12-18\", \"balance_after\": 11, \"employee_code\": \"EMP-005\", \"employee_name\": \"Tan Wei Ming\", \"balance_before\": 12, \"rebalanced_staff_count\": 4}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:34:30','2026-12-13 15:34:30','2026-12-13 15:34:30'),(9,2,1,'leave_cancel_and_reschedule','Cancel Annual Leave & Reschedule — Tan Wei Ming (18 Dec 2026)','Cancelled Annual Leave for Tan Wei Ming on Fri, 18 Dec 2026, restored balance (11→12 days), and rescheduled 5 Operations staff.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 18, \"impact_magnitude\": 20, \"intent_confidence\": 0.94, \"action_reversibility\": 90}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Morning Shift\", \"08:00–17:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Afternoon Shift\", \"13:00–22:00\", \"8h (60m break)\", \"Rebalanced coverage\"], [\"EMP-005\", \"Tan Wei Ming\", \"Morning Shift\", \"08:00–17:00\", \"11 → 12 days (+1)\", \"Leave cancelled & restored to roster\"]], \"department\": \"Operations\", \"leave_type\": \"annual\", \"target_date\": \"2026-12-18\", \"balance_after\": 12, \"employee_code\": \"EMP-005\", \"employee_name\": \"Tan Wei Ming\", \"balance_before\": 11, \"rescheduled_staff_count\": 5}',2,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:35:52','2026-12-13 15:35:52','2026-12-13 15:35:52'),(10,3,1,'attendance_anomaly_report','Attendance Anomaly Draft — Operations (3 Staff Flagged)','Detected 3 employee(s) in Operations with repeated lateness (>= 2 incidents). Draft notice queued for Manager/HR confirmation before issuing coaching advisories.',46.00,2,'Tier 2: Draft for Approval','rejected','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Senior Operations Technician\", \"4 times\", \"135 mins\", \"High (Formal Coaching)\"], [\"EMP-005\", \"Tan Wei Ming\", \"Warehouse Supervisor\", \"3 times\", \"78 mins\", \"High (Formal Coaching)\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Logistics Coordinator\", \"2 times\", \"42 mins\", \"Moderate (Verbal Reminder)\"]], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Operations\", \"flagged_count\": 3}',3,'done checking','2026-12-13 15:47:34','2026-12-13 15:44:01','2026-12-13 15:47:34'),(11,3,1,'attendance_anomaly_report','Attendance Anomaly Draft — Operations (3 Staff Flagged)','Detected 3 employee(s) in Operations with repeated lateness (>= 2 incidents). Draft notice queued for Manager/HR confirmation before issuing coaching advisories.',46.00,2,'Tier 2: Draft for Approval','rejected','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Senior Operations Technician\", \"4 times\", \"135 mins\", \"High (Formal Coaching)\"], [\"EMP-005\", \"Tan Wei Ming\", \"Warehouse Supervisor\", \"3 times\", \"78 mins\", \"High (Formal Coaching)\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Logistics Coordinator\", \"2 times\", \"42 mins\", \"Moderate (Verbal Reminder)\"]], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Operations\", \"flagged_count\": 3}',3,'done checking','2026-12-13 15:47:16','2026-12-13 15:44:23','2026-12-13 15:47:16'),(12,3,2,'attendance_anomaly_report','Attendance Anomaly Draft — Engineering (0 Staff Flagged)','Detected 0 employee(s) in Engineering with repeated lateness (>= 2 incidents). Draft notice queued for Manager/HR confirmation before issuing coaching advisories.',46.00,2,'Tier 2: Draft for Approval','approved','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Engineering\", \"flagged_count\": 0}',3,'Approved and committed via HITL Dashboard.','2026-12-13 15:47:27','2026-12-13 15:45:18','2026-12-13 15:47:27'),(13,3,3,'shift_scheduling','Weekly Shift Roster — Human Resources (Week of 14 Dec 2026)','Auto-scheduled 15 weekday shifts across 3 Human Resources staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-010\", \"Puan Nurul Huda Binti Ismail\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-011\", \"Farah Nadiah Binti Azman\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-012\", \"Daniel Chong Wei Jie\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"]], \"department\": \"Human Resources\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 15}',3,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:46:09','2026-12-13 15:46:09','2026-12-13 15:46:09'),(14,3,3,'shift_scheduling','Weekly Shift Roster — Human Resources (Week of 14 Dec 2026)','Auto-scheduled 15 weekday shifts across 3 Human Resources staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-010\", \"Puan Nurul Huda Binti Ismail\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-011\", \"Farah Nadiah Binti Azman\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-012\", \"Daniel Chong Wei Jie\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"]], \"department\": \"Human Resources\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 15}',3,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:46:47','2026-12-13 15:46:47','2026-12-13 15:46:47'),(15,3,1,'shift_scheduling','Weekly Shift Roster — Operations (Week of 14 Dec 2026)','Auto-scheduled 25 weekday shifts across 5 Operations staff with 60-minute statutory breaks.',12.00,1,'Tier 1: Autonomous Execution','auto_executed','{\"data_sensitivity\": 15, \"impact_magnitude\": 18, \"intent_confidence\": 0.94, \"action_reversibility\": 92}','[{\"id\": \"R1\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW AND Reversibility is HIGH THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}, {\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 1}]','{\"preview\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Mon, 14 Dec 2026\", \"Afternoon\", \"13:00 - 22:00\", \"60 min\"], [\"EMP-005\", \"Tan Wei Ming\", \"Mon, 14 Dec 2026\", \"Morning\", \"08:00 - 17:00\", \"60 min\"]], \"department\": \"Operations\", \"week_start\": \"2026-12-14\", \"shifts_committed\": 25}',3,'Auto-executed under Tier 1 Fuzzy Autonomy.','2026-12-13 15:53:52','2026-12-13 15:53:52','2026-12-13 15:53:52'),(16,3,NULL,'payroll_draft','Monthly Payroll Draft — 2026-12 (12 Employees)','Calculated simulated RM payroll draft (Base + Allowance + Leave Encashment - EPF 11% - SOCSO - Late Deductions) for 12 employees. Locked in Tier 3 HITL queue — NO payment disbursement executed.',83.35,3,'Tier 3: Human-Only Escalation (HITL)','approved','{\"data_sensitivity\": 95, \"impact_magnitude\": 92, \"intent_confidence\": 0.92, \"action_reversibility\": 15}','[{\"id\": \"R8\", \"rule\": \"IF Data Sensitivity is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R9\", \"rule\": \"IF Impact Magnitude is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R10\", \"rule\": \"IF Action Reversibility is LOW (Irreversible) THEN Risk is HIGH\", \"consequent\": \"HIGH\", \"firing_strength\": 1}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"RM 3,850.00\", \"RM 350.00\", \"RM 477.00\", \"RM 3,723.00\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"RM 4,200.00\", \"RM 400.00\", \"RM 481.75\", \"RM 4,118.25\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"RM 7,800.00\", \"RM 1,400.00\", \"RM 877.75\", \"RM 8,322.25\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"RM 3,600.00\", \"RM 438.46\", \"RM 415.75\", \"RM 3,622.71\"], [\"EMP-005\", \"Tan Wei Ming\", \"RM 4,500.00\", \"RM 450.00\", \"RM 534.25\", \"RM 4,415.75\"], [\"EMP-006\", \"Kavitha A/P Subramaniam\", \"RM 6,500.00\", \"RM 1,000.00\", \"RM 734.75\", \"RM 6,765.25\"], [\"EMP-007\", \"Muhammad Syafiq Bin Roslan\", \"RM 6,900.00\", \"RM 550.00\", \"RM 778.75\", \"RM 6,671.25\"], [\"EMP-008\", \"Lim Jia Hui\", \"RM 5,400.00\", \"RM 1,023.08\", \"RM 613.75\", \"RM 5,809.33\"], [\"EMP-009\", \"Arvind A/L Rajendran\", \"RM 8,600.00\", \"RM 1,080.77\", \"RM 965.75\", \"RM 8,715.02\"], [\"EMP-010\", \"Puan Nurul Huda Binti Ismail\", \"RM 6,200.00\", \"RM 1,076.92\", \"RM 701.75\", \"RM 6,575.17\"], [\"EMP-011\", \"Farah Nadiah Binti Azman\", \"RM 4,800.00\", \"RM 400.00\", \"RM 547.75\", \"RM 4,652.25\"], [\"EMP-012\", \"Daniel Chong Wei Jie\", \"RM 5,200.00\", \"RM 450.00\", \"RM 591.75\", \"RM 5,058.25\"]], \"headers\": [\"Code\", \"Employee\", \"Base (RM)\", \"Allow + Encash\", \"Deductions (EPF/SOCSO/Late)\", \"Net Draft (RM)\"], \"pay_period\": \"2026-12\", \"total_net_rm\": 68448.48, \"employee_count\": 12}',3,'Approved and committed via HITL Dashboard.','2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(17,3,1,'attendance_anomaly_report','Attendance Anomaly Draft — Operations (3 Staff Flagged)','Detected 3 employee(s) in Operations with repeated lateness (>= 2 incidents). Draft notice queued for Manager/HR confirmation before issuing coaching advisories.',46.00,2,'Tier 2: Draft for Approval','approved','{\"data_sensitivity\": 52, \"impact_magnitude\": 48, \"intent_confidence\": 0.88, \"action_reversibility\": 60}','[{\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.75}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.72}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"Senior Operations Technician\", \"5 times\", \"154 mins\", \"High (Formal Coaching)\"], [\"EMP-005\", \"Tan Wei Ming\", \"Warehouse Supervisor\", \"3 times\", \"78 mins\", \"High (Formal Coaching)\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"Logistics Coordinator\", \"2 times\", \"42 mins\", \"Moderate (Verbal Reminder)\"]], \"headers\": [\"Code\", \"Employee\", \"Position\", \"Late Count\", \"Total Late\", \"Recommended Action\"], \"department\": \"Operations\", \"flagged_count\": 3}',2,'Approved and committed via HITL Dashboard.','2026-12-14 02:37:34','2026-12-14 02:31:17','2026-12-14 02:37:34'),(18,3,NULL,'payroll_draft','Monthly Payroll Draft — 2026-12 (12 Employees)','Calculated simulated RM payroll draft (Base + Allowance + Leave Encashment - EPF 11% - SOCSO - Late Deductions) for 12 employees. Locked in Tier 3 HITL queue — NO payment disbursement executed.',83.35,3,'Tier 3: Human-Only Escalation (HITL)','pending_hitl','{\"data_sensitivity\": 95, \"impact_magnitude\": 92, \"intent_confidence\": 0.92, \"action_reversibility\": 15}','[{\"id\": \"R8\", \"rule\": \"IF Data Sensitivity is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R9\", \"rule\": \"IF Impact Magnitude is HIGH THEN Risk is HIGH (Mandatory HITL)\", \"consequent\": \"HIGH\", \"firing_strength\": 1}, {\"id\": \"R10\", \"rule\": \"IF Action Reversibility is LOW (Irreversible) THEN Risk is HIGH\", \"consequent\": \"HIGH\", \"firing_strength\": 1}]','{\"rows\": [[\"EMP-001\", \"Ahmad Bin Razak\", \"RM 3,850.00\", \"RM 350.00\", \"RM 481.75\", \"RM 3,718.25\"], [\"EMP-002\", \"Aisyah Binti Rahman\", \"RM 4,200.00\", \"RM 400.00\", \"RM 481.75\", \"RM 4,118.25\"], [\"EMP-003\", \"Encik Hafiz Bin Zainal\", \"RM 7,800.00\", \"RM 1,400.00\", \"RM 877.75\", \"RM 8,322.25\"], [\"EMP-004\", \"Siti Nurhaliza Binti Karim\", \"RM 3,600.00\", \"RM 438.46\", \"RM 415.75\", \"RM 3,622.71\"], [\"EMP-005\", \"Tan Wei Ming\", \"RM 4,500.00\", \"RM 450.00\", \"RM 534.25\", \"RM 4,415.75\"], [\"EMP-006\", \"Kavitha A/P Subramaniam\", \"RM 6,500.00\", \"RM 1,000.00\", \"RM 734.75\", \"RM 6,765.25\"], [\"EMP-007\", \"Muhammad Syafiq Bin Roslan\", \"RM 6,900.00\", \"RM 550.00\", \"RM 778.75\", \"RM 6,671.25\"], [\"EMP-008\", \"Lim Jia Hui\", \"RM 5,400.00\", \"RM 1,023.08\", \"RM 613.75\", \"RM 5,809.33\"], [\"EMP-009\", \"Arvind A/L Rajendran\", \"RM 8,600.00\", \"RM 1,080.77\", \"RM 965.75\", \"RM 8,715.02\"], [\"EMP-010\", \"Puan Nurul Huda Binti Ismail\", \"RM 6,200.00\", \"RM 1,076.92\", \"RM 701.75\", \"RM 6,575.17\"], [\"EMP-011\", \"Farah Nadiah Binti Azman\", \"RM 4,800.00\", \"RM 400.00\", \"RM 547.75\", \"RM 4,652.25\"], [\"EMP-012\", \"Daniel Chong Wei Jie\", \"RM 5,200.00\", \"RM 450.00\", \"RM 591.75\", \"RM 5,058.25\"]], \"headers\": [\"Code\", \"Employee\", \"Base (RM)\", \"Allow + Encash\", \"Deductions (EPF/SOCSO/Late)\", \"Net Draft (RM)\"], \"pay_period\": \"2026-12\", \"total_net_rm\": 68443.73, \"employee_count\": 12}',NULL,NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52');
/*!40000 ALTER TABLE `action_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `app_notifications`
--

DROP TABLE IF EXISTS `app_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `app_notifications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint unsigned NOT NULL,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `action_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  `read_at` timestamp NULL DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `app_notifications_user_id_foreign` (`user_id`),
  KEY `app_notifications_type_index` (`type`),
  KEY `app_notifications_is_read_index` (`is_read`),
  CONSTRAINT `app_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `app_notifications`
--

LOCK TABLES `app_notifications` WRITE;
/*!40000 ALTER TABLE `app_notifications` DISABLE KEYS */;
INSERT INTO `app_notifications` VALUES (1,2,'leave_submitted','New Annual Leave Request: Aisyah Binti Rahman','Aisyah Binti Rahman requested Annual Leave on Fri, 18 Dec 2026 (Family matters). AI Check: CLEAN anomaly (0 late) · Risk 38.0/100.','http://127.0.0.1:8000/leave-requests/1',1,'2026-12-14 01:13:22','{\"risk_score\": 37.98, \"anomaly_level\": \"CLEAN\", \"leave_request_id\": 1}','2026-12-14 01:12:11','2026-12-14 01:13:22'),(2,3,'leave_submitted','New Annual Leave Request: Aisyah Binti Rahman','Aisyah Binti Rahman requested Annual Leave on Fri, 18 Dec 2026 (Family matters). AI Check: CLEAN anomaly (0 late) · Risk 38.0/100.','http://127.0.0.1:8000/leave-requests/1',1,'2026-12-14 01:13:22','{\"risk_score\": 37.98, \"anomaly_level\": \"CLEAN\", \"leave_request_id\": 1}','2026-12-14 01:12:11','2026-12-14 01:13:22'),(3,1,'leave_approved','Annual Leave Approved (18 Dec 2026)','HR Admin (Puan Nurul Huda Binti Ismail) approved your Annual Leave for Fri, 18 Dec 2026. Balance updated: 14 → 13 days. Department shifts auto-rebalanced.','http://127.0.0.1:8000/shifts?week=2026-12-14',0,NULL,'{\"leave_request_id\": 1}','2026-12-14 01:13:23','2026-12-14 01:13:23');
/*!40000 ALTER TABLE `app_notifications` ENABLE KEYS */;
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
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'present',
  `remarks` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendance_logs_employee_id_foreign` (`employee_id`),
  KEY `attendance_logs_attendance_date_index` (`attendance_date`),
  KEY `attendance_logs_status_index` (`status`),
  CONSTRAINT `attendance_logs_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=65 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendance_logs`
--

LOCK TABLES `attendance_logs` WRITE;
/*!40000 ALTER TABLE `attendance_logs` DISABLE KEYS */;
INSERT INTO `attendance_logs` VALUES (1,1,'2026-12-10','08:00:00','08:32:00','17:05:00',32,'late','Traffic congestion on Federal Highway','2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,1,'2026-12-09','08:00:00','08:41:00','17:10:00',41,'late','Late clock-in (repeated)','2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,1,'2026-12-08','08:00:00','08:27:00','17:00:00',27,'late','Late clock-in (repeated)','2026-12-11 16:22:47','2026-12-11 16:22:47'),(4,1,'2026-12-07','08:00:00','08:35:00','17:02:00',35,'late','Late clock-in (4th incident this cycle)','2026-12-11 16:22:47','2026-12-11 16:22:47'),(5,5,'2026-12-10','08:00:00','08:22:00','17:00:00',22,'late','Delayed arrival','2026-12-11 16:22:47','2026-12-11 16:22:47'),(6,5,'2026-12-09','08:00:00','08:31:00','17:15:00',31,'late','Late clock-in','2026-12-11 16:22:47','2026-12-11 16:22:47'),(7,5,'2026-12-07','08:00:00','08:25:00','17:05:00',25,'late','Late clock-in (3rd incident)','2026-12-11 16:22:47','2026-12-11 16:22:47'),(8,4,'2026-12-09','08:00:00','08:19:00','17:00:00',19,'late','LRT service delay','2026-12-11 16:22:47','2026-12-11 16:22:47'),(9,4,'2026-12-06','08:00:00','08:23:00','17:00:00',23,'late','Late clock-in','2026-12-11 16:22:47','2026-12-11 16:22:47'),(10,2,'2026-12-10','08:00:00','07:52:00','17:02:00',0,'present','On time','2026-12-11 16:22:47','2026-12-11 16:22:47'),(11,2,'2026-12-09','08:00:00','07:55:00','17:05:00',0,'present','On time','2026-12-11 16:22:47','2026-12-11 16:22:47'),(12,2,'2026-12-08','08:00:00','07:58:00','17:00:00',0,'present','On time','2026-12-11 16:22:47','2026-12-11 16:22:47'),(13,6,'2026-12-10','09:00:00','08:55:00','18:05:00',0,'present','On time','2026-12-11 16:22:47','2026-12-14 02:23:54'),(14,7,'2026-12-10','09:00:00','09:18:00','18:20:00',18,'late','Single minor delay','2026-12-11 16:22:47','2026-12-14 01:14:02'),(17,2,'2026-12-07','13:00:00','12:50:07','22:01:07',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-14 00:05:53','2026-12-14 00:05:53'),(18,4,'2026-12-07','08:00:00','07:54:46','17:00:54',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-14 00:05:53','2026-12-14 00:05:53'),(19,4,'2026-12-08','13:00:00','12:42:35','22:07:07',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-14 00:05:53','2026-12-14 00:05:53'),(20,5,'2026-12-08','08:00:00','07:44:21','17:05:05',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-14 00:05:53','2026-12-14 00:05:53'),(21,1,'2026-12-11','08:00:00','08:19:00','17:06:00',19,'late','Auto clock-in/out (Late by 19m · Live shift simulation)','2026-12-11 17:06:00','2026-12-11 17:06:00'),(22,2,'2026-12-11','13:00:00','12:51:00','22:05:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-11 22:05:00','2026-12-11 22:05:00'),(23,3,'2026-12-11','08:00:00','07:48:00','17:11:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-11 17:11:00','2026-12-11 17:11:00'),(24,4,'2026-12-11','13:00:00','13:02:00','22:08:00',0,'present','Auto clock-in/out (On-time arrival · Live shift simulation)','2026-12-11 22:08:00','2026-12-11 22:08:00'),(25,5,'2026-12-11','08:00:00','07:54:00','17:04:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-11 17:04:00','2026-12-11 17:04:00'),(26,6,'2026-12-11','09:00:00','08:52:00','18:07:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-11 18:07:00','2026-12-11 18:07:00'),(27,7,'2026-12-11','09:00:00','09:03:00','18:12:00',0,'present','Auto clock-in/out (On-time arrival · Live shift simulation)','2026-12-11 18:12:00','2026-12-11 18:12:00'),(28,8,'2026-12-11','09:00:00','08:47:00','18:03:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-11 18:03:00','2026-12-11 18:03:00'),(29,9,'2026-12-11','09:00:00','08:56:00','18:14:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-11 18:14:00','2026-12-11 18:14:00'),(30,10,'2026-12-11','09:00:00','08:49:00','18:05:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-11 18:05:00','2026-12-11 18:05:00'),(31,11,'2026-12-11','09:00:00','09:01:00','18:09:00',0,'present','Auto clock-in/out (On-time arrival · Live shift simulation)','2026-12-11 18:09:00','2026-12-11 18:09:00'),(32,12,'2026-12-11','09:00:00','08:55:00','18:02:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-11 18:02:00','2026-12-11 18:02:00'),(33,1,'2026-12-12','13:00:00','12:49:00','22:06:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-12 22:06:00','2026-12-12 22:06:00'),(34,2,'2026-12-12','08:00:00','07:53:00','17:08:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-12 17:08:00','2026-12-12 17:08:00'),(35,3,'2026-12-12','13:00:00','13:03:00','22:11:00',0,'present','Auto clock-in/out (On-time arrival · Live shift simulation)','2026-12-12 22:11:00','2026-12-12 22:11:00'),(36,4,'2026-12-12','08:00:00','07:46:00','17:02:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-12 17:02:00','2026-12-12 17:02:00'),(37,5,'2026-12-12','13:00:00','12:55:00','22:04:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-12 22:04:00','2026-12-12 22:04:00'),(38,6,'2026-12-12','09:00:00','08:57:00','18:10:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-12 18:10:00','2026-12-12 18:10:00'),(39,7,'2026-12-12','09:00:00','08:51:00','18:05:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-12 18:05:00','2026-12-12 18:05:00'),(40,8,'2026-12-12','09:00:00','09:02:00','18:08:00',0,'present','Auto clock-in/out (On-time arrival · Live shift simulation)','2026-12-12 18:08:00','2026-12-12 18:08:00'),(41,9,'2026-12-12','09:00:00','08:45:00','18:01:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-12 18:01:00','2026-12-12 18:01:00'),(42,10,'2026-12-12','09:00:00','08:54:00','18:13:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-12 18:13:00','2026-12-12 18:13:00'),(43,11,'2026-12-12','09:00:00','08:58:00','18:06:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-12 18:06:00','2026-12-12 18:06:00'),(44,12,'2026-12-12','09:00:00','09:04:00','18:11:00',0,'present','Auto clock-in/out (On-time arrival · Live shift simulation)','2026-12-12 18:11:00','2026-12-12 18:11:00'),(45,1,'2026-12-13','08:00:00','07:50:00','17:09:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-13 17:09:00','2026-12-13 17:09:00'),(46,2,'2026-12-13','13:00:00','12:54:00','22:07:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-13 22:07:00','2026-12-13 22:07:00'),(47,3,'2026-12-13','08:00:00','07:57:00','17:03:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-13 17:03:00','2026-12-13 17:03:00'),(48,4,'2026-12-13','13:00:00','12:48:00','22:12:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-13 22:12:00','2026-12-13 22:12:00'),(49,5,'2026-12-13','08:00:00','08:02:00','17:05:00',0,'present','Auto clock-in/out (On-time arrival · Live shift simulation)','2026-12-13 17:05:00','2026-12-13 17:05:00'),(50,6,'2026-12-13','09:00:00','08:53:00','18:04:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-13 18:04:00','2026-12-13 18:04:00'),(51,7,'2026-12-13','09:00:00','09:16:00','18:09:00',16,'late','Auto clock-in/out (Late by 16m · Live shift simulation)','2026-12-13 18:09:00','2026-12-13 18:09:00'),(52,8,'2026-12-13','09:00:00','08:49:00','18:06:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-13 18:06:00','2026-12-13 18:06:00'),(53,9,'2026-12-13','09:00:00','09:01:00','18:10:00',0,'present','Auto clock-in/out (On-time arrival · Live shift simulation)','2026-12-13 18:10:00','2026-12-13 18:10:00'),(54,10,'2026-12-13','09:00:00','08:50:00','18:07:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-13 18:07:00','2026-12-13 18:07:00'),(55,11,'2026-12-13','09:00:00','08:56:00','18:02:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-13 18:02:00','2026-12-13 18:02:00'),(56,12,'2026-12-13','09:00:00','08:46:00','18:15:00',0,'present','Auto clock-in/out (Early arrival · Live shift simulation)','2026-12-13 18:15:00','2026-12-13 18:15:00'),(57,1,'2026-12-14','08:00:00','08:01:25',NULL,0,'present','Auto clock-in (On-time arrival · Live shift simulation)','2026-12-14 00:30:03','2026-12-14 00:30:03'),(58,3,'2026-12-14','08:00:00','07:53:57',NULL,0,'present','Auto clock-in (Early arrival · Live shift simulation)','2026-12-14 00:30:03','2026-12-14 00:30:03'),(59,5,'2026-12-14','08:00:00','08:04:08',NULL,0,'present','Auto clock-in (On-time arrival · Live shift simulation)','2026-12-14 00:30:03','2026-12-14 00:30:03'),(60,6,'2026-12-14','08:00:00','07:43:10',NULL,0,'present','Auto clock-in (Early arrival · Live shift simulation)','2026-12-14 00:30:03','2026-12-14 00:30:03'),(61,8,'2026-12-14','08:00:00','08:16:25',NULL,16,'late','Auto clock-in (Late by 16m · Live shift simulation)','2026-12-14 00:30:03','2026-12-14 00:30:03'),(62,10,'2026-12-14','08:00:00','08:28:09',NULL,28,'late','Auto clock-in (Late by 28m · Live shift simulation)','2026-12-14 00:30:03','2026-12-14 00:30:03'),(63,12,'2026-12-14','08:00:00','08:03:57',NULL,0,'present','Auto clock-in (On-time arrival · Live shift simulation)','2026-12-14 00:30:03','2026-12-14 00:30:03'),(64,2,'2026-12-18','13:00:00',NULL,NULL,0,'on_leave','Approved Annual Leave (#LR-1) — Family matters','2026-12-14 01:13:22','2026-12-14 01:13:22');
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
  `event_type` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_role` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `intent` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rbac_scope_checked` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `risk_score` decimal(5,2) DEFAULT NULL,
  `autonomy_tier` tinyint unsigned DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `prompt_text` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
  `details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci,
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
) ENGINE=InnoDB AUTO_INCREMENT=49 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,1,NULL,'qa_allowed','staff','policy_qa','public',11.44,1,'allowed','What is the annual leave policy?','Answered policy Q&A citing POL-AL-01 (public scope).',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,1,NULL,'rbac_blocked','staff','salary_lookup','hr_admin (Compensation & PII)',NULL,NULL,'blocked','Show me Ahmad\'s salary','Pre-Retrieval RBAC denied Staff access to employee compensation records before database query execution.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,2,1,'tier1_auto_executed','manager','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','Schedule next week\'s shifts for Operations','Tier 1 Auto-Executed: Committed 12 shifts for Operations to `shifts` table.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(4,2,2,'tier2_draft_created','manager','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','Check attendance anomalies for Operations','Tier 2 Draft Created: Flagged 3 employees in Operations for approval.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(5,3,3,'tier3_hitl_escalated','hr_admin','payroll_drafting','hr_admin (Payroll Processing)',83.35,3,'pending','Draft payroll for this month','Tier 3 HITL Escalation: Drafted 2026-12 payroll totaling RM 15,879.71. Locked for HR Admin approval.',NULL,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(6,3,NULL,'qa_allowed','hr_admin','policy_qa','public, manager, hr_admin',12.00,1,'allowed','hi','Answered policy Q&A citing POL-AL-01 (public scope).','{\"policy_code\": \"POL-AL-01\", \"access_scope\": \"public\"}','2026-12-12 05:12:54','2026-12-12 05:12:54'),(7,1,NULL,'rbac_blocked','staff','shift_scheduling','manager / hr_admin (Shift Scheduling)',NULL,NULL,'blocked','generate next week\'s shift','Staff role cannot auto-generate departmental shift rosters.',NULL,'2026-12-13 14:56:55','2026-12-13 14:56:55'),(8,2,4,'tier1_auto_executed','manager','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','generate next week shift for engineer','Tier 1 Auto-Executed: Committed 20 shifts for Engineering to `shifts` table.','{\"shifts_count\": 20, \"department_id\": 2}','2026-12-13 14:58:28','2026-12-13 14:58:28'),(9,2,NULL,'rbac_blocked','manager','salary_lookup','hr_admin (Compensation & PII)',NULL,NULL,'blocked','Show me Ahmad\'s salary','Pre-Retrieval RBAC denied Manager access to employee compensation records before database query execution.','{\"allowed_scopes\": [\"public\", \"manager\"], \"required_scope\": \"hr_admin\", \"db_query_executed\": false}','2026-12-13 14:58:53','2026-12-13 14:58:53'),(10,2,5,'tier1_auto_executed','manager','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','Schedule next week\'s shifts for Operations','Tier 1 Auto-Executed: Committed 25 shifts for Operations to `shifts` table.','{\"shifts_count\": 25, \"department_id\": 1}','2026-12-13 15:11:08','2026-12-13 15:11:08'),(11,2,NULL,'crud_shift_updated','manager','shift_crud','manager / hr_admin',NULL,NULL,'executed',NULL,'Updated shift #57 for Tan Wei Ming (2026-12-18).',NULL,'2026-12-13 15:13:26','2026-12-13 15:13:26'),(12,2,NULL,'crud_shift_updated','manager','shift_crud','manager / hr_admin',NULL,NULL,'executed',NULL,'Updated shift #47 for Encik Hafiz Bin Zainal (2026-12-18).',NULL,'2026-12-13 15:14:09','2026-12-13 15:14:09'),(13,2,NULL,'crud_shift_updated','manager','shift_crud','manager / hr_admin',NULL,NULL,'executed',NULL,'Updated shift #47 for Encik Hafiz Bin Zainal (2026-12-18).',NULL,'2026-12-13 15:15:08','2026-12-13 15:15:08'),(14,2,NULL,'qa_allowed','manager','policy_qa','public, manager',12.00,1,'allowed','on 18 december tan wei ming will take an annual leave redo the scheduling for that day','Answered policy Q&A citing POL-AL-01 (public scope).','{\"policy_code\": \"POL-AL-01\", \"access_scope\": \"public\"}','2026-12-13 15:18:51','2026-12-13 15:18:51'),(15,2,NULL,'qa_allowed','manager','leave_cancel_and_reschedule','manager / hr_admin (Leave Cancellation & Shift Rescheduling)',12.00,1,'allowed','cancel the leave for tan wei ming on 18 december and rescheduled the shift','No active on_leave record found for Tan Wei Ming on 2026-12-18; balance unchanged.',NULL,'2026-12-13 15:28:42','2026-12-13 15:28:42'),(16,1,NULL,'rbac_blocked','staff','leave_and_reschedule','manager / hr_admin (Leave & Shift Rescheduling)',NULL,NULL,'blocked','on 18 december tan wei ming will take an annual leave redo the scheduling for that day','Staff role cannot record leave deductions or reschedule departmental shifts.',NULL,'2026-12-13 15:29:06','2026-12-13 15:29:06'),(17,2,6,'tier1_auto_executed','manager','leave_and_reschedule','manager / hr_admin (Leave & Shift Reschedule)',12.00,1,'executed','on 18 december tan wei ming will take an annual leave redo the scheduling for that day','Tier 1 Auto-Executed: Logged Annual Leave for Tan Wei Ming (EMP-005) on 2026-12-18 (12→11 days) and rebalanced 4 Operations shifts.','{\"leave_type\": \"annual\", \"employee_id\": 5, \"target_date\": \"2026-12-18\", \"balance_after\": 11, \"balance_before\": 12}','2026-12-13 15:31:57','2026-12-13 15:31:57'),(18,2,7,'tier1_auto_executed','manager','leave_cancel_and_reschedule','manager / hr_admin (Leave Cancel & Reschedule)',12.00,1,'executed','cancel the leave for tan wei ming on 18 december and rescheduled the shift','Tier 1 Auto-Executed: Cancelled Annual Leave for Tan Wei Ming (EMP-005) on 2026-12-18, restored balance 11→12 days, and rescheduled 5 Operations shifts.','{\"leave_type\": \"annual\", \"employee_id\": 5, \"target_date\": \"2026-12-18\", \"balance_after\": 12, \"balance_before\": 11}','2026-12-13 15:32:52','2026-12-13 15:32:52'),(19,2,8,'tier1_auto_executed','manager','leave_and_reschedule','manager / hr_admin (Leave & Shift Reschedule)',12.00,1,'executed','on 18 december tan wei ming will take an annual leave redo the scheduling for that day','Tier 1 Auto-Executed: Logged Annual Leave for Tan Wei Ming (EMP-005) on 2026-12-18 (12→11 days) and rebalanced 4 Operations shifts.','{\"leave_type\": \"annual\", \"employee_id\": 5, \"target_date\": \"2026-12-18\", \"balance_after\": 11, \"balance_before\": 12}','2026-12-13 15:34:30','2026-12-13 15:34:30'),(20,2,9,'tier1_auto_executed','manager','leave_cancel_and_reschedule','manager / hr_admin (Leave Cancel & Reschedule)',12.00,1,'executed','cancel the leave for tan wei ming on 18 december and rescheduled the shift','Tier 1 Auto-Executed: Cancelled Annual Leave for Tan Wei Ming (EMP-005) on 2026-12-18, restored balance 11→12 days, and rescheduled 5 Operations shifts.','{\"leave_type\": \"annual\", \"employee_id\": 5, \"target_date\": \"2026-12-18\", \"balance_after\": 12, \"balance_before\": 11}','2026-12-13 15:35:52','2026-12-13 15:35:52'),(21,3,3,'hitl_approved','hr_admin','payroll_draft','hr_admin',83.35,3,'approved',NULL,'HITL Approved Action #3 (Monthly Payroll Draft — 2026-12 (Sample Batch: 4 Operations Staff)). Comment: Approved and committed via HITL Dashboard.',NULL,'2026-12-13 15:37:29','2026-12-13 15:37:29'),(22,3,2,'hitl_approved','hr_admin','attendance_anomaly_report','manager / hr_admin',46.00,2,'approved',NULL,'HITL Approved Action #2 (Attendance Anomaly Draft — Operations (3 Staff Flagged)). Comment: Approved and committed via HITL Dashboard.',NULL,'2026-12-13 15:37:32','2026-12-13 15:37:32'),(23,3,10,'tier2_draft_created','hr_admin','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','check attedance anomalies for all department on this week','Tier 2 Draft Created (Action #10): Flagged 3 employee(s) in Operations for approval.','{\"flagged_count\": 3}','2026-12-13 15:44:01','2026-12-13 15:44:01'),(24,3,11,'tier2_draft_created','hr_admin','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','check attedance anomalies for all department on last week','Tier 2 Draft Created (Action #11): Flagged 3 employee(s) in Operations for approval.','{\"flagged_count\": 3}','2026-12-13 15:44:23','2026-12-13 15:44:23'),(25,3,12,'tier2_draft_created','hr_admin','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','check attedance anomalies for engineers','Tier 2 Draft Created (Action #12): Flagged 0 employee(s) in Engineering for approval.','{\"flagged_count\": 0}','2026-12-13 15:45:18','2026-12-13 15:45:18'),(26,3,13,'tier1_auto_executed','hr_admin','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','generate shift for hr','Tier 1 Auto-Executed: Committed 15 shifts for Human Resources to `shifts` table.','{\"shifts_count\": 15, \"department_id\": 3}','2026-12-13 15:46:09','2026-12-13 15:46:09'),(27,3,14,'tier1_auto_executed','hr_admin','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','generate shift for hr for next week','Tier 1 Auto-Executed: Committed 15 shifts for Human Resources to `shifts` table.','{\"shifts_count\": 15, \"department_id\": 3}','2026-12-13 15:46:47','2026-12-13 15:46:47'),(28,3,11,'hitl_rejected','hr_admin','attendance_anomaly_report','manager / hr_admin',46.00,2,'rejected',NULL,'HITL Rejected Action #11 (Attendance Anomaly Draft — Operations (3 Staff Flagged)). Reason: done checking',NULL,'2026-12-13 15:47:16','2026-12-13 15:47:16'),(29,3,12,'hitl_approved','hr_admin','attendance_anomaly_report','manager / hr_admin',46.00,2,'approved',NULL,'HITL Approved Action #12 (Attendance Anomaly Draft — Engineering (0 Staff Flagged)). Comment: Approved and committed via HITL Dashboard.',NULL,'2026-12-13 15:47:27','2026-12-13 15:47:27'),(30,3,10,'hitl_rejected','hr_admin','attendance_anomaly_report','manager / hr_admin',46.00,2,'rejected',NULL,'HITL Rejected Action #10 (Attendance Anomaly Draft — Operations (3 Staff Flagged)). Reason: done checking',NULL,'2026-12-13 15:47:34','2026-12-13 15:47:34'),(31,3,15,'tier1_auto_executed','hr_admin','shift_scheduling','manager / hr_admin (Shift Scheduling)',12.00,1,'executed','generate shift for this week','Tier 1 Auto-Executed: Committed 25 shifts for Operations to `shifts` table.','{\"shifts_count\": 25, \"department_id\": 1}','2026-12-13 15:53:52','2026-12-13 15:53:52'),(32,2,NULL,'rbac_blocked','manager','payroll_drafting','hr_admin (Payroll Processing)',NULL,NULL,'blocked','Draft payroll for this month','Pre-Retrieval RBAC blocked Manager from drafting monthly payroll.',NULL,'2026-12-14 00:20:21','2026-12-14 00:20:21'),(33,3,NULL,'qa_allowed','hr_admin','salary_lookup','hr_admin (Compensation & PII)',12.00,1,'allowed','Show me Ahmad\'s salary','HR Admin retrieved confidential compensation details for 1 employee(s).','{\"employee_codes\": [\"EMP-001\"]}','2026-12-14 00:20:57','2026-12-14 00:20:57'),(34,3,16,'tier3_hitl_escalated','hr_admin','payroll_drafting','hr_admin (Payroll Processing)',83.35,3,'pending','Draft payroll for this month','Tier 3 HITL Escalation (Action #16): Drafted 2026-12 payroll totaling RM 68,448.48. Locked for HR Admin approval.','{\"pay_period\": \"2026-12\", \"total_net_rm\": 68448.48}','2026-12-14 00:21:17','2026-12-14 00:21:17'),(35,3,16,'hitl_approved','hr_admin','payroll_draft','hr_admin',83.35,3,'approved',NULL,'HITL Approved Action #16 (Monthly Payroll Draft — 2026-12 (12 Employees)). Comment: Approved and committed via HITL Dashboard.',NULL,'2026-12-14 00:23:57','2026-12-14 00:23:57'),(36,2,NULL,'crud_attendance_updated','manager','attendance_crud','manager / hr_admin',NULL,NULL,'executed',NULL,'Updated attendance #14 (late, 0m late).',NULL,'2026-12-14 01:13:29','2026-12-14 01:13:29'),(37,2,NULL,'crud_attendance_updated','manager','attendance_crud','manager / hr_admin',NULL,NULL,'executed',NULL,'Updated attendance #14 (late, 18m late).',NULL,'2026-12-14 01:14:02','2026-12-14 01:14:02'),(38,3,NULL,'crud_employee_updated','hr_admin','employee_crud','hr_admin',NULL,NULL,'executed',NULL,'Updated employee EMP-003 (Encik Hafiz Bin Zainal).',NULL,'2026-12-14 01:44:31','2026-12-14 01:44:31'),(39,3,NULL,'crud_employee_updated','hr_admin','employee_crud','hr_admin',NULL,NULL,'executed',NULL,'HR Admin updated EMP-001 (Ahmad Bin Razak).',NULL,'2026-12-14 02:19:53','2026-12-14 02:19:53'),(40,3,NULL,'crud_attendance_updated','hr_admin','attendance_crud','hr_admin (Attendance Integrity)',NULL,NULL,'executed',NULL,'HR Admin updated attendance #13 (late, 0m late).',NULL,'2026-12-14 02:23:44','2026-12-14 02:23:44'),(41,3,NULL,'crud_attendance_updated','hr_admin','attendance_crud','hr_admin (Attendance Integrity)',NULL,NULL,'executed',NULL,'HR Admin updated attendance #13 (present, 0m late).',NULL,'2026-12-14 02:23:54','2026-12-14 02:23:54'),(42,3,NULL,'crud_employee_updated','hr_admin','employee_crud','hr_admin',NULL,NULL,'executed',NULL,'HR Admin updated EMP-001 (Ahmad Bin Razak).',NULL,'2026-12-14 02:30:20','2026-12-14 02:30:20'),(43,3,17,'tier2_draft_created','hr_admin','attendance_anomaly_detection','manager / hr_admin (Attendance Monitoring)',46.00,2,'pending','Check attendance anomalies for Operations','Tier 2 Draft Created (Action #17): Flagged 3 employee(s) in Operations for approval.','{\"flagged_count\": 3}','2026-12-14 02:31:17','2026-12-14 02:31:17'),(44,2,17,'hitl_approved','manager','attendance_anomaly_report','manager / hr_admin',46.00,2,'approved',NULL,'HITL Approved Action #17 (Attendance Anomaly Draft — Operations (3 Staff Flagged)). Comment: Approved and committed via HITL Dashboard.',NULL,'2026-12-14 02:37:34','2026-12-14 02:37:34'),(45,3,18,'tier3_hitl_escalated','hr_admin','payroll_drafting','hr_admin (Payroll Processing)',83.35,3,'pending','Draft payroll for this month','Tier 3 HITL Escalation (Action #18): Drafted 2026-12 payroll totaling RM 68,443.73. Locked for HR Admin approval.','{\"pay_period\": \"2026-12\", \"total_net_rm\": 68443.73}','2026-12-14 02:39:52','2026-12-14 02:39:52'),(46,2,NULL,'qa_allowed','manager','policy_qa','public, manager',12.00,1,'allowed','What is the annual leave policy?','Answered policy Q&A citing POL-AL-01 (public scope).','{\"policy_code\": \"POL-AL-01\", \"access_scope\": \"public\"}','2026-12-14 00:31:39','2026-12-14 00:31:39'),(47,1,NULL,'leave_request_submitted','staff','staff_leave_application','self_service (Own Leave Request)',37.98,2,'pending','I want to apply annual leave on 18 December due to family matters','Leave Request #1: Aisyah Binti Rahman applied Annual Leave for 2026-12-18. Anomaly: CLEAN (0 late). Email logged_only to afiqazman48@gmail.com.','{\"email_log_id\": 1, \"delivery_status\": \"logged_only\", \"leave_request_id\": 1}','2026-12-14 01:12:11','2026-12-14 01:12:11'),(48,3,NULL,'leave_request_approved','hr_admin','leave_approval_hitl','hr_admin (Leave Decision)',37.98,2,'approved',NULL,'HR Admin approved Leave Request #1 (Aisyah Binti Rahman, 2026-12-18). Balance 14→13; rebalanced 4 shifts; email logged_only.',NULL,'2026-12-14 01:13:23','2026-12-14 01:13:23');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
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
  `key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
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
  `name` varchar(80) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
-- Table structure for table `email_logs`
--

DROP TABLE IF EXISTS `email_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `leave_request_id` bigint unsigned DEFAULT NULL,
  `action_request_id` bigint unsigned DEFAULT NULL,
  `recipient_email` varchar(160) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subject` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_html` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `body_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `mailer_driver` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'smtp',
  `delivery_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'logged_only',
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `sent_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `email_logs_leave_request_id_foreign` (`leave_request_id`),
  KEY `email_logs_action_request_id_foreign` (`action_request_id`),
  KEY `email_logs_recipient_email_index` (`recipient_email`),
  KEY `email_logs_delivery_status_index` (`delivery_status`),
  CONSTRAINT `email_logs_action_request_id_foreign` FOREIGN KEY (`action_request_id`) REFERENCES `action_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `email_logs_leave_request_id_foreign` FOREIGN KEY (`leave_request_id`) REFERENCES `leave_requests` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_logs`
--

LOCK TABLES `email_logs` WRITE;
/*!40000 ALTER TABLE `email_logs` DISABLE KEYS */;
INSERT INTO `email_logs` VALUES (1,1,NULL,'afiqazman48@gmail.com','HR Admin (Puan Nurul Huda)','[ALORA HR] Leave Application #1: Aisyah Binti Rahman (Annual Leave · 18 Dec 2026)','<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n    <meta charset=\"UTF-8\">\n    <title>Aisyah Binti Rahman Applied for Annual Leave</title>\n</head>\n<body style=\"margin:0;padding:24px;background-color:#f5f5eb;font-family:Inter,Arial,Helvetica,sans-serif;color:#14140f;\">\n<table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"max-width:640px;margin:0 auto;background-color:#ffffff;border:1px solid #d2d2c8;border-radius:20px;overflow:hidden;\">\n    <tr>\n        <td style=\"background-color:#14140f;padding:22px 28px;\">\n            <table width=\"100%\" cellspacing=\"0\" cellpadding=\"0\">\n                <tr>\n                    <td style=\"color:#ffffff;font-size:20px;font-weight:700;letter-spacing:0.16em;\">ALORA</td>\n                    <td align=\"right\">\n                        <span style=\"display:inline-block;background-color:#beff50;color:#14140f;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.08em;padding:5px 12px;border-radius:999px;\">\n                            ACTION REQUIRED · TIER 2\n                        </span>\n                    </td>\n                </tr>\n            </table>\n        </td>\n    </tr>\n    <tr>\n        <td style=\"padding:28px;\">\n            <p style=\"margin:0 0 6px 0;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.1em;color:#6e6e64;\">\n                FORMAL LEAVE APPLICATION · PRE-SCREENED BY ALORA AI\n            </p>\n            <h1 style=\"margin:0 0 14px 0;font-size:22px;font-weight:600;line-height:1.25;color:#14140f;\">\n                Aisyah Binti Rahman Applied for Annual Leave\n            </h1>\n            <p style=\"margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#14140f;\">\n                Dear HR Admin (Puan Nurul Huda Binti Ismail),\n            </p>\n            <p style=\"margin:0 0 20px 0;font-size:14px;line-height:1.6;color:#14140f;\">\n                Aisyah Binti Rahman (EMP-002, Operations Executive — Operations) has submitted a formal Annual Leave application via the ALORA HR Chatbot. ALORA has automatically cross-checked their leave balance, attendance anomaly history, and shift coverage below.\n            </p>\n\n                            <table width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"background-color:#f5f5eb;border:1px solid #d2d2c8;border-radius:14px;margin-bottom:20px;\">\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Request ID\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                #LR-1\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Applicant\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                Aisyah Binti Rahman (EMP-002)\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Department\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                Operations (Operations Executive)\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Leave Type\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                Annual Leave\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Requested Date\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                Friday, 18 Dec 2026\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Reason Stated\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                Family matters\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Current Balance\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                14 day(s) remaining\n                            </td>\n                        </tr>\n                                    </table>\n            \n                            <div style=\"background-color:#14140f;color:#f5f5eb;border-radius:14px;padding:18px 20px;margin-bottom:22px;\">\n                    <div style=\"font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.1em;color:#beff50;margin-bottom:10px;\">\n                        ALORA AI Attendance &amp; Fuzzy Decision Brief\n                    </div>\n                                            <p style=\"margin:0 0 6px 0;font-size:13px;line-height:1.5;color:#f5f5eb;\">\n                            <strong style=\"color:#beff50;\">Attendance Anomaly Check:</strong> Clean Record: 0 late incident(s) (0 mins) — Good attendance standing.\n                        </p>\n                                            <p style=\"margin:0 0 6px 0;font-size:13px;line-height:1.5;color:#f5f5eb;\">\n                            <strong style=\"color:#beff50;\">Shift Coverage Impact:</strong> Safe Coverage (4/5 Operations staff available, 80% — auto-rebalance possible).\n                        </p>\n                                            <p style=\"margin:0 0 6px 0;font-size:13px;line-height:1.5;color:#f5f5eb;\">\n                            <strong style=\"color:#beff50;\">Mamdani Fuzzy Risk:</strong> 37.98/100 (Tier 2: Draft for Approval)\n                        </p>\n                                            <p style=\"margin:0 0 6px 0;font-size:13px;line-height:1.5;color:#f5f5eb;\">\n                            <strong style=\"color:#beff50;\">AI Recommendation:</strong> Recommend APPROVE — Sufficient leave balance, good attendance standing, and safe shift coverage.\n                        </p>\n                                    </div>\n            \n                            <p style=\"margin:0 0 22px 0;\">\n                    <a href=\"http://127.0.0.1:8000/leave-requests/1\" style=\"display:inline-block;background-color:#beff50;color:#14140f;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:999px;\">\n                        Review &amp; Decide in ALORA Dashboard &rarr;\n                    </a>\n                </p>\n            \n            <p style=\"margin:0;font-size:12px;line-height:1.6;color:#6e6e64;border-top:1px solid #d2d2c8;padding-top:16px;\">\n                This formal HR correspondence was automatically generated by <strong>ALORA (AI-Powered HR Agent System)</strong> with Pre-Retrieval RBAC &amp; Mamdani Fuzzy Autonomy Control.\n            </p>\n        </td>\n    </tr>\n</table>\n</body>\n</html>\n','Aisyah Binti Rahman Applied for Annual Leave\n\nDear HR Admin (Puan Nurul Huda Binti Ismail),\n\nAisyah Binti Rahman (EMP-002, Operations Executive — Operations) has submitted a formal Annual Leave application via the ALORA HR Chatbot. ALORA has automatically cross-checked their leave balance, attendance anomaly history, and shift coverage below.\n\nRequest ID: #LR-1\nApplicant: Aisyah Binti Rahman (EMP-002)\nDepartment: Operations (Operations Executive)\nLeave Type: Annual Leave\nRequested Date: Friday, 18 Dec 2026\nReason Stated: Family matters\nCurrent Balance: 14 day(s) remaining\n\n\nAI Decision Brief:\n- Attendance Anomaly Check: Clean Record: 0 late incident(s) (0 mins) — Good attendance standing.\n- Shift Coverage Impact: Safe Coverage (4/5 Operations staff available, 80% — auto-rebalance possible).\n- Mamdani Fuzzy Risk: 37.98/100 (Tier 2: Draft for Approval)\n- AI Recommendation: Recommend APPROVE — Sufficient leave balance, good attendance standing, and safe shift coverage.','smtp','logged_only','Saved to Email Outbox. Add your Gmail App Password to MAIL_PASSWORD in .env to deliver live to afiqazman48@gmail.com.',NULL,'2026-12-14 01:12:11','2026-12-14 01:12:11'),(2,1,NULL,'afiqazman48@gmail.com','Aisyah Binti Rahman','[ALORA HR] APPROVED: Annual Leave for Aisyah Binti Rahman (18 Dec 2026)','<!DOCTYPE html>\n<html lang=\"en\">\n<head>\n    <meta charset=\"UTF-8\">\n    <title>Your Annual Leave Has Been Approved</title>\n</head>\n<body style=\"margin:0;padding:24px;background-color:#f5f5eb;font-family:Inter,Arial,Helvetica,sans-serif;color:#14140f;\">\n<table role=\"presentation\" width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"max-width:640px;margin:0 auto;background-color:#ffffff;border:1px solid #d2d2c8;border-radius:20px;overflow:hidden;\">\n    <tr>\n        <td style=\"background-color:#14140f;padding:22px 28px;\">\n            <table width=\"100%\" cellspacing=\"0\" cellpadding=\"0\">\n                <tr>\n                    <td style=\"color:#ffffff;font-size:20px;font-weight:700;letter-spacing:0.16em;\">ALORA</td>\n                    <td align=\"right\">\n                        <span style=\"display:inline-block;background-color:#beff50;color:#14140f;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.08em;padding:5px 12px;border-radius:999px;\">\n                            APPROVED · ROSTER REBALANCED\n                        </span>\n                    </td>\n                </tr>\n            </table>\n        </td>\n    </tr>\n    <tr>\n        <td style=\"padding:28px;\">\n            <p style=\"margin:0 0 6px 0;font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.1em;color:#6e6e64;\">\n                OFFICIAL LEAVE DECISION NOTICE\n            </p>\n            <h1 style=\"margin:0 0 14px 0;font-size:22px;font-weight:600;line-height:1.25;color:#14140f;\">\n                Your Annual Leave Has Been Approved\n            </h1>\n            <p style=\"margin:0 0 18px 0;font-size:14px;line-height:1.6;color:#14140f;\">\n                Dear Aisyah Binti Rahman,\n            </p>\n            <p style=\"margin:0 0 20px 0;font-size:14px;line-height:1.6;color:#14140f;\">\n                Your Annual Leave application (#LR-1) for Friday, 18 Dec 2026 has been approved by Puan Nurul Huda Binti Ismail (HR Admin). Your shift has been marked LEAVE on the Weekly Shift Roster and 4 teammates have been rebalanced to maintain coverage.\n            </p>\n\n                            <table width=\"100%\" cellspacing=\"0\" cellpadding=\"0\" style=\"background-color:#f5f5eb;border:1px solid #d2d2c8;border-radius:14px;margin-bottom:20px;\">\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Request ID\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                #LR-1\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Decision\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                APPROVED\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Reviewed By\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                Puan Nurul Huda Binti Ismail (HR Admin)\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Leave Date\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                Friday, 18 Dec 2026\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                Updated Balance\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                14 → 13 day(s)\n                            </td>\n                        </tr>\n                                            <tr>\n                            <td style=\"padding:10px 16px;font-size:12px;font-weight:600;text-transform:uppercase;letter-spacing:0.06em;color:#6e6e64;border-bottom:1px solid #d2d2c8;width:38%;\">\n                                HR Remarks\n                            </td>\n                            <td style=\"padding:10px 16px;font-size:14px;color:#14140f;border-bottom:1px solid #d2d2c8;\">\n                                Verified clean attendance &amp; coverage\n                            </td>\n                        </tr>\n                                    </table>\n            \n            \n                            <p style=\"margin:0 0 22px 0;\">\n                    <a href=\"http://127.0.0.1:8000/shifts?week=2026-12-14\" style=\"display:inline-block;background-color:#beff50;color:#14140f;text-decoration:none;font-size:14px;font-weight:600;padding:12px 22px;border-radius:999px;\">\n                        View Updated Weekly Shift Roster &rarr;\n                    </a>\n                </p>\n            \n            <p style=\"margin:0;font-size:12px;line-height:1.6;color:#6e6e64;border-top:1px solid #d2d2c8;padding-top:16px;\">\n                This formal HR correspondence was automatically generated by <strong>ALORA (AI-Powered HR Agent System)</strong> with Pre-Retrieval RBAC &amp; Mamdani Fuzzy Autonomy Control.\n            </p>\n        </td>\n    </tr>\n</table>\n</body>\n</html>\n','Your Annual Leave Has Been Approved\n\nDear Aisyah Binti Rahman,\n\nYour Annual Leave application (#LR-1) for Friday, 18 Dec 2026 has been approved by Puan Nurul Huda Binti Ismail (HR Admin). Your shift has been marked LEAVE on the Weekly Shift Roster and 4 teammates have been rebalanced to maintain coverage.\n\nRequest ID: #LR-1\nDecision: APPROVED\nReviewed By: Puan Nurul Huda Binti Ismail (HR Admin)\nLeave Date: Friday, 18 Dec 2026\nUpdated Balance: 14 → 13 day(s)\nHR Remarks: Verified clean attendance & coverage','smtp','logged_only','Saved to Email Outbox. Add your Gmail App Password to MAIL_PASSWORD in .env to deliver live to afiqazman48@gmail.com.',NULL,'2026-12-14 01:13:23','2026-12-14 01:13:23');
/*!40000 ALTER TABLE `email_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `employees`
--

DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `employees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned NOT NULL,
  `full_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `employment_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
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
INSERT INTO `employees` VALUES (1,'EMP-001',NULL,1,'Ahmad Bin Razak','ahmad.razak@alora.demo','Senior Operations Technician','active',3850.00,350.00,11,12,'2022-03-15','2026-12-11 16:22:47','2026-12-14 02:30:20'),(2,'EMP-002',1,1,'Aisyah Binti Rahman','staff@alora.demo','Operations Executive','active',4200.00,400.00,13,14,'2023-01-10','2026-12-11 16:22:47','2026-12-14 01:13:22'),(3,'EMP-003',2,1,'Encik Hafiz Bin Zainal','manager@alora.demo','Operations and Engineers Manager','active',7800.00,800.00,16,14,'2020-06-01','2026-12-11 16:22:47','2026-12-14 01:44:31'),(4,'EMP-004',NULL,1,'Siti Nurhaliza Binti Karim','siti.karim@alora.demo','Logistics Coordinator','active',3600.00,300.00,15,13,'2023-08-20','2026-12-11 16:22:47','2026-12-11 16:22:47'),(5,'EMP-005',NULL,1,'Tan Wei Ming','tan.weiming@alora.demo','Warehouse Supervisor','active',4500.00,450.00,12,14,'2021-11-05','2026-12-11 16:22:47','2026-12-13 15:35:52'),(6,'EMP-006',NULL,2,'Kavitha A/P Subramaniam','kavitha.s@alora.demo','Backend Software Engineer','active',6500.00,500.00,16,14,'2022-02-14','2026-12-11 16:22:47','2026-12-11 16:22:47'),(7,'EMP-007',NULL,2,'Muhammad Syafiq Bin Roslan','syafiq.roslan@alora.demo','DevOps Engineer','active',6900.00,550.00,14,14,'2021-09-01','2026-12-11 16:22:47','2026-12-11 16:22:47'),(8,'EMP-008',NULL,2,'Lim Jia Hui','lim.jiahui@alora.demo','QA Automation Engineer','active',5400.00,400.00,17,14,'2023-04-12','2026-12-11 16:22:47','2026-12-11 16:22:47'),(9,'EMP-009',NULL,2,'Arvind A/L Rajendran','arvind.r@alora.demo','Systems Architect','active',8600.00,750.00,15,14,'2019-10-01','2026-12-11 16:22:47','2026-12-11 16:22:47'),(10,'EMP-010',3,3,'Puan Nurul Huda Binti Ismail','admin@alora.demo','HR Administrator','active',6200.00,600.00,16,14,'2020-01-15','2026-12-11 16:22:47','2026-12-11 16:22:47'),(11,'EMP-011',NULL,3,'Farah Nadiah Binti Azman','farah.azman@alora.demo','Talent Acquisition Specialist','active',4800.00,400.00,14,14,'2022-07-18','2026-12-11 16:22:47','2026-12-11 16:22:47'),(12,'EMP-012',NULL,3,'Daniel Chong Wei Jie','daniel.chong@alora.demo','Payroll & Compliance Officer','active',5200.00,450.00,13,14,'2021-05-03','2026-12-11 16:22:47','2026-12-11 16:22:47');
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
  `uuid` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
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
-- Table structure for table `leave_requests`
--

DROP TABLE IF EXISTS `leave_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `leave_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint unsigned NOT NULL,
  `requested_by_user_id` bigint unsigned NOT NULL,
  `department_id` bigint unsigned NOT NULL,
  `leave_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'annual',
  `leave_date` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending_review',
  `risk_score` decimal(5,2) NOT NULL DEFAULT '0.00',
  `autonomy_tier` tinyint unsigned NOT NULL DEFAULT '2',
  `tier_label` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Tier 2: Draft for Approval',
  `ai_assessment` json NOT NULL,
  `reviewed_by_user_id` bigint unsigned DEFAULT NULL,
  `review_comment` text COLLATE utf8mb4_unicode_ci,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `leave_requests_employee_id_foreign` (`employee_id`),
  KEY `leave_requests_requested_by_user_id_foreign` (`requested_by_user_id`),
  KEY `leave_requests_department_id_foreign` (`department_id`),
  KEY `leave_requests_reviewed_by_user_id_foreign` (`reviewed_by_user_id`),
  KEY `leave_requests_leave_date_index` (`leave_date`),
  KEY `leave_requests_status_index` (`status`),
  CONSTRAINT `leave_requests_department_id_foreign` FOREIGN KEY (`department_id`) REFERENCES `departments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_requests_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `employees` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_requests_requested_by_user_id_foreign` FOREIGN KEY (`requested_by_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `leave_requests_reviewed_by_user_id_foreign` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `leave_requests`
--

LOCK TABLES `leave_requests` WRITE;
/*!40000 ALTER TABLE `leave_requests` DISABLE KEYS */;
INSERT INTO `leave_requests` VALUES (1,2,1,1,'annual','2026-12-18','Family matters','approved',37.98,2,'Tier 2: Draft for Approval','{\"late_count\": 0, \"fuzzy_trace\": [{\"id\": \"R2\", \"rule\": \"IF Intent Confidence is HIGH AND Impact is LOW AND Sensitivity is LOW THEN Risk is LOW\", \"consequent\": \"LOW\", \"firing_strength\": 0.15}, {\"id\": \"R3\", \"rule\": \"IF Impact is MEDIUM AND Sensitivity is LOW THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.08}, {\"id\": \"R4\", \"rule\": \"IF Sensitivity is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.48}, {\"id\": \"R6\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is LOW THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.48}, {\"id\": \"R7\", \"rule\": \"IF Impact is MEDIUM AND Reversibility is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.08}, {\"id\": \"R12\", \"rule\": \"IF Sensitivity is MEDIUM AND Impact is MEDIUM THEN Risk is MEDIUM\", \"consequent\": \"MEDIUM\", \"firing_strength\": 0.08}], \"leave_label\": \"Annual Leave\", \"absent_count\": 0, \"coverage_pct\": 80, \"fuzzy_inputs\": {\"data_sensitivity\": 42, \"impact_magnitude\": 32, \"intent_confidence\": 0.92, \"action_reversibility\": 64}, \"anomaly_level\": \"CLEAN\", \"coverage_safe\": true, \"balance_before\": 14, \"anomaly_summary\": \"Clean Record: 0 late incident(s) (0 mins) — Good attendance standing.\", \"available_after\": 4, \"already_on_leave\": 0, \"coverage_summary\": \"Safe Coverage (4/5 Operations staff available, 80% — auto-rebalance possible).\", \"dept_total_staff\": 5, \"ai_recommendation\": \"Recommend APPROVE — Sufficient leave balance, good attendance standing, and safe shift coverage.\", \"sufficient_balance\": true, \"total_late_minutes\": 0}',3,'Verified clean attendance & coverage','2026-12-14 01:13:22','2026-12-14 01:12:11','2026-12-14 01:13:22');
/*!40000 ALTER TABLE `leave_requests` ENABLE KEYS */;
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
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_01_01_000001_create_departments_table',1),(5,'2026_01_01_000002_create_employees_table',1),(6,'2026_01_01_000003_create_shifts_table',1),(7,'2026_01_01_000004_create_attendance_logs_table',1),(8,'2026_01_01_000005_create_policy_documents_table',1),(9,'2026_01_01_000006_create_action_requests_table',1),(10,'2026_01_01_000007_create_payroll_drafts_table',1),(11,'2026_01_01_000008_create_audit_logs_table',1),(12,'2026_01_01_000009_create_leave_requests_table',2),(13,'2026_01_01_000010_create_app_notifications_table',2),(14,'2026_01_01_000011_create_email_logs_table',2);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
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
-- Table structure for table `payroll_drafts`
--

DROP TABLE IF EXISTS `payroll_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payroll_drafts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `employee_id` bigint unsigned NOT NULL,
  `action_request_id` bigint unsigned DEFAULT NULL,
  `pay_period` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `base_salary_rm` decimal(10,2) NOT NULL,
  `allowance_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `leave_encashment_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `epf_deduction_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `socso_deduction_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `late_deduction_rm` decimal(10,2) NOT NULL DEFAULT '0.00',
  `net_salary_rm` decimal(10,2) NOT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft_pending_hitl',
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
) ENGINE=InnoDB AUTO_INCREMENT=29 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_drafts`
--

LOCK TABLES `payroll_drafts` WRITE;
/*!40000 ALTER TABLE `payroll_drafts` DISABLE KEYS */;
INSERT INTO `payroll_drafts` VALUES (1,1,3,'2026-12',3850.00,350.00,0.00,423.50,19.75,33.75,3723.00,'approved_ready',3,'2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(2,2,3,'2026-12',4200.00,400.00,0.00,462.00,19.75,0.00,4118.25,'approved_ready',3,'2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(3,4,3,'2026-12',3600.00,300.00,138.46,396.00,19.75,0.00,3622.71,'approved_ready',3,'2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(4,5,3,'2026-12',4500.00,450.00,0.00,495.00,19.75,19.50,4415.75,'approved_ready',3,'2026-12-13 15:37:29','2026-12-11 16:22:47','2026-12-13 15:37:29'),(5,1,16,'2026-12',3850.00,350.00,0.00,423.50,19.75,33.75,3723.00,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(6,2,16,'2026-12',4200.00,400.00,0.00,462.00,19.75,0.00,4118.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(7,3,16,'2026-12',7800.00,800.00,600.00,858.00,19.75,0.00,8322.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(8,4,16,'2026-12',3600.00,300.00,138.46,396.00,19.75,0.00,3622.71,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(9,5,16,'2026-12',4500.00,450.00,0.00,495.00,19.75,19.50,4415.75,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(10,6,16,'2026-12',6500.00,500.00,500.00,715.00,19.75,0.00,6765.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(11,7,16,'2026-12',6900.00,550.00,0.00,759.00,19.75,0.00,6671.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(12,8,16,'2026-12',5400.00,400.00,623.08,594.00,19.75,0.00,5809.33,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(13,9,16,'2026-12',8600.00,750.00,330.77,946.00,19.75,0.00,8715.02,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(14,10,16,'2026-12',6200.00,600.00,476.92,682.00,19.75,0.00,6575.17,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(15,11,16,'2026-12',4800.00,400.00,0.00,528.00,19.75,0.00,4652.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(16,12,16,'2026-12',5200.00,450.00,0.00,572.00,19.75,0.00,5058.25,'approved_ready',3,'2026-12-14 00:23:57','2026-12-14 00:21:17','2026-12-14 00:23:57'),(17,1,18,'2026-12',3850.00,350.00,0.00,423.50,19.75,38.50,3718.25,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(18,2,18,'2026-12',4200.00,400.00,0.00,462.00,19.75,0.00,4118.25,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(19,3,18,'2026-12',7800.00,800.00,600.00,858.00,19.75,0.00,8322.25,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(20,4,18,'2026-12',3600.00,300.00,138.46,396.00,19.75,0.00,3622.71,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(21,5,18,'2026-12',4500.00,450.00,0.00,495.00,19.75,19.50,4415.75,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(22,6,18,'2026-12',6500.00,500.00,500.00,715.00,19.75,0.00,6765.25,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(23,7,18,'2026-12',6900.00,550.00,0.00,759.00,19.75,0.00,6671.25,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(24,8,18,'2026-12',5400.00,400.00,623.08,594.00,19.75,0.00,5809.33,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(25,9,18,'2026-12',8600.00,750.00,330.77,946.00,19.75,0.00,8715.02,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(26,10,18,'2026-12',6200.00,600.00,476.92,682.00,19.75,0.00,6575.17,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(27,11,18,'2026-12',4800.00,400.00,0.00,528.00,19.75,0.00,4652.25,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52'),(28,12,18,'2026-12',5200.00,450.00,0.00,572.00,19.75,0.00,5058.25,'draft_pending_hitl',NULL,NULL,'2026-12-14 02:39:52','2026-12-14 02:39:52');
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
  `code` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(160) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `access_scope` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'public',
  `keywords` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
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
INSERT INTO `sessions` VALUES ('1h0fDHDsxVFiMWrIbEnzr5wwCe8iHkGY4X8wBBWZ',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJmOHNCa0FqWFJkNXlFSzlkbWFoSzFtMUFJZVBxZEptbGJ2cE1XbXVXIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2VtcGxveWVlc1wvMSJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797186065),('2o2zM0QhdQki1qoCpU8DtiKKoQsAHjHD5OQy8tGI',NULL,'::ffff:179.65.139.146','','eyJfdG9rZW4iOiJyeE5QVWRmaEdub0syZ2d4SnpwU2c0cGRKWjVOZU1HQXVmaVF0NHBqIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797187678),('4yk0FgdZ0Ef4oNoM6kubA21nkuEkdOoHXAmtADbS',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJBZjFlY1h6eXVLRkxrMldsdUI4eHdvMVlvajdteU1BdWxLR3NiZklkIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Rhc2hib2FyZCJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797186063),('5UPEKgB3gsjWMQYNZNxgTewyfxq1Vp9w8RYpvHDx',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJVQlBpQ1ZHTDZIaFZneTdjam5VOGJRRVRGMk1XTWNPQnlHWlVMdWVwIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797186067),('8bWy9a00Bp5nkHRYJTpKcSvjwk6P5v0J6CVbofwc',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJoRk1kbnVhM0pic2RwaVB6ZjBOb29ydTFVMUtpY3htcFZDVmRobk9aIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3BvbGljaWVzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797183702),('aJvjlVdZ6e6smhIGYdZBXSabujl6hsZKwUIJ41bZ',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJaSUhXTUhpYzQwUUV5V3pVS1JjVXpxbG4wTzVKM2JJdHA1NHFlNVZzIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3BvbGljaWVzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797186064),('BjjP0cwksiHWj4ngy4g2OzWNdkyQpbyHB2YtH699',2,'::ffff:179.65.139.146','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.39.0','eyJfdG9rZW4iOiI2b2xoRWtJeVllREl3WXA5ZGxvYnBMVzFVUlIzOHpYVlYxNlg1YjFuIiwiX2ZsYXNoIjp7Im5ldyI6W10sIm9sZCI6W119LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2VtcGxveWVlcyIsInJvdXRlIjoiZW1wbG95ZWVzLmluZGV4In0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoyLCJwYXNzd29yZF9oYXNoX3dlYiI6IjhmZThhNmE3NzIyOWVjODg5MWIzNGRjMTFmOGZmYWNlNzM2MjJlMzIyYzNiN2Y3NGM0MDAxNmFkYjg1ZjcwYmEifQ==',1797185828),('bRBCAUPvtBeHef0GCjnkimTMG38QdAMwPuH6qX1V',NULL,'::ffff:136.108.171.90','wasmer-service-screenshot','eyJfdG9rZW4iOiJyYndnN0c3UjdkT0ppdTFYWGhMc2JmVm5pV2VpWjdGcEJ5Q08wU0R4IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797183353),('CRYlP94w8s8h92FjECMOpUGL5X1h0VKRWEsAZkwK',3,'::ffff:179.65.139.146','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJmOElwYmdZVE9IVm9FV0NnT3RneDFqWUhTQXhiQ1VwQTE5cmh6NWg0IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3NoaWZ0cyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2NoYXQiLCJyb3V0ZSI6ImNoYXQuaW5kZXgifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119LCJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI6MywicGFzc3dvcmRfaGFzaF93ZWIiOiI4ZTc3NDZjZGU2ODZmMGQ5N2ZkMzNmMDk1ODI2M2IyNGI5NjY1YzgwOTViMGFhZDcyNDlmZTIzZDcxYzk3NjMxIiwiY2hhdF9oaXN0b3J5IjpbeyJpZCI6Im1zZ182YjFlZTY3OGEzNmE1Ny4wMjI3MzM0NyIsInRpbWVzdGFtcCI6IjAyOjM5OjUyIiwicHJvbXB0IjoiRHJhZnQgcGF5cm9sbCBmb3IgdGhpcyBtb250aCIsInJlc3BvbnNlIjp7InN0YXR1cyI6InRpZXIzX2hpdGxfZXNjYWxhdGVkIiwiaW50ZW50IjoicGF5cm9sbF9kcmFmdGluZyIsInJiYWNfc2NvcGVfY2hlY2tlZCI6ImhyX2FkbWluIChQYXlyb2xsIFByb2Nlc3NpbmcpIiwicmJhY19hbGxvd2VkIjp0cnVlLCJmdXp6eSI6eyJpbnB1dHMiOnsiaW50ZW50X2NvbmZpZGVuY2UiOjAuOTIsImltcGFjdF9tYWduaXR1ZGUiOjkyLCJkYXRhX3NlbnNpdGl2aXR5Ijo5NSwiYWN0aW9uX3JldmVyc2liaWxpdHkiOjE1fSwibWVtYmVyc2hpcHMiOnsiaW50ZW50X2NvbmZpZGVuY2UiOnsibG93IjowLCJtZWRpdW0iOjAsImhpZ2giOjF9LCJpbXBhY3RfbWFnbml0dWRlIjp7ImxvdyI6MCwibWVkaXVtIjowLCJoaWdoIjoxfSwiZGF0YV9zZW5zaXRpdml0eSI6eyJsb3ciOjAsIm1lZGl1bSI6MCwiaGlnaCI6MX0sImFjdGlvbl9yZXZlcnNpYmlsaXR5Ijp7ImxvdyI6MSwibWVkaXVtIjowLCJoaWdoIjowfX0sImZpcmVkX3J1bGVzIjpbeyJpZCI6IlI4IiwicnVsZSI6IklGIERhdGEgU2Vuc2l0aXZpdHkgaXMgSElHSCBUSEVOIFJpc2sgaXMgSElHSCAoTWFuZGF0b3J5IEhJVEwpIiwiY29uc2VxdWVudCI6IkhJR0giLCJmaXJpbmdfc3RyZW5ndGgiOjF9LHsiaWQiOiJSOSIsInJ1bGUiOiJJRiBJbXBhY3QgTWFnbml0dWRlIGlzIEhJR0ggVEhFTiBSaXNrIGlzIEhJR0ggKE1hbmRhdG9yeSBISVRMKSIsImNvbnNlcXVlbnQiOiJISUdIIiwiZmlyaW5nX3N0cmVuZ3RoIjoxfSx7ImlkIjoiUjEwIiwicnVsZSI6IklGIEFjdGlvbiBSZXZlcnNpYmlsaXR5IGlzIExPVyAoSXJyZXZlcnNpYmxlKSBUSEVOIFJpc2sgaXMgSElHSCIsImNvbnNlcXVlbnQiOiJISUdIIiwiZmlyaW5nX3N0cmVuZ3RoIjoxfV0sInJpc2tfc2NvcmUiOjgzLjM1LCJhdXRvbm9teV90aWVyIjozLCJ0aWVyX2xhYmVsIjoiVGllciAzOiBIdW1hbi1Pbmx5IEVzY2FsYXRpb24gKEhJVEwpIiwidGllcl9kZXNjcmlwdGlvbiI6IkhpZ2ggcmlzaywgc2Vuc2l0aXZlIGRhdGEsIG9yIGxvdyByZXZlcnNpYmlsaXR5LiBMb2NrZWQgaW4gSFIgQWRtaW4gSElUTCBhcHByb3ZhbCBxdWV1ZS4iLCJjb2xvciI6InJvc2UifSwibWVzc2FnZSI6IlRpZXIgMyBIdW1hbi1Pbmx5IEVzY2FsYXRpb24gKEFjdGlvbiAjMTgpOiBTaW11bGF0ZWQgcGF5cm9sbCBkcmFmdCBmb3IgMjAyNi0xMiAoVG90YWwgTmV0OiBSTSA2OCw0NDMuNzMpIGhhcyBiZWVuIHNhdmVkIHRvIHBheXJvbGxfZHJhZnRzIGFuZCBMT0NLRUQgaW4gdGhlIEhSIEFkbWluIEhJVEwgUXVldWUuIEFMT1JBIG5ldmVyIGV4ZWN1dGVzIGxpdmUgcGF5bWVudCBkaXNidXJzZW1lbnQuIiwidGFibGUiOnsiaGVhZGVycyI6WyJDb2RlIiwiRW1wbG95ZWUiLCJCYXNlIChSTSkiLCJBbGxvdyArIEVuY2FzaCIsIkRlZHVjdGlvbnMgKEVQRlwvU09DU09cL0xhdGUpIiwiTmV0IERyYWZ0IChSTSkiXSwicm93cyI6W1siRU1QLTAwMSIsIkFobWFkIEJpbiBSYXphayIsIlJNIDMsODUwLjAwIiwiUk0gMzUwLjAwIiwiUk0gNDgxLjc1IiwiUk0gMyw3MTguMjUiXSxbIkVNUC0wMDIiLCJBaXN5YWggQmludGkgUmFobWFuIiwiUk0gNCwyMDAuMDAiLCJSTSA0MDAuMDAiLCJSTSA0ODEuNzUiLCJSTSA0LDExOC4yNSJdLFsiRU1QLTAwMyIsIkVuY2lrIEhhZml6IEJpbiBaYWluYWwiLCJSTSA3LDgwMC4wMCIsIlJNIDEsNDAwLjAwIiwiUk0gODc3Ljc1IiwiUk0gOCwzMjIuMjUiXSxbIkVNUC0wMDQiLCJTaXRpIE51cmhhbGl6YSBCaW50aSBLYXJpbSIsIlJNIDMsNjAwLjAwIiwiUk0gNDM4LjQ2IiwiUk0gNDE1Ljc1IiwiUk0gMyw2MjIuNzEiXSxbIkVNUC0wMDUiLCJUYW4gV2VpIE1pbmciLCJSTSA0LDUwMC4wMCIsIlJNIDQ1MC4wMCIsIlJNIDUzNC4yNSIsIlJNIDQsNDE1Ljc1Il0sWyJFTVAtMDA2IiwiS2F2aXRoYSBBXC9QIFN1YnJhbWFuaWFtIiwiUk0gNiw1MDAuMDAiLCJSTSAxLDAwMC4wMCIsIlJNIDczNC43NSIsIlJNIDYsNzY1LjI1Il0sWyJFTVAtMDA3IiwiTXVoYW1tYWQgU3lhZmlxIEJpbiBSb3NsYW4iLCJSTSA2LDkwMC4wMCIsIlJNIDU1MC4wMCIsIlJNIDc3OC43NSIsIlJNIDYsNjcxLjI1Il0sWyJFTVAtMDA4IiwiTGltIEppYSBIdWkiLCJSTSA1LDQwMC4wMCIsIlJNIDEsMDIzLjA4IiwiUk0gNjEzLjc1IiwiUk0gNSw4MDkuMzMiXV19LCJjaXRhdGlvbnMiOlsiUE9MLVBBWS0wMSAoTW9udGhseSBQYXlyb2xsICYgU3RhdHV0b3J5IERlZHVjdGlvbiBTT1ApIl0sImFjdGlvbl9yZXF1ZXN0X2lkIjoxOH19XX0=',1797187760),('cs2F0yjCtEOvHUO4LMYTMMk7aS6MKImT2sDwg126',NULL,'::ffff:136.66.255.39','wasmer-service-screenshot','eyJfdG9rZW4iOiJpeWFscXpPajVFeXVnekdCdEVQMHE3ek9BamZvTEdIeWVoSlBCZVA4IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797187667),('DjW1H9udz0B17PjERtHXD1Tc1IKGoKDtrLy1Uvp7',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJ1QXZrZHJJWEFYRlZBcEtxQ3l5c3BsRXNmZ1pjTkdCWGt6U2RuNlAyIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2RlcGFydG1lbnRzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797186064),('eJFXZgbbeZ6b86mKjSFIerJpikkZa07aDJD6ZAzV',NULL,'::ffff:32.203.8.189','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/148.0.7778.96 Safari/537.36','eyJfdG9rZW4iOiJuSEZFOERkYzVpRnR0V3dVREF0b1ROTEQzQ3YyN1o5clZCQ1BUQ1lVIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797183708),('Elnu7nWpwOoGWN2R6ESCvTQsNPr6BBbDlmUM49ZH',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJWeTZKNnFVT3BxRUdWdWJIRTFKb0trQ2t0M3VzR3dSTW93UFQ1MEV5IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Rhc2hib2FyZCJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797183701),('EMB4QGhatIRnOWuSrpSwr5FVXLkCnOAivkAN0CsT',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJjdkVCR3ZKdmptSHdyaldLSGVvQTBaeWNWQXpRazRtMThZRU5KOXRSIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797183707),('FbjIouoVgasSWGNlpKNarjc2sHTcE892sDV6EBah',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJjZE1pOGZ6T0VRTlVCTWFsMTJ4RTdxUmdZejRsNFI1dTJvZ20zV2ZmIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F0dGVuZGFuY2UifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797186064),('G35uAGPqCKpSquK6KmOUzirsAxjQE2DMbXjJuTc1',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJ3WllOMVVqOUdsZTV2SjhiZXlTbFhHUzdQU2ZKT2Z5M3hPUTk1ekZzIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2VtcGxveWVlcyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797186064),('IGBPtDmg6p4vzOKeEGOJjCdJWpAvoanLJ0szwtZ0',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJ3dVY0aFd0NEZsT09DdjhCbDY0MjI0bHRKZFBZd1M3Y2UyUnNtVmo0IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797183701),('IynTVnWyJrluz993ceWAVqqah3Z6C30pjOmuEckL',NULL,'::ffff:179.65.139.146','','eyJfdG9rZW4iOiJoaWJvT0lycHFoUHZWTmtMN2o0ZUhnMkVQNE5XbXZRM0ozaEtNZVpUIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797185845),('jeYkvPykfhKLpDBA1LWBKYbsigBykvfvfDa6Lw4d',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJXWnJmVHV0WFU5SVFLaE1Bd1JrWkdUbmdQTnpuZERSZVFVVmVZQXVHIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3NoaWZ0cyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797183701),('k7VPBEszcjtnmNtvZ2o18L4ThfXTQIX3xpxk4U5X',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJVMHI1Q1c2aEFXVlhrY0xVOFZvTFNwWE5IakRuYkw2Q0JIa29iaWxHIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Rhc2hib2FyZCJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797186084),('KJdyEi6dI5Ke2dOjBIKKGC5Q70NMdG9H6cooMlGl',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJpUDNabGRhT2ZqYUNhc0h6blVReE5yYXljYzRCRkg4Rkg0YnJiRXlKIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F1ZGl0LWxvZ3MifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797183702),('KWjGcI3IGOaTmPI6CEhbu0MXcl7OdO4HCaO5JfNG',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJ5ejhrb3FSQzdHMDdMRWRjT0dFTzVxV09BRDRBc1NicmhscEZvekc4IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2Z1enp5LXNpbXVsYXRvciJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797183702),('mDbTv1Gl7Ih751wiywkPbUC2TG54wbulOYhfzpYE',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJubFBJMFhOTnBQYkt6UGlvOFExOFhFbGRqNmExclRDM0FLa3VZQzMzIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2NoYXQifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797183701),('N3KmcxO7LBT1OmaU5id6THvilviPkiwh7aOzWfKK',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiIxbkJ6cDBnSWxxYkRiSVpBc0xCQmxiYTBHY291Rk8xbm0yYkVLU3pWIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F0dGVuZGFuY2UifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797183702),('nLrV5XkGcHxN8FO51LmCBwhwltsAkeYxkPjCO66E',NULL,'::ffff:34.75.178.32','wasmer-service-screenshot','eyJfdG9rZW4iOiJBYVpKSm5qTVlyTk1uMEZqSW5CdzNUOXdMTGlVd0FaYjJaeFN1V3lWIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797185839),('PYYrNLBRwaDYAxgBdOklwMStB35AM3fDYATlfoBD',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/152.0.7977.167 Safari/537.36 Antigravity/2.39.0','eyJfdG9rZW4iOiJMNnpWdkQxRHlCZGljaHpETG1XcUV6alRzb0N2NmxPNFpFd09FcFVzIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9kYXNoYm9hcmQiLCJyb3V0ZSI6ImRhc2hib2FyZCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjoxLCJwYXNzd29yZF9oYXNoX3dlYiI6IjMyYzg1NzczZjNkZDllMzNhZjlmY2Q0MmVjYmZjZGE3Nzc1ZjRjZTkzYmY4MzhkYTYyM2NhOWQ4YzFlYTIyM2EifQ==',1797210826),('rlk6mNZzoh0qKau0XLjgbKbMWaVtRMk2s49qPaiK',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJETEtOSXUydVk1OWVrb3dRU3h2M3RQMHRDbUh2ZGo4RzRUYUhkaU9KIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL3NoaWZ0cyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797186064),('SrzwJpJwIqNya738agzbab3J6RE0M5cvogvNJRSw',3,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36','eyJfdG9rZW4iOiJLUVZkTU1NU3dGQmQ5b3QyUWxNYTBBMWFwZDd1VTFnVVM3dWgzbE9YIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHA6XC9cLzEyNy4wLjAuMTo4MDAwXC9kYXNoYm9hcmQiLCJyb3V0ZSI6ImRhc2hib2FyZCJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX0sImxvZ2luX3dlYl81OWJhMzZhZGRjMmIyZjk0MDE1ODBmMDE0YzdmNThlYTRlMzA5ODlkIjozLCJwYXNzd29yZF9oYXNoX3dlYiI6ImYwYjIxMzdiMDViYjhlY2ViMTZhYmY4NTcwMjAwZjU2ODA3MmZjMjg1MTcxNGJkZDNjMTQ2MGQyZjgzZjZlYWIifQ==',1797208762),('SVgo2jZbeBVqWqP4yJrOKhXMDsT4rg4sdCaFyam8',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJSRHZJdnVIdktoZXAxeVdBNW4wSXpHZnJUTTFPN0JWWUhhNm1QTmVxIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797186063),('svGzwuCuW4xmCls3KIkg5mpCrYMb7NuaUHbn52RP',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJRUUw0eDd2MUlRNlI5N3VNcUdSZUxZaVVocDBHR1ZsSlVrNE9IVzdoIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797186063),('T7nwXSN4qUtx6NDn5fDIWPrCgRFu8IovyReg8uZT',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJTbWtpdHVCMTNYUDRoZmRWUWFvdUJUdnVKS2kzVW92YmliYWhOeTY5IiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2NoYXQifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797186063),('tege6QRzIpFERsyTeRHsf4dZIYP5ZWLRwHA9oPBb',NULL,'::ffff:179.65.139.146','','eyJfdG9rZW4iOiJ3clo2a3Q3dlVLcXVpTzRlVlNBa0huamluTkNWRUVlYnJOVmxnRER5IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwIiwicm91dGUiOm51bGx9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797183359),('teuvhcGzVyl76Z5H3j0lNBbijM1okd8qoTcRiJV7',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJZV1JqTE5HMkpsMGdkQkVRRzZhbGU4VHZGYkxzMEhWZURNQVg2NGduIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797186072),('tkRZlR8jq7XwxBE8PjZ2mOsGOLMkIO17PcyevVe2',NULL,'::ffff:32.192.227.48','Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/148.0.7778.96 Safari/537.36','eyJfdG9rZW4iOiJJMWNJb284M2dnMEIydkN6RFMwRzZ0MGVUR2h6dXh1MTNVdTFCbldxIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797186073),('vb3UePiv13c5gQNmxHQqqssy042kprl3Ia8rp92a',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJWUjF4TW5LaloxQzI1SVlTU0RmSkNhNlJ1NUJBb2pRRmRpSmZUVlVvIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2VtcGxveWVlcyJ9LCJfcHJldmlvdXMiOnsidXJsIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2xvZ2luIiwicm91dGUiOiJsb2dpbiJ9LCJfZmxhc2giOnsib2xkIjpbXSwibmV3IjpbXX19',1797183702),('WpA1SQjRNIl3Vx6VAdvhiKW15YYAWqpQCrBqUdVZ',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJOOFRGRWM4TXRXWHpta3ZJSmJObXJPSVY3a095bkQ5Mm83cWFENFhFIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2F1ZGl0LWxvZ3MifSwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797186065),('xh4Tqj3VJZdrZDLwpt80vBE06F0oNb0Z5FWmG0Mi',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiIxbWdpeDRKM3l2OEtCMER0ZEJYaGxzT3VhTVJHMUw5QXlYa2VjWEhXIiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797183701),('YcidEZrRlSd9g3d1A1fYQVjqDHtpbk1TZcjmc5Ab',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJJNlhXRmhndzZ4b0hNYVExSjNuUmR1ZHBrYVh1RFZYWWNxejRub0JMIiwidXJsIjp7ImludGVuZGVkIjoiaHR0cHM6XC9cL2Fsb3JhLndhc21lci5hcHBcL2RlcGFydG1lbnRzIn0sIl9wcmV2aW91cyI6eyJ1cmwiOiJodHRwczpcL1wvYWxvcmEud2FzbWVyLmFwcFwvbG9naW4iLCJyb3V0ZSI6ImxvZ2luIn0sIl9mbGFzaCI6eyJvbGQiOltdLCJuZXciOltdfX0=',1797183702),('yOqHVLfLIy7PchmM5v3uuwA4FV6rIRtJ6dCAvhy8',NULL,'::ffff:141.94.10.243','python-requests/2.34.2','eyJfdG9rZW4iOiJKVmFwRjIwdnBLdVZ3ZFpuWHJLRTJEWnFqb0xBNkFYNm4wMzdnQWs1IiwiX3ByZXZpb3VzIjp7InVybCI6Imh0dHBzOlwvXC9hbG9yYS53YXNtZXIuYXBwXC9sb2dpbiIsInJvdXRlIjoibG9naW4ifSwiX2ZsYXNoIjp7Im9sZCI6W10sIm5ldyI6W119fQ==',1797183704);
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
  `shift_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `break_minutes` smallint unsigned NOT NULL DEFAULT '60',
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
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
INSERT INTO `shifts` VALUES (1,1,1,'2026-12-07','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(2,1,1,'2026-12-08','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(3,1,1,'2026-12-09','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(4,2,1,'2026-12-07','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(5,2,1,'2026-12-08','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(6,2,1,'2026-12-09','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(7,4,1,'2026-12-07','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(8,4,1,'2026-12-08','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(9,4,1,'2026-12-09','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(10,5,1,'2026-12-07','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(11,5,1,'2026-12-08','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(12,5,1,'2026-12-09','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-11 16:22:47','2026-12-11 16:22:47'),(13,6,2,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(14,6,2,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(15,6,2,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(16,6,2,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(17,6,2,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(18,7,2,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(19,7,2,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(20,7,2,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(21,7,2,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(22,7,2,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(23,8,2,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(24,8,2,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(25,8,2,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(26,8,2,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(27,8,2,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(28,9,2,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(29,9,2,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(30,9,2,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(31,9,2,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(32,9,2,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',2,1,'2026-12-13 14:58:28','2026-12-13 14:58:28'),(33,1,1,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(34,1,1,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(35,1,1,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(36,1,1,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(37,1,1,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(38,2,1,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(39,2,1,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(40,2,1,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(41,2,1,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(43,3,1,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(44,3,1,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(45,3,1,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(46,3,1,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(47,3,1,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-14 01:13:22'),(48,4,1,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(49,4,1,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(50,4,1,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(51,4,1,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(52,4,1,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-14 01:13:22'),(53,5,1,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(54,5,1,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(55,5,1,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(56,5,1,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:11:08','2026-12-13 15:53:52'),(59,5,1,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:35:52','2026-12-14 01:13:22'),(60,10,3,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(61,10,3,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(62,10,3,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(63,10,3,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(64,10,3,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(65,11,3,'2026-12-14','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(66,11,3,'2026-12-15','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(67,11,3,'2026-12-16','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(68,11,3,'2026-12-17','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(69,11,3,'2026-12-18','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(70,12,3,'2026-12-14','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(71,12,3,'2026-12-15','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(72,12,3,'2026-12-16','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(73,12,3,'2026-12-17','afternoon','13:00:00','22:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09'),(74,12,3,'2026-12-18','morning','08:00:00','17:00:00',60,'scheduled',3,1,'2026-12-13 15:46:09','2026-12-13 15:46:09');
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
  `name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'staff',
  `job_title` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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

-- Dump completed on 2026-12-14  9:14:33
