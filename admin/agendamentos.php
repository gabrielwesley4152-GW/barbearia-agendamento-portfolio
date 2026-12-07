<?php
declare(strict_types=1);

$adminPageTitle = 'Agendamentos';
$adminPageSub = 'Gerencie todos os horários marcados';
$activeMenu = 'agendamentos';

require __DIR__ . '/includes/layout_top.php';

$pdo = getConnection();

$filtroData = $_GET['data'] ?? '';
$filtroStatus = $_GET['status'] ?? '';
$filtroPagamento = $_GET['pagamento'] ?? '';
$filtroBarbeiro = filter_input(INPUT_GET, 'barbeiro_id', FILTER_VALIDATE_INT);

$where = [];
$params = [];

if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $filtroData)) {
    $where[] = 'a.data = ?';
    $params[] = $filtroData;
}
if (in_array($filtroStatus, ['pendente', 'confirmado', 'concluido', 'cancelado'], true)) {
    $where[] = 'a.status = ?';
    $params[] = $filtroStatus;
}
if (in_array($filtroPagamento, ['pendente', 'pago', 'estornado'], true)) {
    $where[] = "COALESCE(p.status, 'pendente') = ?";
    $params[] = $filtroPagamento;
}
if ($filtroBarbeiro) {
    $where[] = 'a.barbeiro_id = ?';
    $params[] = $filtroBarbeiro;
}

$sql = "SELECT a.*, s.nome AS servico_nome, s.preco AS servico_preco, b.nome AS barbeiro_nome, b.cor AS barbeiro_cor,
               p.valor AS pagamento_valor, p.forma_pagamento, p.status AS pagamento_status, p.observacoes AS pagamento_obs
        FROM agendamentos a
        JOIN servicos s ON s.id = a.servico_id
        JOIN barbeiros b ON b.id = a.barbeiro_id
        LEFT JOIN pagamentos p ON p.agendamento_id = a.id";
if ($where) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' ORDER BY a.data DESC, a.hora_inicio DESC LIMIT 300';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$agendamentos = $stmt->fetchAll();

$servicos = $pdo->query('SELECT * FROM servicos WHERE ativo = 1 ORDER BY ordem')->fetchAll();
$barbeiros = $pdo->query('SELECT * FROM barbeiros WHERE ativo = 1 ORDER BY ordem')->fetchAll();
$token = csrfToken();
?>

<div class="panel">
  <div class="panel-head">
    <h2>Todos os agendamentos</h2>
    <button class="btn btn-primary btn-sm" id="btnNovoAgendamento"><i class="fa-solid fa-plus"></i> Novo Agendamento</button>
  </div>

  <form method="get" class="filters-row" id="filtersForm">
    <input type="date" name="data" value="<?= e($filtroData) ?>">
    <select name="status">
      <option value="">Todos os status</option>
      <?php foreach (['pendente', 'confirmado', 'concluido', 'cancelado'] as $st): ?>
      <option value="<?= $st ?>" <?= $filtroStatus === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="barbeiro_id">
      <option value="">Todos os barbeiros</option>
      <?php foreach ($barbeiros as $b): ?>
      <option value="<?= (int) $b['id'] ?>" <?= $filtroBarbeiro === (int) $b['id'] ? 'selected' : '' ?>><?= e($b['nome']) ?></option>
      <?php endforeach; ?>
    </select>
    <select name="pagamento">
      <option value="">Todo pagamento</option>
      <?php foreach (['pendente' => 'Pendente', 'pago' => 'Pago', 'estornado' => 'Estornado'] as $val => $label): ?>
      <option value="<?= $val ?>" <?= $filtroPagamento === $val ? 'selected' : '' ?>><?= $label ?></option>
      <?php endforeach; ?>
    </select>
    <button type="submit" class="btn btn-outline btn-sm"><i class="fa-solid fa-filter"></i> Filtrar</button>
    <a href="agendamentos.php" class="btn btn-outline btn-sm">Limpar</a>
  </form>

  <div class="table-wrap">
    <?php if (!$agendamentos): ?>
      <div class="empty-state"><i class="fa-regular fa-calendar-xmark"></i><p>Nenhum agendamento encontrado.</p></div>
    <?php else: ?>
    <table class="data-table">
      <thead>
        <tr>
          <th>Data</th><th>Horário</th><th>Cliente</th><th>Serviço</th><th>Barbeiro</th><th>Status</th><th>Pagamento</th><th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($agendamentos as $a):
          $pagStatus = $a['pagamento_status'] ?? 'pendente';
          $pagValor = $a['pagamento_valor'] ?? $a['servico_preco'];
          $pagForma = $a['forma_pagamento'] ?? 'pix';
        ?>
        <tr data-row-id="<?= (int) $a['id'] ?>">
          <td><?= formatarDataBR($a['data']) ?></td>
          <td><b><?= formatarHora($a['hora_inicio']) ?></b> - <?= formatarHora($a['hora_fim']) ?></td>
          <td><?= e($a['cliente_nome']) ?><br><small style="color:var(--bone-3)"><?= e($a['cliente_telefone']) ?></small></td>
          <td><?= e($a['servico_nome']) ?> <small style="color:var(--bone-3)">(<?= formatarPreco((float) $a['servico_preco']) ?>)</small></td>
          <td><span style="color:<?= e($a['barbeiro_cor']) ?>"><i class="fa-solid fa-circle" style="font-size:8px"></i></span> <?= e($a['barbeiro_nome']) ?></td>
          <td><span class="badge badge-<?= e($a['status']) ?>"><?= e($a['status']) ?></span></td>
          <td>
            <span class="badge badge-pagamento-<?= e($pagStatus) ?>" data-pagamento-badge><?= e($pagStatus) ?></span>
          </td>
          <td>
            <div class="row-actions">
              <?php if ($a['status'] === 'pendente'): ?>
              <button class="icon-btn success" title="Confirmar" data-action="status" data-id="<?= (int) $a['id'] ?>" data-status="confirmado"><i class="fa-solid fa-check"></i></button>
              <?php endif; ?>
              <?php if ($a['status'] === 'confirmado'): ?>
              <button class="icon-btn success" title="Concluir" data-action="status" data-id="<?= (int) $a['id'] ?>" data-status="concluido"><i class="fa-solid fa-flag-checkered"></i></button>
              <?php endif; ?>
              <?php if (!in_array($a['status'], ['cancelado', 'concluido'], true)): ?>
              <button class="icon-btn danger" title="Cancelar" data-action="status" data-id="<?= (int) $a['id'] ?>" data-status="cancelado"><i class="fa-solid fa-xmark"></i></button>
              <?php endif; ?>
              <button class="icon-btn" title="Registrar pagamento" data-action="pagamento"
                data-id="<?= (int) $a['id'] ?>"
                data-valor="<?= (float) $pagValor ?>"
                data-forma="<?= e($pagForma) ?>"
                data-status="<?= e($pagStatus) ?>"
                data-obs="<?= e($a['pagamento_obs'] ?? '') ?>">
                <i class="fa-solid fa-money-bill-wave"></i>
              </button>
              <button class="icon-btn danger" title="Excluir" data-action="excluir" data-id="<?= (int) $a['id'] ?>"><i class="fa-solid fa-trash"></i></button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<!-- Modal: novo agendamento -->
<div class="modal-overlay" id="modalNovo">
  <div class="modal-box">
    <h3>Novo Agendamento <button type="button" data-close-modal><i class="fa-solid fa-xmark"></i></button></h3>

    <div class="form-group">
      <label>Serviço</label>
      <select id="novoServico">
        <option value="">Selecione...</option>
        <?php foreach ($servicos as $s): ?>
        <option value="<?= (int) $s['id'] ?>" data-duracao="<?= (int) $s['duracao_min'] ?>"><?= e($s['nome']) ?> — <?= formatarPreco((float) $s['preco']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-group">
      <label>Barbeiro</label>
      <select id="novoBarbeiro">
        <option value="">Selecione...</option>
        <?php foreach ($barbeiros as $b): ?>
        <option value="<?= (int) $b['id'] ?>"><?= e($b['nome']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Data</label>
        <input type="date" id="novoData" min="<?= date('Y-m-d') ?>">
      </div>
      <div class="form-group">
        <label>Horário</label>
        <select id="novoHorario"><option value="">Selecione data/serviço/barbeiro</option></select>
      </div>
    </div>
    <div class="form-group">
      <label>Nome do cliente</label>
      <input type="text" id="novoNome" maxlength="120">
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Telefone</label>
        <input type="text" id="novoTelefone" maxlength="20" placeholder="(11) 99999-9999">
      </div>
      <div class="form-group">
        <label>E-mail (opcional)</label>
        <input type="email" id="novoEmail" maxlength="150">
      </div>
    </div>
    <div class="form-group">
      <label>Observações</label>
      <input type="text" id="novoObs" maxlength="255">
    </div>

    <div class="modal-actions">
      <button class="btn btn-outline" data-close-modal>Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarNovo"><i class="fa-solid fa-calendar-check"></i> Agendar</button>
    </div>
  </div>
</div>

<!-- Modal: registrar pagamento -->
<div class="modal-overlay" id="modalPagamento">
  <div class="modal-box">
    <h3>Registrar Pagamento <button type="button" data-close-modal><i class="fa-solid fa-xmark"></i></button></h3>

    <input type="hidden" id="pagAgendamentoId">
    <div class="form-row">
      <div class="form-group">
        <label>Valor (R$)</label>
        <input type="number" id="pagValor" min="0" step="0.01">
      </div>
      <div class="form-group">
        <label>Forma de pagamento</label>
        <select id="pagForma">
          <option value="pix">Pix</option>
          <option value="dinheiro">Dinheiro</option>
          <option value="cartao">Cartão</option>
          <option value="outro">Outro</option>
        </select>
      </div>
    </div>
    <div class="form-group">
      <label>Status do pagamento</label>
      <select id="pagStatus">
        <option value="pendente">Pendente</option>
        <option value="pago">Pago</option>
        <option value="estornado">Estornado</option>
      </select>
    </div>
    <div class="form-group">
      <label>Observações (opcional)</label>
      <input type="text" id="pagObs" maxlength="255" placeholder="Ex: pago via chave Pix do celular">
    </div>

    <div class="modal-actions">
      <button class="btn btn-outline" data-close-modal>Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarPagamento"><i class="fa-solid fa-floppy-disk"></i> Salvar</button>
    </div>
  </div>
</div>

<script>window.ADMIN_CSRF = <?= json_encode($token) ?>;</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
