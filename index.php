<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title>CRM Leads - Painel Inicial</title>
	<style>
		:root {
			--bg: #f4f7fb;
			--surface: #ffffff;
			--ink: #1f2a37;
			--muted: #5b6b7d;
			--brand: #0f4c81;
			--brand-2: #1463a5;
			--ok: #2f855a;
			--line: #d8e2ee;
		}

		* { box-sizing: border-box; }

		body {
			margin: 0;
			font-family: "Segoe UI", Tahoma, Geneva, Verdana, sans-serif;
			background: radial-gradient(circle at top right, #e8f1fb 0%, var(--bg) 45%, #edf2f8 100%);
			color: var(--ink);
		}

		.container {
			max-width: 1200px;
			margin: 0 auto;
			padding: 30px 16px 40px;
		}

		.hero {
			background: linear-gradient(135deg, #0f4c81 0%, #1a6fb3 100%);
			color: #fff;
			border-radius: 16px;
			padding: 26px 22px;
			box-shadow: 0 12px 30px rgba(15, 76, 129, 0.26);
			margin-bottom: 22px;
		}

		.hero h1 {
			margin: 0 0 8px;
			font-size: 1.8rem;
		}

		.hero p {
			margin: 0;
			color: #e9f2ff;
			line-height: 1.5;
			max-width: 800px;
		}

		.actions {
			margin-top: 16px;
			display: flex;
			gap: 10px;
			flex-wrap: wrap;
		}

		.btn {
			display: inline-block;
			text-decoration: none;
			border-radius: 8px;
			padding: 10px 14px;
			font-weight: 600;
			border: 1px solid transparent;
			transition: transform .18s ease, box-shadow .18s ease, background .18s ease;
		}

		.btn:hover {
			transform: translateY(-1px);
			box-shadow: 0 8px 16px rgba(0, 0, 0, 0.18);
		}

		.btn-primary {
			background: #fff;
			color: var(--brand);
		}

		.btn-secondary {
			background: rgba(255, 255, 255, 0.14);
			color: #fff;
			border-color: rgba(255, 255, 255, 0.34);
		}

		.grid {
			display: grid;
			gap: 12px;
			grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
			margin-bottom: 22px;
		}

		.card {
			background: var(--surface);
			border: 1px solid var(--line);
			border-radius: 12px;
			padding: 16px;
			box-shadow: 0 4px 12px rgba(22, 42, 64, 0.06);
		}

		.card h3 {
			margin: 0 0 8px;
			font-size: 1.05rem;
		}

		.card p {
			margin: 0 0 12px;
			color: var(--muted);
			line-height: 1.45;
			font-size: .95rem;
		}

		.card a {
			color: var(--brand-2);
			text-decoration: none;
			font-weight: 600;
		}

		.card a:hover {
			text-decoration: underline;
		}

		.steps {
			background: var(--surface);
			border: 1px solid var(--line);
			border-radius: 12px;
			padding: 16px;
		}

		.steps h2 {
			margin: 0 0 12px;
			font-size: 1.15rem;
		}

		.steps ol {
			margin: 0;
			padding-left: 20px;
		}

		.steps li {
			margin-bottom: 8px;
			line-height: 1.45;
			color: #334155;
		}

		.footer-note {
			margin-top: 16px;
			color: var(--muted);
			font-size: .9rem;
		}

		.ok {
			color: var(--ok);
			font-weight: 600;
		}
	</style>
</head>
<body>
	<div class="container">
		<section class="hero">
			<h1>CRM Leads - Central de Operações</h1>
			<p>
				Esta é a página inicial do seu CRM. A partir daqui você acessa o painel de leads,
				funil Kanban, controle individual do lead, importação de base e API de contatos.
			</p>
			<div class="actions">
				<a class="btn btn-primary" href="crm_empresas.php">Abrir CRM Empresas</a>
				<a class="btn btn-secondary" href="importar_csv.php">Importar Base CSV</a>
			</div>
		</section>

		<section class="grid">
			<article class="card">
				<h3>CRM Empresas</h3>
				<p>Lista completa de leads com filtros, Kanban, follow-up, exportação CSV e acesso ao controle detalhado.</p>
				<a href="crm_empresas.php">Ir para crm_empresas.php</a>
			</article>

			<article class="card">
				<h3>Controle do Lead</h3>
				<p>Tela de acompanhamento individual do lead com histórico de ações, campanha, mapa e envio de e-mail.</p>
				<a href="controle_lead.php">Abrir controle_lead.php</a>
			</article>

			<article class="card">
				<h3>Importação de Leads</h3>
				<p>Script para carregar o arquivo CSV e popular a tabela de empresas deduplicadas no banco.</p>
				<a href="importar_csv.php">Executar importar_csv.php</a>
			</article>

			<article class="card">
				<h3>API de Contatos</h3>
				<p>Endpoint para integração com contatos. Pode ser consumido por sistemas externos e automações.</p>
				<a href="contatos.php" target="_blank">Abrir contatos.php</a>
			</article>
		</section>

		<section class="steps">
			<h2>Fluxo recomendado de uso</h2>
			<ol>
				<li>Importe a base em <strong>Importar Base CSV</strong> se necessário.</li>
				<li>Acesse <strong>CRM Empresas</strong> para filtrar e priorizar leads.</li>
				<li>Mova os cards no Kanban para atualizar o estágio comercial.</li>
				<li>Abra o lead em <strong>Controle do Lead</strong> para registrar ações e enviar contato.</li>
				<li>Acompanhe follow-ups do dia e atrasados para não perder oportunidades.</li>
			</ol>
			<p class="footer-note"><span class="ok">Status:</span> estrutura principal do CRM pronta e navegável por esta página inicial.</p>
		</section>
	</div>
</body>
</html>
