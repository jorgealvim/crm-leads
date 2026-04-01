<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <title>CRM de Leads - Keila Corrêa Corretora de Imóveis</title>
    <style>
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f4f6f8;
            margin: 0;
            padding: 0;
        }
        .container {
            max-width: 1200px;
            margin: 40px auto;
            background: #fff;
            border-radius: 10px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.08);
            padding: 32px 24px;
        }
        h1 {
            text-align: center;
            color: #2d3e50;
            margin-bottom: 32px;
        }
        .search-panel {
            display: flex;
            justify-content: center;
            align-items: center;
            margin-bottom: 24px;
            gap: 10px;
        }
        .search-panel input[type="text"] {
            padding: 8px 12px;
            border: 1.5px solid #b0bec5;
            border-radius: 5px;
            font-size: 1rem;
            width: 300px;
        }
        .search-panel button {
            padding: 8px 18px;
            background: #2d3e50;
            color: #fff;
            border: none;
            border-radius: 5px;
            font-size: 1rem;
            cursor: pointer;
            transition: background 0.2s;
        }
        .search-panel button:hover {
            background: #1a232e;
        }
        .scroll-table {
            overflow-x: auto;
            overflow-y: auto;
            width: 100%;
            max-height: 65vh;
            min-height: 80px;
            margin-bottom: 18px;
            box-sizing: border-box;
        }
        table {
            border-collapse: separate;
            border-spacing: 0;
            background: #fff;
            border: 2px solid #2d3e50;
            width: 100%;
            min-width: 900px;
        }
        th, td {
            padding: 10px 8px;
            border: 1.5px solid #b0bec5;
            text-align: left;
            white-space: nowrap;
            max-width: 400px;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        th {
            background: #2d3e50;
            color: #fff;
            position: sticky;
            top: 0;
            z-index: 2;
        }
        tr:nth-child(even) {
            background: #f7f9fa;
        }
        tr:hover {
            background: #e3f2fd;
        }
        @media (max-width: 800px) {
            .container { padding: 10px; }
            .scroll-table { padding: 0; }
            table, thead, tbody, th, td, tr { display: block; }
            th { position: static; }
            tr { margin-bottom: 15px; }
            td { border: none; position: relative; padding-left: 50%; }
            td:before {
                position: absolute;
                left: 10px;
                top: 10px;
                white-space: nowrap;
                font-weight: bold;
                color: #2d3e50;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h1>CRM de Leads - Empresas Deduplicadas</h1>
    <form class="search-panel" method="get" action="">
        <input type="text" name="busca" placeholder="Buscar em qualquer campo..." value="<?php echo isset($_GET['busca']) ? htmlspecialchars($_GET['busca']) : '' ?>">
        <button type="submit">Buscar</button>
        <?php if (isset($_GET['busca']) && $_GET['busca'] !== ''): ?>
            <a href="crm_empresas.php" style="margin-left:10px;color:#2d3e50;text-decoration:underline;font-size:0.95rem;">Limpar</a>
        <?php endif; ?>
    </form>
    <button id="btnIncluir" style="margin:10px 0 24px 0;padding:8px 18px;background:#43a047;color:#fff;border:none;border-radius:5px;font-size:1rem;cursor:pointer;">Incluir Cadastro</button>
    <form id="formCadastro" method="post" style="display:none;background:#f7f9fa;padding:18px 16px;border-radius:8px;margin-bottom:24px;">
        <div style="display:flex;flex-wrap:wrap;gap:12px;">
            <input type="text" name="place_id" placeholder="place_id" required style="flex:1;min-width:180px;">
            <input type="text" name="nome" placeholder="nome" required style="flex:2;min-width:180px;">
            <input type="text" name="endereco" placeholder="endereco" required style="flex:2;min-width:180px;">
            <input type="text" name="telefone" placeholder="telefone" style="flex:1;min-width:120px;">
            <input type="text" name="telefone_internacional" placeholder="telefone_internacional" style="flex:1;min-width:120px;">
            <input type="text" name="website" placeholder="website" style="flex:2;min-width:180px;">
            <input type="text" name="rating" placeholder="rating" style="flex:1;min-width:80px;">
            <input type="text" name="total_avaliacoes" placeholder="total_avaliacoes" style="flex:1;min-width:80px;">
            <input type="text" name="status_negocio" placeholder="status_negocio" style="flex:1;min-width:120px;">
            <input type="text" name="tipo_principal" placeholder="tipo_principal" style="flex:1;min-width:120px;">
            <input type="text" name="tipo_principal_descricao" placeholder="tipo_principal_descricao" style="flex:2;min-width:180px;">
            <input type="text" name="tipos" placeholder="tipos" style="flex:2;min-width:180px;">
            <input type="text" name="google_maps_url" placeholder="google_maps_url" style="flex:2;min-width:180px;">
            <input type="text" name="latitude" placeholder="latitude" style="flex:1;min-width:80px;">
            <input type="text" name="longitude" placeholder="longitude" style="flex:1;min-width:80px;">
        </div>
        <button type="submit" style="margin-top:18px;padding:8px 28px;background:#2d3e50;color:#fff;border:none;border-radius:5px;font-size:1rem;cursor:pointer;">Salvar</button>
        <div id="msgCadastro" style="margin-top:10px;font-weight:bold;"></div>
    </form>
    <script>
    document.getElementById('btnIncluir').onclick = function(){
        var f = document.getElementById('formCadastro');
        f.style.display = (f.style.display===''||f.style.display==='none') ? 'block' : 'none';
        document.getElementById('msgCadastro').textContent = '';
        return false;
    };
    </script>
    <?php
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
    $servername = "localhost";
    $username = "root";
    $password = "";
    $dbname = "crm_empresas";
    $conn = new mysqli($servername, $username, $password, $dbname);
    if ($conn->connect_error) {
        die("<div style='color:red'>Conexão falhou: " . $conn->connect_error . "</div>");
    }
    $sql = "SELECT * FROM empresas_deduplicadas";
    $busca = isset($_GET['busca']) ? trim($_GET['busca']) : '';
    if ($busca !== '') {
        $sql = "SHOW COLUMNS FROM empresas_deduplicadas";
        $res = $conn->query($sql);
        $campos = [];
        while($col = $res->fetch_assoc()) {
            $campos[] = $col['Field'];
        }
        $like = [];
        foreach ($campos as $campo) {
            $like[] = "`$campo` LIKE '%" . $conn->real_escape_string($busca) . "%'";
        }
        $sql = "SELECT * FROM empresas_deduplicadas WHERE " . implode(' OR ', $like);
    } else {
        $sql = "SELECT * FROM empresas_deduplicadas";
    }
    $result = $conn->query($sql);
    if (!$result) {
        die("<div style='color:red'>Erro na consulta: " . $conn->error . "</div>");
    }
    echo "<div style='color:blue; margin-bottom:10px;'>Registros encontrados: " . $result->num_rows . "</div>";
    if ($result->num_rows > 0) {
        echo "<div class='scroll-table'><table><thead><tr>";
        $fields = $result->fetch_fields();
        $fieldNames = array_map(function($f){return $f->name;}, $fields);
        $idxMaps = array_search('google_maps_url', $fieldNames);
        $idxLat = array_search('latitude', $fieldNames);
        $idxLng = array_search('longitude', $fieldNames);
        foreach ($fields as $field) {
            echo "<th>" . htmlspecialchars($field->name) . "</th>";
        }
        echo "<th>Ações</th>";
        echo "</tr></thead><tbody>";
        $result->data_seek(0);
        while($row = $result->fetch_assoc()) {
            $rowId = isset($row['place_id']) ? htmlspecialchars($row['place_id']) : '';
            echo "<tr id='row_$rowId'>";
            $colIndex = 0;
            $lat = isset($row['latitude']) ? $row['latitude'] : '';
            $lng = isset($row['longitude']) ? $row['longitude'] : '';
            foreach ($row as $cellKey => $cell) {
                if ($colIndex == 1) { // Apenas Nome
                    $lead_id = isset($row['place_id']) ? urlencode($row['place_id']) : '';
                    $lead_nome = urlencode($cell);
                    echo "<td><a href='controle_lead.php?id=$lead_id&nome=$lead_nome' target='_blank' style='color:#1565c0;text-decoration:underline;font-weight:bold;'>" . htmlspecialchars($cell) . "</a></td>";
                } elseif ($colIndex == 3 || $colIndex == 4) { // Telefones
                    $tel = preg_replace('/[^0-9]/', '', $cell);
                    if(strlen($tel) >= 10) {
                        echo "<td><a href='https://wa.me/$tel' target='_blank' style='color:#25d366;font-weight:bold;text-decoration:none;'>" . htmlspecialchars($cell) . " <img src='https://upload.wikimedia.org/wikipedia/commons/6/6b/WhatsApp.svg' alt='WhatsApp' style='height:18px;vertical-align:middle;'></a></td>";
                    } else {
                        echo "<td>" . htmlspecialchars($cell) . "</td>";
                    }
                } elseif ($colIndex == $idxMaps) { // google_maps_url
                    if (!empty($cell)) {
                        echo "<td><a href='".htmlspecialchars($cell)."' target='_blank' style='color:#1565c0;text-decoration:underline;font-weight:bold;'>Ver no Google Maps</a></td>";
                    } elseif (!empty($lat) && !empty($lng)) {
                        $mapUrl = "https://www.google.com/maps/search/?api=1&query=$lat,$lng";
                        echo "<td><a href='$mapUrl' target='_blank' style='color:#1565c0;text-decoration:underline;font-weight:bold;'>Ver no Google Maps</a></td>";
                    } else {
                        echo "<td></td>";
                    }
                } elseif ($colIndex == $idxLat) { // latitude
                    echo "<td>".htmlspecialchars($cell)."</td>";
                } elseif ($colIndex == $idxLng) { // longitude
                    if (!empty($lat) && !empty($lng)) {
                        $mapUrl = "https://www.google.com/maps/search/?api=1&query=$lat,$lng";
                        echo "<td><a href='$mapUrl' target='_blank' title='Ver localização no mapa'><img src='https://maps.gstatic.com/tactile/basepage/pegman_sherlock.png' alt='Mapa' style='height:18px;vertical-align:middle;margin-right:4px;'>".htmlspecialchars($cell)."</a></td>";
                    } else {
                        echo "<td>".htmlspecialchars($cell)."</td>";
                    }
                } else {
                    echo "<td>" . htmlspecialchars($cell) . "</td>";
                }
                $colIndex++;
            }
            // Botões de ação
            echo "<td>"
                ."<button onclick=\"editarRegistro('$rowId')\" style='background:#1976d2;color:#fff;border:none;padding:4px 10px;border-radius:4px;margin-right:4px;cursor:pointer;'>Editar</button>"
                ."<button onclick=\"excluirRegistro('$rowId')\" style='background:#b91c1c;color:#fff;border:none;padding:4px 10px;border-radius:4px;cursor:pointer;'>Excluir</button>"
                ."<button id='btnSalvar_$rowId' onclick=\"salvarRegistro('$rowId')\" style='display:none;background:#43a047;color:#fff;border:none;padding:4px 10px;border-radius:4px;margin-left:4px;cursor:pointer;'>Salvar</button>"
                ."</td>";
            echo "</tr>";
        }
        echo "</tbody></table></div>";
    }
    // FIM DO PHP ANTES DO SCRIPT
?>
<script>
function editarRegistro(id) {
    var row = document.getElementById('row_' + id);
    if (!row) return;
    var tds = row.querySelectorAll('td');
    for (var i = 0; i < tds.length - 1; i++) {
        var valor = tds[i].innerText;
        tds[i].innerHTML = '<input type="text" value="' + valor.replace(/"/g,'&quot;') + '" style="width:98%;">';
    }
    document.getElementById('btnSalvar_' + id).style.display = '';
}

function salvarRegistro(id) {
    var row = document.getElementById('row_' + id);
    if (!row) return;
    var tds = row.querySelectorAll('td');
    var dados = [];
    for (var i = 0; i < tds.length - 1; i++) {
        var input = tds[i].querySelector('input');
        dados.push(input ? input.value : tds[i].innerText);
    }
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    var campos = <?php echo json_encode($fieldNames); ?>;
    var params = 'editar=1&place_id=' + encodeURIComponent(id);
    for (var i = 0; i < campos.length; i++) {
        params += '&' + encodeURIComponent(campos[i]) + '=' + encodeURIComponent(dados[i]);
    }
    xhr.onload = function() {
        var msg = document.createElement('div');
        msg.style.margin = '10px 0';
        msg.style.fontWeight = 'bold';
        if (xhr.status == 200 && xhr.responseText.indexOf('OK_EDIT') !== -1) {
            msg.style.color = '#43a047';
            msg.textContent = 'Registro editado com sucesso!';
        } else {
            msg.style.color = 'red';
            msg.textContent = 'Erro ao editar registro.';
        }
        row.parentNode.insertBefore(msg, row.nextSibling);
        setTimeout(function(){ msg.remove(); location.reload(); }, 1200);
    };
    xhr.send(params);
}

function excluirRegistro(id) {
    if (!confirm('Tem certeza que deseja excluir este registro?')) return;
    var row = document.getElementById('row_' + id);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        var msg = document.createElement('div');
        msg.style.margin = '10px 0';
        msg.style.fontWeight = 'bold';
        if (xhr.status == 200 && xhr.responseText.indexOf('OK_DEL') !== -1) {
            msg.style.color = '#43a047';
            msg.textContent = 'Registro excluído com sucesso!';
        } else {
            msg.style.color = 'red';
            msg.textContent = 'Erro ao excluir registro.';
        }
        row.parentNode.insertBefore(msg, row.nextSibling);
        setTimeout(function(){ msg.remove(); location.reload(); }, 1200);
    };
    xhr.send('excluir=1&place_id=' + encodeURIComponent(id));
}
</script>
<script>
function editarRegistro(id) {
    var row = document.getElementById('row_' + id);
    if (!row) return;
    var tds = row.querySelectorAll('td');
    for (var i = 0; i < tds.length - 1; i++) {
        var valor = tds[i].innerText;
        tds[i].innerHTML = '<input type="text" value="' + valor.replace(/"/g,'&quot;') + '" style="width:98%;">';
    }
    document.getElementById('btnSalvar_' + id).style.display = '';
}
function salvarRegistro(id) {
    var row = document.getElementById('row_' + id);
    if (!row) return;
    var tds = row.querySelectorAll('td');
    var dados = [];
    for (var i = 0; i < tds.length - 1; i++) {
        var input = tds[i].querySelector('input');
        dados.push(input ? input.value : tds[i].innerText);
    }
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    var campos = <?php echo json_encode($fieldNames); ?>;
    var params = 'editar=1&place_id=' + encodeURIComponent(id);
    for (var i = 0; i < campos.length; i++) {
        params += '&' + encodeURIComponent(campos[i]) + '=' + encodeURIComponent(dados[i]);
    }
    xhr.onload = function() {
        var msg = document.createElement('div');
        msg.style.margin = '10px 0';
        msg.style.fontWeight = 'bold';
        if (xhr.status == 200 && xhr.responseText.indexOf('OK_EDIT') !== -1) {
            msg.style.color = '#43a047';
            msg.textContent = 'Registro editado com sucesso!';
        } else {
            msg.style.color = 'red';
            msg.textContent = 'Erro ao editar registro.';
        }
        row.parentNode.insertBefore(msg, row.nextSibling);
        setTimeout(function(){ msg.remove(); location.reload(); }, 1200);
    };
    xhr.send(params);
}
function excluirRegistro(id) {
    if (!confirm('Tem certeza que deseja excluir este registro?')) return;
    var row = document.getElementById('row_' + id);
    var xhr = new XMLHttpRequest();
    xhr.open('POST', '', true);
    xhr.setRequestHeader('Content-Type', 'application/x-www-form-urlencoded');
    xhr.onload = function() {
        var msg = document.createElement('div');
        msg.style.margin = '10px 0';
        msg.style.fontWeight = 'bold';
        if (xhr.status == 200 && xhr.responseText.indexOf('OK_DEL') !== -1) {
            msg.style.color = '#43a047';
            msg.textContent = 'Registro excluído com sucesso!';
        } else {
            msg.style.color = 'red';
            msg.textContent = 'Erro ao excluir registro.';
        }
        row.parentNode.insertBefore(msg, row.nextSibling);
        setTimeout(function(){ msg.remove(); location.reload(); }, 1200);
    };
    xhr.send('excluir=1&place_id=' + encodeURIComponent(id));
}
</script>
<?php
// Atualizar registro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar']) && isset($_POST['place_id'])) {
    $set = [];
    foreach ($fieldNames as $f) {
        if ($f == 'place_id') continue;
        $set[] = "$f = '" . $conn->real_escape_string($_POST[$f]) . "'";
    }
    $sql = "UPDATE empresas_deduplicadas SET ".implode(",",$set)." WHERE place_id = '".$conn->real_escape_string($_POST['place_id'])."'";
    if ($conn->query($sql)) {
        echo 'OK_EDIT';
    } else {
        echo 'ERRO_EDIT';
    }
    exit;
}
// Excluir registro
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['excluir']) && isset($_POST['place_id'])) {
    $sql = "DELETE FROM empresas_deduplicadas WHERE place_id = '".$conn->real_escape_string($_POST['place_id'])."'";
    if ($conn->query($sql)) {
        echo 'OK_DEL';
    } else {
        echo 'ERRO_DEL';
    }
    exit;
}
?>
</div>
</body>
</html>
