// =====================================================================
// Barbearia Exemplo — Wizard de agendamento (agendar.php)
// =====================================================================

(function () {
  const cfg = window.BOOKING_DATA || {};
  const TOTAL_STEPS = 4;

  const state = {
    step: 1,
    servico: null,
    barbeiro: null,
    data: null,
    hora: null,
  };

  const el = {
    steps: document.querySelectorAll('.wstep'),
    progressLine: document.getElementById('progressLine'),
    panels: document.querySelectorAll('.wizard-panel'),
    wizardSteps: document.getElementById('wizardSteps'),
    gridServicos: document.getElementById('grid-servicos'),
    gridBarbeiros: document.getElementById('grid-barbeiros'),
    btnNext1: document.getElementById('btnNext1'),
    btnNext2: document.getElementById('btnNext2'),
    btnNext3: document.getElementById('btnNext3'),
    btnSubmit: document.getElementById('btnSubmit'),
    inputData: document.getElementById('inputData'),
    slotsGrid: document.getElementById('slotsGrid'),
    slotsTitle: document.getElementById('slotsTitle'),
    summaryCard: document.getElementById('summaryCard'),
    successSummary: document.getElementById('successSummary'),
    btnWhatsConfirm: document.getElementById('btnWhatsConfirm'),
    inputNome: document.getElementById('inputNome'),
    inputTelefone: document.getElementById('inputTelefone'),
    inputEmail: document.getElementById('inputEmail'),
    inputObs: document.getElementById('inputObs'),
  };

  if (!el.gridServicos) return; // não estamos na página de agendamento

  init();

  function init() {
    setupDateBounds();
    setupSelectionGrids();
    setupNav();
    setupPhoneMask();
    goToStep(1);

    if (cfg.servicoPreSelecionado) {
      const card = el.gridServicos.querySelector(`[data-id="${cfg.servicoPreSelecionado}"]`);
      if (card) card.click();
    }
  }

  function setupDateBounds() {
    const hoje = new Date();
    const max = new Date();
    max.setDate(hoje.getDate() + (cfg.diasAgendaFutura || 30));

    el.inputData.min = formatDateInput(hoje);
    el.inputData.max = formatDateInput(max);

    el.inputData.addEventListener('change', () => {
      state.hora = null;
      el.btnNext3.disabled = true;
      if (el.inputData.value) {
        carregarHorarios(el.inputData.value);
      } else {
        el.slotsGrid.innerHTML = '';
        el.slotsTitle.textContent = 'Selecione uma data para ver os horários';
      }
    });
  }

  function formatDateInput(d) {
    const p = (n) => String(n).padStart(2, '0');
    return `${d.getFullYear()}-${p(d.getMonth() + 1)}-${p(d.getDate())}`;
  }

  function setupSelectionGrids() {
    el.gridServicos.querySelectorAll('.pick-card').forEach((card) => {
      card.addEventListener('click', () => {
        el.gridServicos.querySelectorAll('.pick-card').forEach((c) => c.classList.remove('is-selected'));
        card.classList.add('is-selected');
        state.servico = {
          id: parseInt(card.dataset.id, 10),
          nome: card.dataset.nome,
          preco: parseFloat(card.dataset.preco),
          duracao: parseInt(card.dataset.duracao, 10),
        };
        el.btnNext1.disabled = false;
      });
    });

    el.gridBarbeiros.querySelectorAll('.pick-card').forEach((card) => {
      card.addEventListener('click', () => {
        el.gridBarbeiros.querySelectorAll('.pick-card').forEach((c) => c.classList.remove('is-selected'));
        card.classList.add('is-selected');
        state.barbeiro = {
          id: parseInt(card.dataset.id, 10),
          nome: card.dataset.nome,
        };
        el.btnNext2.disabled = false;
      });
    });
  }

  function setupNav() {
    el.btnNext1.addEventListener('click', () => goToStep(2));
    el.btnNext2.addEventListener('click', () => goToStep(3));
    el.btnNext3.addEventListener('click', () => {
      renderSummary();
      goToStep(4);
    });

    document.querySelectorAll('[data-back]').forEach((btn) => {
      btn.addEventListener('click', () => goToStep(parseInt(btn.dataset.back, 10)));
    });

    el.btnSubmit.addEventListener('click', enviarAgendamento);
  }

  function setupPhoneMask() {
    el.inputTelefone.addEventListener('input', () => {
      let v = el.inputTelefone.value.replace(/\D/g, '').slice(0, 11);
      if (v.length > 6) {
        v = v.replace(/^(\d{2})(\d{5})(\d{0,4}).*/, '($1) $2-$3');
      } else if (v.length > 2) {
        v = v.replace(/^(\d{2})(\d{0,5})/, '($1) $2');
      }
      el.inputTelefone.value = v;
    });
  }

  function goToStep(n) {
    state.step = n;

    el.panels.forEach((p) => p.classList.toggle('is-active', p.dataset.panel === String(n)));

    if (n === 'success') {
      el.wizardSteps.style.display = 'none';
      return;
    }
    el.wizardSteps.style.display = '';

    el.steps.forEach((s) => {
      const stepNum = parseInt(s.dataset.step, 10);
      s.classList.toggle('is-active', stepNum === n);
      s.classList.toggle('is-done', stepNum < n);
    });

    const fraction = (n - 1) / (TOTAL_STEPS - 1);
    el.progressLine.style.setProperty('--p', fraction);

    // Desconta a faixa do modo demonstração, quando existe (--demo-h); fora dele vale 0.
    const faixa = parseInt(getComputedStyle(document.documentElement).getPropertyValue('--demo-h'), 10) || 0;
    window.scrollTo({ top: document.querySelector('.wizard').offsetTop - 100 - faixa, behavior: 'smooth' });
  }

  function carregarHorarios(data) {
    el.slotsGrid.innerHTML = '<span class="spinner" role="status" aria-label="Carregando horários"></span>';
    el.slotsTitle.textContent = 'Carregando horários...';

    const params = new URLSearchParams({
      barbeiro_id: state.barbeiro.id,
      servico_id: state.servico.id,
      data,
    });

    fetch(`api/horarios.php?${params.toString()}`)
      .then((r) => r.json())
      .then((res) => {
        if (res.erro) {
          el.slotsGrid.innerHTML = `<div class="slots-empty">${res.erro}</div>`;
          el.slotsTitle.textContent = 'Não foi possível carregar os horários';
          return;
        }

        const disponiveis = res.slots.filter((s) => s.disponivel);
        el.slotsTitle.textContent = disponiveis.length
          ? `Horários disponíveis — ${res.dia_semana}`
          : `Sem horários livres em ${res.dia_semana}`;

        if (!res.slots.length) {
          el.slotsGrid.innerHTML = '<div class="slots-empty">Não atendemos neste dia. Escolha outra data.</div>';
          return;
        }

        el.slotsGrid.innerHTML = '';
        res.slots.forEach((slot) => {
          const btn = document.createElement('button');
          btn.type = 'button';
          btn.className = 'slot-btn';
          btn.textContent = slot.hora;
          btn.disabled = !slot.disponivel;
          btn.addEventListener('click', () => {
            el.slotsGrid.querySelectorAll('.slot-btn').forEach((b) => b.classList.remove('is-selected'));
            btn.classList.add('is-selected');
            state.data = data;
            state.hora = slot.hora;
            el.btnNext3.disabled = false;
          });
          el.slotsGrid.appendChild(btn);
        });
      })
      .catch(() => {
        el.slotsGrid.innerHTML = '<div class="slots-empty">Erro ao carregar horários. Tente novamente.</div>';
      });
  }

  function renderSummary() {
    const html = `
      <div class="summary-row"><span>Serviço</span><span>${state.servico.nome}</span></div>
      <div class="summary-row"><span>Profissional</span><span>${state.barbeiro.nome}</span></div>
      <div class="summary-row"><span>Data</span><span>${formatarDataBR(state.data)}</span></div>
      <div class="summary-row"><span>Horário</span><span>${state.hora}</span></div>
      <div class="summary-row"><span>Duração</span><span>${state.servico.duracao} min</span></div>
      <div class="summary-row total"><span>Total</span><span>${formatarPreco(state.servico.preco)}</span></div>
    `;
    el.summaryCard.innerHTML = html;
  }

  function formatarDataBR(iso) {
    const [y, m, d] = iso.split('-');
    return `${d}/${m}/${y}`;
  }

  function formatarPreco(v) {
    return 'R$ ' + v.toFixed(2).replace('.', ',');
  }

  function enviarAgendamento() {
    const nome = el.inputNome.value.trim();
    const telefone = el.inputTelefone.value.trim();
    const email = el.inputEmail.value.trim();

    if (nome.length < 3) {
      showToast('Informe seu nome completo.', 'error');
      el.inputNome.focus();
      return;
    }
    if (telefone.replace(/\D/g, '').length < 10) {
      showToast('Informe um telefone/WhatsApp válido com DDD.', 'error');
      el.inputTelefone.focus();
      return;
    }
    if (email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      showToast('Informe um e-mail válido ou deixe em branco.', 'error');
      el.inputEmail.focus();
      return;
    }

    const originalHtml = el.btnSubmit.innerHTML;
    el.btnSubmit.disabled = true;
    el.btnSubmit.innerHTML = '<span class="spinner"></span> Confirmando…';

    fetch('api/agendar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        cliente_nome: nome,
        cliente_telefone: telefone,
        cliente_email: email,
        observacoes: el.inputObs.value.trim(),
        servico_id: state.servico.id,
        barbeiro_id: state.barbeiro.id,
        data: state.data,
        hora: state.hora,
        csrf_token: cfg.csrfToken,
      }),
    })
      .then((r) => r.json().then((body) => ({ ok: r.ok, body })))
      .then(({ ok, body }) => {
        if (!ok || body.erro) {
          showToast(body.erro || 'Não foi possível concluir o agendamento.', 'error');
          el.btnSubmit.disabled = false;
          el.btnSubmit.innerHTML = originalHtml;
          if (String(body.erro || '').toLowerCase().includes('reservado')) {
            carregarHorarios(state.data);
          }
          return;
        }

        mostrarSucesso(body.agendamento);
      })
      .catch(() => {
        showToast('Erro de conexão. Verifique sua internet e tente novamente.', 'error');
        el.btnSubmit.disabled = false;
        el.btnSubmit.innerHTML = originalHtml;
      });
  }

  function mostrarSucesso(ag) {
    el.successSummary.innerHTML = `
      <div class="summary-row"><span>Serviço</span><span>${ag.servico}</span></div>
      <div class="summary-row"><span>Profissional</span><span>${ag.barbeiro}</span></div>
      <div class="summary-row"><span>Data</span><span>${ag.data_formatada}</span></div>
      <div class="summary-row"><span>Horário</span><span>${ag.hora}</span></div>
      <div class="summary-row total"><span>Total</span><span>${formatarPreco(ag.preco)}</span></div>
    `;

    const msg = encodeURIComponent(
      `Olá! Acabei de agendar: ${ag.servico} com ${ag.barbeiro} em ${ag.data_formatada} às ${ag.hora}. Poderiam confirmar?`
    );
    el.btnWhatsConfirm.href = `https://wa.me/${cfg.whatsapp}?text=${msg}`;

    goToStep('success');
  }

  function showToast(msg, type) {
    if (typeof window.showToast === 'function') {
      window.showToast(msg, type);
    } else {
      alert(msg);
    }
  }
})();
