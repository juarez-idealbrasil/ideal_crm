<?php

declare(strict_types=1);

require_once __DIR__ . '/crud_layout.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        flash('error', 'Sua sessao expirou.');
        redirect('users.php');
    }

    $action = (string) ($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $roleId = filter_input(INPUT_POST, 'role_id', FILTER_VALIDATE_INT);
    $name = post('name');
    $email = post('email');
    $password = post('password', '');
    $status = (string) post('status', 'active');

    if ($action === 'delete' && $id) {
        $userId = (int) $id;
        $currentUser = current_user();

        if ($currentUser !== null && $currentUser['id'] === $userId) {
            flash('error', 'Voce nao pode excluir o seu proprio usuario.');
            redirect('users.php');
        }

        $dependencyStatement = database()->prepare(
            'SELECT
                (SELECT COUNT(*) FROM server_accesses WHERE user_id = ?) +
                (SELECT COUNT(*) FROM tickets WHERE requester_id = ? OR assigned_to = ?) +
                (SELECT COUNT(*) FROM ticket_messages WHERE user_id = ?) +
                (SELECT COUNT(*) FROM ticket_status_history WHERE changed_by = ?) AS total'
        );
        $dependencyStatement->execute([
            $userId,
            $userId,
            $userId,
            $userId,
            $userId,
        ]);
        $dependencyCount = (int) $dependencyStatement->fetchColumn();

        if ($dependencyCount > 0) {
            flash('error', 'Usuario nao pode ser excluido: existem chamados, mensagens, historicos ou acessos vinculados.');
            redirect('users.php');
        }

        $statement = database()->prepare('DELETE FROM users WHERE id = ?');
        $statement->execute([$userId]);
        flash('success', 'Usuario excluido.');
        redirect('users.php');
    }

    if ($name === '' || $email === '' || !$roleId) {
        flash('error', 'Nome, e-mail e perfil sao obrigatorios.');
        redirect('users.php');
    }

    try {
        if ($action === 'create') {
            if (strlen($password) < 8) {
                flash('error', 'A senha deve ter pelo menos 8 caracteres.');
                redirect('users.php');
            }
            $statement = database()->prepare(
                'INSERT INTO users (role_id, name, email, password_hash, status)
                 VALUES (?, ?, ?, ?, ?)'
            );
            $statement->execute([$roleId, $name, $email, password_hash($password, PASSWORD_DEFAULT), $status]);
            flash('success', 'Usuario criado.');
        } elseif ($action === 'update' && $id) {
            if ($password !== '') {
                if (strlen($password) < 8) {
                    flash('error', 'A nova senha deve ter pelo menos 8 caracteres.');
                    redirect('users.php');
                }
                $statement = database()->prepare(
                    'UPDATE users SET role_id = ?, name = ?, email = ?, password_hash = ?, status = ? WHERE id = ?'
                );
                $statement->execute([$roleId, $name, $email, password_hash($password, PASSWORD_DEFAULT), $status, $id]);
            } else {
                $statement = database()->prepare(
                    'UPDATE users SET role_id = ?, name = ?, email = ?, status = ? WHERE id = ?'
                );
                $statement->execute([$roleId, $name, $email, $status, $id]);
            }
            flash('success', 'Usuario atualizado.');
        }
    } catch (PDOException $exception) {
        flash('error', 'Nao foi possivel salvar: e-mail ou dados ja utilizados.');
    }
    redirect('users.php');
}

$users = database()->query(
    'SELECT u.*, r.name AS role_name
     FROM users u INNER JOIN roles r ON r.id = u.role_id
     ORDER BY u.name'
)->fetchAll();
$roles = database()->query('SELECT * FROM roles ORDER BY name')->fetchAll();

$editUser = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $statement = database()->prepare('SELECT * FROM users WHERE id = ?');
        $statement->execute([$id]);
        $editUser = $statement->fetch() ?: null;
    }
}
$viewUser = null;
if (isset($_GET['view'])) {
    $id = filter_var($_GET['view'], FILTER_VALIDATE_INT);
    if ($id) {
        $statement = database()->prepare(
            'SELECT u.*, r.name AS role_name
             FROM users u INNER JOIN roles r ON r.id = u.role_id
             WHERE u.id = ?'
        );
        $statement->execute([$id]);
        $viewUser = $statement->fetch() ?: null;
    }
}

$flash = consume_flash();
$userActions = '<a class="primary topbar-new-client" href="users.php?action=new">+ Novo usuário</a>';
render_header('Usuários', 'Administracao', 'users', $userActions);
?>
<?php if ($flash): ?><div class="crud-alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<article class="panel"><div class="table-wrap"><table>
  <thead><tr><th>Usuário</th><th>E-mail</th><th>Perfil</th><th>Último acesso</th><th>Status</th><th class="actions-column user-actions-header">Ações</th></tr></thead>
  <tbody>
  <?php foreach ($users as $user): ?>
    <tr>
      <td><strong><?= e($user['name']) ?></strong></td><td><?= e($user['email']) ?></td>
      <td><?= e(ucfirst($user['role_name'])) ?></td>
      <td><?= e($user['last_login_at'] ?: 'Nunca') ?></td>
      <td><b class="status <?= $user['status'] === 'active' ? 'done' : 'waiting' ?>"><?= $user['status'] === 'active' ? 'Ativo' : 'Inativo' ?></b></td>
      <td class="actions-column">
        <div class="row-actions">
          <a class="action-icon action-view" href="users.php?view=<?= (int) $user['id'] ?>" title="Exibir usuario" aria-label="Exibir usuario">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
          </a>
          <a class="action-icon action-edit" href="users.php?edit=<?= (int) $user['id'] ?>" title="Editar usuario" aria-label="Editar usuario">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4l11-11-4-4L4 16v4Z"></path><path d="m13.5 6.5 4 4"></path></svg>
          </a>
          <form method="post" class="inline-form" onsubmit="return confirm('Excluir este usuario?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $user['id'] ?>">
            <button type="submit" class="action-icon action-delete" title="Excluir usuario" aria-label="Excluir usuario">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V4h6v3"></path><path d="M6.5 7l1 13h9l1-13"></path><path d="M10 11v5M14 11v5"></path></svg>
            </button>
          </form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></article>

<?php if (isset($_GET['action']) && $_GET['action'] === 'new' || $editUser): ?>
<div class="crud-backdrop open"><div class="modal">
  <div class="modal-header"><div><h2><?= $editUser ? 'Editar usuario' : 'Novo usuario' ?></h2><p>Cadastro e perfil de acesso</p></div><a class="icon-button" href="users.php">×</a></div>
  <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $editUser ? 'update' : 'create' ?>">
    <?php if ($editUser): ?><input type="hidden" name="id" value="<?= (int) $editUser['id'] ?>"><?php endif; ?>
    <div class="form-grid">
      <label>Nome<input name="name" value="<?= e($editUser['name'] ?? '') ?>" required></label>
      <label>E-mail<input type="email" name="email" value="<?= e($editUser['email'] ?? '') ?>" required></label>
      <label>Perfil<select name="role_id"><?php foreach ($roles as $role): ?><option value="<?= (int) $role['id'] ?>" <?= ($editUser['role_id'] ?? 0) == $role['id'] ? 'selected' : '' ?>><?= e(ucfirst($role['name'])) ?></option><?php endforeach; ?></select></label>
      <label>Status<select name="status"><option value="active" <?= ($editUser['status'] ?? 'active') === 'active' ? 'selected' : '' ?>>Ativo</option><option value="inactive" <?= ($editUser['status'] ?? '') === 'inactive' ? 'selected' : '' ?>>Inativo</option></select></label>
      <label class="full">Senha<?= $editUser ? ' (deixe em branco para manter)' : '' ?><input type="password" name="password" minlength="<?= $editUser ? 0 : 8 ?>" autocomplete="new-password"></label>
    </div>
    <div class="modal-actions"><a class="secondary" href="users.php">Cancelar</a><button class="primary">Salvar usuario</button></div>
  </form>
</div></div>
<?php endif; ?>
<?php if ($viewUser): ?>
<div class="crud-backdrop open"><div class="modal view-modal">
  <div class="modal-header">
    <div><h2>Detalhes do usuario</h2><p><?= e($viewUser['email']) ?></p></div>
    <a class="icon-button" href="users.php">×</a>
  </div>
  <div class="view-content">
    <section class="view-section">
      <h3>Informacoes</h3>
      <div class="view-grid">
        <div><span>Nome</span><strong><?= e($viewUser['name']) ?></strong></div>
        <div><span>E-mail</span><strong><?= e($viewUser['email']) ?></strong></div>
        <div><span>Perfil</span><strong><?= e(ucfirst($viewUser['role_name'])) ?></strong></div>
        <div><span>Status</span><strong><?= $viewUser['status'] === 'active' ? 'Ativo' : 'Inativo' ?></strong></div>
        <div><span>Ultimo acesso</span><strong><?= e($viewUser['last_login_at'] ?: 'Nunca') ?></strong></div>
      </div>
    </section>
  </div>
  <div class="modal-actions"><a class="secondary" href="users.php">Fechar</a></div>
</div></div>
<?php endif; ?>
<?php render_footer(); ?>
