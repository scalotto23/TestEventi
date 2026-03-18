<?php
header("Content-Type: application/json");
require_once '../config/db.php';

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['email'], $data['password'])) {
    http_response_code(400);
    echo json_encode(['message' => 'Email e password obbligatorie']);
    exit;
}

$email = trim($data['email']);
$password = $data['password'];

try {
    $stmt = $conn->prepare("SELECT * FROM utenti WHERE email = :email");
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password'])) {
        http_response_code(401);
        echo json_encode(['message' => 'Email o password non corretti']);
        exit;
    }

    // Genera token
    $token = bin2hex(random_bytes(32));

    // Salva token nel DB
    $update = $conn->prepare("UPDATE utenti SET token = :token WHERE id = :id");
    $update->execute([
        ':token' => $token,
        ':id' => $user['id']
    ]);

    echo json_encode([
        'message' => 'Login riuscito',
        'token' => $token,
        'utente' => [
            'id' => $user['id'],
            'nome' => $user['nome'],
            'cognome' => $user['cognome'],
            'email' => $user['email'],
            'ruolo' => $user['ruolo']
        ]
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Errore server: ' . $e->getMessage()]);
}
?>