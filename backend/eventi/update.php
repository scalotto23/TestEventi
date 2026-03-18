<?php
// update.php - Modifica evento (solo organizzatore)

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
    echo json_encode(['message' => 'Accesso negato: solo organizzatori possono modificare eventi']);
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
$titolo = isset($data['titolo']) ? trim($data['titolo']) : null;
$data_evento = isset($data['data']) ? $data['data'] : null;
$descrizione = isset($data['descrizione']) ? trim($data['descrizione']) : null;

// Controllo formato data se presente
if ($data_evento && !preg_match("/^\d{4}-\d{2}-\d{2}$/", $data_evento)) {
    http_response_code(400);
    echo json_encode(['message' => 'Formato data non valido (YYYY-MM-DD)']);
    exit;
}

try {
    // Creiamo query dinamica solo con i campi forniti
    $fields = [];
    $params = [':id' => $evento_id];

    if ($titolo) {
        $fields[] = "titolo = :titolo";
        $params[':titolo'] = $titolo;
    }
    if ($data_evento) {
        $fields[] = "data = :data";
        $params[':data'] = $data_evento;
    }
    if ($descrizione) {
        $fields[] = "descrizione = :descrizione";
        $params[':descrizione'] = $descrizione;
    }

    if (empty($fields)) {
        http_response_code(400);
        echo json_encode(['message' => 'Nessun campo da aggiornare']);
        exit;
    }

    $sql = "UPDATE eventi SET " . implode(", ", $fields) . " WHERE id = :id";
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    echo json_encode(['message' => 'Evento aggiornato con successo']);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Errore server: ' . $e->getMessage()]);
}
?>