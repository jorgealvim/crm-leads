<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$conn = new mysqli('localhost', 'root', '', 'crm_empresas');
if ($conn->connect_error) {
    die("<h2 style='color:red'>Erro de conexao: " . htmlspecialchars($conn->connect_error) . "</h2>");
}
$conn->set_charset('utf8mb4');

// Metadados extras por lead (email, etapa, follow-up)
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

$etapasValidas = ['Novo', 'Contatado', 'Proposta', 'Fechado', 'Perdido'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['atualizar_etapa'])) {
    $leadId = isset($_POST['lead_id']) ? trim($_POST['lead_id']) : '';
    $leadNome = isset($_POST['lead_nome']) ? trim($_POST['lead_nome']) : '';
    $etapa = isset($_POST['etapa']) ? trim($_POST['etapa']) : 'Novo';
    if (!in_array($etapa, $etapasValidas, true)) {
        $etapa = 'Novo';
    }

    $stmt = $conn->prepare("INSERT INTO leads_meta (lead_id, lead_nome, etapa) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE lead_nome = VALUES(lead_nome), etapa = VALUES(etapa)");
    if ($stmt) {
        $stmt->bind_param('sss', $leadId, $leadNome, $etapa);
        $stmt->execute();
        $stmt->close();
    }
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
        echo 'OK';
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['salvar_followup'])) {
    $leadId = isset($_POST['lead_id']) ? trim($_POST['lead_id']) : '';
    $leadNome = isset($_POST['lead_nome']) ? trim($_POST['lead_nome']) : '';
    $proximoContato = isset($_POST['proximo_contato']) && $_POST['proximo_contato'] !== '' ? $_POST['proximo_contato'] : null;

    $stmt = $conn->prepare("INSERT INTO leads_meta (lead_id, lead_nome, proximo_contato) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE lead_nome = VALUES(lead_nome), proximo_contato = VALUES(proximo_contato)");
    if ($stmt) {
        $stmt->bind_param('sss', $leadId, $leadNome, $proximoContato);
        $stmt->execute();
        $stmt->close();
    }
}

$busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';
$filtroTipo = isset($_GET['tipo']) ? trim($_GET['tipo']) : '';
$filtroStatus = isset($_GET['status']) ? trim($_GET['status']) : '';
$filtroEtapa = isset($_GET['etapa']) ? trim($_GET['etapa']) : '';
$filtroFollowup = isset($_GET['followup']) ? trim($_GET['followup']) : '';
$exportar = isset($_GET['exportar']) && $_GET['exportar'] === '1';

$where = [];

if ($busca !== '') {
    $esc = $conn->real_escape_string($busca);
    $where[] = "(e.place_id LIKE '%$esc%' OR e.nome LIKE '%$esc%' OR e.endereco LIKE '%$esc%' OR e.telefone LIKE '%$esc%' OR e.website LIKE '%$esc%' OR m.email_lead LIKE '%$esc%')";
}
if ($filtroTipo !== '') {
    $esc = $conn->real_escape_string($filtroTipo);
    $where[] = "e.tipo_principal = '$esc'";
}
if ($filtroStatus !== '') {
    $esc = $conn->real_escape_string($filtroStatus);
    $where[] = "e.status_negocio = '$esc'";
}
if ($filtroEtapa !== '') {
    $esc = $conn->real_escape_string($filtroEtapa);
    $where[] = "COALESCE(m.etapa, 'Novo') = '$esc'";
}
if ($filtroFollowup === 'hoje') {
    $where[] = "DATE(m.proximo_contato) = CURDATE()";
}
if ($filtroFollowup === 'atrasado') {
    $where[] = "m.proximo_contato IS NOT NULL AND m.proximo_contato < NOW()";
}

$whereSql = count($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

$sqlDados = "SELECT e.place_id, e.nome, e.endereco, e.telefone, e.telefone_internacional, e.website, e.rating, e.total_avaliacoes,
                    e.status_negocio, e.tipo_principal, e.google_maps_url, e.latitude, e.longitude,
                    COALESCE(m.email_lead, '') AS email_lead,
                    COALESCE(m.etapa, 'Novo') AS etapa,
                    m.proximo_contato
             FROM empresas_deduplicadas e
             LEFT JOIN leads_meta m ON m.lead_id = e.place_id
             $whereSql
             ORDER BY e.nome ASC";

$result = $conn->query($sqlDados);
if (!$result) {
    die("<h2 style='color:red'>Erro na consulta: " . htmlspecialchars($conn->error) . "</h2>");
}

$rows = [];
while ($r = $result->fetch_assoc()) {
    $rows[] = $r;
}

if ($exportar) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=crm_filtrado.csv');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['place_id', 'nome', 'endereco', 'telefone', 'website', 'email_lead', 'etapa', 'proximo_contato', 'tipo_principal', 'status_negocio']);
    foreach ($rows as $r) {
        fputcsv($out, [
            $r['place_id'], $r['nome'], $r['endereco'], $r['telefone'], $r['website'], $r['email_lead'], $r['etapa'], $r['proximo_contato'], $r['tipo_principal'], $r['status_negocio']
        ]);
    }
    fclose($out);
    exit;
}

$totalLeads = count($rows);
$totaisEtapa = ['Novo' => 0, 'Contatado' => 0, 'Proposta' => 0, 'Fechado' => 0, 'Perdido' => 0];
$followupHoje = 0;
$followupAtrasado = 0;
$kanban = ['Novo' => [], 'Contatado' => [], 'Proposta' => [], 'Fechado' => [], 'Perdido' => []];

foreach ($rows as $r) {
    $e = $r['etapa'];
    if (!isset($totaisEtapa[$e])) {
        $e = 'Novo';
    }
    $totaisEtapa[$e]++;
    $kanban[$e][] = $r;

    if (!empty($r['proximo_contato'])) {
        if (substr($r['proximo_contato'], 0, 10) === date('Y-m-d')) {
            $followupHoje++;
        }
        if (strtotime($r['proximo_contato']) < time()) {
            $followupAtrasado++;
        }
    }
}

$tipos = [];
$statuses = [];
$qr = $conn->query("SELECT DISTINCT tipo_principal FROM empresas_deduplicadas WHERE tipo_principal IS NOT NULL AND tipo_principal <> '' ORDER BY tipo_principal");
while ($qr && $d = $qr->fetch_assoc()) { $tipos[] = $d['tipo_principal']; }
$qs = $conn->query("SELECT DISTINCT status_negocio FROM empresas_deduplicadas WHERE status_negocio IS NOT NULL AND status_negocio <> '' ORDER BY status_negocio");
while ($qs && $d = $qs->fetch_assoc()) { $statuses[] = $d['status_negocio']; }

$relatorio = [];
$qrLog = $conn->query("SELECT data_log AS dia, COUNT(*) AS total FROM lead_logs GROUP BY data_log ORDER BY data_log DESC LIMIT 7");
while ($qrLog && $d = $qrLog->fetch_assoc()) { $relatorio[] = $d; }

function h($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>CRM Empresas</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; background: #f3f6fb; margin: 0; color: #243447; }
        .container { max-width: 1400px; margin: 24px auto; padding: 0 16px 32px 16px; }
        .head { display: flex; justify-content: space-between; align-items: center; gap: 12px; flex-wrap: wrap; margin-bottom: 16px; }
        h1 { margin: 0; font-size: 1.6rem; }
        .cards { display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 10px; margin-bottom: 14px; }
        .card { background: #fff; border: 1px solid #d9e1eb; border-radius: 10px; padding: 12px; }
        .card .t { color: #5b6b7d; font-size: .9rem; }
        .card .n { font-size: 1.5rem; font-weight: bold; margin-top: 4px; }
        form.filters { background: #fff; border: 1px solid #d9e1eb; border-radius: 10px; padding: 12px; display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 8px; margin-bottom: 14px; }
        input, select, button { border: 1px solid #c8d4e3; border-radius: 6px; padding: 8px; font-size: .95rem; }
        button { background: #0f4c81; color: #fff; border: none; cursor: pointer; }
        button:hover { background: #123a5c; }
        .table-wrap { overflow: auto; background: #fff; border: 1px solid #d9e1eb; border-radius: 10px; margin-bottom: 18px; }
        table { width: 100%; border-collapse: collapse; min-width: 1100px; }
        th, td { border-bottom: 1px solid #e5ecf3; padding: 8px; text-align: left; vertical-align: top; }
        th { position: sticky; top: 0; background: #eef4fb; }
        .kanban { display: grid; grid-template-columns: repeat(5, minmax(210px, 1fr)); gap: 8px; overflow: auto; margin-bottom: 18px; }
        .col { background: #fff; border: 1px solid #d9e1eb; border-radius: 10px; min-height: 220px; padding: 8px; }
        .col h3 { margin: 4px 0 10px 0; font-size: 1rem; }
        .item { background: #f8fbff; border: 1px solid #d8e6f5; border-radius: 8px; margin-bottom: 8px; padding: 8px; cursor: grab; }
        .item .nm { font-weight: bold; font-size: .92rem; }
        .item .sub { font-size: .8rem; color: #5b6b7d; }
        .report { background: #fff; border: 1px solid #d9e1eb; border-radius: 10px; padding: 10px; }
        .pill { display: inline-block; padding: 2px 8px; border-radius: 999px; font-size: .78rem; background: #eef4fb; color: #0f4c81; }
        .danger { color: #b00020; font-weight: bold; }
        @media (max-width: 900px) { .kanban { grid-template-columns: repeat(1, minmax(210px, 1fr)); } }
    </style>
</head>
<body>
<div class="container">
    <div class="head">
        <h1>CRM de Leads</h1>
        <div><a href="index.php" style="text-decoration:none;color:#0f4c81;">Voltar</a></div>
    </div>

    <div class="cards">
        <div class="card"><div class="t">Total de leads</div><div class="n"><?php echo $totalLeads; ?></div></div>
        <div class="card"><div class="t">Follow-up hoje</div><div class="n"><?php echo $followupHoje; ?></div></div>
        <div class="card"><div class="t">Follow-up atrasado</div><div class="n"><?php echo $followupAtrasado; ?></div></div>
        <div class="card"><div class="t">Fechados</div><div class="n"><?php echo $totaisEtapa['Fechado']; ?></div></div>
        <div class="card"><div class="t">Perdidos</div><div class="n"><?php echo $totaisEtapa['Perdido']; ?></div></div>
    </div>

    <form class="filters" method="get" action="">
        <input type="text" name="busca" placeholder="Busca geral" value="<?php echo h($busca); ?>">
        <select name="tipo">
            <option value="">Tipo principal</option>
            <?php foreach ($tipos as $t): ?>
                <option value="<?php echo h($t); ?>" <?php echo $filtroTipo === $t ? 'selected' : ''; ?>><?php echo h($t); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="status">
            <option value="">Status negocio</option>
            <?php foreach ($statuses as $s): ?>
                <option value="<?php echo h($s); ?>" <?php echo $filtroStatus === $s ? 'selected' : ''; ?>><?php echo h($s); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="etapa">
            <option value="">Etapa</option>
            <?php foreach ($etapasValidas as $e): ?>
                <option value="<?php echo h($e); ?>" <?php echo $filtroEtapa === $e ? 'selected' : ''; ?>><?php echo h($e); ?></option>
            <?php endforeach; ?>
        </select>
        <select name="followup">
            <option value="">Follow-up</option>
            <option value="hoje" <?php echo $filtroFollowup === 'hoje' ? 'selected' : ''; ?>>Hoje</option>
            <option value="atrasado" <?php echo $filtroFollowup === 'atrasado' ? 'selected' : ''; ?>>Atrasado</option>
        </select>
        <button type="submit">Filtrar</button>
        <a href="crm_empresas.php" style="display:flex;align-items:center;justify-content:center;border:1px solid #c8d4e3;border-radius:6px;color:#243447;text-decoration:none;">Limpar</a>
        <a href="?<?php echo h(http_build_query(array_merge($_GET, ['exportar' => '1']))); ?>" style="display:flex;align-items:center;justify-content:center;border:1px solid #c8d4e3;border-radius:6px;color:#243447;text-decoration:none;">Exportar CSV</a>
    </form>

    <div class="kanban" id="kanban">
        <?php foreach ($kanban as $etapaNome => $cards): ?>
            <div class="col" data-etapa="<?php echo h($etapaNome); ?>" ondragover="allowDrop(event)" ondrop="dropLead(event)">
                <h3><?php echo h($etapaNome); ?> <span class="pill"><?php echo count($cards); ?></span></h3>
                <?php foreach ($cards as $c): ?>
                    <div class="item" draggable="true" ondragstart="dragLead(event)" data-id="<?php echo h($c['place_id']); ?>" data-nome="<?php echo h($c['nome']); ?>">
                        <div class="nm"><?php echo h($c['nome']); ?></div>
                        <div class="sub"><?php echo h($c['tipo_principal']); ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Nome</th><th>Telefone</th><th>Email</th><th>Etapa</th><th>Proximo contato</th><th>Tipo</th><th>Status</th><th>Acoes</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $r):
                    $id = urlencode($r['place_id']);
                    $nome = urlencode($r['nome']);
                    $mensagem = rawurlencode('Ola ' . $r['nome'] . ', aqui e da equipe comercial.');
                    $tel = preg_replace('/\D+/', '', (string)$r['telefone']);
                    $wa = $tel !== '' ? ('https://wa.me/' . $tel . '?text=' . $mensagem) : '#';
                ?>
                <tr>
                    <td><a href="controle_lead.php?id=<?php echo $id; ?>&nome=<?php echo $nome; ?>" target="_blank"><?php echo h($r['nome']); ?></a></td>
                    <td><?php echo h($r['telefone']); ?></td>
                    <td><?php echo h($r['email_lead']); ?></td>
                    <td><?php echo h($r['etapa']); ?></td>
                    <td><?php if (!empty($r['proximo_contato']) && strtotime($r['proximo_contato']) < time()) { echo '<span class="danger">' . h($r['proximo_contato']) . '</span>'; } else { echo h($r['proximo_contato']); } ?></td>
                    <td><?php echo h($r['tipo_principal']); ?></td>
                    <td><?php echo h($r['status_negocio']); ?></td>
                    <td>
                        <a href="<?php echo h($wa); ?>" target="_blank">WhatsApp</a>
                        <form method="post" style="display:inline-block; margin-left:6px;">
                            <input type="hidden" name="salvar_followup" value="1">
                            <input type="hidden" name="lead_id" value="<?php echo h($r['place_id']); ?>">
                            <input type="hidden" name="lead_nome" value="<?php echo h($r['nome']); ?>">
                            <input type="datetime-local" name="proximo_contato" value="<?php echo !empty($r['proximo_contato']) ? h(date('Y-m-d\\TH:i', strtotime($r['proximo_contato']))) : ''; ?>">
                            <button type="submit">Salvar</button>
                        </form>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div class="report">
        <strong>Relatorio de atividades (ultimos 7 dias com logs)</strong>
        <table style="min-width:0; width:100%; margin-top:8px;">
            <thead><tr><th>Data</th><th>Acoes registradas</th></tr></thead>
            <tbody>
            <?php if (count($relatorio) === 0): ?>
                <tr><td colspan="2">Sem atividades registradas ainda.</td></tr>
            <?php else: foreach ($relatorio as $r): ?>
                <tr><td><?php echo h($r['dia']); ?></td><td><?php echo h($r['total']); ?></td></tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
function allowDrop(ev) { ev.preventDefault(); }
function dragLead(ev) {
    ev.dataTransfer.setData('lead_id', ev.target.getAttribute('data-id'));
    ev.dataTransfer.setData('lead_nome', ev.target.getAttribute('data-nome'));
}
function dropLead(ev) {
    ev.preventDefault();
    var leadId = ev.dataTransfer.getData('lead_id');
    var leadNome = ev.dataTransfer.getData('lead_nome');
    var col = ev.currentTarget;
    var etapa = col.getAttribute('data-etapa');
    var formData = new FormData();
    formData.append('atualizar_etapa', '1');
    formData.append('lead_id', leadId);
    formData.append('lead_nome', leadNome);
    formData.append('etapa', etapa);

    fetch('crm_empresas.php', {
        method: 'POST',
        headers: {'X-Requested-With': 'XMLHttpRequest'},
        body: formData
    }).then(function(resp){
        if (!resp.ok) throw new Error('Falha ao salvar etapa');
        location.reload();
    }).catch(function(){
        alert('Nao foi possivel atualizar a etapa.');
    });
}
</script>
</body>
</html>
