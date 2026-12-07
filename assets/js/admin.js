// =====================================================================
// Barbearia Exemplo — Scripts do painel administrativo
// =====================================================================

document.addEventListener('DOMContentLoaded', () => {
  initSidebar();
  initStatusActions();
  initDeleteActions();
  initModals();
  initNovoAgendamento();
  initServicoModal();
  initBarbeiroModal();
  initPagamentoModal();
});

const CSRF = window.ADMIN_CSRF || '';

function toast(msg, type = 'info') {
  document.querySelectorAll('.toast').forEach((t) => t.remove());

  const icons = { info: 'fa-circle-info', success: 'fa-circle-check', error: 'fa-circle-exclamation' };
  const el = document.createElement('div');
  el.className = `toast toast-${type}`;
  el.innerHTML = `<i class="fa-solid ${icons[type] || icons.info}"></i><span>${msg}</span>`;
  document.body.appendChild(el);

  requestAnimationFrame(() => el.classList.add('is-visible'));
  setTimeout(() => {
    el.classList.remove('is-visible');
    setTimeout(() => el.remove(), 400);
  }, 4200);
}

/* ---------- Sidebar mobile ---------- */
function initSidebar() {
  const toggle = document.getElementById('mobileToggle');
  const sidebar = document.getElementById('sidebar');
  if (!toggle || !sidebar) return;

  toggle.addEventListener('click', () => sidebar.classList.toggle('is-open'));
  document.addEventListener('click', (e) => {
    if (sidebar.classList.contains('is-open') && !sidebar.contains(e.target) && e.target !== toggle && !toggle.contains(e.target)) {
      sidebar.classList.remove('is-open');
    }
  });
}

/* ---------- Ações de status (confirmar / concluir / cancelar) ---------- */
function initStatusActions() {
  document.querySelectorAll('[data-action="status"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const id = btn.dataset.id;
      const status = btn.dataset.status;

      fetch('api/agendamento_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, status, csrf_token: CSRF }),
      })
        .then((r) => r.json())
        .then((res) => {
          if (res.erro) return toast(res.erro, 'error');
          atualizarLinhaStatus(id, status);
          toast('Status atualizado com sucesso.', 'success');
        })
        .catch(() => toast('Erro de conexão.', 'error'));
    });
  });
}

function atualizarLinhaStatus(id, status) {
  const row = document.querySelector(`tr[data-row-id="${id}"]`);
  if (!row) return;

  const badge = row.querySelector('.badge');
  if (badge) {
    badge.className = `badge badge-${status}`;
    badge.textContent = status;
  }

  const actionsCell = row.querySelector('.row-actions');
  if (!actionsCell) return;

  let html = '';
  if (status === 'pendente') {
    html += `<button class="icon-btn success" title="Confirmar" data-action="status" data-id="${id}" data-status="confirmado"><i class="fa-solid fa-check"></i></button>`;
  }
  if (status === 'confirmado') {
    html += `<button class="icon-btn success" title="Concluir" data-action="status" data-id="${id}" data-status="concluido"><i class="fa-solid fa-flag-checkered"></i></button>`;
  }
  if (status !== 'cancelado' && status !== 'concluido') {
    html += `<button class="icon-btn danger" title="Cancelar" data-action="status" data-id="${id}" data-status="cancelado"><i class="fa-solid fa-xmark"></i></button>`;
  }
  if (actionsCell.querySelector('[data-action="excluir"]')) {
    html += `<button class="icon-btn danger" title="Excluir" data-action="excluir" data-id="${id}"><i class="fa-solid fa-trash"></i></button>`;
  }

  actionsCell.innerHTML = html;
  initStatusActions();
  initDeleteActions();
}

/* ---------- Exclusão (agendamentos, serviços, barbeiros) ---------- */
function initDeleteActions() {
  document.querySelectorAll('[data-action="excluir"]').forEach((btn) => {
    if (btn.dataset.bound) return;
    btn.dataset.bound = '1';

    btn.addEventListener('click', () => {
      if (!confirm('Tem certeza que deseja excluir este registro?')) return;

      const row = btn.closest('tr');
      const id = btn.dataset.id;
      const endpoint = resolveDeleteEndpoint();

      fetch(endpoint, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id, csrf_token: CSRF }),
      })
        .then((r) => r.json())
        .then((res) => {
          if (res.erro) return toast(res.erro, 'error');
          if (res.desativado) {
            toast('Registro possui histórico e foi desativado em vez de excluído.', 'info');
            setTimeout(() => window.location.reload(), 900);
            return;
          }
          if (row) {
            row.style.transition = 'opacity .3s ease';
            row.style.opacity = '0';
            setTimeout(() => row.remove(), 300);
          }
          toast('Excluído com sucesso.', 'success');
        })
        .catch(() => toast('Erro de conexão.', 'error'));
    });
  });
}

function resolveDeleteEndpoint() {
  const path = window.location.pathname;
  if (path.includes('servicos.php')) return 'api/servico_excluir.php';
  if (path.includes('barbeiros.php')) return 'api/barbeiro_excluir.php';
  return 'api/agendamento_excluir.php';
}

/* ---------- Modais genéricos ---------- */
function initModals() {
  document.querySelectorAll('.modal-overlay').forEach((overlay) => {
    overlay.addEventListener('click', (e) => {
      if (e.target === overlay) closeModal(overlay);
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach((btn) => {
    btn.addEventListener('click', () => closeModal(btn.closest('.modal-overlay')));
  });
}

function openModal(overlay) {
  overlay.classList.add('is-open');
  document.body.style.overflow = 'hidden';
}

function closeModal(overlay) {
  if (!overlay) return;
  overlay.classList.remove('is-open');
  document.body.style.overflow = '';
}

/* ---------- Modal: Novo Agendamento ---------- */
function initNovoAgendamento() {
  const btnAbrir = document.getElementById('btnNovoAgendamento');
  const modal = document.getElementById('modalNovo');
  if (!btnAbrir || !modal) return;

  const servicoSel = document.getElementById('novoServico');
  const barbeiroSel = document.getElementById('novoBarbeiro');
  const dataInput = document.getElementById('novoData');
  const horarioSel = document.getElementById('novoHorario');
  const btnSalvar = document.getElementById('btnSalvarNovo');

  btnAbrir.addEventListener('click', () => {
    ['novoServico', 'novoBarbeiro', 'novoData', 'novoNome', 'novoTelefone', 'novoEmail', 'novoObs'].forEach((id) => {
      const field = document.getElementById(id);
      if (field) field.value = '';
    });
    horarioSel.innerHTML = '<option value="">Selecione data/serviço/barbeiro</option>';
    openModal(modal);
  });

  [servicoSel, barbeiroSel, dataInput].forEach((field) => {
    field.addEventListener('change', carregarHorariosNovo);
  });

  function carregarHorariosNovo() {
    if (!servicoSel.value || !barbeiroSel.value || !dataInput.value) return;

    horarioSel.innerHTML = '<option value="">Carregando...</option>';

    const params = new URLSearchParams({
      barbeiro_id: barbeiroSel.value,
      servico_id: servicoSel.value,
      data: dataInput.value,
    });

    fetch(`../api/horarios.php?${params.toString()}`)
      .then((r) => r.json())
      .then((res) => {
        if (res.erro || !res.slots.length) {
          horarioSel.innerHTML = '<option value="">Sem horários disponíveis</option>';
          return;
        }
        const disponiveis = res.slots.filter((s) => s.disponivel);
        if (!disponiveis.length) {
          horarioSel.innerHTML = '<option value="">Sem horários disponíveis</option>';
          return;
        }
        horarioSel.innerHTML = '<option value="">Selecione...</option>' +
          disponiveis.map((s) => `<option value="${s.hora}">${s.hora}</option>`).join('');
      })
      .catch(() => { horarioSel.innerHTML = '<option value="">Erro ao carregar</option>'; });
  }

  btnSalvar.addEventListener('click', () => {
    const nome = document.getElementById('novoNome').value.trim();
    const telefone = document.getElementById('novoTelefone').value.trim();

    if (!servicoSel.value || !barbeiroSel.value || !dataInput.value || !horarioSel.value) {
      return toast('Preencha serviço, barbeiro, data e horário.', 'error');
    }
    if (nome.length < 3) return toast('Informe o nome do cliente.', 'error');
    if (telefone.replace(/\D/g, '').length < 10) return toast('Informe um telefone válido.', 'error');

    btnSalvar.disabled = true;

    fetch('../api/agendar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        servico_id: servicoSel.value,
        barbeiro_id: barbeiroSel.value,
        data: dataInput.value,
        hora: horarioSel.value,
        cliente_nome: nome,
        cliente_telefone: telefone,
        cliente_email: document.getElementById('novoEmail').value.trim(),
        observacoes: document.getElementById('novoObs').value.trim(),
        csrf_token: CSRF,
      }),
    })
      .then((r) => r.json())
      .then((res) => {
        btnSalvar.disabled = false;
        if (res.erro) return toast(res.erro, 'error');
        toast('Agendamento criado com sucesso.', 'success');
        closeModal(modal);
        setTimeout(() => window.location.reload(), 700);
      })
      .catch(() => {
        btnSalvar.disabled = false;
        toast('Erro de conexão.', 'error');
      });
  });
}

/* ---------- Modal: Serviço (criar/editar) ---------- */
function initServicoModal() {
  const modal = document.getElementById('modalServico');
  if (!modal) return;

  const btnNovo = document.getElementById('btnNovoServico');
  const titulo = document.getElementById('modalServicoTitulo');
  const btnSalvar = document.getElementById('btnSalvarServico');

  const campos = {
    id: document.getElementById('servicoId'),
    nome: document.getElementById('servicoNome'),
    descricao: document.getElementById('servicoDescricao'),
    duracao: document.getElementById('servicoDuracao'),
    preco: document.getElementById('servicoPreco'),
    icone: document.getElementById('servicoIcone'),
    ativo: document.getElementById('servicoAtivo'),
  };

  btnNovo.addEventListener('click', () => {
    titulo.firstChild.textContent = 'Novo Serviço ';
    campos.id.value = '';
    campos.nome.value = '';
    campos.descricao.value = '';
    campos.duracao.value = 30;
    campos.preco.value = 0;
    campos.icone.value = 'fa-scissors';
    campos.ativo.checked = true;
    openModal(modal);
  });

  document.querySelectorAll('[data-action="editar"][data-duracao]').forEach((btn) => {
    btn.addEventListener('click', () => {
      titulo.firstChild.textContent = 'Editar Serviço ';
      campos.id.value = btn.dataset.id;
      campos.nome.value = btn.dataset.nome;
      campos.descricao.value = btn.dataset.descricao;
      campos.duracao.value = btn.dataset.duracao;
      campos.preco.value = btn.dataset.preco;
      campos.icone.value = btn.dataset.icone;
      campos.ativo.checked = btn.dataset.ativo === '1';
      openModal(modal);
    });
  });

  btnSalvar.addEventListener('click', () => {
    if (campos.nome.value.trim().length < 2) return toast('Informe o nome do serviço.', 'error');
    if (!campos.duracao.value || parseInt(campos.duracao.value, 10) < 5) return toast('Duração mínima de 5 minutos.', 'error');

    btnSalvar.disabled = true;

    fetch('api/servico_salvar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id: campos.id.value || null,
        nome: campos.nome.value.trim(),
        descricao: campos.descricao.value.trim(),
        duracao_min: campos.duracao.value,
        preco: campos.preco.value,
        icone: campos.icone.value,
        ativo: campos.ativo.checked ? 1 : 0,
        csrf_token: CSRF,
      }),
    })
      .then((r) => r.json())
      .then((res) => {
        btnSalvar.disabled = false;
        if (res.erro) return toast(res.erro, 'error');
        toast('Serviço salvo com sucesso.', 'success');
        closeModal(modal);
        setTimeout(() => window.location.reload(), 600);
      })
      .catch(() => { btnSalvar.disabled = false; toast('Erro de conexão.', 'error'); });
  });
}

/* ---------- Modal: Barbeiro (criar/editar + agenda semanal) ---------- */
function initBarbeiroModal() {
  const modal = document.getElementById('modalBarbeiro');
  if (!modal) return;

  const btnNovo = document.getElementById('btnNovoBarbeiro');
  const titulo = document.getElementById('modalBarbeiroTitulo');
  const btnSalvar = document.getElementById('btnSalvarBarbeiro');

  const campos = {
    id: document.getElementById('barbeiroId'),
    nome: document.getElementById('barbeiroNome'),
    especialidade: document.getElementById('barbeiroEspecialidade'),
    instagram: document.getElementById('barbeiroInstagram'),
    cor: document.getElementById('barbeiroCor'),
    ativo: document.getElementById('barbeiroAtivo'),
  };

  function resetSchedule() {
    document.querySelectorAll('.dia-ativo').forEach((cb) => {
      const dia = parseInt(cb.dataset.dia, 10);
      cb.checked = dia >= 1 && dia <= 6;
    });
    document.querySelectorAll('.dia-inicio').forEach((i) => (i.value = '09:00'));
    document.querySelectorAll('.dia-fim').forEach((i) => (i.value = '19:00'));
  }

  btnNovo.addEventListener('click', () => {
    titulo.firstChild.textContent = 'Novo Barbeiro ';
    campos.id.value = '';
    campos.nome.value = '';
    campos.especialidade.value = '';
    campos.instagram.value = '';
    campos.cor.value = '#c9a04d';
    campos.ativo.checked = true;
    resetSchedule();
    openModal(modal);
  });

  document.querySelectorAll('[data-action="editar"][data-especialidade]').forEach((btn) => {
    btn.addEventListener('click', () => {
      titulo.firstChild.textContent = 'Editar Barbeiro ';
      campos.id.value = btn.dataset.id;
      campos.nome.value = btn.dataset.nome;
      campos.especialidade.value = btn.dataset.especialidade;
      campos.instagram.value = btn.dataset.instagram;
      campos.cor.value = btn.dataset.cor;
      campos.ativo.checked = btn.dataset.ativo === '1';
      resetSchedule();

      fetch(`api/barbeiro_horarios.php?id=${btn.dataset.id}`)
        .then((r) => r.json())
        .then((res) => {
          document.querySelectorAll('.dia-ativo').forEach((cb) => {
            const dia = cb.dataset.dia;
            const info = res.horarios ? res.horarios[dia] : null;
            cb.checked = !!info;
            if (info) {
              document.querySelector(`.dia-inicio[data-dia="${dia}"]`).value = info.inicio;
              document.querySelector(`.dia-fim[data-dia="${dia}"]`).value = info.fim;
            }
          });
        });

      openModal(modal);
    });
  });

  btnSalvar.addEventListener('click', () => {
    if (campos.nome.value.trim().length < 2) return toast('Informe o nome do barbeiro.', 'error');

    const horarios = Array.from(document.querySelectorAll('.dia-ativo')).map((cb) => ({
      dia_semana: cb.dataset.dia,
      ativo: cb.checked,
      inicio: document.querySelector(`.dia-inicio[data-dia="${cb.dataset.dia}"]`).value,
      fim: document.querySelector(`.dia-fim[data-dia="${cb.dataset.dia}"]`).value,
    }));

    btnSalvar.disabled = true;

    fetch('api/barbeiro_salvar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        id: campos.id.value || null,
        nome: campos.nome.value.trim(),
        especialidade: campos.especialidade.value.trim(),
        instagram: campos.instagram.value.trim(),
        cor: campos.cor.value,
        ativo: campos.ativo.checked ? 1 : 0,
        horarios,
        csrf_token: CSRF,
      }),
    })
      .then((r) => r.json())
      .then((res) => {
        btnSalvar.disabled = false;
        if (res.erro) return toast(res.erro, 'error');
        toast('Barbeiro salvo com sucesso.', 'success');
        closeModal(modal);
        setTimeout(() => window.location.reload(), 600);
      })
      .catch(() => { btnSalvar.disabled = false; toast('Erro de conexão.', 'error'); });
  });
}

/* ---------- Modal: Registrar Pagamento ---------- */
function initPagamentoModal() {
  const modal = document.getElementById('modalPagamento');
  if (!modal) return;

  const btnSalvar = document.getElementById('btnSalvarPagamento');
  const campos = {
    agendamentoId: document.getElementById('pagAgendamentoId'),
    valor: document.getElementById('pagValor'),
    forma: document.getElementById('pagForma'),
    status: document.getElementById('pagStatus'),
    obs: document.getElementById('pagObs'),
  };

  document.querySelectorAll('[data-action="pagamento"]').forEach((btn) => {
    btn.addEventListener('click', () => {
      campos.agendamentoId.value = btn.dataset.id;
      campos.valor.value = btn.dataset.valor;
      campos.forma.value = btn.dataset.forma;
      campos.status.value = btn.dataset.status;
      campos.obs.value = btn.dataset.obs || '';
      openModal(modal);
    });
  });

  btnSalvar.addEventListener('click', () => {
    const valor = parseFloat(campos.valor.value);
    if (isNaN(valor) || valor < 0) return toast('Informe um valor válido.', 'error');

    btnSalvar.disabled = true;

    fetch('api/pagamento_marcar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        agendamento_id: campos.agendamentoId.value,
        valor,
        forma_pagamento: campos.forma.value,
        status: campos.status.value,
        observacoes: campos.obs.value.trim(),
        csrf_token: CSRF,
      }),
    })
      .then((r) => r.json())
      .then((res) => {
        btnSalvar.disabled = false;
        if (res.erro) return toast(res.erro, 'error');

        const row = document.querySelector(`tr[data-row-id="${campos.agendamentoId.value}"]`);
        if (row) {
          const badge = row.querySelector('[data-pagamento-badge]');
          if (badge) {
            badge.className = `badge badge-pagamento-${res.status}`;
            badge.textContent = res.status;
          }
          const trigger = row.querySelector('[data-action="pagamento"]');
          if (trigger) {
            trigger.dataset.valor = valor;
            trigger.dataset.forma = campos.forma.value;
            trigger.dataset.status = res.status;
            trigger.dataset.obs = campos.obs.value.trim();
          }
        }

        toast('Pagamento atualizado com sucesso.', 'success');
        closeModal(modal);
      })
      .catch(() => { btnSalvar.disabled = false; toast('Erro de conexão.', 'error'); });
  });
}
