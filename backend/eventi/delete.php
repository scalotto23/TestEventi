<?php
// delete.php - Eliminazione evento (solo organizzatore)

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
    echo json_encode(['message' => 'Accesso negato: solo organizzatori possono eliminare eventi']);
    exit;
}

// Legge dati inviati dal client (POST JSON)
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['id'])) {
    http_response_code(400);
    echo json_encode(['message' => 'ID evento obbligatorio']);
    exit;
}

$evento_id = $data['id'];

try {
    // Eliminazione evento
    $stmt = $conn->prepare("DELETE FROM eventi WHERE id = :id");
    $stmt->execute([':id' => $evento_id]);

    if ($stmt->rowCount() > 0) {
        echo json_encode(['message' => 'Evento eliminato con successo']);
    } else {
        http_response_code(404);
        echo json_encode(['message' => 'Evento non trovato']);
    }

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Errore server: ' . $e->getMessage()]);
}
?>