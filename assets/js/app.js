// =====================================================================
// Barbearia Exemplo — aplicativo do dono (PWA). Vanilla JS.
// Fala com app/api/*.php e com os endpoints de ação do painel (admin/api).
// =====================================================================
(function () {
  'use strict';

  const APP = window.APP || {};
  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const $ = (s, r = document) => r.querySelector(s);
  const $$ = (s, r = document) => Array.from(r.querySelectorAll(s));

  const DIAS = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
  const CURTOS = ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'];
  const MESES = ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'];
  const STATUS = { pendente: 'Pendente', confirmado: 'Confirmado', concluido: 'Concluído', cancelado: 'Cancelado' };
  const PAG = { pago: 'Pago', pendente: 'A receber', estornado: 'Estornado' };
  const FORMAS = { pix: 'Pix', dinheiro: 'Dinheiro', cartao: 'Cartão', outro: 'Outro' };

  const state = {
    itens: [],
    hoje: null,
    pendentes: 0,
    ultimoId: 0,
    tab: 'hoje',
    dia: null,
    visto: Number(localStorage.getItem('barbearia:visto') || 0),
    conhecidos: null,
    ultimaOk: 0,
    convite: null,
    aberto: null,
    itemAberto: '',
    sig: '',
    minutoDesenhado: -1,
  };

  /* ---------- Utilidades ---------- */
  const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
  const preco = (v) => 'R$ ' + Number(v).toFixed(2).replace('.', ',').replace(/\B(?=(\d{3})+(?!\d))/g, '.');
  const icone = (n, c = '') => `<svg class="ic ${c}" aria-hidden="true" focusable="false"><use href="#i-${n}"/></svg>`;
  const isoData = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
  const dataDe = (iso) => { const [y, m, d] = iso.split('-').map(Number); return new Date(y, m - 1, d, 12); };
  const somaDias = (iso, n) => { const d = dataDe(iso); d.setDate(d.getDate() + n); return isoData(d); };
  const dataCurta = (iso) => { const d = dataDe(iso); return `${CURTOS[d.getDay()]} ${String(d.getDate()).padStart(2, '0')}/${String(d.getMonth() + 1).padStart(2, '0')}`; };
  const dataLonga = (iso) => { const d = dataDe(iso); return `${DIAS[d.getDay()]}, ${d.getDate()} de ${MESES[d.getMonth()]}`; };
  const minutos = (hhmm) => { const [h, m] = hhmm.split(':').map(Number); return h * 60 + m; };
  const primeiroNome = (n) => String(n).trim().split(/\s+/)[0];

  // O relógio que vale é o da barbearia (fuso configurado), não o do aparelho.
  function agora() {
    const p = new Intl.DateTimeFormat('en-CA', { timeZone: 'America/Sao_Paulo', year: 'numeric', month: '2-digit', day: '2-digit', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
      .formatToParts(new Date()).reduce((a, x) => { a[x.type] = x.value; return a; }, {});
    return { data: `${p.year}-${p.month}-${p.day}`, min: Number(p.hour) * 60 + Number(p.minute) };
  }

  const telWhats = (tel) => { const d = String(tel).replace(/\D/g, ''); return d.length <= 11 ? '55' + d : d; };
  function linkWhats(it) {
    const nome = primeiroNome(it.cliente);
    const quando = `${dataCurta(it.data)} às ${it.inicio}`;
    const msg = it.status === 'confirmado'
      ? `Olá, ${nome}! Aqui é da ${APP.nome}. Seu horário de ${it.servico} está confirmado para ${quando}. Até lá!`
      : `Olá, ${nome}! Aqui é da ${APP.nome}. Recebi seu pedido de ${it.servico} para ${quando}. Posso confirmar?`;
    return `https://wa.me/${telWhats(it.telefone)}?text=${encodeURIComponent(msg)}`;
  }

  /* ---------- Rede ---------- */
  async function chamar(url, corpo) {
    const opts = { credentials: 'same-origin', headers: { Accept: 'application/json' } };
    if (corpo !== undefined) {
      opts.method = 'POST';
      opts.headers['Content-Type'] = 'application/json';
      opts.body = JSON.stringify(corpo);
    }
    const r = await fetch(url, opts);
    let dados = {};
    try { dados = await r.json(); } catch (e) { /* resposta sem JSON */ }
    if (r.status === 401 && !url.endsWith('login.php')) { mostrarEntrada(); throw new Error('sessao'); }
    if (!r.ok) throw new Error(dados.erro || 'Erro ' + r.status);
    return dados;
  }

  /* ---------- Aviso ---------- */
  function aviso(msg, tipo) {
    $$('.toast').forEach((t) => t.remove());
    const t = document.createElement('div');
    t.className = `toast toast-${tipo || 'info'}`;
    t.setAttribute('role', 'status');
    t.innerHTML = `${icone({ info: 'bell', success: 'check', error: 'x' }[tipo || 'info'])}<span></span>`;
    t.querySelector('span').textContent = msg;
    document.body.appendChild(t);
    requestAnimationFrame(() => t.classList.add('is-visible'));
    setTimeout(() => { t.classList.remove('is-visible'); setTimeout(() => t.remove(), 400); }, 4200);
  }

  /* ---------- Carga e atualização ao vivo ---------- */
  async function carregar() {
    try {
      const d = await chamar('api/agenda.php');
      const eraPrimeira = state.conhecidos === null;
      const novos = eraPrimeira ? [] : d.itens.filter((i) => !state.conhecidos.has(i.id));

      const antes = state.sig;
      state.sig = JSON.stringify(d.itens) + '|' + d.pendentes;
      const item = state.aberto ? d.itens.find((i) => i.id === state.aberto) : null;
      const itemMudou = item && JSON.stringify(item) !== state.itemAberto;

      state.itens = d.itens;
      state.hoje = d.hoje;
      state.pendentes = d.pendentes;
      state.ultimoId = d.ultimo_id;
      state.conhecidos = new Set(d.itens.map((i) => i.id));
      if (!state.dia || state.dia < d.hoje) state.dia = d.hoje;
      state.ultimaOk = Date.now();

      pintarLive();
      atualizarSelo();
      if (novos.length) alertarNovos(novos);
      if (itemMudou && $('#sheet').dataset.tipo === 'agendamento' && !$('#sheet').contains(document.activeElement)) abrirDetalhe(item.id, true);

      const min = agora().min;
      if (eraPrimeira || antes !== state.sig || min !== state.minutoDesenhado) desenhar();
    } catch (e) {
      if (e.message !== 'sessao') pintarLive();
    }
  }

  function pintarLive() {
    const live = $('#live');
    const ok = Date.now() - state.ultimaOk < 50000;
    live.dataset.state = state.ultimaOk === 0 ? 'wait' : ok ? 'ok' : 'off';
    $('#liveTxt').textContent = state.ultimaOk === 0 ? 'conectando' : ok ? 'ao vivo' : 'sem conexão';
  }

  function atualizarSelo() {
    const c = $('#tabCount');
    c.hidden = state.pendentes === 0;
    c.textContent = state.pendentes;
    if ('setAppBadge' in navigator) {
      (state.pendentes ? navigator.setAppBadge(state.pendentes) : navigator.clearAppBadge()).catch(() => {});
    }
  }

  function alertarNovos(novos) {
    const n = novos[novos.length - 1];
    const msg = novos.length === 1
      ? `Novo agendamento: ${primeiroNome(n.cliente)} · ${dataCurta(n.data)} às ${n.inicio}`
      : `${novos.length} novos agendamentos`;
    aviso(msg, 'success');
    if (navigator.vibrate) navigator.vibrate([90, 60, 90]);
    state.itens.filter((i) => novos.some((x) => x.id === i.id)).forEach((i) => { i.recente = true; });
  }

  /* ---------- Desenho das telas ---------- */
  function desenhar() {
    $$('.tab').forEach((t) => t.classList.toggle('is-active', t.dataset.tab === state.tab));
    const v = $('#view');
    v.innerHTML = state.tab === 'pedidos' ? telaPedidos() : state.tab === 'agenda' ? telaAgenda() : telaHoje();
    if (state.tab === 'agenda') {
      const sel = $('.day.is-sel', v);
      if (sel) sel.scrollIntoView({ inline: 'center', block: 'nearest' });
    }
    state.minutoDesenhado = agora().min;
    if (state.tab === 'pedidos') marcarVistos();
  }

  function tagsStatus(it) {
    return `<span class="tag t-${it.status}">${STATUS[it.status]}</span>`
      + (it.status !== 'cancelado' ? `<span class="tag t-pag-${it.pag_status}">${PAG[it.pag_status]}</span>` : '');
  }

  function linha(it, opcoes = {}) {
    const a = agora();
    const passou = it.data < a.data || (it.data === a.data && minutos(it.fim) <= a.min);
    const cls = ['item', passou && it.status !== 'pendente' ? 'is-past' : '', it.status === 'cancelado' ? 'is-off' : '', it.recente ? 'is-new' : ''].join(' ');
    const novo = it.id > state.visto && it.status === 'pendente' ? '<span class="tag tag-novo">Novo</span>' : '';
    return `<button class="${cls}" type="button" data-abrir="${it.id}">
      <span class="it-time">${it.inicio}<small>${opcoes.data ? dataCurta(it.data) : 'até ' + it.fim}</small></span>
      <span class="it-body"><span class="it-name">${esc(it.cliente)}</span><span class="it-serv">${esc(it.servico)}</span></span>
      <span class="it-tags">${novo}${tagsStatus(it)}</span>
    </button>`;
  }

  function telaHoje() {
    const a = agora();
    const hoje = state.hoje || a.data;
    const doDia = state.itens.filter((i) => i.data === hoje).sort((x, y) => x.inicio.localeCompare(y.inicio));
    const ativos = doDia.filter((i) => i.status !== 'cancelado');
    const previsto = ativos.reduce((s, i) => s + i.preco, 0);
    const recebido = ativos.filter((i) => i.pag_status === 'pago').reduce((s, i) => s + i.pag_valor, 0);
    const proximo = ativos.find((i) => (i.status === 'pendente' || i.status === 'confirmado') && minutos(i.fim) > a.min);

    let html = `<h1 class="v-title">Hoje</h1><p class="v-sub">${dataLonga(hoje)}</p>`;

    if (!state.conhecidos) return html + '<p class="vazio">Carregando a agenda…</p>';

    html += `<p class="resumo"><b>${ativos.length}</b> ${ativos.length === 1 ? 'agendamento' : 'agendamentos'} · <b>${preco(previsto)}</b> previsto · <b class="ok">${preco(recebido)}</b> recebido</p>`;

    if (proximo) {
      const dentro = minutos(proximo.inicio) <= a.min;
      const falta = minutos(proximo.inicio) - a.min;
      const quando = dentro ? 'Em atendimento agora' : falta < 60 ? `Começa em ${falta} min` : `Começa em ${Math.floor(falta / 60)} h${falta % 60 ? ' ' + (falta % 60) + ' min' : ''}`;
      const principal = proximo.status === 'pendente'
        ? `<button class="btn btn-ink" type="button" data-status="${proximo.id}:confirmado">Confirmar</button>`
        : `<button class="btn btn-ink" type="button" data-status="${proximo.id}:concluido">Concluir</button>`;
      html += `<section class="next" aria-label="Próximo cliente">
        <div class="next-top"><div><div class="next-time">${proximo.inicio}</div><div class="next-when">${quando}</div></div><span class="tag t-${proximo.status}">${STATUS[proximo.status]}</span></div>
        <div class="next-name">${esc(proximo.cliente)}</div>
        <div class="next-serv">${esc(proximo.servico)} · ${proximo.duracao} min · ${preco(proximo.preco)}</div>
        <div class="next-actions">${principal}<a class="btn btn-ink-line btn-icon" href="${linkWhats(proximo)}" target="_blank" rel="noopener" aria-label="Chamar ${esc(primeiroNome(proximo.cliente))} no WhatsApp">${icone('whatsapp')}</a><button class="btn btn-ink-line btn-icon" type="button" data-abrir="${proximo.id}" aria-label="Detalhes">${icone('chevron-right')}</button></div>
      </section>`;
    }

    if (!doDia.length) {
      return html + `<div class="vazio"><strong>Agenda livre</strong>Ninguém marcou para hoje até agora. Você é avisado assim que alguém marcar.</div>`;
    }
    if (!proximo) html += `<p class="v-sub plain" style="margin-top:22px">Nada mais para atender hoje.</p>`;

    html += `<div class="list">${doDia.map((i) => linha(i)).join('')}</div>`;
    return html;
  }

  function telaPedidos() {
    const a = agora();
    const pend = state.itens.filter((i) => i.status === 'pendente' && (i.data > a.data || (i.data === a.data))).sort((x, y) => (x.data + x.inicio).localeCompare(y.data + y.inicio));
    let html = `<h1 class="v-title">Pedidos</h1><p class="v-sub plain">${pend.length ? (pend.length === 1 ? '1 horário espera sua resposta' : pend.length + ' horários esperam sua resposta') : 'Tudo respondido.'}</p>`;
    if (!state.conhecidos) return html + '<p class="vazio">Carregando…</p>';
    if (!pend.length) return html + `<div class="vazio"><strong>Nada pendente</strong>Quando um cliente marcar pelo site, o pedido aparece aqui e você recebe um aviso.</div>`;

    html += '<div class="list" style="margin-top:22px">';
    html += pend.map((i) => `<article class="req${i.recente ? ' is-new' : ''}" data-req="${i.id}">
      <div class="req-top"><span class="req-when">${dataCurta(i.data)}</span>${i.id > state.visto ? '<span class="tag tag-novo">Novo</span>' : ''}</div>
      <div class="req-time">${i.inicio} <span class="req-when" style="font-size:1rem">até ${i.fim}</span></div>
      <div class="req-name">${esc(i.cliente)}</div>
      <div class="req-serv">${esc(i.servico)} · <b>${preco(i.preco)}</b></div>
      ${i.obs ? `<p class="req-obs">${esc(i.obs)}</p>` : ''}
      <div class="req-actions">
        <button class="btn" type="button" data-status="${i.id}:confirmado">Confirmar</button>
        <button class="btn btn-line" type="button" data-abrir="${i.id}">Detalhes</button>
        <a class="btn btn-line btn-icon" href="${linkWhats(i)}" target="_blank" rel="noopener" aria-label="Chamar ${esc(primeiroNome(i.cliente))} no WhatsApp">${icone('whatsapp')}</a>
      </div>
    </article>`).join('');
    html += '</div>';
    return html;
  }

  function telaAgenda() {
    const a = agora();
    const hoje = state.hoje || a.data;
    const dias = Array.from({ length: 30 }, (_, n) => somaDias(hoje, n));
    const contagem = {};
    state.itens.filter((i) => i.status !== 'cancelado').forEach((i) => { contagem[i.data] = (contagem[i.data] || 0) + 1; });

    let html = `<h1 class="v-title">Agenda</h1><p class="v-sub">${dataLonga(state.dia)}</p>`;
    html += `<div class="days" role="tablist" aria-label="Dias">${dias.map((d) => {
      const dt = dataDe(d);
      const c = contagem[d];
      return `<button class="day${d === state.dia ? ' is-sel' : ''}${d === hoje ? ' is-today' : ''}" type="button" role="tab" aria-selected="${d === state.dia}" data-dia="${d}">
        <span class="dw">${CURTOS[dt.getDay()]}</span><span class="dn">${dt.getDate()}</span><span class="dc">${c ? c : ''}</span></button>`;
    }).join('')}</div>`;

    if (!state.conhecidos) return html + '<p class="vazio">Carregando…</p>';

    const doDia = state.itens.filter((i) => i.data === state.dia).sort((x, y) => x.inicio.localeCompare(y.inicio));
    if (!doDia.length) return html + `<div class="vazio"><strong>Sem agendamentos</strong>Nenhum horário marcado para este dia.</div>`;
    return html + `<div class="list">${doDia.map((i) => linha(i)).join('')}</div>`;
  }

  let temporizadorVisto = null;
  function marcarVistos() {
    clearTimeout(temporizadorVisto);
    if (state.ultimoId <= state.visto) return;
    temporizadorVisto = setTimeout(() => {
      if (state.tab !== 'pedidos') return;
      state.visto = state.ultimoId;
      localStorage.setItem('barbearia:visto', String(state.visto));
      state.itens.forEach((i) => { i.recente = false; });
    }, 2500);
  }

  /* ---------- Folha inferior ---------- */
  const sheet = $('#sheet');
  const backdrop = $('#backdrop');
  let ultimoFoco = null;

  function abrirSheet(html, tipo, jaAberta) {
    sheet.dataset.tipo = tipo;
    sheet.innerHTML = `<div class="sheet-grip" aria-hidden="true"></div>${html}`;
    if (jaAberta && !sheet.hidden) return;
    ultimoFoco = document.activeElement;
    sheet.hidden = false;
    backdrop.hidden = false;
    document.body.style.overflow = 'hidden';
    requestAnimationFrame(() => {
      sheet.classList.add('is-open');
      backdrop.classList.add('is-open');
      const alvo = $('[data-fechar]', sheet) || sheet;
      alvo.focus?.({ preventScroll: true });
    });
  }

  function fecharSheet() {
    if (sheet.hidden) return;
    state.aberto = null;
    sheet.classList.remove('is-open');
    backdrop.classList.remove('is-open');
    document.body.style.overflow = '';
    setTimeout(() => { sheet.hidden = true; backdrop.hidden = true; sheet.innerHTML = ''; }, reduceMotion ? 0 : 400);
    ultimoFoco?.focus?.({ preventScroll: true });
  }

  function abrirDetalhe(id, atualizando) {
    const it = state.itens.find((i) => i.id === id);
    if (!it) return;
    state.aberto = id;
    state.itemAberto = JSON.stringify(it);
    const botoes = [];
    if (it.status === 'pendente') botoes.push(`<button class="btn" type="button" data-status="${id}:confirmado">Confirmar</button>`);
    if (it.status === 'confirmado') botoes.push(`<button class="btn" type="button" data-status="${id}:concluido">Concluir</button>`);
    if (it.status === 'cancelado') botoes.push(`<button class="btn btn-line" type="button" data-status="${id}:pendente">Reabrir pedido</button>`);
    botoes.push(`<a class="btn btn-line" href="${linkWhats(it)}" target="_blank" rel="noopener">${icone('whatsapp')} WhatsApp</a>`);
    botoes.push(`<a class="btn btn-line" href="tel:+${telWhats(it.telefone)}">${icone('phone')} Ligar</a>`);
    if (it.status === 'pendente' || it.status === 'confirmado') botoes.push(`<button class="btn btn-danger" type="button" data-cancelar="${id}">Cancelar horário</button>`);

    abrirSheet(`
      <div class="sh-head">
        <div><div class="sh-time">${it.inicio}<span style="font-size:1.4rem;color:var(--bone-3)"> – ${it.fim}</span></div><p class="sh-date">${dataLonga(it.data)}</p></div>
        <button class="sh-close" type="button" data-fechar aria-label="Fechar">${icone('x')}</button>
      </div>
      <div class="sh-tags">${tagsStatus(it)}</div>
      <dl class="kv">
        <dt>Cliente</dt><dd id="sheetTitulo">${esc(it.cliente)}</dd>
        <dt>Telefone</dt><dd class="num">${esc(it.telefone)}</dd>
        <dt>Serviço</dt><dd>${esc(it.servico)}</dd>
        <dt>Duração</dt><dd class="num">${it.duracao} min</dd>
        <dt>Valor</dt><dd class="num">${preco(it.preco)}</dd>
        ${it.obs ? `<dt>Obs.</dt><dd>${esc(it.obs)}</dd>` : ''}
      </dl>
      <div class="sh-actions">${botoes.map((b, i) => (i === 0 && botoes.length % 2 === 1 ? b.replace('class="btn', 'class="wide btn') : b)).join('')}</div>
      ${it.status === 'cancelado' ? '' : `
      <form class="pay" data-pagar="${id}">
        <div class="pay-row">
          <div class="form-group"><label for="pgValor">Valor recebido (R$)</label><input id="pgValor" name="valor" type="number" inputmode="decimal" min="0" step="0.01" value="${it.pag_valor}"></div>
          <div class="form-group"><label for="pgForma">Forma</label><select id="pgForma" name="forma">${Object.entries(FORMAS).map(([k, v]) => `<option value="${k}"${k === it.pag_forma ? ' selected' : ''}>${v}</option>`).join('')}</select></div>
        </div>
        <div class="pay-actions">
          ${it.pag_status === 'pago'
            ? `<button class="btn btn-line" type="submit" data-pstatus="pendente">A receber</button><button class="btn btn-line" type="submit" data-pstatus="estornado">Estornar</button>`
            : `<button class="btn wide" style="grid-column:1/-1" type="submit" data-pstatus="pago">${icone('check')} Marcar como pago</button>`}
        </div>
      </form>`}
    `, 'agendamento', atualizando);
  }

  function abrirAjustes() {
    abrirSheet('<p class="sr-only" id="sheetTitulo">Ajustes</p><div class="sh-head"><h2 class="sh-title">Ajustes</h2><button class="sh-close" type="button" data-fechar aria-label="Fechar">' + icone('x') + '</button></div><div id="ajustesCorpo"><p class="vazio">Carregando…</p></div>', 'ajustes');
    pintarAjustes();
  }

  async function pintarAjustes() {
    const corpo = $('#ajustesCorpo');
    if (!corpo) return;
    const p = await estadoPush();
    const ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
    const instalado = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone;

    let notif;
    if (p.tipo === 'sem-suporte') {
      notif = ios && !instalado
        ? `<div class="opt"><div><strong>Notificações</strong><p>No iPhone, toque em Compartilhar e depois em “Adicionar à Tela de Início”. Abra o app por lá para ativar os avisos.</p></div></div>`
        : `<div class="opt"><div><strong>Notificações</strong><p>Este navegador não oferece notificações. Instale o app pelo Chrome ou pelo Safari.</p></div></div>`;
    } else if (p.tipo === 'negado') {
      notif = `<div class="opt"><div><strong>Notificações</strong><p>Bloqueadas nas configurações do navegador. Libere para este site e volte aqui.</p></div></div>`;
    } else if (p.tipo === 'ativo') {
      notif = `<div class="opt"><div><strong>Notificações ligadas</strong><p>Este aparelho recebe um aviso a cada novo agendamento.</p></div><button class="btn btn-line" type="button" data-push="desligar">Desligar</button></div>
        <div class="opt"><div><strong>Testar aviso</strong><p>Manda uma notificação de teste agora.</p></div><button class="btn btn-line" type="button" data-push="testar">Testar</button></div>`;
    } else {
      notif = `<div class="opt"><div><strong>Notificações</strong><p>Ligue para ser avisado de cada novo agendamento, mesmo com o app fechado.</p></div><button class="btn" type="button" data-push="ligar">Ligar</button></div>`;
    }

    const instalar = state.convite
      ? `<div class="opt"><div><strong>Instalar o app</strong><p>Coloca o ícone da barbearia na tela inicial.</p></div><button class="btn" type="button" data-instalar>Instalar</button></div>`
      : (!instalado && !ios ? `<div class="opt"><div><strong>Instalar o app</strong><p>No menu do navegador, escolha “Instalar app” ou “Adicionar à tela inicial”.</p></div></div>` : '');

    corpo.innerHTML = notif + instalar + `
      <div class="opt"><div><strong>Painel completo</strong><p>Serviços, barbeiros e horários de atendimento.</p></div><a class="btn btn-line" href="${esc(APP.painel)}" target="_blank" rel="noopener">${icone('external')} Abrir</a></div>
      <div class="opt"><div><strong>Sair</strong><p>Encerra a sessão neste aparelho.</p></div><button class="btn btn-danger" type="button" data-sair>${icone('log-out')} Sair</button></div>
      <p class="ver">${esc(APP.nome)} · painel do dono</p>`;
  }

  /* ---------- Ações ---------- */
  async function mudarStatus(id, status) {
    try {
      await chamar('../admin/api/agendamento_status.php', { id, status });
      const it = state.itens.find((i) => i.id === id);
      if (it) it.status = status;
      state.pendentes = state.itens.filter((i) => i.status === 'pendente' && i.data >= (state.hoje || '')).length;
      atualizarSelo();
      aviso({ confirmado: 'Horário confirmado.', concluido: 'Atendimento concluído.', cancelado: 'Horário cancelado.', pendente: 'Pedido reaberto.' }[status], 'success');
      if (state.aberto === id) abrirDetalhe(id, true);
      desenhar();
      carregar();
    } catch (e) { if (e.message !== 'sessao') aviso(e.message, 'error'); }
  }

  async function registrarPagamento(id, status, form) {
    const valor = parseFloat(form.valor.value);
    if (Number.isNaN(valor) || valor < 0) return aviso('Informe um valor válido.', 'error');
    try {
      await chamar('../admin/api/pagamento_marcar.php', { agendamento_id: id, status, valor, forma_pagamento: form.forma.value, observacoes: '' });
      const it = state.itens.find((i) => i.id === id);
      if (it) { it.pag_status = status; it.pag_valor = valor; it.pag_forma = form.forma.value; }
      aviso(status === 'pago' ? 'Pagamento registrado.' : 'Pagamento atualizado.', 'success');
      abrirDetalhe(id, true);
      desenhar();
    } catch (e) { if (e.message !== 'sessao') aviso(e.message, 'error'); }
  }

  /* ---------- Notificações push ---------- */
  const b64ParaBytes = (s) => {
    const pad = '='.repeat((4 - (s.length % 4)) % 4);
    const raw = atob((s + pad).replace(/-/g, '+').replace(/_/g, '/'));
    return Uint8Array.from(raw, (c) => c.charCodeAt(0));
  };

  async function estadoPush() {
    if (!('serviceWorker' in navigator) || !('PushManager' in window) || !('Notification' in window)) return { tipo: 'sem-suporte' };
    if (Notification.permission === 'denied') return { tipo: 'negado' };
    try {
      const reg = await navigator.serviceWorker.ready;
      const sub = await reg.pushManager.getSubscription();
      return { tipo: sub && Notification.permission === 'granted' ? 'ativo' : 'inativo', sub };
    } catch (e) { return { tipo: 'sem-suporte' }; }
  }

  async function ligarPush() {
    const perm = await Notification.requestPermission();
    if (perm !== 'granted') { aviso('Sem permissão, não dá para avisar.', 'error'); return; }
    try {
      const { chave } = await chamar('api/push.php');
      if (!chave) { aviso('O servidor ainda não tem as chaves de notificação.', 'error'); return; }
      const reg = await navigator.serviceWorker.ready;
      const sub = (await reg.pushManager.getSubscription())
        || await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: b64ParaBytes(chave) });
      await chamar('api/push.php', { acao: 'assinar', subscription: sub.toJSON() });
      aviso('Notificações ligadas neste aparelho.', 'success');
    } catch (e) { if (e.message !== 'sessao') aviso('Não consegui ligar as notificações. ' + e.message, 'error'); }
    pintarAjustes();
  }

  async function desligarPush() {
    try {
      const p = await estadoPush();
      if (p.sub) {
        await chamar('api/push.php', { acao: 'cancelar', endpoint: p.sub.endpoint });
        await p.sub.unsubscribe();
      }
      aviso('Notificações desligadas.', 'success');
    } catch (e) { if (e.message !== 'sessao') aviso(e.message, 'error'); }
    pintarAjustes();
  }

  async function testarPush() {
    try {
      const r = await chamar('api/push.php', { acao: 'teste' });
      aviso(r.enviados ? 'Aviso de teste enviado.' : 'Nada foi enviado. Desligue e ligue de novo as notificações.', r.enviados ? 'success' : 'error');
    } catch (e) { if (e.message !== 'sessao') aviso(e.message, 'error'); }
  }

  /* ---------- Entrada e saída ---------- */
  function mostrarEntrada() {
    $('#shell').hidden = true;
    $('#login').hidden = false;
    fecharSheet();
  }

  function mostrarApp() {
    $('#login').hidden = true;
    $('#shell').hidden = false;
    state.conhecidos = null;
    lerHash();
    desenhar();
    carregar();
  }

  $('#loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    const btn = $('#loginBtn');
    const erro = $('#loginErro');
    erro.hidden = true;
    btn.disabled = true;
    btn.textContent = 'Entrando…';
    try {
      await chamar('api/login.php', { usuario: $('#lgUsuario').value.trim(), senha: $('#lgSenha').value });
      $('#lgSenha').value = '';
      mostrarApp();
    } catch (err) {
      if (err.message !== 'sessao') { erro.textContent = err.message; erro.hidden = false; }
    }
    btn.disabled = false;
    btn.textContent = 'Entrar';
  });

  async function sair() {
    try { await chamar('api/logout.php', {}); } catch (e) { /* sessão já encerrada */ }
    const p = await estadoPush();
    if (p.sub) { chamar('api/push.php', { acao: 'cancelar', endpoint: p.sub.endpoint }).catch(() => {}); p.sub.unsubscribe().catch(() => {}); }
    if ('clearAppBadge' in navigator) navigator.clearAppBadge().catch(() => {});
    mostrarEntrada();
  }

  /* ---------- Eventos ---------- */
  let armado = null;
  document.addEventListener('click', (e) => {
    const t = e.target.closest('button, a, [data-abrir]');
    if (!t) return;

    if (t.dataset.tab) { irParaAba(t.dataset.tab); return; }
    if (t.dataset.abrir) { abrirDetalhe(Number(t.dataset.abrir)); return; }
    if (t.dataset.dia) { state.dia = t.dataset.dia; desenhar(); return; }
    if (t.dataset.status) { const [id, st] = t.dataset.status.split(':'); mudarStatus(Number(id), st); return; }
    if ('fechar' in t.dataset) { fecharSheet(); return; }
    if ('sair' in t.dataset) { sair(); return; }
    if (t.dataset.push === 'ligar') { ligarPush(); return; }
    if (t.dataset.push === 'desligar') { desligarPush(); return; }
    if (t.dataset.push === 'testar') { testarPush(); return; }
    if ('instalar' in t.dataset && state.convite) {
      state.convite.prompt();
      state.convite.userChoice.finally(() => { state.convite = null; pintarAjustes(); });
      return;
    }
    if (t.dataset.cancelar) {
      const id = Number(t.dataset.cancelar);
      if (armado === id) { armado = null; mudarStatus(id, 'cancelado'); return; }
      armado = id;
      t.classList.add('is-armed');
      t.textContent = 'Toque de novo para cancelar';
      setTimeout(() => { if (armado === id) { armado = null; t.classList.remove('is-armed'); t.textContent = 'Cancelar horário'; } }, 3500);
    }
  });

  document.addEventListener('submit', (e) => {
    const f = e.target.closest('[data-pagar]');
    if (!f) return;
    e.preventDefault();
    const st = (e.submitter && e.submitter.dataset.pstatus) || 'pago';
    registrarPagamento(Number(f.dataset.pagar), st, f);
  });

  backdrop.addEventListener('click', fecharSheet);
  document.addEventListener('keydown', (e) => { if (e.key === 'Escape') fecharSheet(); });
  $('#btnAjustes').addEventListener('click', abrirAjustes);
  $('#live').addEventListener('click', () => { aviso('Atualizando…', 'info'); carregar(); });

  function irParaAba(nome) {
    if (!['hoje', 'pedidos', 'agenda'].includes(nome)) nome = 'hoje';
    state.tab = nome;
    history.replaceState(null, '', '#' + nome);
    desenhar();
    window.scrollTo({ top: 0 });
  }
  function lerHash() { const h = location.hash.replace('#', ''); if (['hoje', 'pedidos', 'agenda'].includes(h)) state.tab = h; }

  window.addEventListener('beforeinstallprompt', (e) => { e.preventDefault(); state.convite = e; });
  window.addEventListener('appinstalled', () => { state.convite = null; });

  /* ---------- Vida útil ---------- */
  if ('serviceWorker' in navigator) {
    navigator.serviceWorker.register('sw.js', { scope: './' }).catch(() => {});
    navigator.serviceWorker.addEventListener('message', (e) => {
      if (e.data && e.data.tipo === 'abrir') { const h = (e.data.url.split('#')[1]) || 'hoje'; irParaAba(h); carregar(); }
    });
  }

  setInterval(() => { if (document.visibilityState === 'visible' && !$('#shell').hidden) carregar(); }, 20000);
  setInterval(pintarLive, 10000);
  document.addEventListener('visibilitychange', () => { if (document.visibilityState === 'visible' && !$('#shell').hidden) carregar(); });

  if (APP.logado) { lerHash(); desenhar(); carregar(); }
})();
