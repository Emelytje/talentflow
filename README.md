# TalentFlow — CRM Portaal

> **Slim Recruitment. Sterke Connecties.**

TalentFlow is een recruitment-/HR-CRM in **PHP + MySQL**, met AI-ondersteuning via
**Claude (Anthropic)**. Dit is de gerebrande, opgeschoonde en beveiligde versie van het
oorspronkelijke HRIT-portaal: nieuwe naam, het groen/koper-kleurenpalet uit het ontwerp,
AI omgezet van OpenAI naar Claude, en alle geheime sleutels uit de code gehaald.

---

## ✨ Functionaliteit

- **Dashboard** met statistieken en grafieken (`home.php`, `hrit_portal.php`)
- **Kandidaten/Consultants** — toevoegen, bekijken, bewerken, statusbeheer, vergelijken, bestanden beheren
- **Vacatures** — beheren, details, koppelen aan kandidaten
- **Klanten** — beheren, contactpersonen, detailweergave
- **Sollicitanten** — instroom en opvolging
- **Agenda / Taken** met kalenderkoppeling (`calendar.php`, `calendar_settings.php`)
- **Notificaties** en **activity log**
- **AI (Claude)**:
  - CV-analyse → gestructureerde gegevens (`process_cv.php`)
  - Vacature-analyse / samenvatting (`herverwerk_vacatures.php`, `voeg_vacaturen.php`)
  - AI-matching van kandidaten op een vacature (`vacature_details.php`)
  - Vertaling naar het Engels
- **PDF & documenten** via dompdf / mpdf / PhpWord
- **E-mail** via PHPMailer
- **Publieke website** onder `functies/`

---

## 🗂️ Structuur

```
/                     ← portaal-root (dashboard, login, header)
  home.php, index.php, hrit_portal.php, header.php, authenticate.php, ...
  config/             ← gedeelde configuratie
    database/connect.php   ← laadt inloggegevens uit secrets.php
    ai/openai.php          ← Claude-client (class OpenAI, compat)
    secrets.sample.php     ← template voor geheime config
    functions.php
    page/                  ← header/footer-partials
  recruiter/          ← alle recruiter-pagina's (37 stuks)
    header.php, bekijk_consultants.php, vacature_details.php, process_cv.php, ...
    vendor/autoload.php    ← shim naar de centrale vendor/
  functies/           ← publieke website + resume-upload
  db/talentflow.sql   ← database-schema + voorbeelddata
  composer.json       ← afhankelijkheden (dompdf, mpdf, phpword, pdfparser, phpmailer)
```

---

## 🚀 Installatie

### 1. Vereisten
- PHP **8.0+** met extensies: `pdo_mysql`, `curl`, `mbstring`, `gd`
- MySQL / MariaDB
- [Composer](https://getcomposer.org/)

### 2. Dependencies installeren
```bash
composer install
```
Dit maakt de map `vendor/` aan (staat in `.gitignore`). De submappen `recruiter/` en
`functies/` gebruiken een kleine `vendor/autoload.php`-shim die naar deze centrale
`vendor/` verwijst — je hoeft dus maar **één keer** `composer install` te draaien.

### 3. Database aanmaken
```bash
mysql -u root -p -e "CREATE DATABASE talentflow CHARACTER SET utf8mb4;"
mysql -u root -p talentflow < db/talentflow.sql
```

### 4. Geheime configuratie
```bash
cp config/secrets.sample.php config/secrets.php
```
Vul in `config/secrets.php` je gegevens in (of gebruik omgevingsvariabelen):

```php
return [
    'db_host' => 'localhost',
    'db_name' => 'talentflow',
    'db_user' => 'jouw_user',
    'db_pass' => 'jouw_wachtwoord',
    'anthropic_api_key' => 'sk-ant-...',   // of via ANTHROPIC_API_KEY
    'anthropic_model'   => 'claude-opus-5',
];
```

> `config/secrets.php` staat in `.gitignore` en wordt **nooit** gecommit.

### 5. Draaien
Op je (PHP-)hosting: plaats de projectmap in de webroot. Lokaal testen:
```bash
php -S localhost:8000
```
en open `http://localhost:8000/`.

---

## 🤖 AI met Claude

De AI-laag is `config/ai/openai.php`. De klassenaam `OpenAI` is behouden zodat bestaande
pagina's ongewijzigd blijven werken, maar intern gebruikt hij de **Claude Messages API**:

```php
$ai = new OpenAI();
$ai->summarize($tekst);          // vacature-/tekstanalyse (string)
$ai->analyzeCV($cvTekst);        // gestructureerde CV-data (array)
$ai->translateToEnglish($tekst); // vertaling (string)
```

Zonder ingestelde sleutel geven de AI-functies een nette melding in plaats van te crashen.
Model instelbaar via `anthropic_model` (standaard `claude-opus-5`).

---

## 🔁 Automatisering (n8n)

`workflows/weekly-dev-summary/` bevat een importeerbare n8n-workflow die elke vrijdag om
17:00 de GitHub-activiteit van een repo (commits, gemergede PR's, gesloten issues) laat
samenvatten door Claude en het resultaat naar Discord of Slack stuurt (EN/FR).
Zie de [README](workflows/weekly-dev-summary/README.md) voor de installatie in 5 stappen.

---

## 🎨 Rebrand (HRIT → TalentFlow)

- Naam en logo overal vervangen door **TalentFlow** (groen woordmerk + koper blad-accent).
- Kleurenpalet centraal omgezet: het oude accent (`indigo`) is via de Tailwind-config
  hertekend naar **forest-groen**, met extra `copper`- en `cream`-tinten — bestaande
  klassen kleuren automatisch mee, zonder honderden class-namen te wijzigen.
- Interne `localStorage`-sleutels en titels bijgewerkt.
- **Datawaarden bleven ongewijzigd** (bv. de consultant-status `Hrit`), zodat bestaande
  databases blijven werken.

---

## 🔒 Beveiliging — belangrijk

In het oorspronkelijke voorbeeld stonden **hardgecodeerde geheimen** in de code:
- OpenAI API-sleutels (in `config/ai/openai.php` en `config/functions.php`)
- Database-inloggegevens (in `config/database/connect.php`)

Deze zijn **allemaal uit de code gehaald** en verplaatst naar `config/secrets.php`
(buiten git). Omdat die sleutels/wachtwoorden publiek zichtbaar zijn geweest, is het
sterk aanbevolen om ze **om te wisselen**:
- OpenAI-sleutel(s) intrekken/roteren (worden niet meer gebruikt).
- Anthropic-sleutel vers aanmaken.
- Database-wachtwoord wijzigen bij je hosting.

---

_Gebouwd voor MyEm IT Dreams — De juiste mensen. De juiste match._
