-- Banco de dados local para leads do CRM
-- Tabela principal de leads
CREATE TABLE leads (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    prioridade TEXT,
    nome TEXT,
    telefone TEXT,
    whatsapp TEXT,
    tipo TEXT,
    rating TEXT,
    avaliacoes TEXT,
    endereco TEXT,
    website TEXT
);

-- Tabela de ações/histórico de cada lead
CREATE TABLE lead_acoes (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    lead_id INTEGER,
    acao TEXT,
    data_hora TEXT,
    FOREIGN KEY (lead_id) REFERENCES leads(id)
);
