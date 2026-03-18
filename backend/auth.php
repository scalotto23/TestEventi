<?php

require_once __DIR__ . '/config/db.php'; 

function verifyToken($token) {
    global $conn;

    if (!$token) return false;

    $stmt = $conn->prepare("SELECT * FROM utenti WHERE token = :token");
    $stmt->execute([':token' => $token]);

    return $stmt->fetch(PDO::FETCH_ASSOC);
}
?>