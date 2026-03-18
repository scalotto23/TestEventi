<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Authorization, Content-Type");

require_once '../db.php';
require_once '../auth.php';

// Controllo token
$headers = getallheaders();
if (!isset($headers['Authorization'])) {
    http_response_code(401);
    echo json_encode(["message"=>"Token mancante"]);
    exit;
}

$token = str_replace("Bearer ","",$headers['Authorization']);
$utente = verifyToken($token);

if (!$utente || $utente['ruolo'] !== 'organizzatore') {
    http_response_code(403);
    echo json_encode(["message"=>"Accesso negato"]);
    exit;
}

// Data di oggi
$oggi = isset($_GET['oggi']) ? $_GET['oggi'] : date('Y-m-d');

try {
    $stmt = $pdo->prepare("
        SELECT e.id, e.titolo, e.data,
               COUNT(i.id) AS iscritti,
               SUM(i.checkin_effettuato) AS checkin
        FROM eventi e
        LEFT JOIN iscrizione i ON e.id = i.evento_id
        WHERE e.data < :oggi
        GROUP BY e.id
        ORDER BY e.data DESC
    ");
    $stmt->execute(['oggi'=>$oggi]);
    $eventi = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["eventi"=>$eventi]);

} catch(Exception $e) {
    http_response_code(500);
    echo json_encode(["message"=>"Errore server: ".$e->getMessage()]);
}
?>