<?php
// unsubscribe.php - Annullamento iscrizione (solo dipendente)

header("Content-Type: application/json");
require_once '../config/db.php';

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
    echo json_encode(['message' => 'Accesso negato: solo dipendenti possono annullare iscrizioni']);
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
    // Controlla che l'iscrizione esista e sia modificabile (data evento > oggi)
    $stmt = $conn->prepare("SELECT e.data, i.id FROM iscrizioni i JOIN eventi e ON i.evento_id = e.id WHERE i.utente_id = :utente_id AND i.evento_id = :evento_id");
    $stmt->execute([':utente_id' => $user['id'], ':evento_id' => $evento_id]);
    $iscrizione = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$iscrizione) {
        http_response_code(404);
        echo json_encode(['message' => 'Iscrizione non trovata']);
        exit;
    }

    if ($iscrizione['data'] <= date('Y-m-d')) {
        http_response_code(400);
        echo json_encode(['message' => 'Non è possibile annullare l’iscrizione il giorno dell’evento o successivamente']);
        exit;
    }

    // Elimina iscrizione
    $stmt = $conn->prepare("DELETE FROM iscrizioni WHERE id = :id");
    $stmt->execute([':id' => $iscrizione['id']]);

    echo json_encode(['message' => 'Iscrizione annullata con successo']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Errore server: ' . $e->getMessage()]);
}
?>