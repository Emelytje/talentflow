<?php
/**
 * activity_logger.php
 * Include dit bestand waar je activiteiten wil loggen.
 * Vereist: $pdo en $_SESSION beschikbaar
 *
 * Gebruik:
 *   log_activity($pdo, 'consultant_toegevoegd', 'consultant', $id, 'Jan Peeters');
 *   log_activity($pdo, 'taak_aangemaakt', 'task', $task_id, $task_title, 'Prioriteit: hoog');
 */

function log_activity(
    PDO $pdo,
    string $action,
    string $entity_type,
    ?int $entity_id = null,
    ?string $entity_label = null,
    ?string $details = null
): void {
    $admin_id   = $_SESSION['id'] ?? null;
    $admin_name = $_SESSION['username'] ?? $_SESSION['first_name'] ?? 'Onbekend';

    try {
        $pdo->prepare("
            INSERT INTO activity_log (admin_id, admin_name, action, entity_type, entity_id, entity_label, details, created_at)
            VALUES (:admin_id, :admin_name, :action, :entity_type, :entity_id, :entity_label, :details, NOW())
        ")->execute([
            'admin_id'     => $admin_id,
            'admin_name'   => $admin_name,
            'action'       => $action,
            'entity_type'  => $entity_type,
            'entity_id'    => $entity_id,
            'entity_label' => $entity_label,
            'details'      => $details,
        ]);
    } catch (Exception $e) {
        // Stil falen — log mag nooit de hoofdfunctionaliteit breken
        error_log('activity_log fout: ' . $e->getMessage());
    }
}

// Actie-labels voor weergave
function activity_label(string $action): array {
    $map = [
        'consultant_toegevoegd'      => ['', 'Consultant added',              'green'],
        'consultant_verwijderd'      => ['', 'Consultant deleted',            'red'],
        'consultant_bewerkt'         => ['', 'Consultant edited',             'yellow'],
        'solicitant_toegevoegd_als_consultant' => ['', 'Applicant → Consultant', 'blue'],
        'bestand_geupload'           => ['', 'File uploaded',                 'purple'],
        'taak_aangemaakt'            => ['', 'Task created',                  'blue'],
        'taak_afgevinkt'             => ['', 'Task completed',                'green'],
        'taak_verwijderd'            => ['', 'Task deleted',                  'red'],
        'meeting_aangemaakt'         => ['', 'Meeting created',               'purple'],
        'consultant_aan_klant'       => ['', 'Consultant added to client',    'blue'],
        'consultant_van_klant_verwijderd' => ['', 'Consultant removed from client', 'red'],
        'consultant_aan_vacature'    => ['', 'Consultant added to vacancy',   'indigo'],
        'vacature_toegevoegd'        => ['', 'Vacancy added',                 'indigo'],
        'vacature_verwijderd'        => ['', 'Vacancy deleted',               'red'],
        'klant_toegevoegd'           => ['', 'Client added',                  'green'],
        'klant_bewerkt'              => ['', 'Client edited',                 'yellow'],
        'klant_verwijderd'           => ['', 'Client deleted',                'red'],
        'comment_toegevoegd'         => ['', 'Note added',                    'gray'],
        'status_gewijzigd'           => ['', 'Status changed',                'yellow'],
        'solicitant_verwijderd'      => ['', 'Applicant deleted',             'red'],
    ];
    return $map[$action] ?? ['', $action, 'gray'];
}