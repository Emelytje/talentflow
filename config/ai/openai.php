<?php
/**
 * TalentFlow AI — aangedreven door Claude (Anthropic).
 *
 * De klassenaam OpenAI blijft behouden zodat de bestaande pagina's
 * (new OpenAI(), ->summarize(), ->analyzeCV(), ->translateToEnglish())
 * ongewijzigd blijven werken. Intern gebruiken we de Claude Messages API.
 *
 * Sleutel komt uit config/secrets.php (of de omgevingsvariabele ANTHROPIC_API_KEY).
 */
class OpenAI
{
    private string $apiKey;
    private string $model;
    private string $endpoint = 'https://api.anthropic.com/v1/messages';
    private string $errorLogPath;

    public function __construct()
    {
        $secretsFile = __DIR__ . '/../secrets.php';
        $secrets = file_exists($secretsFile) ? require $secretsFile : [];

        $this->apiKey = $secrets['anthropic_api_key'] ?? (getenv('ANTHROPIC_API_KEY') ?: '');
        $this->model  = $secrets['anthropic_model'] ?? 'claude-opus-5';

        $logDir = __DIR__ . '/logs';
        if (!is_dir($logDir)) {
            @mkdir($logDir, 0775, true);
        }
        $this->errorLogPath = $logDir . '/ai_error.log';
    }

    private function logError(string $message): void
    {
        @file_put_contents(
            $this->errorLogPath,
            date('[Y-m-d H:i:s] ') . $message . PHP_EOL,
            FILE_APPEND
        );
    }

    /**
     * Lage-niveau call naar Claude. Retourneert de tekst van het antwoord of null.
     */
    private function callClaude(string $system, string $user, int $maxTokens = 2000): ?string
    {
        if ($this->apiKey === '') {
            $this->logError('Geen Anthropic API-sleutel ingesteld (config/secrets.php of ANTHROPIC_API_KEY).');
            return null;
        }

        $payload = [
            'model'      => $this->model,
            'max_tokens' => $maxTokens,
            'system'     => $system,
            'messages'   => [
                ['role' => 'user', 'content' => $user],
            ],
        ];

        $headers = [
            'content-type: application/json',
            'x-api-key: ' . $this->apiKey,
            'anthropic-version: 2023-06-01',
        ];

        $ch = curl_init($this->endpoint);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_TIMEOUT, 120);

        $response = curl_exec($ch);

        if ($response === false) {
            $this->logError('Curl fout: ' . curl_error($ch));
            curl_close($ch);
            return null;
        }
        curl_close($ch);

        $data = json_decode($response, true);

        if (isset($data['error'])) {
            $this->logError('Claude API fout: ' . json_encode($data['error']));
            return null;
        }

        // Claude antwoordt met content: [ { type: "text", text: "..." }, ... ]
        if (isset($data['content']) && is_array($data['content'])) {
            $parts = [];
            foreach ($data['content'] as $block) {
                if (($block['type'] ?? '') === 'text' && isset($block['text'])) {
                    $parts[] = $block['text'];
                }
            }
            $text = trim(implode("\n", $parts));
            if ($text !== '') {
                return $text;
            }
        }

        $this->logError('Onverwacht Claude-antwoord: ' . substr($response, 0, 500));
        return null;
    }

    /**
     * Analyseert een vacaturetekst en retourneert een gestructureerde beschrijving (tekst).
     */
    public function summarize($text)
    {
        $system = 'Je bent een assistent die vacature-/CV-teksten analyseert en gestructureerde gegevens retourneert. Antwoord in het Nederlands.';
        $user =
            "Analyseer de volgende tekst en retourneer de gegevens in het volgende uitgebreide en gestructureerde formaat:\n\n" .
            "Locatie: [Vul de locatie in]\n\n" .
            "Geplaatst op: [Vul de datum in]\n\n" .
            "Beschrijving:\n" .
            "1. Functietitel (Position Title):\n[Vul de functietitel in]\n\n" .
            "2. Bedrijfsnaam en Locatie (Company Name and Location):\n[Vul de bedrijfsnaam en locatie in]\n\n" .
            "3. Vacaturebeschrijving (Job Description):\n[Geef een gedetailleerde beschrijving van de functie, inclusief verantwoordelijkheden en taken.]\n\n" .
            "4. Vereisten (Job Requirements):\n- [Vereiste 1]\n- [Vereiste 2]\n- [Vereiste 3]\n\n" .
            "5. Verantwoordelijkheden (Responsibilities):\n- [Verantwoordelijkheid 1]\n- [Verantwoordelijkheid 2]\n- [Verantwoordelijkheid 3]\n\n" .
            "6. Salaris en Voordelen (Salary and Benefits):\n- [Voordeel 1]\n- [Voordeel 2]\n- [Voordeel 3]\n\n" .
            "7. Type Dienstverband (Employment Type):\n[Fulltime, parttime of freelance]\n\n" .
            "Gebruik alle relevante informatie uit de tekst en zorg ervoor dat het antwoord duidelijk, volledig en professioneel is:\n\n" .
            $text;

        $result = $this->callClaude($system, $user, 2000);
        return $result ?? 'Geen gegevens beschikbaar.';
    }

    /**
     * Analyseert CV-tekst en retourneert een associatieve array (of null).
     */
    public function analyzeCV($text)
    {
        $text = mb_convert_encoding($text, 'UTF-8', 'auto');

        $system = 'Je bent een assistent die CV-teksten analyseert en UITSLUITEND geldige JSON retourneert, zonder codeblokken of extra tekst.';
        $user =
            "Analyseer de volgende CV-tekst en retourneer de gegevens in JSON-formaat volgens deze structuur:\n\n" .
            "{\n" .
            "  \"first_name\": \"\",\n" .
            "  \"last_name\": \"\",\n" .
            "  \"email\": \"\",\n" .
            "  \"phone_number\": \"\",\n" .
            "  \"birthdate\": \"\",\n" .
            "  \"address\": \"\",\n" .
            "  \"diplomas\": [\"\"],\n" .
            "  \"languages\": \"\",\n" .
            "  \"programming_languages_and_software\": [\"\"],\n" .
            "  \"work_experience\": [\n" .
            "    { \"position\": \"\", \"company\": \"\", \"description\": \"\", \"start_date\": \"\", \"end_date\": \"\" }\n" .
            "  ]\n" .
            "}\n\n" .
            "Let op: structureer talen en niveaus als één string in het formaat: Nederlands,5,Engels,5,Duits,2.\n" .
            "Datums in formaat YYYY-MM-DD of leeg indien onbekend. Gebruik alle relevante informatie uit de tekst.\n\n" .
            $text;

        $raw = $this->callClaude($system, $user, 2000);
        if ($raw === null) {
            return null;
        }

        $json = $this->extractJson($raw);
        $structured = json_decode($json, true);
        if (json_last_error() === JSON_ERROR_NONE) {
            return $structured;
        }

        $this->logError('JSON-decodefout in analyzeCV: ' . json_last_error_msg() . ' | raw: ' . substr($raw, 0, 500));
        return null;
    }

    /**
     * Vertaalt tekst naar het Engels. Retourneert de vertaling of null.
     */
    public function translateToEnglish($text)
    {
        $system = 'Je bent een professionele vertaler. Vertaal de tekst naar vlot, natuurlijk Engels. Retourneer uitsluitend de vertaling zonder extra uitleg.';
        return $this->callClaude($system, (string) $text, 2000);
    }

    /**
     * Haalt het JSON-object uit een tekstantwoord (verwijdert eventuele codeblokken).
     */
    private function extractJson(string $text): string
    {
        $text = preg_replace('/^```(?:json)?/i', '', trim($text));
        $text = preg_replace('/```$/', '', trim($text));
        $start = strpos($text, '{');
        $end = strrpos($text, '}');
        if ($start !== false && $end !== false && $end > $start) {
            return substr($text, $start, $end - $start + 1);
        }
        return $text;
    }
}

// Vriendelijker alias voor nieuwe code.
if (!class_exists('TalentFlowAI')) {
    class_alias('OpenAI', 'TalentFlowAI');
}
