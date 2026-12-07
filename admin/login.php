<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/auth.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit;
}

$erro = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrfValido($_POST['csrf_token'] ?? null)) {
        $erro = 'Sessão expirada. Tente novamente.';
    } else {
        $usuario = trim((string) ($_POST['usuario'] ?? ''));
        $senha = (string) ($_POST['senha'] ?? '');

        $stmt = getConnection()->prepare('SELECT * FROM admins WHERE usuario = ?');
        $stmt->execute([$usuario]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($senha, $admin['senha_hash'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_nome'] = $admin['nome'];
            header('Location: index.php');
            exit;
        }

        $erro = 'Usuário ou senha incorretos.';
    }
}

$token = csrfToken();
$nomeBarbearia = getConfig('nome_barbearia', 'Barbearia Exemplo');
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Login — Painel Administrativo</title>
<link rel="icon" type="image/png" href="../assets/img/favicon.png">
<meta name="theme-color" content="#131211">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
<link rel="stylesheet" href="../assets/css/base.css">
<link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>
<?= demoFaixa() ?>
  <div class="login-screen">
    <div class="login-card">
      <a href="../index.php" class="logo">
        <span class="logo-mark"><img src="../assets/img/logo.svg" alt="<?= e($nomeBarbearia) ?>"></span>
        <?= e($nomeBarbearia) ?>
      </a>
      <p class="sub">Painel administrativo</p>

      <?php if ($erro): ?>
      <div class="login-error"><i class="fa-solid fa-triangle-exclamation"></i> <?= e($erro) ?></div>
      <?php endif; ?>

      <?= demoCaixaLogin() ?>
      <form method="post" novalidate>
        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
        <div class="form-group">
          <label for="usuario">Usuário</label>
          <input type="text" id="usuario" name="usuario" required autofocus placeholder="admin">
        </div>
        <div class="form-group">
          <label for="senha">Senha</label>
          <input type="password" id="senha" name="senha" required placeholder="••••••••">
        </div>
        <button type="submit" class="btn btn-primary btn-block"><i class="fa-solid fa-right-to-bracket"></i> Entrar</button>
      </form>
    </div>
  </div>
</body>
</html>
