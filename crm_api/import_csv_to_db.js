// Script Node.js para importar leads do CSV para o banco SQLite
const fs = require('fs');
const sqlite3 = require('sqlite3').verbose();
const path = require('path');

const dbPath = path.join(__dirname, '../crm_leads_db.sql');
const csvPath = path.join(__dirname, '../leads_mrv_keila.csv');

const db = new sqlite3.Database(dbPath);

function parseCSVLine(line) {
  // Divide por vírgula, mas preserva campos entre aspas
  const regex = /(?:"([^"]*)")|([^,]+)/g;
  let match, result = [];
  while ((match = regex.exec(line))) {
    result.push(match[1] || match[2]);
  }
  return result;
}

fs.readFile(csvPath, 'utf8', (err, data) => {
  if (err) throw err;
  const linhas = data.split(/\r?\n/).filter(l=>l.trim());
  if (linhas.length < 2) return;
  const headers = linhas[0].split(',');
  for (let i = 1; i < linhas.length; i++) {
    const cols = parseCSVLine(linhas[i]);
    if (cols.length < 9) continue;
    db.run('INSERT INTO leads (prioridade, nome, telefone, whatsapp, tipo, rating, avaliacoes, endereco, website) VALUES (?,?,?,?,?,?,?,?,?)',
      [cols[0], cols[1], cols[2], cols[3], cols[4], cols[5], cols[6], cols[7], cols[8]],
      function(err) {
        if (err) console.error('Erro ao inserir lead:', err.message);
      }
    );
  }
  console.log('Importação concluída!');
  db.close();
});
