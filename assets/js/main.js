// =====================================================================
// Barbearia Exemplo — Scripts do site público (vanilla JS, sem dependências)
// =====================================================================

(function () {
  'use strict';

  const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  const ready = (fn) => (document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', fn) : fn());

  ready(() => {
    initHeader();
    initMenu();
    initPole();
    initReveal();
    initOpenStatus();
    initVoices();
    initDock();
  });

  /* ---------- Cabeçalho: ganha fundo ao rolar ---------- */
  function initHeader() {
    const header = document.getElementById('siteHeader');
    if (!header) return;
    const update = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    update();
    window.addEventListener('scroll', update, { passive: true });
  }

  /* ---------- Menu do celular ---------- */
  function initMenu() {
    const btn = document.getElementById('menuBtn');
    const nav = document.getElementById('nav');
    const header = document.getElementById('siteHeader');
    if (!btn || !nav) return;

    const set = (open) => {
      nav.classList.toggle('is-open', open);
      header.classList.toggle('menu-open', open);
      document.body.classList.toggle('menu-open', open);
      btn.setAttribute('aria-expanded', String(open));
      btn.setAttribute('aria-label', open ? 'Fechar menu' : 'Abrir menu');
      btn.innerHTML = `<svg class="ic" aria-hidden="true" focusable="false"><use href="#i-${open ? 'x' : 'menu'}"/></svg>`;
    };

    btn.addEventListener('click', () => set(!nav.classList.contains('is-open')));
    nav.querySelectorAll('a').forEach((a) => a.addEventListener('click', () => set(false)));
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape') set(false); });
    window.matchMedia('(min-width: 900px)').addEventListener('change', (e) => { if (e.matches) set(false); });
  }

  /* ---------- O poste gira com a rolagem ---------- */
  function initPole() {
    const pole = document.getElementById('pole');
    if (!pole || reduceMotion) return;

    const mobile = window.matchMedia('(max-width: 899px)');
    let ticking = false;

    const paint = () => {
      ticking = false;
      const period = mobile.matches ? 16 : 28;
      pole.style.setProperty('--pole-y', ((window.scrollY * 0.35) % period).toFixed(2) + 'px');
    };

    window.addEventListener('scroll', () => {
      if (!ticking) { ticking = true; requestAnimationFrame(paint); }
    }, { passive: true });
    paint();
  }

  /* ---------- Entradas ao rolar: visível por padrão, esconde só o que está abaixo da dobra ---------- */
  function initReveal() {
    const items = Array.from(document.querySelectorAll('[data-rv]'));
    if (!items.length || reduceMotion || !('IntersectionObserver' in window)) return;

    const vh = window.innerHeight;
    const pending = items.filter((el) => el.getBoundingClientRect().top > vh * 0.92);
    pending.forEach((el) => el.classList.add('rv-pending'));

    const done = (el) => {
      el.classList.add('rv-revealing');
      el.classList.remove('rv-pending');
      setTimeout(() => el.classList.remove('rv-revealing'), 1200);
    };

    const io = new IntersectionObserver((entries) => {
      entries.forEach((entry) => {
        if (entry.isIntersecting) {
          done(entry.target);
          io.unobserve(entry.target);
        }
      });
    }, { rootMargin: '0px 0px -8% 0px' });
    pending.forEach((el) => io.observe(el));

    // Saltos grandes de rolagem (arrastar a barra, Home/End) podem pular um elemento sem cruzá-lo.
    let ticking = false;
    window.addEventListener('scroll', () => {
      if (ticking) return;
      ticking = true;
      requestAnimationFrame(() => {
        ticking = false;
        document.querySelectorAll('.rv-pending').forEach((el) => {
          if (el.getBoundingClientRect().top < window.innerHeight) {
            done(el);
            io.unobserve(el);
          }
        });
      });
    }, { passive: true });
  }

  /* ---------- "Aberto agora": calculado no relógio de Brasília ---------- */
  function initOpenStatus() {
    const box = document.getElementById('openStatus');
    if (!box) return;

    let hours;
    try { hours = JSON.parse(box.dataset.hours || '{}'); } catch (e) { return; }

    const textEl = box.querySelector('.status-text');
    const daysEl = box.querySelector('.status-days');
    if (daysEl) daysEl.hidden = false;
    const dias = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];
    const short = { Sun: 0, Mon: 1, Tue: 2, Wed: 3, Thu: 4, Fri: 5, Sat: 6 };
    const curta = (hhmm) => { const [h, m] = hhmm.split(':'); return Number(h) + 'h' + (m === '00' ? '' : m); };
    const minutos = (hhmm) => { const [h, m] = hhmm.split(':').map(Number); return h * 60 + m; };

    const agoraLocal = () => {
      const p = new Intl.DateTimeFormat('en-US', { timeZone: 'America/Sao_Paulo', weekday: 'short', hour: '2-digit', minute: '2-digit', hourCycle: 'h23' })
        .formatToParts(new Date()).reduce((acc, part) => { acc[part.type] = part.value; return acc; }, {});
      return { dow: short[p.weekday], min: Number(p.hour) * 60 + Number(p.minute) };
    };

    const update = () => {
      const { dow, min } = agoraLocal();
      const hoje = hours[dow];

      document.querySelectorAll('#hoursList li').forEach((li) => li.classList.toggle('is-today', Number(li.dataset.dow) === dow));

      if (hoje && min >= minutos(hoje.ini) && min < minutos(hoje.fim)) {
        box.dataset.state = 'open';
        textEl.innerHTML = `<strong>Aberto agora</strong> · fecha às ${curta(hoje.fim)}`;
        return;
      }

      box.dataset.state = 'closed';
      if (hoje && min < minutos(hoje.ini)) {
        textEl.innerHTML = `<strong>Fechado agora</strong> · abre hoje às ${curta(hoje.ini)}`;
        return;
      }
      for (let i = 1; i <= 7; i += 1) {
        const d = (dow + i) % 7;
        if (hours[d]) {
          const quando = i === 1 ? 'amanhã' : dias[d];
          textEl.innerHTML = `<strong>Fechado agora</strong> · abre ${quando} às ${curta(hours[d].ini)}`;
          return;
        }
      }
    };

    update();
    setInterval(update, 60000);
  }

  /* ---------- Barra de ação do celular: some enquanto os botões do hero estão na tela ---------- */
  function initDock() {
    const dock = document.querySelector('.dock');
    const heroActions = document.querySelector('.hero .actions');
    if (!dock || !heroActions || !('IntersectionObserver' in window)) return;

    new IntersectionObserver((entries) => {
      entries.forEach((entry) => dock.classList.toggle('is-tucked', entry.isIntersecting));
    }, { threshold: 0.6 }).observe(heroActions);
  }

  /* ---------- Depoimentos: rolagem com encaixe (deslizar no celular) ---------- */
  function initVoices() {
    const track = document.getElementById('voicesTrack');
    if (!track) return;
    const cards = Array.from(track.querySelectorAll('.quote'));
    const count = document.getElementById('vCount');
    const prev = document.getElementById('vPrev');
    const next = document.getElementById('vNext');

    const step = () => {
      const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
      return cards[0].getBoundingClientRect().width + gap;
    };
    const index = () => Math.min(cards.length - 1, Math.max(0, Math.round(track.scrollLeft / step())));
    const go = (i) => track.scrollTo({ left: i * step(), behavior: reduceMotion ? 'auto' : 'smooth' });
    const paint = () => { if (count) count.textContent = `${index() + 1} / ${cards.length}`; };

    prev?.addEventListener('click', () => go(Math.max(0, index() - 1)));
    next?.addEventListener('click', () => go(Math.min(cards.length - 1, index() + 1)));
    track.addEventListener('scroll', () => requestAnimationFrame(paint), { passive: true });
    paint();
  }

  /* ---------- Aviso (usado também pela página de agendamento) ---------- */
  window.showToast = function showToast(message, type) {
    document.querySelectorAll('.toast').forEach((t) => t.remove());

    const icons = { info: 'clock', success: 'check', error: 'x' };
    const toast = document.createElement('div');
    toast.className = `toast toast-${type || 'info'}`;
    toast.setAttribute('role', 'status');
    toast.innerHTML = `<svg class="ic" aria-hidden="true" focusable="false"><use href="#i-${icons[type] || icons.info}"/></svg><span></span>`;
    toast.querySelector('span').textContent = message;
    document.body.appendChild(toast);

    requestAnimationFrame(() => toast.classList.add('is-visible'));
    setTimeout(() => {
      toast.classList.remove('is-visible');
      setTimeout(() => toast.remove(), 400);
    }, 4200);
  };
})();
