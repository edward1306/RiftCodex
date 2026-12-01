<?php
require_once __DIR__ . '/servicios/sesion.php';
include 'servicios/autorizacion.php';
include 'conexion.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['ok' => false, 'message' => 'Debes iniciar sesion.']);
    exit();
}

if (!is_admin()) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'No tienes permisos para editar esta configuracion.']);
    exit();
}

$rawBody = file_get_contents('php://input');
$data = json_decode($rawBody, true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'message' => 'Solicitud invalida.']);
    exit();
}

$noOfficialDate = !empty($data['noOfficialDate']);
$targetDate = isset($data['targetDate']) ? trim((string) $data['targetDate']) : '';
$nextChampions = [];
if (isset($data['nextChampions']) && is_array($data['nextChampions'])) {
    $nextChampions = array_slice($data['nextChampions'], 0, 3);
}

while (count($nextChampions) < 3) {
    $nextChampions[] = '';
}

$nextChampions = array_map(function ($name) {
    $value = trim(strip_tags((string) $name));
    return substr($value, 0, 40);
}, $nextChampions);

$patchNotesVideoUrl = isset($data['patchNotesVideoUrl']) ? trim(strip_tags((string) $data['patchNotesVideoUrl'])) : '';
$patchNotesVideoUrl = substr($patchNotesVideoUrl, 0, 300);
$currentPatchVideoUrl = isset($data['currentPatchVideoUrl']) ? trim(strip_tags((string) $data['currentPatchVideoUrl'])) : '';
$currentPatchVideoUrl = substr($currentPatchVideoUrl, 0, 300);
$patchNotesPageUrl = isset($data['patchNotesPageUrl']) ? trim(strip_tags((string) $data['patchNotesPageUrl'])) : '';
$patchNotesPageUrl = substr($patchNotesPageUrl, 0, 300);
$patchNotesPageTitle = isset($data['patchNotesPageTitle']) ? trim(strip_tags((string) $data['patchNotesPageTitle'])) : 'Ver pagina oficial del parche';
$patchNotesPageTitle = substr($patchNotesPageTitle, 0, 80);
if ($patchNotesPageTitle === '') {
    $patchNotesPageTitle = 'Ver pagina oficial del parche';
}
$patchNotesPageDescription = isset($data['patchNotesPageDescription']) ? trim(strip_tags((string) $data['patchNotesPageDescription'])) : 'Notas y detalles del siguiente parche.';
$patchNotesPageDescription = substr($patchNotesPageDescription, 0, 180);
if ($patchNotesPageDescription === '') {
    $patchNotesPageDescription = 'Notas y detalles del siguiente parche.';
}
$currentPatchNoNotes = !empty($data['currentPatchNoNotes']);
$nextPatchPageUrl = isset($data['nextPatchPageUrl']) ? trim(strip_tags((string) $data['nextPatchPageUrl'])) : '';
$nextPatchPageUrl = substr($nextPatchPageUrl, 0, 300);
$nextPatchPageTitle = isset($data['nextPatchPageTitle']) ? trim(strip_tags((string) $data['nextPatchPageTitle'])) : 'Ver notas del proximo parche';
$nextPatchPageTitle = substr($nextPatchPageTitle, 0, 80);
if ($nextPatchPageTitle === '') {
    $nextPatchPageTitle = 'Ver notas del proximo parche';
}
$nextPatchPageDescription = isset($data['nextPatchPageDescription']) ? trim(strip_tags((string) $data['nextPatchPageDescription'])) : 'Preview y cambios esperados del siguiente parche.';
$nextPatchPageDescription = substr($nextPatchPageDescription, 0, 180);
if ($nextPatchPageDescription === '') {
    $nextPatchPageDescription = 'Preview y cambios esperados del siguiente parche.';
}
$nextPatchNoNotes = !empty($data['nextPatchNoNotes']);

$nextChampionsJson = json_encode(array_values($nextChampions), JSON_UNESCAPED_UNICODE);

if (!$noOfficialDate) {
    if ($targetDate === '') {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'Debes enviar una fecha valida o activar Sin fecha oficial.']);
        exit();
    }

    $dateTime = DateTime::createFromFormat('Y-m-d\TH:i', $targetDate)
        ?: DateTime::createFromFormat('Y-m-d\TH:i:s', $targetDate)
        ?: DateTime::createFromFormat('Y-m-d H:i:s', $targetDate);

    if (!$dateTime) {
        http_response_code(422);
        echo json_encode(['ok' => false, 'message' => 'La fecha no tiene un formato valido.']);
        exit();
    }

    $targetDate = $dateTime->format('Y-m-d\TH:i');
}

$stmtNoDate = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_no_official_date', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtDate = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_target_date', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtNextChampions = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_next_champions', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtPatchNotesVideo = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_patch_notes_video_url', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtCurrentPatchVideo = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_current_patch_video_url', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtPatchNotesPage = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_patch_notes_page_url', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtPatchNotesPageTitle = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_patch_notes_page_title', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtPatchNotesPageDescription = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_patch_notes_page_description', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtCurrentPatchNoNotes = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_current_patch_page_no_notes', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtNextPatchPageUrl = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_next_patch_page_url', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtNextPatchPageTitle = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_next_patch_page_title', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtNextPatchPageDescription = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_next_patch_page_description', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");
$stmtNextPatchNoNotes = $conn->prepare("INSERT INTO configuracion_sitio (clave, valor) VALUES ('countdown_next_patch_page_no_notes', ?) ON DUPLICATE KEY UPDATE valor = VALUES(valor)");

if (!$stmtNoDate || !$stmtDate || !$stmtNextChampions || !$stmtPatchNotesVideo || !$stmtCurrentPatchVideo || !$stmtPatchNotesPage || !$stmtPatchNotesPageTitle || !$stmtPatchNotesPageDescription || !$stmtCurrentPatchNoNotes || !$stmtNextPatchPageUrl || !$stmtNextPatchPageTitle || !$stmtNextPatchPageDescription || !$stmtNextPatchNoNotes) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo preparar el guardado de configuracion.']);
    exit();
}

$noDateValue = $noOfficialDate ? '1' : '0';
$stmtNoDate->bind_param('s', $noDateValue);
$okNoDate = $stmtNoDate->execute();
$stmtNoDate->close();

$stmtDate->bind_param('s', $targetDate);
$okDate = $stmtDate->execute();
$stmtDate->close();

$stmtNextChampions->bind_param('s', $nextChampionsJson);
$okNextChampions = $stmtNextChampions->execute();
$stmtNextChampions->close();

$stmtPatchNotesVideo->bind_param('s', $patchNotesVideoUrl);
$okPatchNotesVideo = $stmtPatchNotesVideo->execute();
$stmtPatchNotesVideo->close();

$stmtCurrentPatchVideo->bind_param('s', $currentPatchVideoUrl);
$okCurrentPatchVideo = $stmtCurrentPatchVideo->execute();
$stmtCurrentPatchVideo->close();

$stmtPatchNotesPage->bind_param('s', $patchNotesPageUrl);
$okPatchNotesPage = $stmtPatchNotesPage->execute();
$stmtPatchNotesPage->close();

$stmtPatchNotesPageTitle->bind_param('s', $patchNotesPageTitle);
$okPatchNotesPageTitle = $stmtPatchNotesPageTitle->execute();
$stmtPatchNotesPageTitle->close();

$stmtPatchNotesPageDescription->bind_param('s', $patchNotesPageDescription);
$okPatchNotesPageDescription = $stmtPatchNotesPageDescription->execute();
$stmtPatchNotesPageDescription->close();

$currentPatchNoNotesValue = $currentPatchNoNotes ? '1' : '0';
$stmtCurrentPatchNoNotes->bind_param('s', $currentPatchNoNotesValue);
$okCurrentPatchNoNotes = $stmtCurrentPatchNoNotes->execute();
$stmtCurrentPatchNoNotes->close();

$stmtNextPatchPageUrl->bind_param('s', $nextPatchPageUrl);
$okNextPatchPageUrl = $stmtNextPatchPageUrl->execute();
$stmtNextPatchPageUrl->close();

$stmtNextPatchPageTitle->bind_param('s', $nextPatchPageTitle);
$okNextPatchPageTitle = $stmtNextPatchPageTitle->execute();
$stmtNextPatchPageTitle->close();

$stmtNextPatchPageDescription->bind_param('s', $nextPatchPageDescription);
$okNextPatchPageDescription = $stmtNextPatchPageDescription->execute();
$stmtNextPatchPageDescription->close();

$nextPatchNoNotesValue = $nextPatchNoNotes ? '1' : '0';
$stmtNextPatchNoNotes->bind_param('s', $nextPatchNoNotesValue);
$okNextPatchNoNotes = $stmtNextPatchNoNotes->execute();
$stmtNextPatchNoNotes->close();

if (!$okNoDate || !$okDate || !$okNextChampions || !$okPatchNotesVideo || !$okCurrentPatchVideo || !$okPatchNotesPage || !$okPatchNotesPageTitle || !$okPatchNotesPageDescription || !$okCurrentPatchNoNotes || !$okNextPatchPageUrl || !$okNextPatchPageTitle || !$okNextPatchPageDescription || !$okNextPatchNoNotes) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'message' => 'No se pudo guardar la configuracion en la base de datos.']);
    exit();
}

$conn->close();

echo json_encode([
    'ok' => true,
    'message' => 'Configuracion del contador actualizada correctamente.',
    'data' => [
        'noOfficialDate' => $noOfficialDate,
        'targetDate' => $targetDate,
        'nextChampions' => $nextChampions,
        'patchNotesVideoUrl' => $patchNotesVideoUrl,
        'currentPatchVideoUrl' => $currentPatchVideoUrl,
        'patchNotesPageUrl' => $patchNotesPageUrl,
        'patchNotesPageTitle' => $patchNotesPageTitle,
        'patchNotesPageDescription' => $patchNotesPageDescription,
        'currentPatchNoNotes' => $currentPatchNoNotes,
        'nextPatchPageUrl' => $nextPatchPageUrl,
        'nextPatchPageTitle' => $nextPatchPageTitle,
        'nextPatchPageDescription' => $nextPatchPageDescription,
        'nextPatchNoNotes' => $nextPatchNoNotes
    ]
]);
