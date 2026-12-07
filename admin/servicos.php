<?php
declare(strict_types=1);

$adminPageTitle = 'Serviços';
$adminPageSub = 'Gerencie os serviços oferecidos pela barbearia';
$activeMenu = 'servicos';

require __DIR__ . '/includes/layout_top.php';

$pdo = getConnection();
$servicos = $pdo->query('SELECT * FROM servicos ORDER BY ordem ASC')->fetchAll();
$token = csrfToken();

$icones = ['fa-scissors', 'fa-user-tie', 'fa-fire', 'fa-wind', 'fa-eye', 'fa-crown', 'fa-mug-hot', 'fa-check', 'fa-star', 'fa-store'];
?>

<div class="panel">
  <div class="panel-head">
    <h2>Todos os serviços</h2>
    <button class="btn btn-primary btn-sm" id="btnNovoServico"><i class="fa-solid fa-plus"></i> Novo Serviço</button>
  </div>

  <div class="table-wrap">
    <?php if (!$servicos): ?>
      <div class="empty-state"><i class="fa-solid fa-scissors"></i><p>Nenhum serviço cadastrado.</p></div>
    <?php else: ?>
    <table class="data-table">
      <thead><tr><th></th><th>Nome</th><th>Duração</th><th>Preço</th><th>Status</th><th>Ações</th></tr></thead>
      <tbody>
        <?php foreach ($servicos as $s): ?>
        <tr data-row-id="<?= (int) $s['id'] ?>">
          <td><i class="fa-solid <?= e($s['icone']) ?>" style="color:var(--gold-hi)"></i></td>
          <td><b><?= e($s['nome']) ?></b><br><small style="color:var(--bone-3)"><?= e($s['descricao'] ?? '') ?></small></td>
          <td><?= (int) $s['duracao_min'] ?> min</td>
          <td><?= formatarPreco((float) $s['preco']) ?></td>
          <td><span class="badge <?= $s['ativo'] ? 'badge-confirmado' : 'badge-cancelado' ?>"><?= $s['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
          <td>
            <div class="row-actions">
              <button class="icon-btn" title="Editar" data-action="editar"
                data-id="<?= (int) $s['id'] ?>"
                data-nome="<?= e($s['nome']) ?>"
                data-descricao="<?= e($s['descricao'] ?? '') ?>"
                data-duracao="<?= (int) $s['duracao_min'] ?>"
                data-preco="<?= (float) $s['preco'] ?>"
                data-icone="<?= e($s['icone']) ?>"
                data-ativo="<?= (int) $s['ativo'] ?>">
                <i class="fa-solid fa-pen"></i>
              </button>
              <button class="icon-btn danger" title="Excluir" data-action="excluir" data-id="<?= (int) $s['id'] ?>"><i class="fa-solid fa-trash"></i></button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<div class="modal-overlay" id="modalServico">
  <div class="modal-box">
    <h3 id="modalServicoTitulo">Novo Serviço <button type="button" data-close-modal><i class="fa-solid fa-xmark"></i></button></h3>

    <input type="hidden" id="servicoId">
    <div class="form-group">
      <label>Nome do serviço</label>
      <input type="text" id="servicoNome" maxlength="100">
    </div>
    <div class="form-group">
      <label>Descrição</label>
      <input type="text" id="servicoDescricao" maxlength="255">
    </div>
    <div class="form-row">
      <div class="form-group">
        <label>Duração (minutos)</label>
        <input type="number" id="servicoDuracao" min="5" step="5" value="30">
      </div>
      <div class="form-group">
        <label>Preço (R$)</label>
        <input type="number" id="servicoPreco" min="0" step="0.01" value="0">
      </div>
    </div>
    <div class="form-group">
      <label>Ícone</label>
      <select id="servicoIcone">
        <?php foreach ($icones as $ic): ?>
        <option value="<?= $ic ?>"><?= $ic ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="checkbox-row">
      <input type="checkbox" id="servicoAtivo" checked>
      <label for="servicoAtivo" style="margin:0">Serviço ativo (visível no site)</label>
    </div>

    <div class="modal-actions">
      <button class="btn btn-outline" data-close-modal>Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarServico"><i class="fa-solid fa-floppy-disk"></i> Salvar</button>
    </div>
  </div>
</div>

<script>window.ADMIN_CSRF = <?= json_encode($token) ?>;</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
