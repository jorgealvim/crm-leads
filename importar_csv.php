<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
set_time_limit(120);

$csvFile = __DIR__ . '/temp_crm.csv';
$conn = new mysqli('localhost', 'root', '', 'crm_empresas');
if ($conn->connect_error) {
    die('Erro de conexão: ' . $conn->connect_error);
}
$conn->set_charset('utf8mb4');

$conn->query("TRUNCATE TABLE empresas_deduplicadas");

$handle = fopen($csvFile, 'r');
if (!$handle) {
    die('Não foi possível abrir o arquivo CSV.');
}

// Pula o cabeçalho
fgetcsv($handle, 0, ',');

$inseridos = 0;
$erros = 0;

$stmt = $conn->prepare("INSERT INTO empresas_deduplicadas 
    (place_id, nome, endereco, telefone, telefone_internacional, website, rating, total_avaliacoes, status_negocio, tipo_principal, tipo_principal_descricao, tipos, google_maps_url, latitude, longitude)
    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");

if (!$stmt) {
    die('Erro ao preparar statement: ' . $conn->error);
}

$stmt->bind_param('sssssssssssssss',
    $place_id, $nome, $endereco, $telefone, $telefone_internacional,
    $website, $rating, $total_avaliacoes, $status_negocio, $tipo_principal,
    $tipo_principal_descricao, $tipos, $google_maps_url, $latitude, $longitude
);

while (($row = fgetcsv($handle, 0, ',')) !== false) {
    if (count($row) < 15) continue;
    $place_id                 = $row[0];
    $nome                     = $row[1];
    $endereco                 = $row[2];
    $telefone                 = $row[3];
    $telefone_internacional   = $row[4];
    $website                  = $row[5];
    $rating                   = $row[6];
    $total_avaliacoes         = $row[7];
    $status_negocio           = $row[8];
    $tipo_principal           = $row[9];
    $tipo_principal_descricao = $row[10];
    $tipos                    = $row[11];
    $google_maps_url          = $row[12];
    $latitude                 = $row[13];
    $longitude                = $row[14];

    if ($stmt->execute()) {
        $inseridos++;
    } else {
        $erros++;
    }
}

fclose($handle);
$stmt->close();
$conn->close();

@unlink($csvFile);

echo "<h2>Importação concluída!</h2>";
echo "<p>Registros inseridos: <strong style='color:green'>$inseridos</strong></p>";
if ($erros > 0) echo "<p>Erros: <strong style='color:red'>$erros</strong></p>";
echo "<p><a href='crm_empresas.php' style='font-size:1.1rem'>Ir para o CRM &rarr;</a></p>";
