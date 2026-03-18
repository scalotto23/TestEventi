<?php
// index.php - Elenco eventi disponibili

header("Content-Type: application/json");

require_once '../config/db.php';

try {
    // Recupera tutti gli eventi futuri (oggi compreso)
    $stmt = $conn->prepare("SELECT id, titolo, data, descrizione FROM eventi WHERE data >= CURDATE() ORDER BY data ASC");
    $stmt->execute();

    $eventi = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        'message' => 'Elenco eventi',
        'eventi' => $eventi
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['message' => 'Errore server: ' . $e->getMessage()]);
}
?>