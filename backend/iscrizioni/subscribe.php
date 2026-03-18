<?php
header("Content-Type: application/json");
require_once '../auth.php';

// Legge header Authorization
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(['message' => 'Token mancante']);
    exit;
}

$authHeader = $headers['Authorization'];
if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    $token = $matches[1];
} else {
    http_response_code(401);
    echo json_encode(['message' => 'Token non valido']);
    exit;
}

// Verifica token nel DB
$stmt = $conn->prepare("SELECT * FROM utenti WHERE token = :token");
$stmt->execute([':token' => $token]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    http_response_code(401);
    echo json_encode(['message' => 'Token non valido']);
    exit;
}

// Controllo ruolo
if ($user['ruolo'] !== 'dipendente') {
    http_response_code(403);
    echo json_encode(['message' => 'Accesso negato: solo dipendenti possono iscriversi']);
    exit;
}

// Legge dati inviati dal client (POST JSON)
$data = json_decode(file_get_contents("php://input"), true);
if (!isset($data['evento_id'])) {
    http_response_code(400);
    echo json_encode(['message' => 'ID evento obbligatorio']);
    exit;
}

$evento_id = $data['evento_id'];

try {
    // Controlla che l'evento esista e sia in futuro
    $stmt = $conn->prepare("SELECT * FROM eventi WHERE id = :id AND data > CURDATE()");
    $stmt->execute([':id' => $evento_id]);
    $evento = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$evento) {
        http_response_code(400);
        echo json_encode(['message' => 'Evento non disponibile per l’iscrizione']);
        exit;
    }

    // Controlla se l’utente è già iscritto
    $stmt = $conn->prepare("SELECT * FROM iscrizioni WHERE utente_id = :utente_id AND evento_id = :evento_id");
    $stmt->execute([':utente_id' => $user['id'], ':evento_id' => $evento_id]);
    if ($stmt->fetch(PDO::FETCH_ASSOC)) {
        http_response_code(409);
        echo json_encode(['message' => 'Sei già iscritto a questo evento']);
        exit;
    }

    // Inserisce iscrizione
    $stmt = $conn->prepare("INSERT INTO iscrizioni (utente_id, evento_id) VALUES (:utente_id, :evento_id)");
    $stmt->execute([':utente_id' => $user['id'], ':evento_id' => $evento_id]);

    echo json_encode(['message' => 'Iscrizione effettuata con successo']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Errore server: ' . $e->getMessage()]);
}
?>