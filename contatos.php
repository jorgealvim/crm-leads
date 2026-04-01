<?php
// contatos.php - API básica de contatos para CRM
header('Content-Type: application/json');

// Conexão com o banco de dados (ajuste conforme necessário)
$host = 'localhost';
$db = 'crm_empresas';
$user = 'root';
$pass = '';
$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(['error' => 'Erro de conexão com o banco de dados']);
    exit;
}

$conn->set_charset('utf8mb4');

// Garante estrutura mínima para a API funcionar
$conn->query("CREATE TABLE IF NOT EXISTS contatos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(255) NOT NULL,
    email VARCHAR(255) NULL,
    telefone VARCHAR(100) NULL,
    cargo VARCHAR(255) NULL,
    empresa_id VARCHAR(255) NULL,
    observacoes TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)");

// Função para obter dados do corpo da requisição
function getRequestData() {
    return json_decode(file_get_contents('php://input'), true);
}

$method = $_SERVER['REQUEST_METHOD'];
$id = isset($_GET['id']) ? intval($_GET['id']) : null;

switch ($method) {
    case 'GET':
        if ($id) {
            // Buscar contato específico
            $stmt = $conn->prepare('SELECT * FROM contatos WHERE id = ?');
            if (!$stmt) {
                http_response_code(500);
                echo json_encode(['error' => 'Erro ao preparar consulta']);
                break;
            }
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $contato = $result->fetch_assoc();
            if ($contato) {
                echo json_encode($contato);
            } else {
                http_response_code(404);
                echo json_encode(['error' => 'Contato não encontrado']);
            }
        } else {
            // Listar todos os contatos
            $result = $conn->query('SELECT * FROM contatos');
            if (!$result) {
                http_response_code(500);
                echo json_encode(['error' => 'Erro ao listar contatos']);
                break;
            }
            $contatos = $result->fetch_all(MYSQLI_ASSOC);
            echo json_encode($contatos);
        }
        break;
    case 'POST':
        $data = getRequestData();
        $stmt = $conn->prepare('INSERT INTO contatos (nome, email, telefone, cargo, empresa_id, observacoes) VALUES (?, ?, ?, ?, ?, ?)');
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao preparar inserção']);
            break;
        }
        $stmt->bind_param('ssssss', $data['nome'], $data['email'], $data['telefone'], $data['cargo'], $data['empresa_id'], $data['observacoes']);
        if ($stmt->execute()) {
            echo json_encode(['id' => $stmt->insert_id]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Erro ao criar contato']);
        }
        break;
    case 'PUT':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID do contato não informado']);
            break;
        }
        $data = getRequestData();
        $stmt = $conn->prepare('UPDATE contatos SET nome=?, email=?, telefone=?, cargo=?, empresa_id=?, observacoes=? WHERE id=?');
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao preparar atualização']);
            break;
        }
        $stmt->bind_param('ssssssi', $data['nome'], $data['email'], $data['telefone'], $data['cargo'], $data['empresa_id'], $data['observacoes'], $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Erro ao atualizar contato']);
        }
        break;
    case 'DELETE':
        if (!$id) {
            http_response_code(400);
            echo json_encode(['error' => 'ID do contato não informado']);
            break;
        }
        $stmt = $conn->prepare('DELETE FROM contatos WHERE id=?');
        if (!$stmt) {
            http_response_code(500);
            echo json_encode(['error' => 'Erro ao preparar remoção']);
            break;
        }
        $stmt->bind_param('i', $id);
        if ($stmt->execute()) {
            echo json_encode(['success' => true]);
        } else {
            http_response_code(400);
            echo json_encode(['error' => 'Erro ao remover contato']);
        }
        break;
    default:
        http_response_code(405);
        echo json_encode(['error' => 'Método não permitido']);
}

$conn->close();
