<?php
/**
 * analytics_data.php — GA4 Data API via Service Account
 * Zet dit in: hrit/admin/analytics_data.php
 * 
 * SETUP STAPPEN (eenmalig):
 * 1. Ga naar console.cloud.google.com
 * 2. Maak een Service Account aan
 * 3. Geef het toegang tot je GA4 Property
 * 4. Download de JSON key en zet het pad hieronder
 */

header('Content-Type: application/json');

// ── Configuratie ──
define('GA4_PROPERTY_ID', '531057371'); // bv. 123456789
define('GA4_API_KEY',     'AIzaSyBIJSOaQHmRutyPjl0XxA'); // jouw API key

// GA4 Data API endpoint
$property = 'properties/' . GA4_PROPERTY_ID;
$endpoint = "https://analyticsdata.googleapis.com/v1beta/{$property}:runReport?key=" . GA4_API_KEY;

function ga4_request(string $endpoint, array $body): array {
    $ch = curl_init($endpoint);
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => json_encode($body),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
        CURLOPT_TIMEOUT        => 10,
    ]);
    $resp = curl_exec($ch);
    curl_close($ch);
    return json_decode($resp, true) ?? [];
}

// ── Bezoekers vandaag ──
$today = ga4_request($endpoint, [
    'dateRanges' => [['startDate' => 'today', 'endDate' => 'today']],
    'metrics'    => [['name' => 'activeUsers'], ['name' => 'sessions']],
]);
$visitors_today   = (int)($today['rows'][0]['metricValues'][0]['value'] ?? 0);
$sessions_today   = (int)($today['rows'][0]['metricValues'][1]['value'] ?? 0);

// ── Bezoekers deze week ──
$week = ga4_request($endpoint, [
    'dateRanges' => [['startDate' => '7daysAgo', 'endDate' => 'today']],
    'metrics'    => [['name' => 'activeUsers'], ['name' => 'sessions']],
]);
$visitors_week  = (int)($week['rows'][0]['metricValues'][0]['value'] ?? 0);
$sessions_week  = (int)($week['rows'][0]['metricValues'][1]['value'] ?? 0);

// ── Bezoekers deze maand ──
$month = ga4_request($endpoint, [
    'dateRanges' => [['startDate' => '30daysAgo', 'endDate' => 'today']],
    'metrics'    => [['name' => 'activeUsers'], ['name' => 'sessions']],
]);
$visitors_month = (int)($month['rows'][0]['metricValues'][0]['value'] ?? 0);

// ── Populairste pagina's ──
$pages = ga4_request($endpoint, [
    'dateRanges' => [['startDate' => '30daysAgo', 'endDate' => 'today']],
    'dimensions' => [['name' => 'pagePath']],
    'metrics'    => [['name' => 'screenPageViews']],
    'orderBys'   => [['metric' => ['metricName' => 'screenPageViews'], 'desc' => true]],
    'limit'      => 5,
]);
$top_pages = [];
foreach ($pages['rows'] ?? [] as $row) {
    $top_pages[] = [
        'page'  => $row['dimensionValues'][0]['value'],
        'views' => (int)$row['metricValues'][0]['value'],
    ];
}

// ── Land van bezoekers ──
$countries = ga4_request($endpoint, [
    'dateRanges' => [['startDate' => '30daysAgo', 'endDate' => 'today']],
    'dimensions' => [['name' => 'country']],
    'metrics'    => [['name' => 'activeUsers']],
    'orderBys'   => [['metric' => ['metricName' => 'activeUsers'], 'desc' => true]],
    'limit'      => 5,
]);
$top_countries = [];
foreach ($countries['rows'] ?? [] as $row) {
    $top_countries[] = [
        'country' => $row['dimensionValues'][0]['value'],
        'users'   => (int)$row['metricValues'][0]['value'],
    ];
}

echo json_encode([
    'visitors_today'  => $visitors_today,
    'sessions_today'  => $sessions_today,
    'visitors_week'   => $visitors_week,
    'sessions_week'   => $sessions_week,
    'visitors_month'  => $visitors_month,
    'top_pages'       => $top_pages,
    'top_countries'   => $top_countries,
]);