<?php
/**
 * TalentFlow — geheime configuratie (VOORBEELD)
 * -------------------------------------------------
 * Kopieer dit bestand naar  config/secrets.php  en vul je eigen gegevens in.
 * config/secrets.php staat in .gitignore en wordt NOOIT mee gecommit.
 *
 * De Anthropic (Claude) API-sleutel kan ook via de omgeving worden gezet:
 *   export ANTHROPIC_API_KEY="sk-ant-..."
 */

return [
    // --- Database (MySQL) ---
    'db_host' => 'localhost',
    'db_name' => 'talentflow',
    'db_user' => 'root',
    'db_pass' => '',

    // --- AI (Claude / Anthropic) ---
    // Laat leeg om de omgevingsvariabele ANTHROPIC_API_KEY te gebruiken.
    'anthropic_api_key' => '',
    'anthropic_model'   => 'claude-opus-5',

    // --- E-mail (SMTP, voor 2FA / notificaties) ---
    'smtp_host' => getenv('SMTP_HOST') ?: 'smtp.gmail.com',
    'smtp_port' => (int)(getenv('SMTP_PORT') ?: 587),
    'smtp_user' => getenv('SMTP_USER') ?: '',
    'smtp_pass' => getenv('SMTP_PASS') ?: '',
];
