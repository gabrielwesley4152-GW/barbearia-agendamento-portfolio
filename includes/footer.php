<?php
declare(strict_types=1);

$anoAtual = date('Y');
$igRodape = getConfig('instagram', '');
$emailRodape = getConfig('email', '');
$temIg = $igRodape && $igRodape !== '#';
$linkWhats = 'https://wa.me/' . $whatsapp . '?text=' . $mensagemWhats;
?>
</main>

<footer class="site-footer">
  <div class="wrap foot">
    <div class="foot-brand">
      <a href="<?= $anchorBase === '' ? '#inicio' : 'index.php' ?>" class="brand">
        <img class="brand-mark" src="assets/img/logo.svg" width="44" height="44" alt="" loading="lazy">
        <span class="brand-name"><?= e($nomeBarbearia) ?></span>
      </a>
      <p><?= e(getConfig('slogan', '')) ?></p>
    </div>

    <div class="foot-col">
      <h2 class="label">Contato</h2>
      <ul>
        <li><a href="tel:+<?= e(preg_replace('/\D/', '', getConfig('telefone', ''))) ?>"><?= e(getConfig('telefone', '')) ?></a></li>
        <li><a href="<?= e($linkWhats) ?>" target="_blank" rel="noopener">WhatsApp</a></li>
        <?php if ($temIg): ?><li><a href="<?= e($igRodape) ?>" target="_blank" rel="noopener">Instagram</a></li><?php endif; ?>
        <?php if ($emailRodape): ?><li><a href="mailto:<?= e($emailRodape) ?>"><?= e($emailRodape) ?></a></li><?php endif; ?>
      </ul>
    </div>

    <div class="foot-col">
      <h2 class="label">Endereço e horário</h2>
      <ul>
        <li><?= e(getConfig('endereco', '')) ?></li>
        <li><?= e(resumoHorarioSemana()) ?></li>
      </ul>
    </div>
  </div>
  <div class="wrap foot-base">
    <span>&copy; <?= $anoAtual ?> <?= e($nomeBarbearia) ?></span>
    <a href="agendar.php">Agendar horário</a>
  </div>
</footer>

<?php if ($currentPage === 'index.php' || $currentPage === ''): ?>
<div class="dock">
  <a class="btn btn-lg dock-main" href="agendar.php"><?= icon('calendar') ?> Agendar horário</a>
  <a class="btn btn-lg btn-line dock-wa" href="<?= e($linkWhats) ?>" target="_blank" rel="noopener" aria-label="Chamar no WhatsApp"><?= icon('whatsapp') ?></a>
</div>
<?php endif; ?>

<a class="wa-float" href="<?= e($linkWhats) ?>" target="_blank" rel="noopener" aria-label="Chamar no WhatsApp"><?= icon('whatsapp') ?></a>

<script src="assets/js/main.js"></script>
<?php if (!empty($extraScripts)): foreach ($extraScripts as $js): ?>
<script src="<?= e($js) ?>"></script>
<?php endforeach; endif; ?>
</body>
</html>
