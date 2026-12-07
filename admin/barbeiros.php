<?php
declare(strict_types=1);

$adminPageTitle = 'Barbeiros';
$adminPageSub = 'Gerencie a equipe e os horários de atendimento';
$activeMenu = 'barbeiros';

require __DIR__ . '/includes/layout_top.php';

$pdo = getConnection();
$barbeiros = $pdo->query('SELECT * FROM barbeiros ORDER BY ordem ASC')->fetchAll();
$token = csrfToken();

$diasSemana = ['Domingo', 'Segunda', 'Terça', 'Quarta', 'Quinta', 'Sexta', 'Sábado'];

function iniciaisAdmin(string $nome): string
{
    $partes = preg_split('/\s+/', trim($nome));
    $ini = mb_substr($partes[0] ?? '', 0, 1);
    if (count($partes) > 1) {
        $ini .= mb_substr($partes[count($partes) - 1], 0, 1);
    }
    return mb_strtoupper($ini);
}
?>

<div class="panel">
  <div class="panel-head">
    <h2>Equipe de barbeiros</h2>
    <button class="btn btn-primary btn-sm" id="btnNovoBarbeiro"><i class="fa-solid fa-plus"></i> Novo Barbeiro</button>
  </div>

  <div class="table-wrap">
    <?php if (!$barbeiros): ?>
      <div class="empty-state"><i class="fa-solid fa-user-tie"></i><p>Nenhum barbeiro cadastrado.</p></div>
    <?php else: ?>
    <table class="data-table">
      <thead><tr><th></th><th>Nome</th><th>Especialidade</th><th>Instagram</th><th>Status</th><th>Ações</th></tr></thead>
      <tbody>
        <?php foreach ($barbeiros as $b): ?>
        <tr data-row-id="<?= (int) $b['id'] ?>">
          <td>
            <div style="width:34px;height:34px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.75rem;font-weight:700;color:#17140b;background:linear-gradient(135deg,<?= e($b['cor']) ?>,#17140b)">
              <?= e(iniciaisAdmin($b['nome'])) ?>
            </div>
          </td>
          <td><b><?= e($b['nome']) ?></b></td>
          <td><?= e($b['especialidade'] ?? '') ?></td>
          <td><?= e($b['instagram'] ?? '') ?></td>
          <td><span class="badge <?= $b['ativo'] ? 'badge-confirmado' : 'badge-cancelado' ?>"><?= $b['ativo'] ? 'Ativo' : 'Inativo' ?></span></td>
          <td>
            <div class="row-actions">
              <button class="icon-btn" title="Editar" data-action="editar"
                data-id="<?= (int) $b['id'] ?>"
                data-nome="<?= e($b['nome']) ?>"
                data-especialidade="<?= e($b['especialidade'] ?? '') ?>"
                data-instagram="<?= e($b['instagram'] ?? '') ?>"
                data-cor="<?= e($b['cor']) ?>"
                data-ativo="<?= (int) $b['ativo'] ?>">
                <i class="fa-solid fa-pen"></i>
              </button>
              <button class="icon-btn danger" title="Excluir" data-action="excluir" data-id="<?= (int) $b['id'] ?>"><i class="fa-solid fa-trash"></i></button>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <?php endif; ?>
  </div>
</div>

<div class="modal-overlay" id="modalBarbeiro">
  <div class="modal-box" style="max-width:560px">
    <h3 id="modalBarbeiroTitulo">Novo Barbeiro <button type="button" data-close-modal><i class="fa-solid fa-xmark"></i></button></h3>

    <input type="hidden" id="barbeiroId">
    <div class="form-row">
      <div class="form-group">
        <label>Nome</label>
        <input type="text" id="barbeiroNome" maxlength="100">
      </div>
      <div class="form-group">
        <label>Cor de identificação</label>
        <input type="color" id="barbeiroCor" value="#c9a04d" style="padding:0.3rem; height:44px;">
      </div>
    </div>
    <div class="form-group">
      <label>Especialidade</label>
      <input type="text" id="barbeiroEspecialidade" maxlength="120">
    </div>
    <div class="form-group">
      <label>Instagram</label>
      <input type="text" id="barbeiroInstagram" maxlength="150" placeholder="@usuario">
    </div>
    <div class="checkbox-row" style="margin-bottom:20px">
      <input type="checkbox" id="barbeiroAtivo" checked>
      <label for="barbeiroAtivo" style="margin:0">Barbeiro ativo (visível no site)</label>
    </div>

    <label style="display:block;font-size:0.85rem;color:var(--bone-2);margin-bottom:10px">Agenda semanal</label>
    <table class="data-table schedule-table" style="margin-bottom:10px">
      <thead><tr><th></th><th>Dia</th><th>Início</th><th>Fim</th></tr></thead>
      <tbody id="scheduleBody">
        <?php foreach ($diasSemana as $i => $nomeDia): ?>
        <tr>
          <td><input type="checkbox" class="dia-ativo" data-dia="<?= $i ?>" <?= ($i >= 1 && $i <= 6) ? 'checked' : '' ?>></td>
          <td><?= $nomeDia ?></td>
          <td><input type="time" class="dia-inicio" data-dia="<?= $i ?>" value="09:00"></td>
          <td><input type="time" class="dia-fim" data-dia="<?= $i ?>" value="19:00"></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="modal-actions">
      <button class="btn btn-outline" data-close-modal>Cancelar</button>
      <button class="btn btn-primary" id="btnSalvarBarbeiro"><i class="fa-solid fa-floppy-disk"></i> Salvar</button>
    </div>
  </div>
</div>

<script>window.ADMIN_CSRF = <?= json_encode($token) ?>;</script>

<?php require __DIR__ . '/includes/layout_bottom.php'; ?>
