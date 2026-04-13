<?php
/**
 * BAGGERUNGEN MITTERLEHNER – Kontaktformular-Handler
 * Serverseitige Validierung, Sanitization, Honeypot-Spam-Schutz
 * + AJAX & Redirect Support
 * + Speicherung in Admin-Panel JSON
 */

// ---- KONFIGURATION ----
$empfaenger = 'office@baggerungen-mitterlehner.at';
$betreff_prefix = '[Website-Anfrage]';

// JSON-Antwort oder Redirect?
$isAjax = (
    isset($_SERVER['HTTP_ACCEPT']) && strpos($_SERVER['HTTP_ACCEPT'], 'application/json') !== false
) || (
    isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest'
);

if ($isAjax) {
    header('Content-Type: application/json; charset=utf-8');
}

// ---- NUR POST ----
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => 'Ungueltige Anfrage.']);
    } else {
        header('Location: ../../kontakt.html');
    }
    exit;
}

// ---- HONEYPOT ----
if (!empty($_POST['website'])) {
    if ($isAjax) {
        echo json_encode(['success' => true, 'message' => 'Vielen Dank!']);
    } else {
        header('Location: ../../kontakt.html?status=success');
    }
    exit;
}

// ---- SANITIZE ----
function sanitize_input($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    return $data;
}

$name      = sanitize_input($_POST['name'] ?? '');
$telefon   = sanitize_input($_POST['telefon'] ?? '');
$email     = sanitize_input($_POST['email'] ?? '');
$ort       = sanitize_input($_POST['ort'] ?? '');
$leistung  = sanitize_input($_POST['leistung'] ?? '');
$zeitraum  = sanitize_input($_POST['zeitraum'] ?? '');
$nachricht = sanitize_input($_POST['nachricht'] ?? '');
$datenschutz = isset($_POST['datenschutz']);

// ---- VALIDIERUNG ----
$fehler = [];

if (strlen($name) < 2) $fehler[] = 'Bitte gib deinen Namen ein.';
if (strlen($telefon) < 6) $fehler[] = 'Bitte gib eine gueltige Telefonnummer ein.';
if (!filter_var(html_entity_decode($email), FILTER_VALIDATE_EMAIL)) $fehler[] = 'Bitte gib eine gueltige E-Mail-Adresse ein.';
if (strlen($ort) < 2) $fehler[] = 'Bitte gib den Projektort ein.';
if (strlen($nachricht) < 10) $fehler[] = 'Bitte beschreibe dein Projekt genauer.';
if (!$datenschutz) $fehler[] = 'Bitte akzeptiere die Datenschutzerklaerung.';

if (!empty($fehler)) {
    if ($isAjax) {
        echo json_encode(['success' => false, 'message' => implode(' ', $fehler)]);
    } else {
        header('Location: ../../kontakt.html?status=error');
    }
    exit;
}

// ---- E-MAIL ----
$zeitraum_text = !empty($zeitraum) ? $zeitraum : 'Nicht angegeben';
$mail_body = "Neue Anfrage ueber baggerungen-mitterlehner.at\n";
$mail_body .= "==================================================\n\n";
$mail_body .= "Name:       {$name}\nTelefon:    {$telefon}\n";
$mail_body .= "E-Mail:     " . html_entity_decode($email) . "\n";
$mail_body .= "Ort:        {$ort}\nLeistung:   {$leistung}\nZeitraum:   {$zeitraum_text}\n\n";
$mail_body .= "Nachricht:\n" . html_entity_decode($nachricht) . "\n\n";
$mail_body .= "==================================================\n";
$mail_body .= "Gesendet am: " . date('d.m.Y H:i:s') . "\n";
$mail_body .= "IP-Adresse: " . $_SERVER['REMOTE_ADDR'] . "\n";

$betreff = "{$betreff_prefix} Anfrage von {$name}";
$reply_to = html_entity_decode($email);
$headers  = "From: noreply@baggerungen-mitterlehner.at\r\n";
$headers .= "Reply-To: {$reply_to}\r\n";
$headers .= "Content-Type: text/plain; charset=UTF-8\r\n";

$gesendet = @mail($empfaenger, $betreff, $mail_body, $headers);

// ---- IN ADMIN-PANEL SPEICHERN ----
$adminDataDir = __DIR__ . '/../../admin/data/';
if (!is_dir($adminDataDir)) @mkdir($adminDataDir, 0755, true);

$messagesFile = $adminDataDir . 'messages.json';
$messages = file_exists($messagesFile) ? (json_decode(file_get_contents($messagesFile), true) ?: []) : [];

$messages[] = [
    'id' => uniqid('msg_'),
    'datum' => date('Y-m-d H:i:s'),
    'name' => $name,
    'email' => html_entity_decode($email),
    'telefon' => $telefon,
    'ort' => $ort,
    'leistung' => $leistung,
    'zeitraum' => $zeitraum_text,
    'nachricht' => html_entity_decode($nachricht),
    'gelesen' => false,
    'ip' => $_SERVER['REMOTE_ADDR']
];

@file_put_contents($messagesFile, json_encode($messages, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// ---- ANTWORT ----
if ($isAjax) {
    echo json_encode(['success' => true, 'message' => 'Vielen Dank, ' . $name . '! Deine Nachricht wurde gesendet. Ich melde mich so rasch wie möglich.']);
} else {
    header('Location: ../../kontakt.html?status=success');
}
exit;
