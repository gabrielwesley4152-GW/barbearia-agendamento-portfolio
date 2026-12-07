<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
exigirLogin();

$nomeBarbearia = getConfig('nome_barbearia', 'Barbearia Exemplo');
$adminPageTitle = $adminPageTitle ?? 'Dashboard';
$adminPageSub = $adminPageSub ?? '';
$activeMenu = $activeMenu ?? '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($adminPageTitle) ?> — Painel Administrativo</title>
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
<meta name="theme-color" content="#131211">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="../assets/css/base.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">
<?= demoFaixa() ?>

<aside class="sidebar" id="sidebar">
  <a href="index.php" class="logo">
    <span class="logo-mark"><img src="../assets/img/logo.svg" alt="<?= e($nomeBarbearia) ?>"></span>
    <?= e($nomeBarbearia) ?>
  </a>

  <nav class="sidebar-nav">
    <a href="index.php" class="<?= $activeMenu === 'dashboard' ? 'is-active' : '' ?>"><i class="fa-solid fa-gauge"></i> Dashboard</a>
    <a href="agendamentos.php" class="<?= $activeMenu === 'agendamentos' ? 'is-active' : '' ?>"><i class="fa-solid fa-calendar-days"></i> Agendamentos</a>
    <a href="servicos.php" class="<?= $activeMenu === 'servicos' ? 'is-active' : '' ?>"><i class="fa-solid fa-scissors"></i> Serviços</a>
    <a href="barbeiros.php" class="<?= $activeMenu === 'barbeiros' ? 'is-active' : '' ?>"><i class="fa-solid fa-user-tie"></i> Barbeiros</a>
    <a href="../app/" target="_blank"><i class="fa-solid fa-mobile-screen-button"></i> App do celular</a>
    <a href="../index.php" target="_blank"><i class="fa-solid fa-arrow-up-right-from-square"></i> Ver site</a>
  </nav>

  <div class="sidebar-foot">
    <div><i class="fa-regular fa-user"></i> <?= e($_SESSION['admin_nome'] ?? 'Admin') ?></div>
    <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Sair</a>
  </div>
</aside>

<main class="admin-main">
  <div class="admin-topbar">
    <div>
      <button class="mobile-toggle" id="mobileToggle"><i class="fa-solid fa-bars"></i></button>
      <h1><?= e($adminPageTitle) ?></h1>
      <?php if ($adminPageSub): ?><p><?= e($adminPageSub) ?></p><?php endif; ?>
    </div>
  </div>
