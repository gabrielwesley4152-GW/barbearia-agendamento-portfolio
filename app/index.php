<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
iniciarSessao();

$logado = !empty($_SESSION['admin_id']);
$nome = getConfig('nome_barbearia', 'Barbearia Exemplo');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#131211">
<meta name="color-scheme" content="dark">
<meta name="robots" content="noindex, nofollow">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
<meta name="apple-mobile-web-app-title" content="Barbearia">
<title><?= e($nome) ?> — Painel</title>
<link rel="manifest" href="manifest.webmanifest">
<link rel="icon" type="image/png" href="icons/icon-192.png">
<link rel="apple-touch-icon" href="icons/apple-touch-icon.png">
<link rel="preload" href="../assets/fonts/yeseva-one-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="../assets/fonts/barlow-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="../assets/css/base.css">
<link rel="stylesheet" href="../assets/css/app.css">
</head>
<body class="app">
<?= demoFaixa() ?>
<?php require __DIR__ . '/../includes/icons.php'; ?>

<!-- Entrada -->
<section class="login" id="login" <?= $logado ? 'hidden' : '' ?>>
  <div class="login-box">
    <img class="login-mark" src="../assets/img/logo.svg" width="112" height="112" alt="">
    <h1><?= e($nome) ?></h1>
    <p>Entre para ver os agendamentos e receber aviso a cada novo horário.</p>
    <?= demoCaixaLogin() ?>
    <form id="loginForm" novalidate>
      <div class="form-group">
        <label for="lgUsuario">Usuário</label>
        <input id="lgUsuario" name="usuario" type="text" autocomplete="username" autocapitalize="none" spellcheck="false" required>
      </div>
      <div class="form-group">
        <label for="lgSenha">Senha</label>
        <input id="lgSenha" name="senha" type="password" autocomplete="current-password" required>
      </div>
      <p class="login-erro" id="loginErro" role="alert" hidden></p>
      <button class="btn btn-lg btn-block" type="submit" id="loginBtn">Entrar</button>
    </form>
  </div>
</section>

<!-- Aplicativo -->
<div class="shell" id="shell" <?= $logado ? '' : 'hidden' ?>>
  <header class="app-bar">
    <div class="app-brand">
      <img src="../assets/img/logo.svg" width="40" height="40" alt="">
      <span>Barbearia</span>
    </div>
    <div class="app-tools">
      <button class="live" id="live" type="button" data-state="wait" aria-label="Atualizar agora"><i aria-hidden="true"></i><span id="liveTxt">conectando</span></button>
      <button class="tool-btn" id="btnAjustes" type="button" aria-label="Ajustes"><?= icon('sliders') ?></button>
    </div>
  </header>

  <main class="view" id="view" aria-live="off"></main>

  <nav class="tabbar" aria-label="Seções">
    <button class="tab is-active" type="button" data-tab="hoje"><?= icon('clock') ?><span>Hoje</span></button>
    <button class="tab" type="button" data-tab="pedidos"><?= icon('inbox') ?><span>Pedidos</span><b class="tab-count" id="tabCount" hidden>0</b></button>
    <button class="tab" type="button" data-tab="agenda"><?= icon('calendar') ?><span>Agenda</span></button>
  </nav>
</div>

<div class="backdrop" id="backdrop" hidden></div>
<section class="sheet" id="sheet" role="dialog" aria-modal="true" aria-labelledby="sheetTitulo" hidden></section>

<script>
  window.APP = {
    logado: <?= json_encode($logado) ?>,
    nome: <?= json_encode($nome) ?>,
    painel: '../admin/'
  };
</script>
<script src="../assets/js/app.js"></script>
</body>
</html>
