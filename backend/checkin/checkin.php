<?php
// checkin.php - Registrazione check-in (solo organizzatore)

header("Content-Type: application/json");
require_once '../config/db.php';

// Legge header Authorization
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(['message' => 'Token mancante']);
    exit;
}

// Estrazione token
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
if ($user['ruolo'] !== 'organizzatore') {
    http_response_code(403);
    echo json_encode(['message' => 'Accesso negato: solo organizzatori possono registrare check-in']);
    exit;
}

// Legge dati inviati dal client (POST JSON)
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['evento_id'], $data['utente_id'])) {
    http_response_code(400);
    echo json_encode(['message' => 'ID evento e ID utente obbligatori']);
    exit;
}

$evento_id = $data['evento_id'];
$utente_id = $data['utente_id'];

try {
    // Controlla se esiste l’iscrizione
    $stmt = $conn->prepare("SELECT * FROM iscrizioni WHERE utente_id = :utente_id AND evento_id = :evento_id");
    $stmt->execute([':utente_id' => $utente_id, ':evento_id' => $evento_id]);
    $iscrizione = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$iscrizione) {
        http_response_code(404);
        echo json_encode(['message' => 'Iscrizione non trovata']);
        exit;
    }

    // Aggiorna check-in
    $stmt = $conn->prepare("UPDATE iscrizioni SET checkin_effettuato = 1, ora_checkin = NOW() WHERE id = :id");
    $stmt->execute([':id' => $iscrizione['id']]);

    echo json_encode(['message' => 'Check-in registrato con successo']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Errore server: ' . $e->getMessage()]);
}
?>