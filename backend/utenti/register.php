<?php
// register.php - registrazione utente

header("Content-Type: application/json");

// includi la connessione al DB
require_once '../config/db.php';

// Leggi i dati inviati dal client (POST JSON)
$data = json_decode(file_get_contents("php://input"), true);

// Controllo dei campi obbligatori
if (!isset($data['nome'], $data['cognome'], $data['email'], $data['password'], $data['ruolo'])) {
    http_response_code(400);
    echo json_encode(['message' => 'Tutti i campi sono obbligatori']);
    exit;
}

// Estrazione dei dati
$nome = trim($data['nome']);
$cognome = trim($data['cognome']);
$email = trim($data['email']);
$password = $data['password'];
$ruolo = strtolower(trim($data['ruolo']));

// Validazione ruolo
if (!in_array($ruolo, ['dipendente', 'organizzatore'])) {
    http_response_code(400);
    echo json_encode(['message' => 'Ruolo non valido']);
    exit;
}

// Hash della password
$password_hash = password_hash($password, PASSWORD_DEFAULT);

try {
    // Inserimento utente
    $stmt = $conn->prepare("INSERT INTO utenti (nome, cognome, email, password, ruolo) VALUES (:nome, :cognome, :email, :password, :ruolo)");
    $stmt->execute([
        ':nome' => $nome,
        ':cognome' => $cognome,
        ':email' => $email,
        ':password' => $password_hash,
        ':ruolo' => $ruolo
    ]);

    $user_id = $conn->lastInsertId();

    // Genera token
    $token = bin2hex(random_bytes(32));

    // Salva token nel DB
    $update = $conn->prepare("UPDATE utenti SET token = :token WHERE id = :id");
    $update->execute([
        ':token' => $token,
        ':id' => $user_id
    ]);

    http_response_code(201); // Created
    echo json_encode([
        'message' => 'Utente registrato con successo',
        'token' => $token,
        'utente' => [
            'id' => $user_id,
            'nome' => $nome,
            'cognome' => $cognome,
            'email' => $email,
            'ruolo' => $ruolo
        ]
    ]);

} catch (PDOException $e) {
    // Controllo duplicato email
    if ($e->getCode() == 23000) { // codice errore constraint unico
        http_response_code(409);
        echo json_encode(['message' => 'Email già registrata']);
    } else {
        http_response_code(500);
        echo json_encode(['message' => 'Errore server: ' . $e->getMessage()]);
    }
}
?>