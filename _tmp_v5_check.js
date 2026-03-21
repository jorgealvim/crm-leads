
var leads = [];
var view = [];
var SK = 'mrv_v5_status';
var MK = 'mrv_v5_msg';
var QK = 'mrv_v5_qualificados';
var PK = 'mrv_v5_project_name';

function textoCorrompido(v){
  var t=(v||'').toString();
  return /var\s+blob\s*=\s*new\s+Blob|application\/vnd\.ms-excel|a\.download\s*=\s*'leads_mrv_v5_|localStorage\.getItem\(PK\)|document\.getElementById\('projectTitle'\)|limparTextoSuspeitoNoDOM\(\)/i.test(t);
}

function limparTextoSuspeitoNoDOM(){
  var re=/var\s+blob\s*=\s*new\s+Blob|application\/vnd\.ms-excel|a\.download\s*=\s*'leads_mrv_v5_|localStorage\.getItem\(PK\)|document\.getElementById\('projectTitle'\)|limparTextoSuspeitoNoDOM\(\)/i;
  function walk(node){
    if(!node) return;
    if(node.nodeType===3){
      if(re.test(node.nodeValue||'')) node.nodeValue='';
      return;
    }
    if(node.nodeType===1 && node.attributes){
      for(var ai=0;ai<node.attributes.length;ai++){
        var at=node.attributes[ai];
        if(at && re.test(at.value||'')) node.setAttribute(at.name,'');
      }
    }
    var children=node.childNodes;
    for(var i=0;i<children.length;i++) walk(children[i]);
  }
  walk(document.body);
}

function nomeProjetoSeguro(v){
  var t=(v||'').toString().trim();
  if(!t || textoCorrompido(t)) return 'Projeto Apartamentos MRV';
  t=t.replace(/[\r\n\t]+/g,' ').replace(/\s{2,}/g,' ').trim();
  if(t.length>80) t=t.substring(0,80).trim();
  return t || 'Projeto Apartamentos MRV';
}

function d(v){ return (v || '').replace(/\D/g,''); }
function esc(v){ return (v==null?'':String(v)).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;').replace(/'/g,'&#39;'); }
function getMap(){ try { return JSON.parse(localStorage.getItem(SK) || '{}'); } catch(e){ return {}; } }
function setMap(id, st){ var m=getMap(); if(st==null) delete m[id]; else m[id]={st:st,em:new Date().toLocaleString('pt-BR')}; localStorage.setItem(SK, JSON.stringify(m)); }
function getQualMap(){ try { return JSON.parse(localStorage.getItem(QK) || '{}'); } catch(e){ return {}; } }
function setQualMap(id, ativo){ var m=getQualMap(); if(ativo) m[id]=true; else delete m[id]; localStorage.setItem(QK, JSON.stringify(m)); }

function resetarDadosLocais(ev){
  if(ev && ev.stopPropagation) ev.stopPropagation();
  if(!confirm('Limpar dados locais salvos deste projeto (nome, status, filtros e mensagem)?')) return;
  localStorage.removeItem(PK);
  localStorage.removeItem(MK);
  localStorage.removeItem(SK);
  localStorage.removeItem(QK);
  document.getElementById('projectNameInput').value='Projeto Apartamentos MRV';
  document.getElementById('projectTitle').textContent='Projeto Apartamentos MRV';
  document.title='Projeto Apartamentos MRV';
  setUploadStatus('Dados locais limpos. Recarregue os contatos.', false);
}

function aplicarNomeProjeto(){
  var nome=nomeProjetoSeguro(document.getElementById('projectNameInput').value||'');
  document.getElementById('projectNameInput').value=nome;
  document.getElementById('projectTitle').textContent=nome;
  document.title=nome;
  localStorage.setItem(PK,nome);
  document.getElementById('projectStatus').textContent='Nome aplicado.';
}

function construirHtmlProjeto(nomeProjeto){
  var html=document.documentElement.outerHTML;
  html=html.replace(/<title>.*?<\/title>/i,'<title>'+nomeProjeto+'</title>');
  html=html.replace(/<h1 id="projectTitle">.*?<\/h1>/i,'<h1 id="projectTitle">'+nomeProjeto+'</h1>');
  html=html.replace(/id="projectNameInput"[^>]*value="[^"]*"/i,'id="projectNameInput" type="text" placeholder="Nome do projeto" value="'+nomeProjeto.replace(/"/g,'&quot;')+'"');
  return '<!DOCTYPE html>\n'+html;
}

function replicarProjeto(){
  var nome=nomeProjetoSeguro(document.getElementById('projectNameInput').value||'');
  aplicarNomeProjeto();
  var blob=new Blob([construirHtmlProjeto(nome)],{type:'text/html;charset=utf-8;'});
  window.open(URL.createObjectURL(blob),'_blank');
  document.getElementById('projectStatus').textContent='Projeto replicado em outra aba.';
}

function salvarProjetoHtml(){
  var nome=nomeProjetoSeguro(document.getElementById('projectNameInput').value||'');
  aplicarNomeProjeto();
  var blob=new Blob([construirHtmlProjeto(nome)],{type:'text/html;charset=utf-8;'});
  var a=document.createElement('a');
  var arquivo=nome.toLowerCase().replace(/[^a-z0-9]+/g,'_').replace(/^_|_$/g,'')||'projeto';
  a.href=URL.createObjectURL(blob);
  a.download=arquivo+'.html';
  a.click();
  document.getElementById('projectStatus').textContent='Projeto salvo.';
}

function responderLeadsAtualizados(){
  document.getElementById('fStatus').value='respondeu';
  filtrar();
  document.getElementById('lista').scrollIntoView({ behavior:'smooth', block:'start' });
  document.getElementById('mStatusTxt').textContent='Exibindo leads atualizados/respondidos.';
}

function abrirSeletorArquivos(ev){
  if(ev && ev.stopPropagation) ev.stopPropagation();
  var input=document.getElementById('fileInput');
  if(input) input.click();
}

function processarArquivosSelecionados(ev){
  if(ev && ev.stopPropagation) ev.stopPropagation();
  var fi=document.getElementById('fileInput');
  if(!fi || !fi.files || !fi.files.length){
    setUploadStatus('Selecione um arquivo primeiro.', true);
    return;
  }
  carregarArquivos({ target: fi });
}

function parseCSV(txt){
  var firstLine = (txt.split('\n')[0] || '');
  var sep = ',';
  if(firstLine.indexOf(';')>=0) sep=';';
  else if(firstLine.indexOf('\t')>=0) sep='\t';
  var rows=[], row=[], cur='', q=false;
  for(var i=0;i<txt.length;i++){
    var c=txt[i];
    if(c==='"'){ if(q && txt[i+1]==='"'){ cur+='"'; i++; } else q=!q; }
    else if(c===sep && !q){ row.push(cur); cur=''; }
    else if((c==='\n' || (c==='\r'&&txt[i+1]==='\n')) && !q){ if(c==='\r') i++; row.push(cur); cur=''; if(row.some(function(x){return x!=='';})) rows.push(row); row=[]; }
    else cur+=c;
  }
  if(row.length||cur){ row.push(cur); if(row.some(function(x){return x!=='';})) rows.push(row); }
  return rows;
}

function parseVCF(txt){
  var out=[]; var cards=txt.split(/END:VCARD/i);
  for(var i=0;i<cards.length;i++){
    var b=cards[i]; if(!/BEGIN:VCARD/i.test(b)) continue;
    var ln=b.replace(/\r/g,'').split('\n');
    var n='',t='',o='',e='',a='',note='',u='';
    for(var j=0;j<ln.length;j++){
      var l=(ln[j]||'').trim(); if(!l) continue;
      var p=l.indexOf(':'); if(p<0) continue;
      var k=l.substring(0,p).toUpperCase(); var v=l.substring(p+1).trim();
      if(!n && (k.indexOf('FN')===0||k.indexOf('N')===0)) n=v;
      else if(!t && k.indexOf('TEL')===0) t=v;
      else if(!o && k.indexOf('ORG')===0) o=v;
      else if(!e && k.indexOf('EMAIL')===0) e=v;
      else if(!a && k.indexOf('ADR')===0) a=v.replace(/;/g,' ');
      else if(!note && k.indexOf('NOTE')===0) note=v.replace(/\\n/g,'\n');
      else if(!u && k.indexOf('URL')===0) u=v;
    }
    if(!n && !t) continue;
    out.push({nome:n||'Contato sem nome', telefone:t, email:e, tipo:o, prioridade:'normal', rating:'', aval:'', endereco:a, mensagem:note, maps:u});
  }
  return out;
}

function detect(headers){
  var h=headers.map(function(x){return x.toLowerCase().replace(/[^a-z0-9]/g,'');});
  function f(){ for(var a=0;a<arguments.length;a++){ for(var i=0;i<h.length;i++){ if(h[i].indexOf(arguments[a])>=0) return headers[i]; } } return null; }
  return {
    nome:f('name','fullname','displayname','givenname','firstname','contactname','nome','razaosocial','razao'),
    telefone:f('phone1value','phone','mobile','celular','telefone','whatsapp','fone','dddtelefone'),
    email:f('email','mail'),
    tipo:f('tipo','cnae','organization1name','organization','company','empresa','primarytype'),
    prioridade:f('prioridade','priority'),
    rating:f('rating','nota'),
    aval:f('avaliacoes','totalavalia','userrating'),
    endereco:f('address1formatted','address','endereco','logradouro'),
    mensagem:f('mensagem','notes','note','mensagemwhatsapp'),
    maps:f('maps','googlemaps','url')
  };
}

function normalizarMsg(msg,nome){
  var m=(msg||'').trim(); if(!m) return '';
  m=m.replace(/^\s*(ol[aÃ¡]|oi)\s*,\s*[^\n!?.]+[!?.]?\s*/i,'');
  if(nome) { var re = new RegExp(nome.replace(/[.*+?^${}()|[\]\\]/g,'\\$&'),'gi'); m=m.replace(re,''); }
  m=m.replace(/\+?55\s*32\s*99860[-\s]*1300/gi,'32998601300').replace(/\(\s*32\s*\)\s*99860[-\s]*1300/gi,'32998601300').replace(/\b5532998601300\b/gi,'32998601300');
  return m.replace(/\n{3,}/g,'\n\n').trim();
}

function lerArquivo(file){
  return new Promise(function(ok,ko){
    var r=new FileReader();
    r.onload=function(e){ ok(e.target.result||''); };
    r.onerror=function(){ ko(new Error('erro')); };
    r.readAsText(file);
  });
}

function setUploadStatus(msg, isError){
  var el=document.getElementById('uploadStatus');
  if(!el) return;
  var texto=(msg||'').toString();
  if(textoCorrompido(texto)) texto='';
  el.textContent=texto;
  el.style.color=isError?'#b91c1c':'#6b7280';
}

function carregarArquivos(ev){
  var files=[].slice.call(ev.target.files||[]); if(!files.length) return;
  setUploadStatus('Lendo '+files.length+' arquivo(s)...', false);
  var statusMap=getMap();
  var qualMap=getQualMap();
  Promise.all(files.map(function(f){ return lerArquivo(f).then(function(raw){
    var nomeOriginal=(f.name||'arquivo');
    var nome=(nomeOriginal||'').toLowerCase();
    if(/\.xlsx?$/.test(nome)){
      return { lista:[], debug:nomeOriginal+': formato Excel (.xls/.xlsx) nao suportado aqui. Exporte para CSV e tente novamente.' };
    }
    if((raw||'').indexOf('\u0000')>=0){
      return { lista:[], debug:nomeOriginal+': conteudo binario detectado. Use CSV/VCF em texto.' };
    }
    var nome=(f.name||'').toLowerCase(); var isVcf=nome.indexOf('.vcf')>=0 || /BEGIN:VCARD/i.test(raw);
    var arr=[];
    if(isVcf){
      var vc=parseVCF(raw);
      for(var i=0;i<vc.length;i++){
        var c=vc[i], id=(c.nome+'_'+c.telefone).replace(/\s/g,''); var sv=statusMap[id]||null;
        arr.push({id:id,nome:c.nome,telefone:c.telefone,email:c.email||'',tipo:c.tipo||'',prioridade:c.prioridade||'normal',rating:c.rating||'',avaliacoes:c.aval||'',endereco:c.endereco||'',mensagem:normalizarMsg(c.mensagem,c.nome),maps:c.maps||'',status:sv?sv.st:'pendente',statusEm:sv?sv.em:null,qualificado:!!qualMap[id]});
      }
      return { lista:arr, debug:nomeOriginal+': '+arr.length+' contatos VCF lidos.' };
    } else {
      var rows=parseCSV(raw); if(rows.length<2) return [];
      var hd=rows[0].map(function(x){return x.trim();}); var c=detect(hd);
      for(var j=1;j<rows.length;j++){
        var v=rows[j];
        var get=function(col){ if(!col) return ''; var idx=hd.indexOf(col); return idx>=0 ? (v[idx]||'').trim() : ''; };
        var nome2=get(c.nome);
        if(!nome2){
          for(var nidx=0;nidx<v.length;nidx++){ if((v[nidx]||'').trim()){ nome2=(v[nidx]||'').trim(); break; } }
        }
        if(!nome2) continue;
        var tel=get(c.telefone), pr=(get(c.prioridade)||'').toLowerCase(); var p='normal'; if(pr.indexOf('alta')>=0||pr.indexOf('1 -')>=0)p='alta'; else if(pr.indexOf('media')>=0||pr.indexOf('2 -')>=0)p='media';
        var id2=(nome2+'_'+tel).replace(/\s/g,''); var sv2=statusMap[id2]||null;
        arr.push({id:id2,nome:nome2,telefone:tel,email:get(c.email),tipo:get(c.tipo),prioridade:p,rating:get(c.rating),avaliacoes:get(c.aval),endereco:get(c.endereco),mensagem:normalizarMsg(get(c.mensagem),nome2),maps:get(c.maps),status:sv2?sv2.st:'pendente',statusEm:sv2?sv2.em:null,qualificado:!!qualMap[id2]});
      }
      return { lista:arr, debug:nomeOriginal+': '+arr.length+' contatos CSV lidos ('+rows.length+' linhas).' };
    }
  }).catch(function(){ return { lista:[], debug:(f.name||'arquivo')+': falha de leitura.' }; }); })).then(function(all){
    var map={}, out=[];
    var logs=[];
    for(var a=0;a<all.length;a++){
      var item=all[a]||{};
      var lista=item.lista||[];
      if(item.debug) logs.push(item.debug);
      for(var b=0;b<lista.length;b++){
        var l=lista[b];
        var key=l.id||((l.nome+'_'+l.telefone).replace(/\s/g,''));
        if(!key) continue;
        if(!map[key]){ map[key]=1; out.push(l); }
      }
    }
    if(!out.length){
      var msgFalha='Nenhum contato valido encontrado.' + (logs.length ? ' Detalhes: ' + logs.join(' | ') : '');
      setUploadStatus(msgFalha, true);
      alert('Nenhum contato valido encontrado no arquivo.');
      return;
    }
    leads=out;
    document.getElementById('boxPainel').style.display='block';
    atualizarMsgPadrao();
    filtrar();
    setUploadStatus('OK: '+out.length+' contatos carregados. '+logs.join(' | '), false);
  }).catch(function(){
    setUploadStatus('Falha ao carregar. Verifique CSV/VCF.', true);
    alert('Falha ao carregar arquivo. Tente novamente com CSV/VCF em UTF-8.');
  });
  ev.target.value='';
}

function atualizarMsgPadrao(){
  var box=document.getElementById('boxMsg'), txt=document.getElementById('msgPadrao'), s=document.getElementById('msgStatus');
  var custom=(localStorage.getItem(MK)||'').trim(); var m='';
  if(textoCorrompido(custom)){
    localStorage.removeItem(MK);
    custom='';
  }
  for(var i=0;i<leads.length;i++){ if((leads[i].mensagem||'').trim()){ m=leads[i].mensagem.trim(); break; } }
  if(custom) m=custom;
  txt.value=m; txt.readOnly=true; document.getElementById('btnEditarMsg').style.display='inline-block'; document.getElementById('btnSalvarMsg').style.display='none';
  s.textContent=m?'':'Sem mensagem encontrada.';
  box.style.display='block';
}
function copiarMsgPadrao(){ var t=document.getElementById('msgPadrao'); var s=document.getElementById('msgStatus'); if(!t.value){s.textContent='Sem mensagem para copiar.'; return;} navigator.clipboard.writeText(t.value).then(function(){s.textContent='Mensagem copiada.';}).catch(function(){ t.select(); document.execCommand('copy'); s.textContent='Mensagem copiada.'; }); }
function editarMsgPadrao(){ var t=document.getElementById('msgPadrao'); t.readOnly=false; t.focus(); document.getElementById('btnEditarMsg').style.display='none'; document.getElementById('btnSalvarMsg').style.display='inline-block'; document.getElementById('msgStatus').textContent='Editando...'; }
function salvarMsgPadrao(){ var t=document.getElementById('msgPadrao'); localStorage.setItem(MK,(t.value||'').trim()); t.readOnly=true; document.getElementById('btnEditarMsg').style.display='inline-block'; document.getElementById('btnSalvarMsg').style.display='none'; document.getElementById('msgStatus').textContent='Mensagem salva.'; }

function limparManual(){ ['mNome','mTelefone','mEmail','mTipo','mRating','mAval','mEndereco','mMaps','mMensagem'].forEach(function(id){ var e=document.getElementById(id); if(e) e.value='';}); document.getElementById('mPrioridade').value='normal'; document.getElementById('mStatus').value='pendente'; document.getElementById('mStatusTxt').textContent=''; }
function adicionarManual(){
  var n=(document.getElementById('mNome').value||'').trim(); if(!n){ document.getElementById('mStatusTxt').textContent='Nome obrigatorio.'; return; }
  var t=(document.getElementById('mTelefone').value||'').trim(); var id=(n+'_'+t).replace(/\s/g,'');
  for(var i=0;i<leads.length;i++){ if(leads[i].id===id){ document.getElementById('mStatusTxt').textContent='Esse dado ja existe.'; return; } }
  var st=(document.getElementById('mStatus').value||'pendente').trim();
  var novo={ id:id, nome:n, telefone:t, email:(document.getElementById('mEmail').value||'').trim(), tipo:(document.getElementById('mTipo').value||'').trim(), prioridade:(document.getElementById('mPrioridade').value||'normal').trim(), rating:(document.getElementById('mRating').value||'').trim(), avaliacoes:(document.getElementById('mAval').value||'').trim(), endereco:(document.getElementById('mEndereco').value||'').trim(), mensagem:normalizarMsg((document.getElementById('mMensagem').value||'').trim(),n), maps:(document.getElementById('mMaps').value||'').trim(), status:st, statusEm: st==='pendente'?null:new Date().toLocaleString('pt-BR'), qualificado:false };
  leads.unshift(novo); if(st!=='pendente') setMap(novo.id, st);
  document.getElementById('boxPainel').style.display='block';
  filtrar(); atualizarMsgPadrao();
  document.getElementById('mStatusTxt').textContent='Dado adicionado.';
}

function filtrar(){
  var b=(document.getElementById('busca').value||'').toLowerCase();
  var p=document.getElementById('fPrioridade').value; var s=document.getElementById('fStatus').value;
  view=leads.filter(function(l){
    var okB=!b || (l.nome||'').toLowerCase().indexOf(b)>=0 || (l.telefone||'').indexOf(b)>=0 || (l.email||'').toLowerCase().indexOf(b)>=0 || (l.tipo||'').toLowerCase().indexOf(b)>=0;
    var okP=!p || l.prioridade===p; var okS=!s || l.status===s;
    return okB&&okP&&okS;
  });
  view.sort(function(a,b){
    var qa=a.qualificado?1:0, qb=b.qualificado?1:0;
    if(qb!==qa) return qb-qa;
    var ra=a.status==='respondeu'?1:0, rb=b.status==='respondeu'?1:0;
    if(rb!==ra) return rb-ra;
    var pa={alta:3,media:2,normal:1}[a.prioridade]||1;
    var pb={alta:3,media:2,normal:1}[b.prioridade]||1;
    return pb-pa;
  });
  render();
}

function render(){
  var el=document.getElementById('lista');
  if(!view.length){ el.innerHTML='<div class="box">Nenhum lead encontrado.</div>'; atualizarStats(); return; }
  var h='';
  for(var i=0;i<view.length;i++){
    var l=view[i], st=l.status||'pendente', pc='prio-'+(l.prioridade||'normal'), sc=st==='pendente'?'':' st-'+st;
    var tel=d(l.telefone), tel55=tel.indexOf('55')===0?tel:'55'+tel;
    var msg=encodeURIComponent(l.mensagem||'');
    var wa=tel.length>=10?'<a class="btn btn-green" target="_blank" href="https://wa.me/'+tel55+'?text='+msg+'">WhatsApp</a>':'<button class="btn btn-gray" disabled>WhatsApp</button>';
    var sms=tel.length>=10?'<a class="btn btn-gray" href="sms:'+tel55+'?body='+msg+'">Enviar SMS</a>':'<button class="btn btn-gray" disabled>Enviar SMS</button>';
    var em=((l.email||'').trim().indexOf('@')>0)?'<a class="btn btn-blue" href="mailto:'+encodeURIComponent(l.email.trim())+'?subject='+encodeURIComponent('Projeto Apartamentos MRV')+'&body='+msg+'">Enviar Email</a>':'<button class="btn btn-blue" disabled>Enviar Email</button>';
    var bPri = l.prioridade==='alta'?'b-alta':(l.prioridade==='media'?'b-media':'b-normal');
    var mark = l.prioridade==='alta'?'Alta':(l.prioridade==='media'?'Media':'Normal');
    var statusBadge = st==='pendente'?'':' <span class="badge b-status">'+esc(st)+'</span>';
    if(l.qualificado) statusBadge += ' <span class="badge b-qualificado">Lead qualificado</span>';
    var acoes='';
    if(st==='pendente') acoes='<button class="btn btn-gray" onclick="setLeadStatus('+i+',\'enviado\')">Marcar enviado</button>';
    else if(st==='enviado') acoes='<button class="btn btn-orange" onclick="setLeadStatus('+i+',\'respondeu\')">Respondeu</button><button class="btn btn-gray" onclick="setLeadStatus('+i+',\'nao-respondeu\')">Nao respondeu</button><button class="btn btn-gray" onclick="setLeadStatus('+i+',\'pendente\')">Desfazer</button>';
    else if(st==='respondeu') acoes='<button class="btn btn-gray" onclick="setLeadStatus('+i+',\'nao-respondeu\')">Nao respondeu</button><button class="btn btn-gray" onclick="setLeadStatus('+i+',\'pendente\')">Desfazer</button>';
    else acoes='<button class="btn btn-orange" onclick="setLeadStatus('+i+',\'respondeu\')">Respondeu</button><button class="btn btn-gray" onclick="setLeadStatus('+i+',\'pendente\')">Desfazer</button>';
    var btnQual=l.qualificado
      ? '<button class="btn btn-orange" onclick="alternarQualificado('+i+')">Qualificado ativo</button>'
      : '<button class="btn btn-gray" onclick="alternarQualificado('+i+')">Lead qualificado</button>';

    h+='<div class="card '+pc+sc+'">'
      + '<div class="card-info">'
      +   '<div class="nome">'+esc(l.nome)+' <span class="badge '+bPri+'">'+mark+'</span>'+statusBadge+'</div>'
      +   '<div class="meta">'
      +     (l.telefone?('<b>'+esc(l.telefone)+'</b>'):'<span style="color:#dc2626">Sem telefone</span>')
      +     (l.email?(' Â· '+esc(l.email)):'')
      +     (l.tipo?(' Â· '+esc(l.tipo)):'')
      +     (l.rating?(' Â· â­ '+esc(l.rating)):'')
      +     (l.endereco?(' Â· '+esc(String(l.endereco).substring(0,65))):'')
      +     (l.statusEm?(' Â· '+esc(l.statusEm)):'')
      +   '</div>'
      + '</div>'
        + '<div class="acoes">'+wa+sms+em+btnQual+acoes+'</div>'
      + '</div>';
  }
  el.innerHTML=h;
  atualizarStats();
}

function alternarQualificado(viewIdx){
  var l=view[viewIdx]; if(!l) return;
  l.qualificado=!l.qualificado;
  setQualMap(l.id,l.qualificado);
  for(var i=0;i<leads.length;i++){ if(leads[i].id===l.id){ leads[i].qualificado=l.qualificado; break; } }
  filtrar();
}

function setLeadStatus(viewIdx, st){
  var l=view[viewIdx]; if(!l) return;
  l.status=st; l.statusEm=(st==='pendente'?null:new Date().toLocaleString('pt-BR'));
  var id=l.id;
  for(var i=0;i<leads.length;i++){ if(leads[i].id===id){ leads[i].status=l.status; leads[i].statusEm=l.statusEm; break; } }
  if(st==='pendente') setMap(id,null); else setMap(id,st);
  filtrar();
}

function atualizarStats(){
  var total=leads.length, env=0, rsp=0, nrs=0, pen=0, qua=0;
  for(var i=0;i<leads.length;i++){ var s=leads[i].status||'pendente'; if(s==='enviado')env++; else if(s==='respondeu')rsp++; else if(s==='nao-respondeu')nrs++; else pen++; }
  for(var j=0;j<leads.length;j++){ if(leads[j].qualificado) qua++; }
  var cont=env+rsp+nrs; var pct=total?Math.round(cont*100/total):0;
  document.getElementById('statsTop').textContent=total+' leads';
  document.getElementById('statsPainel').textContent='Respondeu: '+rsp+' | Enviado: '+env+' | Nao respondeu: '+nrs+' | Pendente: '+pen+' | Qualificado: '+qua;
  document.getElementById('bar').style.width=pct+'%';
}

function limparStatus(){ if(!confirm('Limpar todos os status?')) return; localStorage.removeItem(SK); for(var i=0;i<leads.length;i++){ leads[i].status='pendente'; leads[i].statusEm=null; } filtrar(); }

function exportarCSV(){
  if(!leads.length){ alert('Carregue um arquivo primeiro.'); return; }
  var data=(view&&view.length)?view:leads;
  var cols=['status','qualificado','nome','telefone','email','tipo','prioridade','rating','avaliacoes','endereco','mensagem','maps','statusEm'];
  var out=[cols.join(',')];
  for(var i=0;i<data.length;i++){
    var l=data[i];
    out.push([
      l.status||'', (l.qualificado?'sim':'nao'), '"'+(l.nome||'').replace(/"/g,'""')+'"', '"'+(l.telefone||'').replace(/"/g,'""')+'"', '"'+(l.email||'').replace(/"/g,'""')+'"',
      '"'+(l.tipo||'').replace(/"/g,'""')+'"', l.prioridade||'', l.rating||'', l.avaliacoes||'',
      '"'+(l.endereco||'').replace(/"/g,'""')+'"', '"'+(l.mensagem||'').replace(/"/g,'""')+'"', '"'+(l.maps||'').replace(/"/g,'""')+'"', '"'+(l.statusEm||'').replace(/"/g,'""')+'"'
    ].join(','));
  }
  var blob=new Blob(['\uFEFF'+out.join('\n')],{type:'text/csv;charset=utf-8;'});
  var a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='leads_mrv_v5_'+new Date().toISOString().slice(0,10)+'.csv'; a.click();
}

function exportarExcel(){
  if(!leads.length){ alert('Carregue um arquivo primeiro.'); return; }
  var data=(view&&view.length)?view:leads;
  var rows='';
  for(var i=0;i<data.length;i++){
    var l=data[i];
    rows += '<tr>'
      + '<td>'+esc(l.status||'')+'</td>'
      + '<td>'+esc(l.qualificado?'sim':'nao')+'</td>'
      + '<td>'+esc(l.nome||'')+'</td>'
      + '<td>'+esc(l.telefone||'')+'</td>'
      + '<td>'+esc(l.email||'')+'</td>'
      + '<td>'+esc(l.tipo||'')+'</td>'
      + '<td>'+esc(l.prioridade||'')+'</td>'
      + '<td>'+esc(l.rating||'')+'</td>'
      + '<td>'+esc(l.avaliacoes||'')+'</td>'
      + '<td>'+esc(l.endereco||'')+'</td>'
      + '<td>'+esc(l.mensagem||'')+'</td>'
      + '<td>'+esc(l.maps||'')+'</td>'
      + '<td>'+esc(l.statusEm||'')+'</td>'
      + '</tr>';
  }
  var html='<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40"><head><meta charset="UTF-8"></head><body><table border="1"><thead><tr><th>Status</th><th>Qualificado</th><th>Nome</th><th>Telefone</th><th>Email</th><th>Tipo</th><th>Prioridade</th><th>Rating</th><th>Avaliacoes</th><th>Endereco</th><th>Mensagem</th><th>Google Maps</th><th>StatusEm</th></tr></thead><tbody>'+rows+'</tbody></table></body></html>';
  var blob=new Blob(['\uFEFF'+html],{type:'application/vnd.ms-excel;charset=utf-8;'});
  var a=document.createElement('a'); a.href=URL.createObjectURL(blob); a.download='leads_mrv_v5_'+new Date().toISOString().slice(0,10)+'.xls'; a.click();
}

(function(){
  limparTextoSuspeitoNoDOM();
  if(textoCorrompido(localStorage.getItem(PK)||'')) localStorage.removeItem(PK);
  if(textoCorrompido(localStorage.getItem(MK)||'')) localStorage.removeItem(MK);
  var nome=nomeProjetoSeguro(localStorage.getItem(PK)||'');
  localStorage.setItem(PK,nome);

  document.getElementById('projectNameInput').value=nome;
  document.getElementById('projectTitle').textContent=nome;
  document.title=nome;

  var banner=document.getElementById('buildBanner');
  if(banner) banner.textContent='VERSAO V5 RECOVERY ATIVA - build 2026-03-15';

  var fi=document.getElementById('fileInput');
  if(fi){
    fi.value='';
    fi.addEventListener('change', function(e){
      var files=[].slice.call((e.target && e.target.files) || []);
      var names=[];
      for(var i=0;i<files.length;i++) names.push(files[i].name||('arquivo '+(i+1)));
      if(names.length) setUploadStatus('Selecionado: '+names.join(', '), false);
      carregarArquivos(e);
    });
  }
})();

