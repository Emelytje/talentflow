<?php

require 'vendor/autoload.php';
use Smalot\PdfParser\Parser;

function extractTextFromPdf($filePath) {
    $parser = new Parser();
    $pdf = $parser->parseFile($filePath);
    $text = $pdf->getText();
    return $text;
}

function chatWithGPT($prompt, $model = "claude") {
    // TalentFlow: aangedreven door Claude (Anthropic). Sleutel uit config/secrets.php.
    $secrets = @require __DIR__ . '/secrets.php';
    $apiKey  = $secrets['anthropic_api_key'] ?? (getenv('ANTHROPIC_API_KEY') ?: '');
    $useModel = $secrets['anthropic_model'] ?? 'claude-opus-5';
    if ($apiKey === '') {
        return "AI niet geconfigureerd: stel ANTHROPIC_API_KEY in (config/secrets.php).";
    }

    $url = "https://api.anthropic.com/v1/messages";
    $data = [
        "model"      => $useModel,
        "max_tokens" => 2000,
        "system"     => "You are a helpful assistant.",
        "messages"   => [
            ["role" => "user", "content" => $prompt],
        ],
    ];

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        "content-type: application/json",
        "x-api-key: $apiKey",
        "anthropic-version: 2023-06-01",
    ]);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));

    $response = curl_exec($ch);

    if (curl_errno($ch)) {
        $errorMessage = curl_error($ch);
        curl_close($ch);
        return "cURL error: " . $errorMessage;
    }
    curl_close($ch);

    $decodedResponse = json_decode($response, true);
    if (isset($decodedResponse['error'])) {
        return "API Error: " . ($decodedResponse['error']['message'] ?? json_encode($decodedResponse['error']));
    }

    if (isset($decodedResponse['content']) && is_array($decodedResponse['content'])) {
        $out = '';
        foreach ($decodedResponse['content'] as $b) {
            if (($b['type'] ?? '') === 'text') { $out .= $b['text']; }
        }
        return $out !== '' ? $out : "No response from API.";
    }
    return "No response from API.";
}

function pdfQuery ($directory){
    $pdfText = extractTextFromPdf($directory);
    $prompt = 'Extract the following information from the provided resume and format it as a structured JSON object. If any information is missing, explicitly write "not found" instead of leaving it empty.



Consultant Information:

first_name 
last_name
email
birthdate (YYYY-MM-DD)
phone

Diplomas: (List each diploma separately)

diploma (name of the diploma or degree)

year (year it was obtained)



Work Experience: (List each experience separately)

company_name (name of the workplace)

job_title (position held)

start_date (YYYY-MM-DD)

end_date (YYYY-MM-DD, or "not found" if ongoing)



Languages: (List each language separately)

language (name of the language)

level (proficiency level: Beginner, Intermediate, Advanced, Fluent, or Native)



References: (List each reference separately)

name

email

 phone

relation (how they are related to the consultant)



Skills: (List each skill separately)

skill_name

description (brief description of the skill) 

level (Basic, Intermediate, Advanced, Expert) 



Return the output in a JSON format like this:<{
  "consultant": {
    "first_name": "John",
    "last_name": "Doe",
    "email": "john.doe@example.com",
    "phone": "123-456-7890"
  },
  "experiences": [
    {
      "company_name": "ABC Corp",
      "job_title": "Software Engineer",
      "start_date": "2015-01-01",
      "end_date": "2018-12-31",
      "description": "Developed backend systems..."
    },
    {
      "company_name": "XYZ Inc",
      "job_title": "Senior Developer",
      "start_date": "2019-01-01",
      "end_date": "2022-06-30",
      "description": "Led a team of developers..."
    }
  ]
}> Only return valid JSON in this format. Do not include extra text or quotes explanations, or additional comments. Resume text:' . $pdfText;
    $json_response = chatWithGPT($prompt);
    $detailsarray = json_decode($json_response, true);
    return $detailsarray;
}

?>