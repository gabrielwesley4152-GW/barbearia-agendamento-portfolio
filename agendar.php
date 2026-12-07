<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
iniciarSessao();

$pdo = getConnection();
$servicos = $pdo->query('SELECT * FROM servicos WHERE ativo = 1 ORDER BY ordem ASC')->fetchAll();
$barbeiros = $pdo->query('SELECT * FROM barbeiros WHERE ativo = 1 ORDER BY ordem ASC')->fetchAll();

$servicoPreSelecionado = filter_input(INPUT_GET, 'servico', FILTER_VALIDATE_INT) ?: null;

$pageTitle = 'Agendar horário — ' . getConfig('nome_barbearia', 'Barbearia Exemplo');
$metaDescricao = 'Escolha o serviço, o dia e o horário e agende em cerca de um minuto.';
$extraStyles = ['assets/css/agendamento.css'];
$extraScripts = ['assets/js/agendamento.js'];

$token = csrfToken();

function iniciaisBarbeiro(string $nome): string
{
    $partes = preg_split('/\s+/', trim($nome));
    $ini = mb_substr($partes[0] ?? '', 0, 1);
    if (count($partes) > 1) {
        $ini .= mb_substr($partes[count($partes) - 1], 0, 1);
    }
    return mb_strtoupper($ini);
}

require __DIR__ . '/includes/header.php';
?>

<section class="book-hero wrap">
  <h1>Agende seu horário</h1>
  <p>Escolha o serviço, o dia e o horário. Leva cerca de um minuto.</p>
</section>

<div class="wizard wrap">
  <ol class="wizard-steps" id="wizardSteps" aria-label="Etapas do agendamento">
    <li class="progress-line" id="progressLine" aria-hidden="true"></li>
    <li class="wstep is-active" data-step="1"><span class="circle"><span>1</span></span><span class="wlabel">Serviço</span></li>
    <li class="wstep" data-step="2"><span class="circle"><span>2</span></span><span class="wlabel">Profissional</span></li>
    <li class="wstep" data-step="3"><span class="circle"><span>3</span></span><span class="wlabel">Data e hora</span></li>
    <li class="wstep" data-step="4"><span class="circle"><span>4</span></span><span class="wlabel">Seus dados</span></li>
  </ol>

  <div id="wizardPanels">
    <!-- Passo 1: serviço -->
    <div class="wizard-panel is-active" data-panel="1">
      <div class="wizard-card">
        <h2>Escolha o serviço</h2>
        <div class="pick-grid" id="grid-servicos">
          <?php foreach ($servicos as $s): ?>
          <button type="button" class="pick-card"
                  data-id="<?= (int) $s['id'] ?>"
                  data-nome="<?= e($s['nome']) ?>"
                  data-preco="<?= (float) $s['preco'] ?>"
                  data-duracao="<?= (int) $s['duracao_min'] ?>">
            <span class="pc-body">
              <b><?= e($s['nome']) ?></b>
              <small><?= (int) $s['duracao_min'] ?> min</small>
            </span>
            <span class="pick-price"><?= e(formatarPreco((float) $s['preco'])) ?></span>
            <span class="pc-check"><?= icon('check') ?></span>
          </button>
          <?php endforeach; ?>
        </div>
        <div class="wizard-nav">
          <span></span>
          <button type="button" class="btn btn-lg" id="btnNext1" disabled>Continuar <?= icon('arrow-right', 'ic-nudge') ?></button>
        </div>
      </div>
    </div>

    <!-- Passo 2: barbeiro -->
    <div class="wizard-panel" data-panel="2">
      <div class="wizard-card">
        <h2>Escolha o profissional</h2>
        <div class="pick-grid" id="grid-barbeiros">
          <?php foreach ($barbeiros as $b): ?>
          <button type="button" class="pick-card barber-pick" data-id="<?= (int) $b['id'] ?>" data-nome="<?= e($b['nome']) ?>">
            <span class="pc-icon" aria-hidden="true"><?= e(iniciaisBarbeiro($b['nome'])) ?></span>
            <span class="pc-body">
              <b><?= e($b['nome']) ?></b>
              <small><?= e($b['especialidade'] ?? '') ?></small>
            </span>
            <span class="pc-check"><?= icon('check') ?></span>
          </button>
          <?php endforeach; ?>
        </div>
        <div class="wizard-nav">
          <button type="button" class="btn btn-lg btn-line" data-back="1"><?= icon('arrow-left') ?> Voltar</button>
          <button type="button" class="btn btn-lg" id="btnNext2" disabled>Continuar <?= icon('arrow-right', 'ic-nudge') ?></button>
        </div>
      </div>
    </div>

    <!-- Passo 3: data e hora -->
    <div class="wizard-panel" data-panel="3">
      <div class="wizard-card">
        <h2>Escolha data e horário</h2>
        <div class="form-group">
          <label for="inputData">Data do atendimento</label>
          <input type="date" id="inputData">
        </div>

        <div class="slots-wrap">
          <p class="slots-title"><?= icon('clock') ?> <span id="slotsTitle">Selecione uma data para ver os horários</span></p>
          <div class="slots-grid" id="slotsGrid"></div>
        </div>

        <div class="wizard-nav">
          <button type="button" class="btn btn-lg btn-line" data-back="2"><?= icon('arrow-left') ?> Voltar</button>
          <button type="button" class="btn btn-lg" id="btnNext3" disabled>Continuar <?= icon('arrow-right', 'ic-nudge') ?></button>
        </div>
      </div>
    </div>

    <!-- Passo 4: dados do cliente -->
    <div class="wizard-panel" data-panel="4">
      <div class="wizard-card">
        <h2>Seus dados</h2>

        <div class="ticket" id="summaryCard"></div>
        <?php if (demoAtivo()): ?><p class="demo-aviso" style="margin:0 0 1rem;color:#93c5fd">Demonstração: use um nome e um telefone fictícios. Tudo é apagado em poucas horas.</p><?php endif; ?>

        <div class="form-row">
          <div class="form-group">
            <label for="inputNome">Nome completo</label>
            <input type="text" id="inputNome" placeholder="Digite seu nome" maxlength="120" autocomplete="name">
          </div>
          <div class="form-group">
            <label for="inputTelefone">WhatsApp / telefone</label>
            <input type="tel" id="inputTelefone" placeholder="(82) 99999-9999" maxlength="20" autocomplete="tel" inputmode="tel">
          </div>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="inputEmail">E-mail (opcional)</label>
            <input type="email" id="inputEmail" placeholder="seuemail@exemplo.com" maxlength="150" autocomplete="email">
          </div>
          <div class="form-group">
            <label for="inputObs">Observações (opcional)</label>
            <input type="text" id="inputObs" placeholder="Alguma preferência?" maxlength="255">
          </div>
        </div>

        <div class="wizard-nav">
          <button type="button" class="btn btn-lg btn-line" data-back="3"><?= icon('arrow-left') ?> Voltar</button>
          <button type="button" class="btn btn-lg" id="btnSubmit"><?= icon('calendar') ?> Confirmar agendamento</button>
        </div>
      </div>
    </div>

    <!-- Sucesso -->
    <div class="wizard-panel" data-panel="success">
      <div class="wizard-card success-panel">
        <svg class="success-check" viewBox="0 0 64 64" aria-hidden="true" focusable="false">
          <circle cx="32" cy="32" r="29" />
          <path d="M19 33.5l9.5 9.5L46 24" />
        </svg>
        <h2>Agendamento realizado!</h2>
        <p>Guarde os detalhes abaixo. Se quiser, confirme com a gente pelo WhatsApp.</p>
        <div class="ticket" id="successSummary"></div>
        <div class="success-actions">
          <a href="index.php" class="btn btn-lg btn-line"><?= icon('arrow-left') ?> Voltar ao site</a>
          <a href="#" id="btnWhatsConfirm" target="_blank" rel="noopener" class="btn btn-lg"><?= icon('whatsapp') ?> Confirmar no WhatsApp</a>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
  window.BOOKING_DATA = {
    csrfToken: <?= json_encode($token) ?>,
    servicoPreSelecionado: <?= json_encode($servicoPreSelecionado) ?>,
    diasAgendaFutura: <?= (int) getConfig('dias_agenda_futura', '30') ?>,
    whatsapp: <?= json_encode(getConfig('whatsapp', '')) ?>,
    nomeBarbearia: <?= json_encode(getConfig('nome_barbearia', '')) ?>
  };
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>
