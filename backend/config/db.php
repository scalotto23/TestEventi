<?php

$host = 'localhost';
$db_name = 'formazione_aziendale';
$username = 'root';      
$password = ''; 

try {
    $conn = new PDO("mysql:host=$host;dbname=$db_name;charset=utf8", $username, $password);
    
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    echo "Connessione fallita: " . $e->getMessage();
    exit();
}
?>