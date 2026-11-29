<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';

if (current_user()) {
    header('Location: index.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $csrfToken = (string) ($_POST['csrf_token'] ?? '');

    if (!verify_csrf_token($csrfToken)) {
        $error = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } elseif ($email === '' || $password === '') {
        $error = 'Informe o e-mail e a senha.';
    } else {
        $statement = database()->prepare(
            'SELECT u.id, u.name, u.email, u.password_hash, u.status, r.name AS role_name
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             WHERE u.email = ?
             LIMIT 1'
        );
        $statement->execute([$email]);
        $user = $statement->fetch();

        if (!$user || $user['status'] !== 'active' || !password_verify($password, $user['password_hash'])) {
            $error = 'E-mail ou senha inválidos.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = [
                'id' => (int) $user['id'],
                'name' => $user['name'],
                'email' => $user['email'],
                'role' => $user['role_name'],
            ];

            $update = database()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
            $update->execute([(int) $user['id']]);

            header('Location: index.php');
            exit;
        }
    }
}
?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Ideal CRM - Login</title>
  <link rel="stylesheet" href="styles.css?v=sidebar14">
</head>
<body class="login-page">
  <main class="login-shell">
    <section class="login-brand">
      <div class="login-brand-content">
        <img class="brand-logo login-logo" src="IMG/Logo.jpg" alt="Ideal">
        <h1>Ideal Brasil CRM</h1>
        <p>Gestão centralizada de clientes, servidores e atendimento.</p>
      </div>
    </section>
    <section class="login-form-area">
      <form class="login-form" method="post" action="login.php">
        <h2>Acesse sua conta</h2>
        <p>Informe seus dados para continuar</p>
        <?php if ($error !== ''): ?>
          <div class="login-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <label>E-mail
          <input type="email" name="email" autocomplete="username" value="<?= htmlspecialchars($email ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
        </label>
        <label>Senha
          <input type="password" name="password" autocomplete="current-password" required>
        </label>
        <div class="login-options">
          <label><input type="checkbox" name="remember"> Manter conectado</label>
          <button type="button" class="text-button" onclick="alert('Eu também!')">Esqueci minha senha</button>
        </div>
        <button type="submit" class="primary login-submit">Entrar</button>
      </form>
    </section>
  </main>
</body>
</html>
