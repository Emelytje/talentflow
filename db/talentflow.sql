-- TalentFlow CRM — database schema + voorbeelddata
-- Import: mysql -u <user> -p <db> < db/talentflow.sql
-- Demo-login: gebruiker 'admin' / wachtwoord 'demo1234' (wijzig dit!)

/*M!999999\- enable the sandbox mode */ 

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
DROP TABLE IF EXISTS `activity_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `activity_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `admin_id` int(11) DEFAULT NULL,
  `admin_name` varchar(255) DEFAULT NULL,
  `action` varchar(100) DEFAULT NULL,
  `entity_type` varchar(100) DEFAULT NULL,
  `entity_id` int(11) DEFAULT NULL,
  `entity_label` varchar(255) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `activity_log` WRITE;
/*!40000 ALTER TABLE `activity_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_log` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `admin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `admin` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` text NOT NULL,
  `email` text NOT NULL,
  `password` text NOT NULL,
  `type_id` int(11) NOT NULL,
  `calendar_token` varchar(64) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `admin` WRITE;
/*!40000 ALTER TABLE `admin` DISABLE KEYS */;
INSERT INTO `admin` VALUES
(1,'yaz','yazraknoureddine35@gmail.com','$2y$10$H7WcWty.ZuUj0VtG.acg7OLIpz4xq8qAC9Q7Wuqcp6u4oK2jpG9XG',2,NULL),
(2,'admin','admin@gmail.com','$2y$12$1Mm3Vl.PajyjJVC64aQIe.q2gibL1kDnQOiZKpfJ253hfprvMhX6u',2,NULL);
/*!40000 ALTER TABLE `admin` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultant`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultant` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `first_name` text NOT NULL,
  `last_name` text NOT NULL,
  `email` text NOT NULL,
  `birthdate` date NOT NULL,
  `place` text NOT NULL,
  `phone_number` text NOT NULL,
  `directory` varchar(255) DEFAULT NULL,
  `status` enum('Presented','First Interview','Second Interview','Hrit','Rejected','Secondment','Try and Hire','Recruitment and Selection') DEFAULT 'Presented',
  `created_at` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultant` WRITE;
/*!40000 ALTER TABLE `consultant` DISABLE KEYS */;
INSERT INTO `consultant` VALUES
(20,'Nouredine','Tahrioui','userinfowebsite@gmail.com','2001-02-18','Mechelen','0470547013','uploads/67e68baf2f34f_67e2a222a958c_resume-template-pdf.pdf','First Interview','2026-08-14 06:34:43'),
(23,'Noah','de Vries','noah.devries@email.com','2006-02-09','Amsterdam, Nederland','+31 6 12345678','uploads/67ebe49dbc8c4_Noah de Vries.pdf','Presented','2026-08-14 06:34:43'),
(24,'Noah','de Vries','noah.devries@email.com','2000-01-09','Amsterdam, Nederland','+31 6 12345678','uploads/67ec05c131ddb_Noah de Vries.pdf','Presented','2026-08-14 06:34:43');
/*!40000 ALTER TABLE `consultant` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultant_diploma`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultant_diploma` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `consultant_id` int(11) NOT NULL,
  `diploma` text NOT NULL,
  `year` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultant_diploma` WRITE;
/*!40000 ALTER TABLE `consultant_diploma` DISABLE KEYS */;
INSERT INTO `consultant_diploma` VALUES
(19,20,'d',NULL),
(23,23,'HBO Marketing & Communicatie',NULL),
(24,24,'HBO Marketing & Communicatie',NULL);
/*!40000 ALTER TABLE `consultant_diploma` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultant_experience`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultant_experience` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `consultant_id` int(11) NOT NULL,
  `experience` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `consultant_id` (`consultant_id`),
  CONSTRAINT `consultant_experience_ibfk_1` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultant_experience` WRITE;
/*!40000 ALTER TABLE `consultant_experience` DISABLE KEYS */;
INSERT INTO `consultant_experience` VALUES
(15,20,'None'),
(18,23,'Marketingmedewerker at TechSavvy\r\nJunior Marketing Specialist at CreativeBoost'),
(19,24,'Marketingmedewerker at TechSavvy\r\nJunior Marketing Specialist at CreativeBoost');
/*!40000 ALTER TABLE `consultant_experience` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultant_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultant_files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `consultant_id` int(11) NOT NULL,
  `folder_name` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` text NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `consultant_id` (`consultant_id`),
  CONSTRAINT `consultant_files_ibfk_1` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=125 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultant_files` WRITE;
/*!40000 ALTER TABLE `consultant_files` DISABLE KEYS */;
INSERT INTO `consultant_files` VALUES
(108,20,'a','dbboekenfondsherhaling.sql','../uploads/20/a/dbboekenfondsherhaling.sql','2025-03-28 15:31:57'),
(109,20,'a','67e2a222a958c_resume-template-pdf.pdf','../uploads/20/a/67e2a222a958c_resume-template-pdf.pdf','2025-03-28 15:41:35'),
(110,20,'.','evaluatieformulier stage Informaticabeheer.docx','../uploads/20/./evaluatieformulier stage Informaticabeheer.docx','2025-03-28 15:50:56'),
(111,20,'.','officieel stagereglement Busleyden Atheneum zandpoort.doc','../uploads/20/./officieel stagereglement Busleyden Atheneum zandpoort.doc','2025-03-28 15:50:56'),
(112,20,'.','Risico-analyse IT.doc','../uploads/20/./Risico-analyse IT.doc','2025-03-28 15:50:56'),
(113,20,'.','Stage kalender blanco BA Campus Zandpoort.docx','../uploads/20/./Stage kalender blanco BA Campus Zandpoort.docx','2025-03-28 15:50:56'),
(114,20,'.','WERKPOSTFICHE IT.doc','../uploads/20/./WERKPOSTFICHE IT.doc','2025-03-28 15:50:56'),
(115,20,'.','ZP Algemeen afsprakenblad stage 2022-2023.docx','../uploads/20/./ZP Algemeen afsprakenblad stage 2022-2023.docx','2025-03-28 15:50:56'),
(116,20,'o','','','2025-03-31 11:07:28'),
(117,20,'o','Risico-analyse IT.doc','../uploads/20/o/Risico-analyse IT.doc','2025-03-31 11:07:37'),
(118,20,'CV\'s','','','2025-03-31 17:16:08'),
(119,20,'CV\'s','evaluatieformulier stage Informaticabeheer.docx','../uploads/20/CV\'s/evaluatieformulier stage Informaticabeheer.docx','2025-03-31 17:16:21'),
(120,20,'CV\'s','officieel stagereglement Busleyden Atheneum zandpoort.doc','../uploads/20/CV\'s/officieel stagereglement Busleyden Atheneum zandpoort.doc','2025-03-31 17:16:21'),
(121,20,'CV\'s','Risico-analyse IT.doc','../uploads/20/CV\'s/Risico-analyse IT.doc','2025-03-31 17:16:21'),
(122,20,'CV\'s','Stage kalender blanco BA Campus Zandpoort.docx','../uploads/20/CV\'s/Stage kalender blanco BA Campus Zandpoort.docx','2025-03-31 17:16:21'),
(123,20,'CV\'s','WERKPOSTFICHE IT.doc','../uploads/20/CV\'s/WERKPOSTFICHE IT.doc','2025-03-31 17:16:21'),
(124,20,'CV\'s','ZP Algemeen afsprakenblad stage 2022-2023.docx','../uploads/20/CV\'s/ZP Algemeen afsprakenblad stage 2022-2023.docx','2025-03-31 17:16:21');
/*!40000 ALTER TABLE `consultant_files` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultant_job_positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultant_job_positions` (
  `id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `job_position` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultant_job_positions` WRITE;
/*!40000 ALTER TABLE `consultant_job_positions` DISABLE KEYS */;
INSERT INTO `consultant_job_positions` VALUES
(0,23,'Marketingmedewerker\r\n'),
(0,24,'Marketingmedewerker\r\nJunior Marketing Specialist');
/*!40000 ALTER TABLE `consultant_job_positions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultant_language`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultant_language` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `consultant_id` int(11) NOT NULL,
  `language` text NOT NULL,
  `level` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=25 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultant_language` WRITE;
/*!40000 ALTER TABLE `consultant_language` DISABLE KEYS */;
INSERT INTO `consultant_language` VALUES
(12,20,'Dutch',4),
(19,23,'Nederlands',5),
(20,23,'Engels',5),
(21,23,'Duits',2),
(22,24,'Nederlands',5),
(23,24,'Engels',5),
(24,24,'Duits',2);
/*!40000 ALTER TABLE `consultant_language` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultant_reference`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultant_reference` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `consultant_id` int(11) NOT NULL,
  `name` text NOT NULL,
  `email` text NOT NULL,
  `phone_number` text NOT NULL,
  `relation` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultant_reference` WRITE;
/*!40000 ALTER TABLE `consultant_reference` DISABLE KEYS */;
/*!40000 ALTER TABLE `consultant_reference` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultant_skill`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultant_skill` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `consultant_id` text NOT NULL,
  `skill` text NOT NULL,
  `description` text DEFAULT NULL,
  `level` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultant_skill` WRITE;
/*!40000 ALTER TABLE `consultant_skill` DISABLE KEYS */;
INSERT INTO `consultant_skill` VALUES
(15,'20','None',NULL,NULL),
(18,'23','Canva\r\nMailchimp\r\nAdobe Photoshop',NULL,NULL),
(19,'24','Canva\r\nMailchimp\r\nAdobe Photoshop',NULL,NULL);
/*!40000 ALTER TABLE `consultant_skill` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `consultant_vacancy`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `consultant_vacancy` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `consultant_id` int(11) NOT NULL,
  `vacancy_id` int(11) NOT NULL,
  `assigned_date` date DEFAULT curdate(),
  PRIMARY KEY (`id`),
  KEY `consultant_id` (`consultant_id`),
  KEY `vacancy_id` (`vacancy_id`),
  CONSTRAINT `consultant_vacancy_ibfk_1` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE,
  CONSTRAINT `consultant_vacancy_ibfk_2` FOREIGN KEY (`vacancy_id`) REFERENCES `vacancy` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `consultant_vacancy` WRITE;
/*!40000 ALTER TABLE `consultant_vacancy` DISABLE KEYS */;
INSERT INTO `consultant_vacancy` VALUES
(4,20,5,'2025-04-01');
/*!40000 ALTER TABLE `consultant_vacancy` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `contact_persons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contact_persons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `function` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `contact_persons_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `contact_persons` WRITE;
/*!40000 ALTER TABLE `contact_persons` DISABLE KEYS */;
INSERT INTO `contact_persons` VALUES
(1,4,'Nouredine Tahrioui','nordintah@gmail.com','0470547013','HR');
/*!40000 ALTER TABLE `contact_persons` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customer`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` text NOT NULL,
  `email` text NOT NULL,
  `address` text NOT NULL,
  `phone_number` varchar(15) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=24 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customer` WRITE;
/*!40000 ALTER TABLE `customer` DISABLE KEYS */;
INSERT INTO `customer` VALUES
(4,'B-BANK','bbankinfo@bank.com','Brussel','0470547013'),
(5,'apa','userinfowebsite@gmail.com','Kleine nieuwedijkstraat 164\r\n/','0486927989');
/*!40000 ALTER TABLE `customer` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customer_consultant`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_consultant` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `contract` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  KEY `consultant_id` (`consultant_id`),
  CONSTRAINT `customer_consultant_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE,
  CONSTRAINT `customer_consultant_ibfk_2` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customer_consultant` WRITE;
/*!40000 ALTER TABLE `customer_consultant` DISABLE KEYS */;
INSERT INTO `customer_consultant` VALUES
(7,4,20,'uploads/contracts/67ec0da0be1a9_Noah de Vries.pdf'),
(8,4,20,'uploads/contracts/67ec0da0be1a9_Noah de Vries.pdf'),
(9,5,23,NULL);
/*!40000 ALTER TABLE `customer_consultant` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customer_phone_numbers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_phone_numbers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `phone_number` varchar(20) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `customer_phone_numbers_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customer_phone_numbers` WRITE;
/*!40000 ALTER TABLE `customer_phone_numbers` DISABLE KEYS */;
/*!40000 ALTER TABLE `customer_phone_numbers` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `customer_tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `customer_tasks` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `task` text NOT NULL,
  `created_at` datetime NOT NULL,
  `send_datetime` datetime DEFAULT NULL,
  `is_sent` tinyint(1) NOT NULL DEFAULT 0,
  `send_date` date DEFAULT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'open',
  `type` varchar(30) NOT NULL DEFAULT 'task',
  `title` varchar(255) DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `customer_tasks_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `customer_tasks` WRITE;
/*!40000 ALTER TABLE `customer_tasks` DISABLE KEYS */;
INSERT INTO `customer_tasks` VALUES
(10,4,'l','2025-03-28 14:54:39','2025-03-28 14:54:00',0,NULL,'open','task',NULL,NULL),
(11,4,'Alleen email versturen','2025-03-31 19:15:16','2025-03-02 12:00:00',0,NULL,'open','task',NULL,NULL),
(12,4,'Intake gesprek','2026-08-14 06:36:29',NULL,0,NULL,'open','meeting','Intake B-BANK','2026-08-14'),
(13,5,'Kandidaten voorstellen','2026-08-14 06:36:29',NULL,0,NULL,'open','task','Shortlist apa','2026-08-14'),
(14,4,'Contract bespreken','2026-08-14 06:36:29',NULL,0,NULL,'done','task','Contract B-BANK','2026-08-14'),
(15,5,'Evaluatie','2026-08-14 06:36:29',NULL,0,NULL,'open','meeting','Evaluatie apa','2026-08-14'),
(16,4,'Opvolging','2026-08-14 06:36:29',NULL,0,NULL,'done','meeting','Opvolging B-BANK','2026-08-14');
/*!40000 ALTER TABLE `customer_tasks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `message` text NOT NULL,
  `created_at` datetime NOT NULL,
  `customer_id` int(11) DEFAULT NULL,
  `type` varchar(50) DEFAULT NULL,
  `is_done` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES
(4,'Nieuwe kandidaat gekoppeld aan B-BANK','2026-08-14 06:36:29',4,'info',0);
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `position`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `position` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `title` (`title`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `position` WRITE;
/*!40000 ALTER TABLE `position` DISABLE KEYS */;
INSERT INTO `position` VALUES
(1,'IT Support Specialist'),
(3,'Network Engineer'),
(2,'Software Developer'),
(4,'System Administrator');
/*!40000 ALTER TABLE `position` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `solicitanten`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `solicitanten` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `voornaam` text NOT NULL,
  `achternaam` text NOT NULL,
  `email` text NOT NULL,
  `functie` int(11) NOT NULL,
  `directory` text NOT NULL,
  `vacancy_id` int(11) NOT NULL,
  `datum_sollicitatie` datetime DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `solicitanten` WRITE;
/*!40000 ALTER TABLE `solicitanten` DISABLE KEYS */;
/*!40000 ALTER TABLE `solicitanten` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `status`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `status` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `consultant_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `status` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `consultant_id` (`consultant_id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `status_ibfk_1` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE,
  CONSTRAINT `status_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `status` WRITE;
/*!40000 ALTER TABLE `status` DISABLE KEYS */;
INSERT INTO `status` VALUES
(4,20,4,'Try and Hire'),
(5,23,5,'Detachering');
/*!40000 ALTER TABLE `status` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `type`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `type` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` text NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `type` WRITE;
/*!40000 ALTER TABLE `type` DISABLE KEYS */;
INSERT INTO `type` VALUES
(1,'admin'),
(2,'owner');
/*!40000 ALTER TABLE `type` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `vacancy`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `vacancy` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `customer_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `city` varchar(255) NOT NULL,
  `post_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `position` varchar(255) DEFAULT NULL,
  `directory` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `customer_id` (`customer_id`),
  CONSTRAINT `vacancy_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `vacancy` WRITE;
/*!40000 ALTER TABLE `vacancy` DISABLE KEYS */;
INSERT INTO `vacancy` VALUES
(5,4,'test','Locatie: Amsterdam\n\nGeplaatst op: Niet gespecificeerd\n\nBeschrijving:\n1. Functietitel (Position Title):\nMarketingmedewerker\n\n2. Bedrijfsnaam en Locatie (Company Name and Location):\nTechSavvy, Amsterdam\n\n3. Vacaturebeschrijving (Job Description):\nAls marketingmedewerker bij TechSavvy ben je verantwoordelijk voor het ontwikkelen en uitvoeren van marketingcampagnes om de zichtbaarheid van producten en diensten te vergroten. Je werkt samen met verschillende afdelingen, rapporteert aan de Marketing Director en voert taken uit zoals het creëren van content, beheren van social media, organiseren van evenementen, uitvoeren van marktonderzoek en ontwikkelen van e-mailcampagnes.\n\n4. Vereisten (Job Requirements):\n- Een afgeronde HBO-opleiding in Marketing, Communicatie of een vergelijkbare richting.\n- Minimaal 2 jaar ervaring in een marketingfunctie.\n- Ervaring met social media marketing en contentcreatie.\n- Creatief, analytisch, resultaatgericht, proactief en in staat om zelfstandig te werken.\n- Ervaring met tools zoals Google Analytics, Canva en Mailchimp is een pré.\n\n5. Verantwoordelijkheden (Responsibilities):\n- Het creëren van content voor website, sociale media en nieuwsbrieven.\n- Beheren van social media-accounts en analyseren van resultaten.\n- Organiseren van evenementen, webinars en promotionele activiteiten.\n- Uitvoeren van marktonderzoek en analyseren van trends.\n- Ontwikkelen van e-mailcampagnes in samenwerking met het marketingteam.\n- Coördineren van samenwerkingen met externe partners.\n\n6. Salaris en Voordelen (Salary and Benefits):\n- Marktconform salaris.\n- Flexibele werktijden en de mogelijkheid om deels thuis te werken.\n- Informele en inspirerende werkomgeving.\n- Mogelijkheden voor persoonlijke en professionele ontwikkeling.\n- Gratis lunch en wekelijkse teamuitjes.\n\n7. Type Dienstverband (Employment Type):\nFulltime\n\nDit is een samenvatting en structurering van de verstrekte informatie over de vacature voor een Marketingmedewerker bij TechSavvy in Amsterdam.','Mechelen','2025-03-31 22:00:00','1','beschrijving/67ebfc7f710ef_fake vacaturen.pdf'),
(6,4,'test2','Locatie: Amsterdam\n\nGeplaatst op: Niet gespecificeerd\n\nBeschrijving:\n1. Functietitel: Marketingmedewerker\n\n2. Bedrijfsnaam en Locatie: TechSavvy, Amsterdam\n\n3. Vacaturebeschrijving:\nAls marketingmedewerker bij TechSavvy ben je verantwoordelijk voor het ontwikkelen en uitvoeren van marketingcampagnes om de zichtbaarheid van producten en diensten te vergroten. Je werkt nauw samen met verschillende afdelingen, rapporteert aan de Marketing Director en voert taken uit zoals het creëren van content, beheren van social media-accounts, organiseren van evenementen en uitvoeren van marktonderzoek.\n\n4. Vereisten:\n- Een afgeronde HBO-opleiding in Marketing, Communicatie of een vergelijkbare richting\n- Minimaal 2 jaar ervaring in een marketingfunctie\n- Ervaring met social media marketing en contentcreatie\n- Bekendheid met tools zoals Google Analytics, Canva en Mailchimp is een pré\n\n5. Verantwoordelijkheden:\n- Ontwikkelen van content voor website, sociale media en nieuwsbrieven\n- Beheren van social media-accounts en analyseren van resultaten\n- Organiseren van evenementen en promotionele activiteiten\n- Uitvoeren van marktonderzoek en analyseren van trends\n- Coördineren van samenwerkingen met externe partners\n\n6. Salaris en Voordelen:\n- Marktconform salaris\n- Flexibele werktijden en de mogelijkheid tot deels thuiswerken\n- Informele en inspirerende werkomgeving\n- Mogelijkheden voor persoonlijke en professionele ontwikkeling\n- Gratis lunch en wekelijkse teamuitjes\n\n7. Type Dienstverband: Fulltime','Mechelen','2025-03-31 22:00:00','1','beschrijving/67ebfca9c91d2_67e27d7e2f150_fake vacaturen.docx'),
(7,4,'marketing','Locatie: Amsterdam\n\nGeplaatst op: Niet gespecificeerd\n\nBeschrijving:\n1. Functietitel (Position Title):\nMarketingmedewerker\n\n2. Bedrijfsnaam en Locatie (Company Name and Location):\nTechSavvy, Amsterdam\n\n3. Vacaturebeschrijving (Job Description):\nAls marketingmedewerker bij TechSavvy ben je verantwoordelijk voor het ontwikkelen en uitvoeren van marketingcampagnes om de zichtbaarheid van producten en diensten te vergroten. Je werkt samen met verschillende afdelingen, rapporteert aan de Marketing Director en voert taken uit zoals contentcreatie, social media beheer, evenementen organiseren, marktonderzoek, e-mailcampagnes ontwikkelen en samenwerkingen met externe partners coördineren.\n\n4. Vereisten (Job Requirements):\n- Een afgeronde HBO-opleiding in Marketing, Communicatie of vergelijkbaar\n- Minimaal 2 jaar ervaring in marketing\n- Ervaring met social media marketing en contentcreatie\n- Creatief, analytisch en resultaatgericht\n- Proactief en zelfstandig werken\n- Ervaring met Google Analytics, Canva en Mailchimp is een pré\n\n5. Verantwoordelijkheden (Responsibilities):\n- Creëren van content\n- Beheren van social media-accounts\n- Organiseren van evenementen en promotionele activiteiten\n- Uitvoeren van marktonderzoek\n- Ontwikkelen van e-mailcampagnes\n- Coördineren van samenwerkingen met externe partners\n\n6. Salaris en Voordelen (Salary and Benefits):\n- Marktconform salaris\n- Flexibele werktijden en de mogelijkheid om deels thuis te werken\n- Informele en inspirerende werkomgeving\n- Mogelijkheden voor persoonlijke en professionele ontwikkeling\n- Gratis lunch en wekelijkse teamuitjes\n\n7. Type Dienstverband (Employment Type):\nFulltime\n\nDit is een samenvatting van de vacature voor Marketingmedewerker bij TechSavvy in Amsterdam. Sollicitaties kunnen worden ingediend tot 30 april 2025 door een cv en motivatiebrief te sturen naar vacatures@techsavvy.com ter attentie van Laura Vermeer.','Mechelen','2025-03-31 22:00:00','3','beschrijving/67ec0db97c6cf_fake vacaturen.pdf');
/*!40000 ALTER TABLE `vacancy` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;