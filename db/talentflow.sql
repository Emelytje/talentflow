-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Gegenereerd op: 03 apr 2025 om 22:16
-- Serverversie: 10.4.32-MariaDB
-- PHP-versie: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `data_it`
--

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `admin`
--

CREATE TABLE `admin` (
  `id` int(11) NOT NULL,
  `username` text NOT NULL,
  `email` text NOT NULL,
  `password` text NOT NULL,
  `type_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `admin`
--

INSERT INTO `admin` (`id`, `username`, `email`, `password`, `type_id`) VALUES
(1, 'yaz', 'yazraknoureddine35@gmail.com', '$2y$10$H7WcWty.ZuUj0VtG.acg7OLIpz4xq8qAC9Q7Wuqcp6u4oK2jpG9XG', 2),
(2, 'admin', 'admin@gmail.com', '$2y$10$y9.qC/jR649/6FQtqCgrquplDYvHsDT5tNdPTgvg0bMuMKlYaBn0u', 1);

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `consultant`
--

CREATE TABLE `consultant` (
  `id` int(11) NOT NULL,
  `first_name` text NOT NULL,
  `last_name` text NOT NULL,
  `email` text NOT NULL,
  `birthdate` date NOT NULL,
  `place` text NOT NULL,
  `phone_number` text NOT NULL,
  `directory` varchar(255) DEFAULT NULL,
  `status` enum('Presented','First Interview','Second Interview','Hrit','Rejected','Secondment','Try and Hire','Recruitment and Selection') DEFAULT 'Presented'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `consultant`
--

INSERT INTO `consultant` (`id`, `first_name`, `last_name`, `email`, `birthdate`, `place`, `phone_number`, `directory`, `status`) VALUES
(20, 'Nouredine', 'Tahrioui', 'userinfowebsite@gmail.com', '2001-02-18', 'Mechelen', '0470547013', 'uploads/67e68baf2f34f_67e2a222a958c_resume-template-pdf.pdf', 'First Interview'),
(23, 'Noah', 'de Vries', 'noah.devries@email.com', '2006-02-09', 'Amsterdam, Nederland', '+31 6 12345678', 'uploads/67ebe49dbc8c4_Noah de Vries.pdf', 'Presented'),
(24, 'Noah', 'de Vries', 'noah.devries@email.com', '2000-01-09', 'Amsterdam, Nederland', '+31 6 12345678', 'uploads/67ec05c131ddb_Noah de Vries.pdf', 'Presented');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `consultant_diploma`
--

CREATE TABLE `consultant_diploma` (
  `id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `diploma` text NOT NULL,
  `year` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `consultant_diploma`
--

INSERT INTO `consultant_diploma` (`id`, `consultant_id`, `diploma`, `year`) VALUES
(19, 20, 'd', NULL),
(23, 23, 'HBO Marketing & Communicatie', NULL),
(24, 24, 'HBO Marketing & Communicatie', NULL);

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `consultant_experience`
--

CREATE TABLE `consultant_experience` (
  `id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `experience` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `consultant_experience`
--

INSERT INTO `consultant_experience` (`id`, `consultant_id`, `experience`) VALUES
(15, 20, 'None'),
(18, 23, 'Marketingmedewerker at TechSavvy\r\nJunior Marketing Specialist at CreativeBoost'),
(19, 24, 'Marketingmedewerker at TechSavvy\r\nJunior Marketing Specialist at CreativeBoost');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `consultant_files`
--

CREATE TABLE `consultant_files` (
  `id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `folder_name` varchar(255) DEFAULT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` text NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `consultant_files`
--

INSERT INTO `consultant_files` (`id`, `consultant_id`, `folder_name`, `file_name`, `file_path`, `uploaded_at`) VALUES
(108, 20, 'a', 'dbboekenfondsherhaling.sql', '../uploads/20/a/dbboekenfondsherhaling.sql', '2025-03-28 15:31:57'),
(109, 20, 'a', '67e2a222a958c_resume-template-pdf.pdf', '../uploads/20/a/67e2a222a958c_resume-template-pdf.pdf', '2025-03-28 15:41:35'),
(110, 20, '.', 'evaluatieformulier stage Informaticabeheer.docx', '../uploads/20/./evaluatieformulier stage Informaticabeheer.docx', '2025-03-28 15:50:56'),
(111, 20, '.', 'officieel stagereglement Busleyden Atheneum zandpoort.doc', '../uploads/20/./officieel stagereglement Busleyden Atheneum zandpoort.doc', '2025-03-28 15:50:56'),
(112, 20, '.', 'Risico-analyse IT.doc', '../uploads/20/./Risico-analyse IT.doc', '2025-03-28 15:50:56'),
(113, 20, '.', 'Stage kalender blanco BA Campus Zandpoort.docx', '../uploads/20/./Stage kalender blanco BA Campus Zandpoort.docx', '2025-03-28 15:50:56'),
(114, 20, '.', 'WERKPOSTFICHE IT.doc', '../uploads/20/./WERKPOSTFICHE IT.doc', '2025-03-28 15:50:56'),
(115, 20, '.', 'ZP Algemeen afsprakenblad stage 2022-2023.docx', '../uploads/20/./ZP Algemeen afsprakenblad stage 2022-2023.docx', '2025-03-28 15:50:56'),
(116, 20, 'o', '', '', '2025-03-31 11:07:28'),
(117, 20, 'o', 'Risico-analyse IT.doc', '../uploads/20/o/Risico-analyse IT.doc', '2025-03-31 11:07:37'),
(118, 20, 'CV\'s', '', '', '2025-03-31 17:16:08'),
(119, 20, 'CV\'s', 'evaluatieformulier stage Informaticabeheer.docx', '../uploads/20/CV\'s/evaluatieformulier stage Informaticabeheer.docx', '2025-03-31 17:16:21'),
(120, 20, 'CV\'s', 'officieel stagereglement Busleyden Atheneum zandpoort.doc', '../uploads/20/CV\'s/officieel stagereglement Busleyden Atheneum zandpoort.doc', '2025-03-31 17:16:21'),
(121, 20, 'CV\'s', 'Risico-analyse IT.doc', '../uploads/20/CV\'s/Risico-analyse IT.doc', '2025-03-31 17:16:21'),
(122, 20, 'CV\'s', 'Stage kalender blanco BA Campus Zandpoort.docx', '../uploads/20/CV\'s/Stage kalender blanco BA Campus Zandpoort.docx', '2025-03-31 17:16:21'),
(123, 20, 'CV\'s', 'WERKPOSTFICHE IT.doc', '../uploads/20/CV\'s/WERKPOSTFICHE IT.doc', '2025-03-31 17:16:21'),
(124, 20, 'CV\'s', 'ZP Algemeen afsprakenblad stage 2022-2023.docx', '../uploads/20/CV\'s/ZP Algemeen afsprakenblad stage 2022-2023.docx', '2025-03-31 17:16:21');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `consultant_job_positions`
--

CREATE TABLE `consultant_job_positions` (
  `id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `job_position` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `consultant_job_positions`
--

INSERT INTO `consultant_job_positions` (`id`, `consultant_id`, `job_position`) VALUES
(0, 23, 'Marketingmedewerker\r\n'),
(0, 24, 'Marketingmedewerker\r\nJunior Marketing Specialist');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `consultant_language`
--

CREATE TABLE `consultant_language` (
  `id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `language` text NOT NULL,
  `level` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `consultant_language`
--

INSERT INTO `consultant_language` (`id`, `consultant_id`, `language`, `level`) VALUES
(12, 20, 'Dutch', 4),
(19, 23, 'Nederlands', 5),
(20, 23, 'Engels', 5),
(21, 23, 'Duits', 2),
(22, 24, 'Nederlands', 5),
(23, 24, 'Engels', 5),
(24, 24, 'Duits', 2);

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `consultant_reference`
--

CREATE TABLE `consultant_reference` (
  `id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `name` text NOT NULL,
  `email` text NOT NULL,
  `phone_number` text NOT NULL,
  `relation` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `consultant_skill`
--

CREATE TABLE `consultant_skill` (
  `id` int(11) NOT NULL,
  `consultant_id` text NOT NULL,
  `skill` text NOT NULL,
  `description` text DEFAULT NULL,
  `level` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `consultant_skill`
--

INSERT INTO `consultant_skill` (`id`, `consultant_id`, `skill`, `description`, `level`) VALUES
(15, '20', 'None', NULL, NULL),
(18, '23', 'Canva\r\nMailchimp\r\nAdobe Photoshop', NULL, NULL),
(19, '24', 'Canva\r\nMailchimp\r\nAdobe Photoshop', NULL, NULL);

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `consultant_vacancy`
--

CREATE TABLE `consultant_vacancy` (
  `id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `vacancy_id` int(11) NOT NULL,
  `assigned_date` date DEFAULT curdate()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Gegevens worden geëxporteerd voor tabel `consultant_vacancy`
--

INSERT INTO `consultant_vacancy` (`id`, `consultant_id`, `vacancy_id`, `assigned_date`) VALUES
(4, 20, 5, '2025-04-01');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `contact_persons`
--

CREATE TABLE `contact_persons` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone_number` varchar(20) NOT NULL,
  `function` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `contact_persons`
--

INSERT INTO `contact_persons` (`id`, `customer_id`, `name`, `email`, `phone_number`, `function`) VALUES
(1, 4, 'Nouredine Tahrioui', 'nordintah@gmail.com', '0470547013', 'HR');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `customer`
--

CREATE TABLE `customer` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `email` text NOT NULL,
  `address` text NOT NULL,
  `phone_number` varchar(15) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `customer`
--

INSERT INTO `customer` (`id`, `name`, `email`, `address`, `phone_number`) VALUES
(4, 'B-BANK', 'bbankinfo@bank.com', 'Brussel', '0470547013'),
(5, 'apa', 'userinfowebsite@gmail.com', 'Kleine nieuwedijkstraat 164\r\n/', '0486927989');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `customer_consultant`
--

CREATE TABLE `customer_consultant` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `contract` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Gegevens worden geëxporteerd voor tabel `customer_consultant`
--

INSERT INTO `customer_consultant` (`id`, `customer_id`, `consultant_id`, `contract`) VALUES
(7, 4, 20, 'uploads/contracts/67ec0da0be1a9_Noah de Vries.pdf'),
(8, 4, 20, 'uploads/contracts/67ec0da0be1a9_Noah de Vries.pdf'),
(9, 5, 23, NULL);

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `customer_phone_numbers`
--

CREATE TABLE `customer_phone_numbers` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `phone_number` varchar(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `customer_tasks`
--

CREATE TABLE `customer_tasks` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `task` text NOT NULL,
  `created_at` datetime NOT NULL,
  `send_datetime` datetime DEFAULT NULL,
  `is_sent` tinyint(1) NOT NULL DEFAULT 0,
  `send_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `customer_tasks`
--

INSERT INTO `customer_tasks` (`id`, `customer_id`, `task`, `created_at`, `send_datetime`, `is_sent`, `send_date`) VALUES
(10, 4, 'l', '2025-03-28 14:54:39', '2025-03-28 14:54:00', 0, NULL),
(11, 4, 'Alleen email versturen', '2025-03-31 19:15:16', '2025-03-02 12:00:00', 0, NULL);

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `message` text NOT NULL,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `position`
--

CREATE TABLE `position` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Gegevens worden geëxporteerd voor tabel `position`
--

INSERT INTO `position` (`id`, `title`) VALUES
(1, 'IT Support Specialist'),
(3, 'Network Engineer'),
(2, 'Software Developer'),
(4, 'System Administrator');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `solicitanten`
--

CREATE TABLE `solicitanten` (
  `id` int(11) NOT NULL,
  `voornaam` text NOT NULL,
  `achternaam` text NOT NULL,
  `email` text NOT NULL,
  `functie` int(11) NOT NULL,
  `directory` text NOT NULL,
  `vacancy_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `status`
--

CREATE TABLE `status` (
  `id` int(11) NOT NULL,
  `consultant_id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `status` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `status`
--

INSERT INTO `status` (`id`, `consultant_id`, `customer_id`, `status`) VALUES
(4, 20, 4, 'Try and Hire'),
(5, 23, 5, 'Detachering');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `type`
--

CREATE TABLE `type` (
  `id` int(11) NOT NULL,
  `type` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `type`
--

INSERT INTO `type` (`id`, `type`) VALUES
(1, 'admin'),
(2, 'owner');

-- --------------------------------------------------------

--
-- Tabelstructuur voor tabel `vacancy`
--

CREATE TABLE `vacancy` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `city` varchar(255) NOT NULL,
  `post_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `position` varchar(255) DEFAULT NULL,
  `directory` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Gegevens worden geëxporteerd voor tabel `vacancy`
--

INSERT INTO `vacancy` (`id`, `customer_id`, `name`, `description`, `city`, `post_date`, `position`, `directory`) VALUES
(5, 4, 'test', 'Locatie: Amsterdam\n\nGeplaatst op: Niet gespecificeerd\n\nBeschrijving:\n1. Functietitel (Position Title):\nMarketingmedewerker\n\n2. Bedrijfsnaam en Locatie (Company Name and Location):\nTechSavvy, Amsterdam\n\n3. Vacaturebeschrijving (Job Description):\nAls marketingmedewerker bij TechSavvy ben je verantwoordelijk voor het ontwikkelen en uitvoeren van marketingcampagnes om de zichtbaarheid van producten en diensten te vergroten. Je werkt samen met verschillende afdelingen, rapporteert aan de Marketing Director en voert taken uit zoals het creëren van content, beheren van social media, organiseren van evenementen, uitvoeren van marktonderzoek en ontwikkelen van e-mailcampagnes.\n\n4. Vereisten (Job Requirements):\n- Een afgeronde HBO-opleiding in Marketing, Communicatie of een vergelijkbare richting.\n- Minimaal 2 jaar ervaring in een marketingfunctie.\n- Ervaring met social media marketing en contentcreatie.\n- Creatief, analytisch, resultaatgericht, proactief en in staat om zelfstandig te werken.\n- Ervaring met tools zoals Google Analytics, Canva en Mailchimp is een pré.\n\n5. Verantwoordelijkheden (Responsibilities):\n- Het creëren van content voor website, sociale media en nieuwsbrieven.\n- Beheren van social media-accounts en analyseren van resultaten.\n- Organiseren van evenementen, webinars en promotionele activiteiten.\n- Uitvoeren van marktonderzoek en analyseren van trends.\n- Ontwikkelen van e-mailcampagnes in samenwerking met het marketingteam.\n- Coördineren van samenwerkingen met externe partners.\n\n6. Salaris en Voordelen (Salary and Benefits):\n- Marktconform salaris.\n- Flexibele werktijden en de mogelijkheid om deels thuis te werken.\n- Informele en inspirerende werkomgeving.\n- Mogelijkheden voor persoonlijke en professionele ontwikkeling.\n- Gratis lunch en wekelijkse teamuitjes.\n\n7. Type Dienstverband (Employment Type):\nFulltime\n\nDit is een samenvatting en structurering van de verstrekte informatie over de vacature voor een Marketingmedewerker bij TechSavvy in Amsterdam.', 'Mechelen', '2025-03-31 22:00:00', '1', 'beschrijving/67ebfc7f710ef_fake vacaturen.pdf'),
(6, 4, 'test2', 'Locatie: Amsterdam\n\nGeplaatst op: Niet gespecificeerd\n\nBeschrijving:\n1. Functietitel: Marketingmedewerker\n\n2. Bedrijfsnaam en Locatie: TechSavvy, Amsterdam\n\n3. Vacaturebeschrijving:\nAls marketingmedewerker bij TechSavvy ben je verantwoordelijk voor het ontwikkelen en uitvoeren van marketingcampagnes om de zichtbaarheid van producten en diensten te vergroten. Je werkt nauw samen met verschillende afdelingen, rapporteert aan de Marketing Director en voert taken uit zoals het creëren van content, beheren van social media-accounts, organiseren van evenementen en uitvoeren van marktonderzoek.\n\n4. Vereisten:\n- Een afgeronde HBO-opleiding in Marketing, Communicatie of een vergelijkbare richting\n- Minimaal 2 jaar ervaring in een marketingfunctie\n- Ervaring met social media marketing en contentcreatie\n- Bekendheid met tools zoals Google Analytics, Canva en Mailchimp is een pré\n\n5. Verantwoordelijkheden:\n- Ontwikkelen van content voor website, sociale media en nieuwsbrieven\n- Beheren van social media-accounts en analyseren van resultaten\n- Organiseren van evenementen en promotionele activiteiten\n- Uitvoeren van marktonderzoek en analyseren van trends\n- Coördineren van samenwerkingen met externe partners\n\n6. Salaris en Voordelen:\n- Marktconform salaris\n- Flexibele werktijden en de mogelijkheid tot deels thuiswerken\n- Informele en inspirerende werkomgeving\n- Mogelijkheden voor persoonlijke en professionele ontwikkeling\n- Gratis lunch en wekelijkse teamuitjes\n\n7. Type Dienstverband: Fulltime', 'Mechelen', '2025-03-31 22:00:00', '1', 'beschrijving/67ebfca9c91d2_67e27d7e2f150_fake vacaturen.docx'),
(7, 4, 'marketing', 'Locatie: Amsterdam\n\nGeplaatst op: Niet gespecificeerd\n\nBeschrijving:\n1. Functietitel (Position Title):\nMarketingmedewerker\n\n2. Bedrijfsnaam en Locatie (Company Name and Location):\nTechSavvy, Amsterdam\n\n3. Vacaturebeschrijving (Job Description):\nAls marketingmedewerker bij TechSavvy ben je verantwoordelijk voor het ontwikkelen en uitvoeren van marketingcampagnes om de zichtbaarheid van producten en diensten te vergroten. Je werkt samen met verschillende afdelingen, rapporteert aan de Marketing Director en voert taken uit zoals contentcreatie, social media beheer, evenementen organiseren, marktonderzoek, e-mailcampagnes ontwikkelen en samenwerkingen met externe partners coördineren.\n\n4. Vereisten (Job Requirements):\n- Een afgeronde HBO-opleiding in Marketing, Communicatie of vergelijkbaar\n- Minimaal 2 jaar ervaring in marketing\n- Ervaring met social media marketing en contentcreatie\n- Creatief, analytisch en resultaatgericht\n- Proactief en zelfstandig werken\n- Ervaring met Google Analytics, Canva en Mailchimp is een pré\n\n5. Verantwoordelijkheden (Responsibilities):\n- Creëren van content\n- Beheren van social media-accounts\n- Organiseren van evenementen en promotionele activiteiten\n- Uitvoeren van marktonderzoek\n- Ontwikkelen van e-mailcampagnes\n- Coördineren van samenwerkingen met externe partners\n\n6. Salaris en Voordelen (Salary and Benefits):\n- Marktconform salaris\n- Flexibele werktijden en de mogelijkheid om deels thuis te werken\n- Informele en inspirerende werkomgeving\n- Mogelijkheden voor persoonlijke en professionele ontwikkeling\n- Gratis lunch en wekelijkse teamuitjes\n\n7. Type Dienstverband (Employment Type):\nFulltime\n\nDit is een samenvatting van de vacature voor Marketingmedewerker bij TechSavvy in Amsterdam. Sollicitaties kunnen worden ingediend tot 30 april 2025 door een cv en motivatiebrief te sturen naar vacatures@techsavvy.com ter attentie van Laura Vermeer.', 'Mechelen', '2025-03-31 22:00:00', '3', 'beschrijving/67ec0db97c6cf_fake vacaturen.pdf');

--
-- Indexen voor geëxporteerde tabellen
--

--
-- Indexen voor tabel `admin`
--
ALTER TABLE `admin`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `consultant`
--
ALTER TABLE `consultant`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `consultant_diploma`
--
ALTER TABLE `consultant_diploma`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `consultant_experience`
--
ALTER TABLE `consultant_experience`
  ADD PRIMARY KEY (`id`),
  ADD KEY `consultant_id` (`consultant_id`);

--
-- Indexen voor tabel `consultant_files`
--
ALTER TABLE `consultant_files`
  ADD PRIMARY KEY (`id`),
  ADD KEY `consultant_id` (`consultant_id`);

--
-- Indexen voor tabel `consultant_language`
--
ALTER TABLE `consultant_language`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `consultant_reference`
--
ALTER TABLE `consultant_reference`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `consultant_skill`
--
ALTER TABLE `consultant_skill`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `consultant_vacancy`
--
ALTER TABLE `consultant_vacancy`
  ADD PRIMARY KEY (`id`),
  ADD KEY `consultant_id` (`consultant_id`),
  ADD KEY `vacancy_id` (`vacancy_id`);

--
-- Indexen voor tabel `contact_persons`
--
ALTER TABLE `contact_persons`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexen voor tabel `customer`
--
ALTER TABLE `customer`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `customer_consultant`
--
ALTER TABLE `customer_consultant`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `consultant_id` (`consultant_id`);

--
-- Indexen voor tabel `customer_phone_numbers`
--
ALTER TABLE `customer_phone_numbers`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexen voor tabel `customer_tasks`
--
ALTER TABLE `customer_tasks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexen voor tabel `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `position`
--
ALTER TABLE `position`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `title` (`title`);

--
-- Indexen voor tabel `solicitanten`
--
ALTER TABLE `solicitanten`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `status`
--
ALTER TABLE `status`
  ADD PRIMARY KEY (`id`),
  ADD KEY `consultant_id` (`consultant_id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- Indexen voor tabel `type`
--
ALTER TABLE `type`
  ADD PRIMARY KEY (`id`);

--
-- Indexen voor tabel `vacancy`
--
ALTER TABLE `vacancy`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`);

--
-- AUTO_INCREMENT voor geëxporteerde tabellen
--

--
-- AUTO_INCREMENT voor een tabel `admin`
--
ALTER TABLE `admin`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT voor een tabel `consultant`
--
ALTER TABLE `consultant`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT voor een tabel `consultant_diploma`
--
ALTER TABLE `consultant_diploma`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT voor een tabel `consultant_experience`
--
ALTER TABLE `consultant_experience`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT voor een tabel `consultant_files`
--
ALTER TABLE `consultant_files`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=125;

--
-- AUTO_INCREMENT voor een tabel `consultant_language`
--
ALTER TABLE `consultant_language`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT voor een tabel `consultant_reference`
--
ALTER TABLE `consultant_reference`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT voor een tabel `consultant_skill`
--
ALTER TABLE `consultant_skill`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT voor een tabel `consultant_vacancy`
--
ALTER TABLE `consultant_vacancy`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT voor een tabel `contact_persons`
--
ALTER TABLE `contact_persons`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT voor een tabel `customer`
--
ALTER TABLE `customer`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT voor een tabel `customer_consultant`
--
ALTER TABLE `customer_consultant`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT voor een tabel `customer_phone_numbers`
--
ALTER TABLE `customer_phone_numbers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT voor een tabel `customer_tasks`
--
ALTER TABLE `customer_tasks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT voor een tabel `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT voor een tabel `position`
--
ALTER TABLE `position`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT voor een tabel `solicitanten`
--
ALTER TABLE `solicitanten`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT voor een tabel `status`
--
ALTER TABLE `status`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT voor een tabel `type`
--
ALTER TABLE `type`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT voor een tabel `vacancy`
--
ALTER TABLE `vacancy`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Beperkingen voor geëxporteerde tabellen
--

--
-- Beperkingen voor tabel `consultant_experience`
--
ALTER TABLE `consultant_experience`
  ADD CONSTRAINT `consultant_experience_ibfk_1` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE;

--
-- Beperkingen voor tabel `consultant_files`
--
ALTER TABLE `consultant_files`
  ADD CONSTRAINT `consultant_files_ibfk_1` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE;

--
-- Beperkingen voor tabel `consultant_vacancy`
--
ALTER TABLE `consultant_vacancy`
  ADD CONSTRAINT `consultant_vacancy_ibfk_1` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `consultant_vacancy_ibfk_2` FOREIGN KEY (`vacancy_id`) REFERENCES `vacancy` (`id`) ON DELETE CASCADE;

--
-- Beperkingen voor tabel `contact_persons`
--
ALTER TABLE `contact_persons`
  ADD CONSTRAINT `contact_persons_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE;

--
-- Beperkingen voor tabel `customer_consultant`
--
ALTER TABLE `customer_consultant`
  ADD CONSTRAINT `customer_consultant_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `customer_consultant_ibfk_2` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE;

--
-- Beperkingen voor tabel `customer_phone_numbers`
--
ALTER TABLE `customer_phone_numbers`
  ADD CONSTRAINT `customer_phone_numbers_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE;

--
-- Beperkingen voor tabel `customer_tasks`
--
ALTER TABLE `customer_tasks`
  ADD CONSTRAINT `customer_tasks_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE;

--
-- Beperkingen voor tabel `status`
--
ALTER TABLE `status`
  ADD CONSTRAINT `status_ibfk_1` FOREIGN KEY (`consultant_id`) REFERENCES `consultant` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `status_ibfk_2` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE;

--
-- Beperkingen voor tabel `vacancy`
--
ALTER TABLE `vacancy`
  ADD CONSTRAINT `vacancy_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customer` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
