<?php
session_start();
if (!isset($_SESSION['type_id']) || !in_array($_SESSION['type_id'], [1, 2])) {
    header("Location: ../hrit_portal.php?error=Unauthorized access.");
    exit();
}
include '../config/database/connect.php';
include_once __DIR__ . '/activity_logger.php';

// Verwijder comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_comment'])) {
    $comment_id = intval($_POST['comment_id']);
    $cid = intval($_POST['consultant_id']);
    if ($comment_id > 0) {
        $pdo->prepare("DELETE FROM consultant_comments WHERE id = :id")->execute(['id' => $comment_id]);
    }
    header("Location: edit_consultant?consultant_id=$cid");
    exit();
}

if (!isset($_GET['consultant_id'])) {
    header("Location: bekijk_consultants?error=Please select a consultant to edit.");
    exit();
}

$consultant_id = intval($_GET['consultant_id']);

// Fetch consultant details
$stmt = $pdo->prepare("SELECT * FROM consultant WHERE id = :id");
$stmt->execute(['id' => $consultant_id]);
$consultant = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$consultant) {
    header("Location: bekijk_consultants?error=Consultant not found.");
    exit();
}

// Fetch related data
$diplomas = $pdo->prepare("SELECT diploma FROM consultant_diploma WHERE consultant_id = :id");
$diplomas->execute(['id' => $consultant_id]);
$diplomas = $diplomas->fetchAll(PDO::FETCH_COLUMN);

$languages = $pdo->prepare("SELECT CONCAT(language, ', ', level) AS language_level FROM consultant_language WHERE consultant_id = :id");
$languages->execute(['id' => $consultant_id]);
$languages = $languages->fetchAll(PDO::FETCH_COLUMN);

$skills = $pdo->prepare("SELECT skill FROM consultant_skill WHERE consultant_id = :id");
$skills->execute(['id' => $consultant_id]);
$skills = $skills->fetchAll(PDO::FETCH_COLUMN);

$experiences = $pdo->prepare("SELECT experience FROM consultant_experience WHERE consultant_id = :id");
$experiences->execute(['id' => $consultant_id]);
$experiences = $experiences->fetchAll(PDO::FETCH_COLUMN);

$job_positions = $pdo->prepare("SELECT job_position FROM consultant_job_positions WHERE consultant_id = :id");
$job_positions->execute(['id' => $consultant_id]);
$job_positions = $job_positions->fetchAll(PDO::FETCH_COLUMN);

// Fetch comments
$comments_stmt = $pdo->prepare("SELECT * FROM consultant_comments WHERE consultant_id = :id ORDER BY created_at DESC");
$comments_stmt->execute(['id' => $consultant_id]);
$comments = $comments_stmt->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $first_name = trim($_POST['first_name']);
    $last_name = trim($_POST['last_name']);
    $email = trim($_POST['email']);
    $birthdate = trim($_POST['birthdate']);
    $place = trim($_POST['place']);
    $phone_number = trim($_POST['phone_number']);
    $diplomas = isset($_POST['diplomas']) ? $_POST['diplomas'] : [];
    $languages = isset($_POST['languages']) ? $_POST['languages'] : [];
    $skills = isset($_POST['skills']) ? $_POST['skills'] : [];
    $experiences = isset($_POST['experiences']) ? $_POST['experiences'] : [];
    $job_positions = isset($_POST['job_positions']) ? $_POST['job_positions'] : [];

    try {
        $pdo->beginTransaction();

        $query = "UPDATE consultant SET first_name = :first_name, last_name = :last_name, email = :email, birthdate = :birthdate, place = :place, phone_number = :phone_number WHERE id = :id";
        $stmt = $pdo->prepare($query);
        $stmt->execute([
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'birthdate' => $birthdate,
            'place' => $place,
            'phone_number' => $phone_number,
            'id' => $consultant_id
        ]);

        $pdo->prepare("DELETE FROM consultant_diploma WHERE consultant_id = :id")->execute(['id' => $consultant_id]);
        $diploma_stmt = $pdo->prepare("INSERT INTO consultant_diploma (consultant_id, diploma) VALUES (:consultant_id, :diploma)");
        foreach ($diplomas as $diploma) {
            if (!empty(trim($diploma)))
                $diploma_stmt->execute(['consultant_id' => $consultant_id, 'diploma' => trim($diploma)]);
        }

        $pdo->prepare("DELETE FROM consultant_language WHERE consultant_id = :id")->execute(['id' => $consultant_id]);
        $language_stmt = $pdo->prepare("INSERT INTO consultant_language (consultant_id, language, level) VALUES (:consultant_id, :language, :level)");
        foreach ($languages as $language) {
            $parts = explode(',', $language);
            if (count($parts) === 2) {
                $language_stmt->execute([
                    'consultant_id' => $consultant_id,
                    'language' => trim($parts[0]),
                    'level' => trim($parts[1])
                ]);
            }
        }

        $pdo->prepare("DELETE FROM consultant_skill WHERE consultant_id = :id")->execute(['id' => $consultant_id]);
        $skill_stmt = $pdo->prepare("INSERT INTO consultant_skill (consultant_id, skill) VALUES (:consultant_id, :skill)");
        foreach ($skills as $skill) {
            if (!empty(trim($skill)))
                $skill_stmt->execute(['consultant_id' => $consultant_id, 'skill' => trim($skill)]);
        }

        $pdo->prepare("DELETE FROM consultant_experience WHERE consultant_id = :id")->execute(['id' => $consultant_id]);
        $experience_stmt = $pdo->prepare("INSERT INTO consultant_experience (consultant_id, experience) VALUES (:consultant_id, :experience)");
        foreach ($experiences as $experience) {
            if (is_string($experience) && !empty(trim($experience)))
                $experience_stmt->execute(['consultant_id' => $consultant_id, 'experience' => trim($experience)]);
        }

        $pdo->prepare("DELETE FROM consultant_job_positions WHERE consultant_id = :id")->execute(['id' => $consultant_id]);
        $job_stmt = $pdo->prepare("INSERT INTO consultant_job_positions (consultant_id, job_position) VALUES (:consultant_id, :job_position)");
        foreach ($job_positions as $job_position) {
            if (is_string($job_position) && !empty(trim($job_position)))
                $job_stmt->execute(['consultant_id' => $consultant_id, 'job_position' => trim($job_position)]);
        }

        // Nieuw comment opslaan als ingevuld
        $new_comment = trim($_POST['new_comment'] ?? '');
        if (!empty($new_comment)) {
            $pdo->prepare("INSERT INTO consultant_comments (consultant_id, comment, created_at) VALUES (:cid, :c, NOW())")
                ->execute(['cid' => $consultant_id, 'c' => $new_comment]);
        }

        $pdo->commit();
        log_activity($pdo, 'consultant_bewerkt', 'consultant', $consultant_id, "$first_name $last_name");
        header("Location: bekijk_consultants?success=Consultant updated successfully.");
    } catch (Exception $e) {
        $pdo->rollBack();
        header("Location: bekijk_consultants?error=Failed to update consultant.");
    }
    exit();
}
?>
<?php include 'header.php'; ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Consultant</title>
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

    <script>
        function addLanguageField() {
            const container = document.getElementById('languages-container');
            const newField = document.createElement('div');
            newField.className = 'mb-2 flex space-x-2';
            newField.innerHTML = `
                <input type="text" name="languages[]" placeholder="Language, Level" class="w-full border border-black rounded-lg p-2">
                <button type="button" onclick="removeField(this)" class="bg-red-600 text-white px-2 py-1 rounded-lg hover:bg-red-700">Remove</button>
            `;
            container.appendChild(newField);
        }
        function removeField(button) {
            button.parentElement.remove();
        }
    </script>
</head>
<body class="bg-gray-50 text-gray-900">
    <div class="container mx-auto py-8 pt-24">
        <h1 class="text-4xl font-bold text-center mb-6 text-gray-900">Edit Consultant</h1>
        <form method="POST" class="bg-white shadow-lg rounded-lg p-8">
            <div class="mb-4">
                <label for="first_name" class="block text-gray-700 font-bold">First Name</label>
                <input type="text" id="first_name" name="first_name" value="<?= htmlspecialchars($consultant['first_name']) ?>" maxlength="50" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="last_name" class="block text-gray-700 font-bold">Last Name</label>
                <input type="text" id="last_name" name="last_name" value="<?= htmlspecialchars($consultant['last_name']) ?>" maxlength="50" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="email" class="block text-gray-700 font-bold">Email</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($consultant['email']) ?>" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="birthdate" class="block text-gray-700 font-bold">Birthdate</label>
                <input type="date" id="birthdate" name="birthdate" value="<?= htmlspecialchars($consultant['birthdate']) ?>" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="place" class="block text-gray-700 font-bold">Place</label>
                <input type="text" id="place" name="place" value="<?= htmlspecialchars($consultant['place']) ?>" maxlength="100" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="phone_number" class="block text-gray-700 font-bold">Phone Number</label>
                <input type="text" id="phone_number" name="phone_number" value="<?= htmlspecialchars($consultant['phone_number']) ?>" maxlength="15" class="w-full border border-black rounded-lg p-2" required>
            </div>
            <div class="mb-4">
                <label for="diplomas" class="block text-gray-700 font-bold">Diplomas</label>
                <textarea id="diplomas" name="diplomas[]" class="w-full border border-black rounded-lg p-2" placeholder="Enter diplomas, one per line"><?= htmlspecialchars(implode("\n", $diplomas)) ?></textarea>
            </div>
            <div class="mb-4">
                <label for="languages" class="block text-gray-700 font-bold">Languages</label>
                <div id="languages-container">
                    <?php foreach ($languages as $language): ?>
                        <div class="mb-2 flex space-x-2">
                            <input type="text" name="languages[]" value="<?= htmlspecialchars($language) ?>" placeholder="Language, Level" class="w-full border border-black rounded-lg p-2">
                            <button type="button" onclick="removeField(this)" class="bg-red-600 text-white px-2 py-1 rounded-lg hover:bg-red-700">Remove</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button type="button" onclick="addLanguageField()" class="bg-forest-600 text-white px-4 py-2 rounded-lg hover:bg-forest-700 mt-2">Add Language</button>
            </div>
            <div class="mb-4">
                <label for="skills" class="block text-gray-700 font-bold">Skills</label>
                <textarea id="skills" name="skills[]" class="w-full border border-black rounded-lg p-2" placeholder="Enter skills, one per line"><?= htmlspecialchars(implode("\n", $skills)) ?></textarea>
            </div>
            <div class="mb-4">
                <label for="experiences" class="block text-gray-700 font-bold">Experiences</label>
                <textarea id="experiences" name="experiences[]" class="w-full border border-black rounded-lg p-2" placeholder="Enter experiences, one per line"><?= htmlspecialchars(implode("\n", $experiences)) ?></textarea>
            </div>
            <div class="mb-4">
                <label for="job_positions" class="block text-gray-700 font-bold">Job Positions</label>
                <textarea id="job_positions" name="job_positions[]" class="w-full border border-black rounded-lg p-2" placeholder="Enter job positions, one per line"><?= htmlspecialchars(implode("\n", $job_positions)) ?></textarea>
            </div>

            <!-- Comments sectie -->
            <div class="mb-6 border-t pt-6">
                <label class="block text-gray-700 font-bold mb-3">Comments</label>
                <?php if (empty($comments)): ?>
                    <p class="text-gray-400 text-sm mb-3">No comments</p>
                <?php else: ?>
                    <?php foreach ($comments as $c): ?>
                    <div class="bg-gray-50 border border-gray-200 rounded-lg p-3 mb-2">
                        <p class="text-sm text-gray-700 whitespace-pre-wrap"><?= htmlspecialchars($c['comment']) ?></p>
                        <p class="text-xs text-gray-400 mt-1"><?= htmlspecialchars($c['created_at']) ?></p>
                        <form method="POST" onsubmit="return confirm('Comment verwijderen?')" class="mt-2">
                            <input type="hidden" name="delete_comment" value="1">
                            <input type="hidden" name="comment_id" value="<?= $c['id'] ?>">
                            <input type="hidden" name="consultant_id" value="<?= $consultant_id ?>">
                            <button type="submit" class="bg-red-500 text-white text-xs px-3 py-1 rounded hover:bg-red-600">Verwijderen</button>
                        </form>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="mt-3">
                    <label class="block text-gray-600 text-sm font-bold mb-1">New comment</label>
                    <textarea name="new_comment" rows="3" class="w-full border border-gray-300 rounded-lg p-2 text-sm" placeholder="Schrijf een comment..."></textarea>
                </div>
            </div>

            <button type="submit" class="bg-forest-600 text-white px-6 py-3 rounded-lg hover:bg-forest-700 mt-4">Save Changes</button>
        </form>
    </div>
    <div class="mt-4 text-center pb-8">
        <a href="bekijk_consultants" class="bg-gray-600 text-white px-4 py-2 rounded-lg hover:bg-gray-700">Go Back</a>
    </div>
</body>
</html>