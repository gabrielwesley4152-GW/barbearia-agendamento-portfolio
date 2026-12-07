<?php
declare(strict_types=1);

$adminPageTitle = 'Dashboard';
$adminPageSub = 'Visão geral do dia — ' . date('d/m/Y');
$activeMenu = 'dashboard';

require __DIR__ . '/includes/layout_top.php';

$pdo = getConnection();
$hoje = date('Y-m-d');

$stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE data = ? AND status != 'cancelado'");
$stmt->execute([$hoje]);
$totalHoje = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE data = ? AND status = 'pendente'");
$stmt->execute([$hoje]);
$pendentesHoje = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare("SELECT COUNT(*) FROM agendamentos WHERE data = ? AND status = 'confirmado'");
$stmt->execute([$hoje]);
$confirmadosHoje = (int) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(s.preco), 0) FROM agendamentos a
     JOIN servicos s ON s.id = a.servico_id
     WHERE a.data = ? AND a.status != 'cancelado'"
);
$stmt->execute([$hoje]);
$receitaHoje = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(p.valor), 0) FROM pagamentos p
     JOIN agendamentos a ON a.id = p.agendamento_id
     WHERE a.data = ? AND p.status = 'pago'"
);
$stmt->execute([$hoje]);
$recebidoHoje = (float) $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT a.*, s.nome AS servico_nome, s.preco AS servico_preco, b.nome AS barbeiro_nome, b.cor AS barbeiro_cor,
            p.valor AS pagamento_valor, p.forma_pagamento, p.status AS pagamento_status, p.observacoes AS pagamento_obs
     FROM agendamentos a
     JOIN servicos s ON s.id = a.servico_id
     JOIN barbeiros b ON b.id = a.barbeiro_id
     LEFT JOIN pagamentos p ON p.agendamento_id = a.id
     WHERE a.data = ?
     ORDER BY a.hora_inicio ASC"
);
$stmt->execute([$hoje]);
$agendamentosHoje = $stmt->fetchAll();
$token = csrfToken();
?>

<div class="kpi-row">
  <div class="kpi-card">
    <div><b><?= $totalHoje ?></b><span>Agendamentos hoje</span></div>
  </div>
  <div class="kpi-card">
    <div><b><?= $pendentesHoje ?></b><span>Pendentes</span></div>
  </div>
  <div class="kpi-card">
    <div><b><?= $confirmadosHoje ?></b><span>Confirmados hoje</span></div>
  </div>
  <div class="kpi-card">
    <div><b><?= formatarPreco($receitaHoje) ?></b><span>Receita prevista hoje</span></div>
  </div>
  <div class="kpi-card">
    <div><b><?= formatarPreco($recebidoHoje) ?></b><span>Recebido hoje</span></div>
  </div>
</div>

<div class="panel">
  <div class="panel-head">
    <h2>Agendamentos de hoje</h2>
    <a href="agendamentos.php" class="btn btn-outline btn-sm">Ver todos <i class="fa-solid fa-arrow-right"></i></a>
  </div>

  <div class="table-wrap">
    <?php if (!$agendamentosHoje): ?>
      <div class="empty-state"><i class="fa-regular fa-calendar"></i><p>Nenhum agendamento para hoje.</p></div>
    <?php else: ?>
    <table class="data-table">
      <thead>
        <tr>
          <th>Horário</th>
          <th>Cliente</th>
          <th>Serviço</th>
          <th>Barbeiro</th>
          <th>Status</th>
          <th>Pagamento</th>
          <th>Ações</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($agendamentosHoje as $a):
          $pagStatus = $a['pagamento_status'] ?? 'pendente';
          $pagValor = $a['pagamento_valor'] ?? $a['servico_preco'];
          $pagForma = $a['forma_pagamento'] ?? 'pix';
        ?>
        <tr data-row-id="<?= (int) $a['id'] ?>">
          <td><b><?= formatarHora($a['hora_inicio']) ?></b> - <?= formatarHora($a['hora_fim']) ?></td>
          <td><?= e($a['cliente_nome']) ?><br><small style="color:var(--bone-3)"><?= e($a['cliente_telefone']) ?></small></td>
          <td><?= e($a['servico_nome']) ?></td>
          <td><span style="color:<?= e($a['barbeiro_cor']) ?>"><i class="fa-solid fa-circle" style="font-size:8px"></i></span> <?= e($a['barbeiro_nome']) ?></td>
          <td><span class="badge badge-<?= e($a['status']) ?>" data-status-label><?= e($a['status']) ?></span></td>
          <td><span class="badge badge-pagamento-<?= e($pagStatus) ?>" data-pagamento-badge><?= e($pagStatus) ?></span></td>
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
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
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
