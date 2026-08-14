<?php
session_start();

if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) { // Allow type_id 1 or 2
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
include '../config/database/connect.php'; // Zorg voor het juiste pad
include '../config/ai/openai.php'; // OpenAI class includen
include 'header.php'; // Recruiter header includen

use Smalot\PdfParser\Parser;

if (!isset($pdo)) {
    die("Database connection not established.");
}

// Initialiseer de variabelen voor OpenAI-extractie (standaard leeg)
$extracted_name         = '';
$extracted_last_name    = '';
$extracted_email        = '';
$extracted_birthdate    = '';
$extracted_phone        = '';
$extracted_address      = '';
$extracted_diplomas     = '';
$extracted_languages    = '';
$extracted_skills       = '';
$extracted_work_experience = '';
$extracted_job_position = ''; // Initialize job_position variable
$extracted_experiences  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name   = trim($_POST['first_name']);
    $last_name    = trim($_POST['last_name']);
    $email        = trim($_POST['email']);
    $birthdate    = trim($_POST['birthdate']);
    $address      = trim($_POST['address']); // Changed from "place" to "address"
    $phone_number = trim($_POST['phone_number']);
    $directory_path = null;

    // Verwerk de file upload en extraheer tekst indien aanwezig
    if (isset($_FILES['resume']) && $_FILES['resume']['error'] === UPLOAD_ERR_OK) {
        $upload_dir = __DIR__ . '/../uploads/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        $file_name = uniqid() . '_' . basename($_FILES['resume']['name']);
        $file_path = $upload_dir . $file_name;

        if (move_uploaded_file($_FILES['resume']['tmp_name'], $file_path)) {
            $directory_path = 'uploads/' . $file_name; // Store the relative path for the resume
            logError("Resume uploaded successfully: $directory_path");

            // Extraheer tekst uit de geüploade PDF
            $parser = new Parser();
            try {
                $pdf = $parser->parseFile($file_path);
                $text = $pdf->getText();
            } catch (Exception $e) {
                error_log("PDF extractie fout: " . $e->getMessage());
                $text = '';
            }

            if (!empty($text)) {
                // Gebruik OpenAI om velden te extraheren
                $openai = new OpenAI();
                $extracted_data = $openai->summarize($text);
                error_log("Extracted Data: " . $extracted_data);

                // Parse de geëxtraheerde data met regex
                preg_match('/Naam \(Name\):\s*(.+)/i', $extracted_data, $name_matches);
                // Indien er een volledige naam staat, splits deze op spatie voor voor- en achternaam
                if (isset($name_matches[1])) {
                    $full_name = trim($name_matches[1]);
                    $name_parts = explode(' ', $full_name, 2);
                    $extracted_name = $name_parts[0];
                    $extracted_last_name = isset($name_parts[1]) ? $name_parts[1] : '';
                }

                preg_match('/Nummer \(Phone Number\):\s*(.+)/i', $extracted_data, $phone_matches);
                preg_match('/Geboortedatum \(Birthdate\):\s*(.+)/i', $extracted_data, $birthdate_matches);
                preg_match('/E-mail \(Email\):\s*(.+)/i', $extracted_data, $email_matches);
                preg_match('/Adres \(Address\):\s*(.+)/i', $extracted_data, $address_matches);
                preg_match('/Diploma\'s \(Diplomas\):\s*(.+)/i', $extracted_data, $diplomas_matches);
                preg_match('/Talen \(Languages\):\s*(.+)/i', $extracted_data, $languages_matches);
                preg_match('/Vaardigheden \(Skills\):\s*(.+)/i', $extracted_data, $skills_matches);
                preg_match('/Werkervaring \(Work Experience\):\s*(.+)/i', $extracted_data, $work_experience_matches);
                preg_match('/Functie \(Job Position\):\s*(.+)/i', $extracted_data, $job_position_matches);

                // Verwerk de resultaten en behandel "niet verstrekt"
                $extracted_phone        = (isset($phone_matches[1]) && strtolower(trim($phone_matches[1])) !== 'niet verstrekt') ? trim($phone_matches[1]) : '';
                $extracted_birthdate    = (isset($birthdate_matches[1]) && strtolower(trim($birthdate_matches[1])) !== 'niet verstrekt') ? trim($birthdate_matches[1]) : '';
                $extracted_email        = (isset($email_matches[1]) && strtolower(trim($email_matches[1])) !== 'niet verstrekt') ? trim($email_matches[1]) : '';
                $extracted_address      = (isset($address_matches[1]) && strtolower(trim($address_matches[1])) !== 'niet verstrekt') ? trim($address_matches[1]) : '';
                $extracted_diplomas     = (isset($diplomas_matches[1]) && strtolower(trim($diplomas_matches[1])) !== 'niet verstrekt') ? trim($diplomas_matches[1]) : '';
                $extracted_languages    = (isset($languages_matches[1]) && strtolower(trim($languages_matches[1])) !== 'niet verstrekt') ? trim($languages_matches[1]) : '';
                $extracted_skills       = (isset($skills_matches[1]) && strtolower(trim($skills_matches[1])) !== 'niet verstrekt') ? trim($skills_matches[1]) : '';
                $extracted_work_experience = (isset($work_experience_matches[1]) && strtolower(trim($work_experience_matches[1])) !== 'niet verstrekt') ? trim($work_experience_matches[1]) : '';
                $extracted_job_position = isset($job_position_matches[1]) ? trim($job_position_matches[1]) : '';
            }
        } else {
            logError("Failed to upload resume.");
            die("Failed to upload file.");
        }
    }

    // Ophalen van overige invoervelden (als arrays)
    $diplomas    = isset($_POST['diplomas']) ? $_POST['diplomas'] : [];
    $languages   = isset($_POST['languages']) ? $_POST['languages'] : [];
    if (is_string($languages)) {
        $languages = json_decode($languages, true); // Decode only if it's a JSON string
    }
    if (!is_array($languages)) {
        $languages = []; // Fallback to an empty array if decoding fails or input is invalid
    }
    $job_positions = isset($_POST['job_position']) ? $_POST['job_position'] : [];
    $skills      = isset($_POST['skills']) ? $_POST['skills'] : [];
    $experiences = isset($_POST['experiences']) ? $_POST['experiences'] : [];

    $error_log_path = __DIR__ . '/error_log.txt'; // Path to the custom error log

    function logError($message) {
        global $error_log_path;
        file_put_contents($error_log_path, date('[Y-m-d H:i:s] ') . $message . PHP_EOL, FILE_APPEND);
    }

    try {
        $pdo->beginTransaction();

        // Insert consultant details
        logError("Inserting consultant details...");
        $query = "INSERT INTO consultant (first_name, last_name, email, birthdate, place, phone_number, directory) 
                  VALUES (:first_name, :last_name, :email, :birthdate, :place, :phone_number, :directory)";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'first_name'   => $first_name,
            'last_name'    => $last_name,
            'email'        => $email,
            'birthdate'    => $birthdate ?: null, // Handle empty birthdate
            'place'        => $address, // Match "place" column in the database
            'phone_number' => $phone_number,
            'directory'    => $_POST['directory'] ?? null // Use the hidden directory field
        ]);
        $consultant_id = $pdo->lastInsertId();
        logError("Consultant inserted with ID: $consultant_id");

        // Insert diplomas
        logError("Inserting diplomas...");
        $diploma_query = "INSERT INTO consultant_diploma (consultant_id, diploma, year) VALUES (:consultant_id, :diploma, NULL)";
        $diploma_stmt = $pdo->prepare($diploma_query);
        foreach ($diplomas as $diploma) {
            if (!empty(trim($diploma))) {
                $diploma_stmt->execute([
                    'consultant_id' => $consultant_id,
                    'diploma' => trim($diploma),
                ]);
                logError("Inserted diploma: " . trim($diploma));
            }
        }

        // Ensure $languages is an array
        $languages = isset($_POST['languages']) ? $_POST['languages'] : [];
        if (!is_array($languages)) {
            $languages = []; // Fallback to an empty array if input is invalid
        }

        // Define a mapping for Dutch levels to English
        $level_translation = [
            'Moedertaal' => 'Native',
            'Vloeiend' => 'Fluent',
            'Basis' => 'Basic',
            'Gevorderd' => 'Advanced',
            'Gemiddeld' => 'Intermediate',
        ];
        // Create a folder for the consultant in ../uploads
        $consultant_upload_dir = __DIR__ . '/../uploads/' . $consultant_id;
        if (!is_dir($consultant_upload_dir)) {
            if (mkdir($consultant_upload_dir, 0777, true)) {
                logError("Created directory for consultant: $consultant_upload_dir");
            } else {
                logError("Failed to create directory for consultant: $consultant_upload_dir");
                throw new Exception("Failed to create directory for consultant.");
            }
        }

        // Ensure $languages is an array and handle empty or invalid entries
        $languages = isset($_POST['languages']) ? $_POST['languages'] : '';
        if (is_string($languages)) {
            // Split the string into individual entries based on commas
            $languages = array_filter(array_map('trim', explode(',', $languages)));
        }
        if (!is_array($languages) || count($languages) % 2 !== 0) {
            logError("Invalid languages format. Expected pairs of language and level.");
            $languages = []; // Fallback to an empty array if input is invalid
        }

        // Log if $languages is empty
        if (empty($languages)) {
            logError("No spoken languages provided.");
        } else {
            logError("Processing spoken languages...");
        }

        // Directly insert spoken languages into the database
        logError("Inserting spoken languages...");
        $language_query = "INSERT INTO consultant_language (consultant_id, language, level) VALUES (:consultant_id, :language, :level)";
        $language_stmt = $pdo->prepare($language_query);

        if (!empty($_POST['languages'])) {
            // Ensure $_POST['languages'] is a string
            $languages = is_array($_POST['languages']) ? implode(',', $_POST['languages']) : $_POST['languages'];

            // Split the string by commas
            $languages = explode(',', $languages);

            for ($i = 0; $i < count($languages); $i += 2) {
                $language = $languages[$i] ?? ''; // Get the language
                $level = $languages[$i + 1] ?? 0; // Get the level, default to 0 if missing

                $language_stmt->execute([
                    'consultant_id' => $consultant_id,
                    'language' => $language,
                    'level' => (int)$level,
                ]);
                logError("Inserted spoken language: $language (Level: $level)");
            }
        }

        // Insert job positions
        $job_position_query = "INSERT INTO consultant_job_positions (consultant_id, job_position) VALUES (:consultant_id, :job_position)";
        $job_position_stmt = $pdo->prepare($job_position_query);
        foreach ($job_positions as $job_position) {
            if (!empty(trim($job_position))) {
                $job_position_stmt->execute([
                    'consultant_id' => $consultant_id,
                    'job_position' => trim($job_position),
                ]);
            }
        }

        // Insert programming languages and software programs directly
        logError("Inserting programming languages and software programs...");
        $skill_query = "INSERT INTO consultant_skill (consultant_id, skill) VALUES (:consultant_id, :skill)";
        $skill_stmt = $pdo->prepare($skill_query);
        foreach ($skills as $skill) {
            $skill_stmt->execute([
                'consultant_id' => $consultant_id,
                'skill' => $skill,
            ]);
            logError("Inserted programming language or software: $skill");
        }


        // Insert work experience
        logError("Inserting work experience...");
        $experience_query = "INSERT INTO consultant_experience (consultant_id, experience) VALUES (:consultant_id, :experience)";
        $experience_stmt = $pdo->prepare($experience_query);
        foreach ($experiences as $experience) {
            if (!empty(trim($experience))) {
                $experience_stmt->execute([
                    'consultant_id' => $consultant_id,
                    'experience' => trim($experience),
                ]);
                logError("Inserted work experience: " . trim($experience));
            }
        }

        $pdo->commit();
        logError("All data inserted successfully.");

        // Activiteit loggen
        include_once __DIR__ . '/activity_logger.php';
        $full_name = trim($first_name . ' ' . $last_name);
        log_activity($pdo, 'consultant_toegevoegd', 'consultant', (int)$consultant_id, $full_name);
        if (!empty($directory_path)) {
            log_activity($pdo, 'bestand_geupload', 'bestand', (int)$consultant_id, $full_name, 'CV geüpload');
        }

        header("Location:bekijk_consultants.php?success=Consultant added successfully.");
        exit;
   
    } catch (Exception $e) {
        $pdo->rollBack();
        logError("Failed to add consultant: " . $e->getMessage());
        logError("Stack trace: " . $e->getTraceAsString());
        header("Location: bekijk_consultants.php?error=Failed to add consultant. Please check the logs for details.");
    }
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Voeg Consultants Toe</title>
    <script src="https://cdn.tailwindcss.com"></script>
<!-- TalentFlow forest remap -->
<script>
tailwind.config={darkMode:'class',theme:{extend:{colors:{
indigo:{50:'#eef3ef',100:'#d6e2da',200:'#adc5b5',300:'#7fa389',400:'#568063',500:'#3a6647',600:'#2c5238',700:'#234a34',800:'#1c3a29',900:'#16301f',950:'#0f2116'},
forest:{50:'#eef3ef',100:'#d6e2da',200:'#adc5b5',300:'#7fa389',400:'#568063',500:'#3a6647',600:'#2c5238',700:'#234a34',800:'#1c3a29',900:'#16301f',950:'#0f2116'},
copper:{50:'#f8f1ea',100:'#ead8c4',200:'#d7b592',300:'#c49463',400:'#b3793f',500:'#8b5e3c',600:'#754d31',700:'#5f3e28',800:'#4a3020',900:'#3a261a'},
cream:{50:'#faf7f0',100:'#f5f1e8',200:'#ece5d5',300:'#ddd2ba'}}}}};
</script>
<style>
html:not(.dark) body{background-color:#f5f1e8;}
html:not(.dark) .bg-gray-50{background-color:#faf7f0;}
html:not(.dark) .bg-gray-100{background-color:#f1ebdd;}
</style>

</head>
<body class="bg-gray-50 text-gray-900">
    <div class="container mx-auto py-8 pt-24">
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">Nieuwe Consultant Toevoegen</h1>
        <div id="message" class="hidden text-center mb-4"></div>
        <form method="POST" enctype="multipart/form-data" class="bg-white shadow-lg rounded-lg p-8" id="cvUploadForm">
            <div class="mb-4">
                <label for="resume" class="block text-gray-700 font-bold">CV</label>
<input type="file" id="resume" name="resume" accept="application/pdf,.doc,.docx" ...>
                <small class="text-gray-500">Max file size: 10MB</small>
            </div>
            <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 mt-4">Upload CV</button>
        </form>

        <form method="POST" enctype="multipart/form-data" class="bg-white shadow-lg rounded-lg p-8 hidden" id="consultantForm">
            <!-- Hidden input for directory -->
            <input type="hidden" id="directory" name="directory" value="<?php echo htmlspecialchars($_POST['directory'] ?? ''); ?>">
            <div class="mb-4">
                <label for="first_name" class="block text-gray-700 font-bold">Voornaam</label>
                <input type="text" id="first_name" name="first_name" class="w-full border border-black rounded-lg p-2" value="<?php echo htmlspecialchars($extracted_name); ?>" required>
            </div>
            <div class="mb-4">
                <label for="last_name" class="block text-gray-700 font-bold">Achternaam</label>
                <input type="text" id="last_name" name="last_name" class="w-full border border-black rounded-lg p-2" value="<?php echo htmlspecialchars($extracted_last_name); ?>" required>
            </div>
            <div class="mb-4">
                <label for="email" class="block text-gray-700 font-bold">E-mail</label>
                <input type="email" id="email" name="email" class="w-full border border-black rounded-lg p-2" value="<?php echo htmlspecialchars($extracted_email); ?>" required>
            </div>
            <div class="mb-4">
                <label for="birthdate" class="block text-gray-700 font-bold">Geboortedatum</label>
                <input type="date" id="birthdate" name="birthdate" class="w-full border border-black rounded-lg p-2" value="<?php echo htmlspecialchars($extracted_birthdate); ?>" required>
            </div>
            <div class="mb-4">
                <label for="address" class="block text-gray-700 font-bold">Adres</label> <!-- Changed from "Plaats" -->
                <input type="text" id="address" name="address" placeholder="Enter address" maxlength="100" class="w-full border border-black rounded-lg p-2" value="<?php echo htmlspecialchars($_POST['address'] ?? ''); ?>" required> <!-- Changed from "place" -->
                <small class="text-gray-500">Max 100 characters.</small>
            </div>
            <div class="mb-4">
                <label for="phone_number" class="block text-gray-700 font-bold">Nummer</label>
                <input type="text" id="phone_number" name="phone_number" placeholder="Enter phone number" maxlength="15" class="w-full border border-black rounded-lg p-2" value="<?php echo htmlspecialchars($extracted_phone ?: $_POST['phone_number'] ?? ''); ?>" required>
                <small class="text-gray-500">Format: +1234567890</small>
            </div>
            <div class="mb-4">
                <label for="diplomas" class="block text-gray-700 font-bold">Diplomas</label>
                <textarea id="diplomas" name="diplomas[]" class="w-full border border-black rounded-lg p-2" placeholder="Enter diplomas, one per line"><?php echo htmlspecialchars($extracted_diplomas); ?></textarea>
            </div>
            <div class="mb-4">
                <label for="languages" class="block text-gray-700 font-bold">Languages</label>
                <textarea id="languages" name="languages[]" class="w-full border border-black rounded-lg p-2" placeholder="Enter languages in the format: Language, Level"><?php echo htmlspecialchars($extracted_languages); ?></textarea>
            </div>
            <div class="mb-4">
                <label for="job_position" class="block text-gray-700 font-bold">Job Position</label>
                <textarea id="job_position" name="job_position[]" class="w-full border border-black rounded-lg p-2" placeholder="Enter job position details"><?php echo htmlspecialchars($extracted_job_position); ?></textarea>
            </div>
            <div class="mb-4">
                <label for="skills" class="block text-gray-700 font-bold">Skills</label>
                <textarea id="skills" name="skills[]" class="w-full border border-black rounded-lg p-2" placeholder="Enter skills, one per line"><?php echo htmlspecialchars($extracted_skills); ?></textarea>
            </div>
            <div class="mb-4">
                <label for="experiences" class="block text-gray-700 font-bold">Experiences</label>
                <textarea id="experiences" name="experiences[]" class="w-full border border-black rounded-lg p-2" placeholder="Enter experiences, one per line"><?php echo htmlspecialchars($extracted_work_experience ?: $extracted_experiences); ?></textarea>
            </div>
            <div class="flex justify-between">
                <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 mt-4">Opslaan</button>
                <button type="reset" class="bg-gray-600 text-white px-6 py-3 rounded-lg hover:bg-gray-700 mt-4">Reset</button>
            </div>
        </form>
        <div class="mt-4 text-center">
            <a href="bekijk_consultants" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
        </div>
    </div>
    <script>
        let uploadedFile = null;

        function populateForm(data) {
            let languagesFormatted = '';
            if (data.languages) {
                const languages = data.languages.split(',').map(item => item.trim());
                for (let i = 0; i < languages.length; i += 2) {
                    if (i > 0) languagesFormatted += ',';
                    languagesFormatted += `${languages[i]},${languages[i + 1]}`;
                }
            }

            document.getElementById('first_name').value = data.first_name || '';
            document.getElementById('last_name').value = data.last_name || '';
            document.getElementById('email').value = data.email || '';
            document.getElementById('birthdate').value = data.birthdate || '';
            document.getElementById('phone_number').value = data.phone_number || '';
            document.getElementById('diplomas').value = (data.diplomas || []).join('\n');
            document.getElementById('languages').value = languagesFormatted;
            document.getElementById('job_position').value = (data.work_experience || []).map(exp => exp.position).join('\n');
            document.getElementById('skills').value = (data.skills || []).join('\n');
            document.getElementById('experiences').value = (data.work_experience || []).map(exp => `${exp.position} at ${exp.company}`).join('\n');
            document.getElementById('address').value = data.address || '';
            document.getElementById('directory').value = data.directory || '';

            document.getElementById('cvUploadForm').classList.add('hidden');
            document.getElementById('consultantForm').classList.remove('hidden');
        }

        async function uploadCV(file, forceConvert = false) {
            const messageDiv = document.getElementById('message');
            const retryBtn   = document.getElementById('retryConvertBtn');

            messageDiv.textContent = forceConvert ? 'Omzetten naar Word en verwerken...' : 'Processing CV...';
            messageDiv.className = 'text-forest-600';
            messageDiv.classList.remove('hidden');
            if (retryBtn) retryBtn.classList.add('hidden');

            const formData = new FormData();
            formData.append('resume', file);
            if (forceConvert) {
                formData.append('force_convert', '1');
            }

            try {
                const response = await fetch('../recruiter/process_cv.php', {
                    method: 'POST',
                    body: formData
                });

                if (!response.ok) throw new Error('Failed to process CV.');

                const data = await response.json();

                if (data.error) {
                    // Toon foutmelding + knop om opnieuw te proberen met force convert
                    messageDiv.innerHTML = 'Fout: ' + data.error;
                    messageDiv.className = 'text-red-600';

                    if (!forceConvert) {
                        // Voeg retry knop toe
                        if (!document.getElementById('retryConvertBtn')) {
                            const btn = document.createElement('button');
                            btn.id = 'retryConvertBtn';
                            btn.type = 'button';
                            btn.textContent = '🔄 Omzetten naar Word en opnieuw proberen';
                            btn.className = 'mt-3 bg-orange-500 text-white px-5 py-2 rounded-lg hover:bg-orange-600 block mx-auto';
                            btn.onclick = () => uploadCV(uploadedFile, true);
                            messageDiv.parentNode.insertBefore(btn, messageDiv.nextSibling);
                        } else {
                            document.getElementById('retryConvertBtn').classList.remove('hidden');
                        }
                    }
                    return;
                }

                messageDiv.textContent = 'Fields populated successfully!';
                messageDiv.className = 'text-green-600';
                if (retryBtn) retryBtn.classList.add('hidden');
                populateForm(data);

            } catch (error) {
                messageDiv.textContent = 'Error: ' + error.message;
                messageDiv.className = 'text-red-600';
            }
        }

        document.getElementById('cvUploadForm').addEventListener('submit', async function (e) {
            e.preventDefault();
            const fileInput  = document.getElementById('resume');
            const messageDiv = document.getElementById('message');

            if (fileInput.files.length === 0) return;

            const file = fileInput.files[0];
            if (file.size > 10 * 1024 * 1024) {
                messageDiv.textContent = 'File size exceeds 10MB.';
                messageDiv.className = 'text-red-600';
                messageDiv.classList.remove('hidden');
                return;
            }

            uploadedFile = file;
            await uploadCV(file, false);
        });
    </script>
</body>
</html>