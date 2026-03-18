<?php
// create.php - Creazione nuovo evento (solo organizzatore)

header("Content-Type: application/json");
require_once '../config/db.php';

// Legge header Authorization
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(['message' => 'Token mancante']);
    exit;
}

// Estrazione token (assumiamo formato: "Bearer <token>")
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
    echo json_encode(['message' => 'Accesso negato: solo organizzatori possono creare eventi']);
    exit;
}

// Legge dati inviati dal client (POST JSON)
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['titolo'], $data['data'], $data['descrizione'])) {
    http_response_code(400);
    echo json_encode(['message' => 'Titolo, data e descrizione obbligatori']);
    exit;
}

$titolo = trim($data['titolo']);
$data_evento = $data['data'];
$descrizione = trim($data['descrizione']);

if (!preg_match("/^\d{4}-\d{2}-\d{2}$/", $data_evento)) {
    http_response_code(400);
    echo json_encode(['message' => 'Formato data non valido (YYYY-MM-DD)']);
    exit;
}

try {
    $stmt = $conn->prepare("INSERT INTO eventi (titolo, data, descrizione) VALUES (:titolo, :data, :descrizione)");
    $stmt->execute([
        ':titolo' => $titolo,
        ':data' => $data_evento,
        ':descrizione' => $descrizione
    ]);

    http_response_code(201);
    echo json_encode(['message' => 'Evento creato con successo']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Errore server: ' . $e->getMessage()]);
}
?>