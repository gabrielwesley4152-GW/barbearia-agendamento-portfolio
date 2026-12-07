<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';
iniciarSessao();

require_once __DIR__ . '/functions.php';

$nomeBarbearia = getConfig('nome_barbearia', 'Barbearia Exemplo');
$whatsapp = getConfig('whatsapp', '5500900000000');
$mensagemWhats = rawurlencode('Olá! Gostaria de agendar um horário na ' . $nomeBarbearia . '.');

$currentPage = basename($_SERVER['SCRIPT_NAME']);
$anchorBase = ($currentPage === 'index.php' || $currentPage === '') ? '' : 'index.php';

$pageTitle = $pageTitle ?? $nomeBarbearia;
$metaDescricao = $metaDescricao ?? getConfig('slogan', 'Agende seu horário online.');

$esquema = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$baseUrl = $esquema . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost') . rtrim(dirname($_SERVER['SCRIPT_NAME']), '/\\') . '/';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#131211">
<title><?= e($pageTitle) ?></title>
<meta name="description" content="<?= e($metaDescricao) ?>">
<meta property="og:type" content="website">
<meta property="og:locale" content="pt_BR">
<meta property="og:site_name" content="<?= e($nomeBarbearia) ?>">
<meta property="og:title" content="<?= e($pageTitle) ?>">
<meta property="og:description" content="<?= e($metaDescricao) ?>">
<meta property="og:image" content="<?= e($baseUrl) ?>assets/img/og.jpg">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" type="image/png" href="assets/img/favicon.png">
<link rel="apple-touch-icon" href="assets/img/logo.png">

<link rel="preload" href="assets/fonts/yeseva-one-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="assets/fonts/barlow-400.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="assets/css/base.css">
<link rel="stylesheet" href="assets/css/site.css">
<?php if (!empty($extraStyles)): foreach ($extraStyles as $css): ?>
<link rel="stylesheet" href="<?= e($css) ?>">
<?php endforeach; endif; ?>
<script>document.documentElement.classList.add('js');</script>
</head>
<body>
<?= demoFaixa() ?>
<?php require __DIR__ . '/icons.php'; ?>
<a class="skip" href="#conteudo">Pular para o conteúdo</a>
<div class="pole" id="pole" aria-hidden="true"></div>

<header class="site-header" id="siteHeader">
  <div class="wrap bar">
    <a href="<?= $anchorBase === '' ? '#inicio' : 'index.php' ?>" class="brand">
      <img class="brand-mark" src="assets/img/logo.svg" width="44" height="44" alt="">
      <span class="brand-name"><?= e($nomeBarbearia) ?></span>
    </a>

    <nav class="nav" id="nav" aria-label="Principal">
      <ul>
        <li><a href="<?= $anchorBase === '' ? '#tabela' : 'index.php#tabela' ?>">Serviços</a></li>
        <li><a href="<?= $anchorBase === '' ? '#barbeiro' : 'index.php#barbeiro' ?>">Barbeiro</a></li>
        <li><a href="<?= $anchorBase === '' ? '#trabalhos' : 'index.php#trabalhos' ?>">Trabalhos</a></li>
        <li><a href="<?= $anchorBase === '' ? '#depoimentos' : 'index.php#depoimentos' ?>">Depoimentos</a></li>
        <li><a href="<?= $anchorBase === '' ? '#contato' : 'index.php#contato' ?>">Contato</a></li>
      </ul>
    </nav>

    <a href="agendar.php" class="btn btn-sm nav-cta">Agendar</a>
    <button class="menu-btn" id="menuBtn" type="button" aria-expanded="false" aria-controls="nav" aria-label="Abrir menu">
      <?= icon('menu') ?>
    </button>
  </div>
</header>

<main id="conteudo">
