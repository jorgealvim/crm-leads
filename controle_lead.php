<?php
// Recebe parâmetros

$id = isset($_GET['id']) ? htmlspecialchars($_GET['id']) : '';
$nome = isset($_GET['nome']) ? htmlspecialchars($_GET['nome']) : '';
$endereco_lead = '';
$email_lead_salvo = '';
$proximo_contato_salvo = '';

// Buscar campanha salva para o lead
$campanha_nome_salva = '';
$campanha_msg_salva = '';
$observacoes_salvas = '';
if ($id !== '' && $nome !== '') {
    $conn = new mysqli('localhost', 'root', '', 'crm_empresas');
    if (!$conn->connect_error) {
        $conn->set_charset('utf8mb4');
        // Garante que as tabelas existem
        $conn->query("CREATE TABLE IF NOT EXISTS campanhas_leads (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lead_id VARCHAR(255),
            lead_nome VARCHAR(255),
            campanha_nome VARCHAR(255),
            campanha_msg TEXT,
            observacoes TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $conn->query("ALTER TABLE campanhas_leads ADD COLUMN IF NOT EXISTS observacoes TEXT NULL");
        $conn->query("CREATE TABLE IF NOT EXISTS lead_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lead_id VARCHAR(255),
            lead_nome VARCHAR(255),
            data_log DATE,
            hora_log TIME,
            acao TEXT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        )");
        $conn->query("CREATE TABLE IF NOT EXISTS leads_meta (
            id INT AUTO_INCREMENT PRIMARY KEY,
            lead_id VARCHAR(255) NOT NULL,
            lead_nome VARCHAR(255) NOT NULL,
            email_lead VARCHAR(255) NULL,
            etapa VARCHAR(40) NOT NULL DEFAULT 'Novo',
            proximo_contato DATETIME NULL,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_lead_id (lead_id)
        )");
        // Buscar endereço do lead
        $sql_end = "SELECT endereco FROM empresas_deduplicadas WHERE place_id = ? OR nome = ? LIMIT 1";
        $stmt_end = $conn->prepare($sql_end);
        if ($stmt_end) {
            $stmt_end->bind_param('ss', $id, $nome);
            $stmt_end->execute();
            $stmt_end->bind_result($endereco_lead);
            $stmt_end->fetch();
            $stmt_end->close();
        }

        $sql = "SELECT campanha_nome, campanha_msg, observacoes FROM campanhas_leads WHERE lead_id = ? AND lead_nome = ? ORDER BY id DESC LIMIT 1";
        $stmt = $conn->prepare($sql);
        if ($stmt) {
            $stmt->bind_param('ss', $id, $nome);
            $stmt->execute();
            $stmt->bind_result($campanha_nome_salva, $campanha_msg_salva, $observacoes_salvas);
            $stmt->fetch();
            $stmt->close();
        }
        // Buscar histórico de ações
        $log_salvo = [];
        $sql2 = "SELECT data_log, hora_log, acao FROM lead_logs WHERE lead_id = ? AND lead_nome = ? ORDER BY id DESC";
        $stmt2 = $conn->prepare($sql2);
        if ($stmt2) {
            $stmt2->bind_param('ss', $id, $nome);
            $stmt2->execute();
            $stmt2->bind_result($data_log, $hora_log, $acao_log);
            while ($stmt2->fetch()) {
                $log_salvo[] = ["data" => $data_log, "hora" => $hora_log, "acao" => $acao_log];
            }
            $stmt2->close();
        }

        $stmt_meta = $conn->prepare("SELECT email_lead, proximo_contato FROM leads_meta WHERE lead_id = ? LIMIT 1");
        if ($stmt_meta) {
            $stmt_meta->bind_param('s', $id);
            $stmt_meta->execute();
            $stmt_meta->bind_result($email_lead_salvo, $proximo_contato_salvo);
            $stmt_meta->fetch();
            $stmt_meta->close();
        }
        $conn->close();
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_meta_lead'])) {
    $emailLead = isset($_POST['email_lead']) ? trim($_POST['email_lead']) : '';
    $proximoContato = isset($_POST['proximo_contato']) ? trim($_POST['proximo_contato']) : '';
    $emailValido = $emailLead === '' || filter_var($emailLead, FILTER_VALIDATE_EMAIL);

    if ($emailValido && $id !== '' && $nome !== '') {
        $conn = new mysqli('localhost', 'root', '', 'crm_empresas');
        if (!$conn->connect_error) {
            $conn->set_charset('utf8mb4');
            $conn->query("CREATE TABLE IF NOT EXISTS leads_meta (
                id INT AUTO_INCREMENT PRIMARY KEY,
                lead_id VARCHAR(255) NOT NULL,
                lead_nome VARCHAR(255) NOT NULL,
                email_lead VARCHAR(255) NULL,
                etapa VARCHAR(40) NOT NULL DEFAULT 'Novo',
                proximo_contato DATETIME NULL,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uq_lead_id (lead_id)
            )");

            $proximoContatoDb = $proximoContato !== '' ? str_replace('T', ' ', $proximoContato) . ':00' : null;
            $stmtMetaSave = $conn->prepare("INSERT INTO leads_meta (lead_id, lead_nome, email_lead, proximo_contato) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE lead_nome = VALUES(lead_nome), email_lead = VALUES(email_lead), proximo_contato = VALUES(proximo_contato)");
            if ($stmtMetaSave) {
                $stmtMetaSave->bind_param('ssss', $id, $nome, $emailLead, $proximoContatoDb);
                $stmtMetaSave->execute();
                $stmtMetaSave->close();
                $email_lead_salvo = $emailLead;
                $proximo_contato_salvo = $proximoContatoDb;
            }
            $conn->close();
        }
    }
}

// Salvar campanha no banco
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_campanha'])) {
    $campanha_nome = isset($_POST['campanha_nome']) ? $_POST['campanha_nome'] : '';
    $campanha_msg = isset($_POST['campanha_msg']) ? $_POST['campanha_msg'] : '';
    $observacoes = isset($_POST['observacoes']) ? $_POST['observacoes'] : '';
    $conn = new mysqli('localhost', 'root', '', 'crm_empresas');
    if ($conn->connect_error) {
        die('<div style="color:red">Erro ao conectar ao banco: ' . $conn->connect_error . '</div>');
    }
    // Cria coluna observacoes se não existir
    $conn->query("ALTER TABLE campanhas_leads ADD COLUMN observacoes TEXT NULL");
    // Cria tabela se não existir
    $conn->query("CREATE TABLE IF NOT EXISTS campanhas_leads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lead_id VARCHAR(255),
        lead_nome VARCHAR(255),
        campanha_nome VARCHAR(255),
        campanha_msg TEXT,
        observacoes TEXT,
        data_cadastro DATETIME DEFAULT CURRENT_TIMESTAMP
    )");
    $stmt = $conn->prepare("INSERT INTO campanhas_leads (lead_id, lead_nome, campanha_nome, campanha_msg, observacoes) VALUES (?, ?, ?, ?, ?)");
    $stmt->bind_param('sssss', $id, $nome, $campanha_nome, $campanha_msg, $observacoes);
    $stmt->execute();
    $stmt->close();
    $conn->close();
    echo '<div style="color:green;text-align:center;margin-bottom:10px;">Campanha salva com sucesso no banco de dados!</div>';
}

// Salvar log no banco
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['log_json'])) {
    $log_json = $_POST['log_json'];
    $log = json_decode($log_json, true);
    $campanha_nome = isset($_POST['campanha_nome']) ? $_POST['campanha_nome'] : '';
    $campanha_msg = isset($_POST['campanha_msg']) ? $_POST['campanha_msg'] : '';
    $conn = new mysqli('localhost', 'root', '', 'crm_empresas');
    if ($conn->connect_error) {
        die('<div style="color:red">Erro ao conectar ao banco: ' . $conn->connect_error . '</div>');
    }
    // Cria tabela se não existir
    $conn->query("CREATE TABLE IF NOT EXISTS lead_logs (
        id INT AUTO_INCREMENT PRIMARY KEY,
        lead_id VARCHAR(255),
        lead_nome VARCHAR(255),
        campanha_nome VARCHAR(255),
        campanha_msg TEXT,
        data_log DATE,
        hora_log TIME,
        acao VARCHAR(255)
    )");
    $stmt = $conn->prepare("INSERT INTO lead_logs (lead_id, lead_nome, campanha_nome, campanha_msg, data_log, hora_log, acao) VALUES (?, ?, ?, ?, ?, ?, ?)");
    foreach ($log as $linha) {
        $stmt->bind_param('sssssss', $id, $nome, $campanha_nome, $campanha_msg, $linha['data'], $linha['hora'], $linha['acao']);
        $stmt->execute();
    }
    $stmt->close();
    $conn->close();
    echo '<div style="color:green;text-align:center;margin-bottom:10px;">Log salvo com sucesso no banco de dados!</div>';
}
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>Controle do Lead - <?php echo $nome; ?></title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f4f6f8; margin: 0; padding: 0; }
        .container { max-width: 700px; margin: 40px auto; background: #fff; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.08); padding: 32px 24px; }
        h2 { color: #2d3e50; text-align: center; }
        .lead-info { margin-bottom: 24px; text-align: center; }
        .lead-info strong { color: #1565c0; }
        .campanha-box { background: #f7f9fa; border: 2px solid #2d3e50; border-radius: 8px; padding: 18px 12px 12px 12px; margin-bottom: 18px; }
        .campanha-panel input, .campanha-panel textarea {
            width: 90%;
            padding: 8px 10px;
            margin-bottom: 8px;
            border: 1.5px solid #b0bec5;
            border-radius: 5px;
            font-size: 1rem;
            resize: vertical;
        }
        .campanha-panel label { display: block; font-weight: bold; color: #2d3e50; margin-bottom: 2px; text-align: left; margin-left: 5%; }
        .campanha-panel .btn-campanha {
            display: block;
            margin: 10px auto 0 auto;
            padding: 8px 24px;
            background: #2d3e50;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.2s;
        }
        .campanha-panel .btn-campanha:hover { background: #43a047; }
        .actions { display: flex; flex-wrap: wrap; gap: 12px; justify-content: center; margin-bottom: 18px; }
        .actions button, .actions a { padding: 10px 18px; background: #2d3e50; color: #fff; border: none; border-radius: 5px; font-size: 1rem; cursor: pointer; transition: background 0.2s; text-decoration: none; outline: none; }
        .actions button.active, .actions button:active { background: #43a047 !important; color: #fff; }
        .actions button:hover, .actions a:hover { background: #1565c0; }
        .status-panel { margin-top: 28px; text-align: center; }
        .status-panel label { margin-right: 10px; font-weight: bold; }
        .status-panel select { padding: 6px 12px; font-size: 1rem; }
        .log-table { margin: 28px auto 0 auto; max-width: 600px; border-collapse: collapse; width: 100%; background: #f7f9fa; }
        .log-table th, .log-table td { border: 1px solid #b0bec5; padding: 8px 10px; text-align: center; }
        .log-table th { background: #2d3e50; color: #fff; }
        .save-btn {
            display: block;
            margin: 18px auto 0 auto;
            padding: 10px 28px;
            background: #43a047;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 1.1rem;
            cursor: pointer;
            font-weight: bold;
            transition: background 0.2s;
        }
        .save-btn:hover { background: #2d3e50; }
        .log-title { text-align:center; color:#2d3e50; font-weight:bold; margin-top:30px; }
    </style>
</head>
<body>
<div class="container">
    <a href="crm_empresas.php" style="display:inline-block;margin-bottom:18px;padding:8px 18px;background:#2d3e50;color:#fff;border-radius:5px;text-decoration:none;font-weight:bold;font-size:1rem;">&larr; Voltar</a>
    <h2>Controle do Lead</h2>
    <div class="lead-info">
        <div><strong>ID:</strong> <?php echo $id; ?></div>
        <div><strong>Nome:</strong> <?php echo $nome; ?></div>
        <?php if ($endereco_lead): ?>
        <div><strong>Endereço:</strong> <?php echo htmlspecialchars($endereco_lead); ?>
            <a href="https://www.google.com/maps/search/?api=1&query=<?php echo urlencode($endereco_lead); ?>" target="_blank" style="margin-left:10px;color:#1565c0;text-decoration:underline;font-size:0.95rem;">Abrir no Google Maps</a>
        </div>
        <div style="margin:18px 0; text-align:center;">
            <iframe width="100%" height="300" style="border:0;border-radius:8px;" loading="lazy" allowfullscreen referrerpolicy="no-referrer-when-downgrade"
                src="https://www.google.com/maps?q=<?php echo urlencode($endereco_lead); ?>&output=embed">
            </iframe>
        </div>
        <?php endif; ?>
    </div>
    <div class="campanha-box">
        <form class="campanha-panel" method="post" style="margin-bottom:0;">
            <label for="campanha_nome">Nome da Campanha:</label>
            <input type="text" name="campanha_nome" id="campanha_nome" maxlength="255" placeholder="Digite o nome da campanha" required value="<?php echo htmlspecialchars($campanha_nome_salva); ?>">
            <label for="campanha_msg">Mensagem da Campanha:</label>
            <textarea name="campanha_msg" id="campanha_msg" rows="3" maxlength="1000" placeholder="Digite a mensagem da campanha" required><?php echo htmlspecialchars($campanha_msg_salva); ?></textarea>
            <button type="submit" class="btn-campanha">Salvar Campanha</button>
            <label for="observacoes">Observações:</label>
            <textarea name="observacoes" id="observacoes" rows="2" maxlength="1000" placeholder="Digite observações relevantes sobre o lead"><?php echo htmlspecialchars($observacoes_salvas); ?></textarea>
        </form>
    </div>
    <!-- Box de envio de e-mail -->
    <div class="campanha-box">
        <h3 style="margin-top:0;">Enviar E-mail ao Lead</h3>
        <form method="post" style="margin-bottom:0;" autocomplete="off">
            <input type="hidden" name="enviar_email" value="1">
            <label for="email_destino">E-mail do Lead:</label>
            <input type="email" name="email_destino" id="email_destino" maxlength="255" placeholder="Digite o e-mail do lead" value="<?php echo htmlspecialchars($email_lead_salvo); ?>" style="width:90%;padding:8px 10px;margin-bottom:8px;border:1.5px solid #b0bec5;border-radius:5px;font-size:1rem;" required>
            <label for="assunto_email">Assunto:</label>
            <input type="text" name="assunto_email" id="assunto_email" maxlength="255" placeholder="Assunto do e-mail" style="width:90%;padding:8px 10px;margin-bottom:8px;border:1.5px solid #b0bec5;border-radius:5px;font-size:1rem;" required>
            <label for="mensagem_email">Mensagem:</label>
            <textarea name="mensagem_email" id="mensagem_email" rows="4" maxlength="2000" placeholder="Digite a mensagem" style="width:90%;padding:8px 10px;margin-bottom:8px;border:1.5px solid #b0bec5;border-radius:5px;font-size:1rem;resize:vertical;" required></textarea>
            <button type="submit" class="btn-campanha">Enviar E-mail</button>
        </form>
        <?php
        // Envio de e-mail e registro no histórico
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enviar_email'])) {
            $email_destino = isset($_POST['email_destino']) ? $_POST['email_destino'] : '';
            $assunto_email = isset($_POST['assunto_email']) ? $_POST['assunto_email'] : '';
            $mensagem_email = isset($_POST['mensagem_email']) ? $_POST['mensagem_email'] : '';
            if ($email_destino !== '' && filter_var($email_destino, FILTER_VALIDATE_EMAIL)) {
                $email_lead_salvo = $email_destino;
            }
            $enviado = false;
            if (filter_var($email_destino, FILTER_VALIDATE_EMAIL)) {
                // === CONFIGURE AQUI ===
                $smtp_usuario = 'seugmail@gmail.com';   // seu e-mail Gmail
                $smtp_senha   = 'sua_senha_de_app';     // Senha de App do Google (não a senha normal)
                // ======================
                require_once __DIR__ . '/vendor/autoload.php';
                $mail = new PHPMailer\PHPMailer\PHPMailer(true);
                $enviado = false;
                try {
                    $mail->isSMTP();
                    $mail->Host       = 'smtp.gmail.com';
                    $mail->SMTPAuth   = true;
                    $mail->Username   = $smtp_usuario;
                    $mail->Password   = $smtp_senha;
                    $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                    $mail->Port       = 587;
                    $mail->CharSet    = 'UTF-8';
                    $mail->setFrom($smtp_usuario, 'CRM Empresas');
                    $mail->addAddress($email_destino);
                    $mail->Subject = $assunto_email;
                    $mail->Body    = $mensagem_email;
                    $mail->isHTML(false);
                    $mail->send();
                    $enviado = true;
                } catch (Exception $e) {
                    $enviado = false;
                }
                // Salvar no histórico de e-mails
                $conn = new mysqli('localhost', 'root', '', 'crm_empresas');
                if (!$conn->connect_error) {
                    $conn->query("CREATE TABLE IF NOT EXISTS emails_leads (id INT AUTO_INCREMENT PRIMARY KEY, lead_id VARCHAR(255), lead_nome VARCHAR(255), email_destino VARCHAR(255), assunto VARCHAR(255), mensagem TEXT, data_envio DATETIME DEFAULT CURRENT_TIMESTAMP)");
                    $stmt = $conn->prepare("INSERT INTO emails_leads (lead_id, lead_nome, email_destino, assunto, mensagem) VALUES (?, ?, ?, ?, ?)");
                    $stmt->bind_param('sssss', $id, $nome, $email_destino, $assunto_email, $mensagem_email);
                    $stmt->execute();
                    $stmt->close();
                    $conn->close();
                }
            }
            echo '<div style="margin-top:10px;font-weight:bold;color:' . ($enviado ? '#43a047' : 'red') . ';">' . ($enviado ? 'E-mail enviado e registrado com sucesso!' : 'Erro ao enviar e-mail.') . '</div>';
        }
        // Exibir histórico de e-mails enviados
        $conn = new mysqli('localhost', 'root', '', 'crm_empresas');
        if (!$conn->connect_error) {
            // Garante que a tabela existe antes de consultar
            $conn->query("CREATE TABLE IF NOT EXISTS emails_leads (id INT AUTO_INCREMENT PRIMARY KEY, lead_id VARCHAR(255), lead_nome VARCHAR(255), email_destino VARCHAR(255), assunto VARCHAR(255), mensagem TEXT, data_envio DATETIME DEFAULT CURRENT_TIMESTAMP)");
            $emails = [];
            $sql = "SELECT email_destino, assunto, mensagem, data_envio FROM emails_leads WHERE lead_id = '" . $conn->real_escape_string($id) . "' AND lead_nome = '" . $conn->real_escape_string($nome) . "' ORDER BY data_envio DESC LIMIT 10";
            $res = $conn->query($sql);
            if ($res && $res->num_rows > 0) {
                echo '<div style="margin-top:18px;font-weight:bold;color:#2d3e50;">Histórico de E-mails Enviados</div>';
                echo '<table class="log-table" style="margin-top:8px;"><thead><tr><th>Data</th><th>Para</th><th>Assunto</th><th>Mensagem</th></tr></thead><tbody>';
                while ($row = $res->fetch_assoc()) {
                    echo '<tr><td>' . htmlspecialchars($row['data_envio']) . '</td><td>' . htmlspecialchars($row['email_destino']) . '</td><td>' . htmlspecialchars($row['assunto']) . '</td><td>' . nl2br(htmlspecialchars($row['mensagem'])) . '</td></tr>';
                }
                echo '</tbody></table>';
            }
            $conn->close();
        }
        ?>

        <form method="post" style="margin-top:14px; border-top:1px solid #d4dbe5; padding-top:12px;" autocomplete="off">
            <input type="hidden" name="salvar_meta_lead" value="1">
            <label for="email_lead">E-mail padrão do lead:</label>
            <input type="email" name="email_lead" id="email_lead" maxlength="255" placeholder="email@empresa.com" value="<?php echo htmlspecialchars($email_lead_salvo); ?>" style="width:90%;padding:8px 10px;margin-bottom:8px;border:1.5px solid #b0bec5;border-radius:5px;font-size:1rem;">
            <label for="proximo_contato">Próximo follow-up:</label>
            <input type="datetime-local" name="proximo_contato" id="proximo_contato" value="<?php echo $proximo_contato_salvo ? date('Y-m-d\\TH:i', strtotime($proximo_contato_salvo)) : ''; ?>" style="width:90%;padding:8px 10px;margin-bottom:8px;border:1.5px solid #b0bec5;border-radius:5px;font-size:1rem;">
            <button type="submit" class="btn-campanha">Salvar dados do lead</button>
        </form>
    </div>
    <form id="logForm" method="post">
        <div class="actions">
            <a href="https://wa.me/?text=<?php echo rawurlencode('Olá ' . $nome . ', tudo bem? Aqui é do CRM e estou entrando em contato sobre uma oportunidade.'); ?>" target="_blank" id="btn-whatsapp">Enviar WhatsApp</a>
            <button type="button" onclick="marcarAcao(this, 'Mensagem Enviada')">Mensagem Enviada</button>
            <button type="button" onclick="marcarAcao(this, 'Respondido')">Respondido</button>
            <button type="button" onclick="marcarAcao(this, 'Lead Quente')">Lead Quente</button>
            <button type="button" onclick="marcarAcao(this, 'Marcou Visita')">Marcou Visita</button>
            <button type="button" onclick="marcarAcao(this, 'Fez Propostas')">Fez Propostas</button>
            <button type="button" onclick="marcarAcao(this, 'Assinar Contrato')">Assinar Contrato</button>
            <button type="button" onclick="marcarAcao(this, 'Assinar Escritura')">Assinar Escritura</button>
            <button type="button" onclick="marcarAcao(this, 'Registro Entregue')">Registro Entregue</button>
        </div>
        <div class="status-panel">
            <label for="status">Status do Lead:</label>
            <select id="status" onchange="marcarAcao(this, 'Status: ' + this.options[this.selectedIndex].text)">
                <option value="novo">Novo</option>
                <option value="mensagem_enviada">Mensagem Enviada</option>
                <option value="respondido">Respondido</option>
                <option value="quente">Lead Quente</option>
                <option value="visita">Marcou Visita</option>
                <option value="proposta">Fez Propostas</option>
                <option value="contrato">Assinar Contrato</option>
                <option value="escritura">Assinar Escritura</option>
                <option value="registro">Registro Entregue</option>
            </select>
        </div>
        <div class="log-title">Histórico de Ações Salvas</div>
        <table class="log-table" id="logTableSalvo" <?php if (empty($log_salvo)) echo 'style="display:none;"'; ?> >
            <thead>
                <tr><th>Data</th><th>Hora</th><th>Ação</th></tr>
            </thead>
            <tbody>
            <?php if (!empty($log_salvo)) {
                foreach ($log_salvo as $linha) {
                    echo '<tr><td>' . htmlspecialchars($linha['data']) . '</td><td>' . htmlspecialchars($linha['hora']) . '</td><td>' . htmlspecialchars($linha['acao']) . '</td></tr>';
                }
            } ?>
            </tbody>
        </table>
        <div class="log-title" style="margin-top:18px;">Novo Histórico (não salvo)</div>
        <table class="log-table" id="logTable" style="display:none;">
            <thead>
                <tr><th>Data</th><th>Hora</th><th>Ação</th></tr>
            </thead>
            <tbody></tbody>
        </table>
        <input type="hidden" name="log_json" id="log_json">
        <button type="submit" class="save-btn" style="display:none;">Salvar Histórico</button>
    </form>
</div>
<script>
var log = [];
function marcarAcao(btn, acao) {
    // Marca visualmente o botão
    if (btn.tagName === 'BUTTON') {
        var botoes = document.querySelectorAll('.actions button');
        botoes.forEach(function(b){ b.classList.remove('active'); });
        btn.classList.add('active');
    }
    // Adiciona log na tabela
    var now = new Date();
    var data = now.toLocaleDateString();
    var hora = now.toLocaleTimeString();
    log.push({data: data, hora: hora, acao: acao});
    var logTable = document.getElementById('logTable');
    var tbody = logTable.querySelector('tbody');
    var tr = document.createElement('tr');
    tr.innerHTML = '<td>' + data + '</td><td>' + hora + '</td><td>' + acao + '</td>';
    tbody.appendChild(tr);
    logTable.style.display = '';
    document.querySelector('.save-btn').style.display = '';
}
// Ao enviar, salva o log em JSON
var logForm = document.getElementById('logForm');
logForm.onsubmit = function(e) {
    document.getElementById('log_json').value = JSON.stringify(log);
};
</script>
</body>
</html>
