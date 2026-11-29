<?php

declare(strict_types=1);

require_once __DIR__ . '/crud_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        flash('error', 'Sua sessao expirou.');
        redirect('servers.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

    if ($action === 'access_delete') {
        $accessId = filter_input(INPUT_POST, 'access_id', FILTER_VALIDATE_INT);
        if ($accessId) {
            database()->prepare('DELETE FROM server_accesses WHERE id=?')->execute([$accessId]);
            flash('success', 'Acesso removido do servidor.');
        }
        redirect('servers.php');
    }

    if ($action === 'access_create') {
        $serverId = filter_input(INPUT_POST, 'server_id', FILTER_VALIDATE_INT);
        $userId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
        $externalUsername = post('external_username');
        $authType = (string) post('auth_type', 'password');
        $permission = (string) post('permission_level', 'operator');
        $accessStatus = (string) post('access_status', 'active');
        if (!$serverId || $externalUsername === '') {
            flash('error', 'Servidor e usuario externo são obrigatórios.');
            redirect('servers.php');
        }
        try {
            database()->prepare(
                'INSERT INTO server_accesses
                 (server_id, user_id, external_username, auth_type, permission_level, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([$serverId, $userId ?: null, $externalUsername, $authType, $permission, $accessStatus]);
            flash('success', 'Acesso cadastrado.');
        } catch (PDOException $exception) {
            flash('error', 'Não foi possível cadastrar o acesso.');
        }
        redirect('servers.php');
    }

    if ($action === 'delete' && $id) {
        database()->prepare('DELETE FROM servers WHERE id = ?')->execute([$id]);
        flash('success', 'Servidor excluido.');
        redirect('servers.php?section=devices');
    }

    $clientId = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);
    $name = post('name');
    $host = post('host');
    $serverType = post('server_type');
    $operatingSystem = post('operating_system');
    $status = (string) post('status', 'offline');
    $observations = post('observations');

    if (!$clientId || $name === '') {
        flash('error', 'Cliente e nome são obrigatórios.');
            redirect('servers.php?section=devices');
    }

    try {
        if ($action === 'create') {
            database()->prepare(
                'INSERT INTO servers (client_id, name, host, server_type, operating_system, status, observations, last_check_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
            )->execute([$clientId, $name, $host, $serverType, $operatingSystem, $status, $observations ?: null]);
            flash('success', 'Servidor cadastrado.');
        } elseif ($action === 'update' && $id) {
            database()->prepare(
                'UPDATE servers SET client_id=?, name=?, host=?, server_type=?, operating_system=?, status=?, observations=? WHERE id=?'
            )->execute([$clientId, $name, $host, $serverType, $operatingSystem, $status, $observations ?: null, $id]);
            flash('success', 'Servidor atualizado.');
        }
    } catch (PDOException $exception) {
        flash('error', 'Não foi possível salvar o servidor.');
    }
    redirect('servers.php?section=devices');
}

$section = ($_GET['section'] ?? 'accesses') === 'devices' ? 'devices' : 'accesses';
$search = trim((string) ($_GET['search'] ?? ''));
$serverSql = 'SELECT s.*, c.trade_name, c.legal_name
              FROM servers s
              INNER JOIN clients c ON c.id=s.client_id';
$serverParams = [];
if ($search !== '') {
    $serverSql .= ' WHERE s.name LIKE ? OR s.host LIKE ? OR s.server_type LIKE ?
                     OR s.operating_system LIKE ? OR s.status LIKE ?
                     OR c.trade_name LIKE ? OR c.legal_name LIKE ?';
    $term = '%' . $search . '%';
    $serverParams = [$term, $term, $term, $term, $term, $term, $term];
}
$serverSql .= ' ORDER BY s.name';
$serverStatement = database()->prepare($serverSql);
$serverStatement->execute($serverParams);
$servers = $serverStatement->fetchAll();
$allServers = database()->query(
    'SELECT id, name FROM servers ORDER BY name'
)->fetchAll();
$filteredServerIds = array_map(
    static function (array $server): int {
        return (int) $server['id'];
    },
    $servers
);
$clients = database()->query('SELECT id, trade_name, legal_name FROM clients ORDER BY trade_name')->fetchAll();
$users = database()->query('SELECT id, name FROM users WHERE status="active" ORDER BY name')->fetchAll();
$accessSql = 'SELECT a.*, s.name AS server_name, u.name AS internal_name
              FROM server_accesses a
              INNER JOIN servers s ON s.id=a.server_id
              LEFT JOIN users u ON u.id=a.user_id';
$accessParams = [];
if ($search !== '') {
    if (!$filteredServerIds) {
        $accessSql .= ' WHERE 1 = 0';
    } else {
        $placeholders = implode(',', array_fill(0, count($filteredServerIds), '?'));
        $accessSql .= ' WHERE s.id IN (' . $placeholders . ')';
        $accessParams = $filteredServerIds;
    }
}
$accessSql .= ' ORDER BY s.name, a.external_username';
$accessStatement = database()->prepare($accessSql);
$accessStatement->execute($accessParams);
$accesses = $accessStatement->fetchAll();
$editServer = null;
$viewServer = null;
$accessModal = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $statement = database()->prepare('SELECT * FROM servers WHERE id=?');
        $statement->execute([$id]);
        $editServer = $statement->fetch() ?: null;
    }
}
$ifView = isset($_GET['view']) ? filter_var($_GET['view'], FILTER_VALIDATE_INT) : null;
if ($ifView) {
    $statement = database()->prepare(
        'SELECT s.*, c.trade_name, c.legal_name
         FROM servers s
         INNER JOIN clients c ON c.id = s.client_id
         WHERE s.id = ?'
    );
    $statement->execute([$ifView]);
    $viewServer = $statement->fetch() ?: null;
}
if (isset($_GET['access_action']) && $_GET['access_action'] === 'new') {
    $accessModal = true;
}
$flash = consume_flash();
$serverActions = '';
if ($section === 'devices') {
    $serverActions = '<form method="get" class="topbar-search">'
        . '<input type="hidden" name="section" value="devices">'
        . '<span>⌕</span>'
        . '<input type="search" name="search" value="' . e($search) . '" placeholder="Pesquisar servidor..." aria-label="Pesquisar servidor">'
        . '</form>';
    if ($search !== '') {
        $serverActions .= '<a class="secondary topbar-new-client" href="servers.php?section=devices">Limpar</a>';
    }
    $serverActions .= '<a class="primary topbar-new-client" href="servers.php?section=devices&action=new">+ Novo servidor</a>';
    render_header('Dispositivos', 'Infraestrutura', 'devices', $serverActions);
} else {
    $serverActions = '<a class="primary topbar-new-client" href="servers.php?access_action=new">+ Cadastrar acesso</a>';
    render_header('Acessos configurados', 'Usuários e Permissões', 'servers', $serverActions);
}
?>
<?php if ($flash): ?><div class="crud-alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<?php if ($section === 'devices'): ?>
<div class="cards-grid">
<?php if (!$servers): ?>
  <article class="panel" style="grid-column:1/-1">
    <div class="panel-header access-panel-header">
      <div><h2>Nenhum servidor encontrado</h2><p>Nenhum servidor corresponde a esta pesquisa.</p></div>
    </div>
  </article>
<?php endif; ?>
<?php foreach ($servers as $server): ?>
  <article class="server-card">
    <div class="server-head"><span class="server-icon">◇</span><div><strong><?= e($server['name']) ?></strong><p><?= e($server['trade_name'] ?: $server['legal_name']) ?></p></div><b class="status <?= $server['status'] === 'online' ? 'done' : 'waiting' ?>"><?= e(ucfirst($server['status'])) ?></b></div>
    <dl><div><dt>Endereço</dt><dd><?= e(trim((string) $server['host']) !== '' ? $server['host'] : 'Sem endereco/host') ?></dd></div><div><dt>Tipo</dt><dd><?= e($server['server_type']) ?></dd></div><div><dt>Último acesso</dt><dd><?= e($server['last_check_at'] ?: 'Nunca') ?></dd></div></dl>
    <div class="server-card-actions">
      <div class="row-actions">
        <a class="action-icon action-view" href="servers.php?section=devices&view=<?= (int) $server['id'] ?>" title="Exibir servidor" aria-label="Exibir servidor">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
        </a>
        <a class="action-icon action-edit" href="servers.php?section=devices&edit=<?= (int) $server['id'] ?>" title="Editar servidor" aria-label="Editar servidor">
          <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4l11-11-4-4L4 16v4Z"></path><path d="m13.5 6.5 4 4"></path></svg>
        </a>
        <form method="post" class="inline-form" onsubmit="return confirm('Excluir este servidor e seus acessos?');">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="delete">
          <input type="hidden" name="id" value="<?= (int) $server['id'] ?>">
          <button type="submit" class="action-icon action-delete" title="Excluir servidor" aria-label="Excluir servidor">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V4h6v3"></path><path d="M6.5 7l1 13h9l1-13"></path><path d="M10 11v5M14 11v5"></path></svg>
          </button>
        </form>
      </div>
    </div>
  </article>
<?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($accessModal): ?>
<div class="crud-backdrop open">
  <div class="modal">
    <div class="modal-header">
      <div><h2>Cadastrar acesso</h2><p>Configuração de acesso ao servidor</p></div>
      <a class="icon-button" href="servers.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>" title="Fechar">×</a>
    </div>
    <form method="post">
      <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="access_create">
      <div class="form-grid">
        <label>Servidor
          <select name="server_id">
            <?php foreach ($allServers as $server): ?>
              <option value="<?= (int) $server['id'] ?>"><?= e($server['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Usuário externo<input name="external_username" required></label>
        <label>Usuário interno
          <select name="user_id">
            <option value="">Nenhum</option>
            <?php foreach ($users as $user): ?>
              <option value="<?= (int) $user['id'] ?>"><?= e($user['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Autenticação
          <select name="auth_type">
            <option value="password">Senha</option>
            <option value="ssh_key">Chave SSH</option>
            <option value="certificate">Certificado</option>
            <option value="domain">Domínio</option>
          </select>
        </label>
        <label>Permissão
          <select name="permission_level">
            <option value="read">Leitura</option>
            <option value="operator">Operador</option>
            <option value="administrator">Administrador</option>
          </select>
        </label>
        <label>Status
          <select name="access_status">
            <option value="active">Ativo</option>
            <option value="inactive">Inativo</option>
            <option value="expired">Expirado</option>
          </select>
        </label>
      </div>
      <div class="modal-actions">
        <a class="secondary" href="servers.php<?= $search !== '' ? '?search=' . urlencode($search) : '' ?>">Cancelar</a>
        <button type="submit" class="primary">Cadastrar acesso</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>

<?php if ($section === 'accesses'): ?>
<article class="panel">
  <div class="table-wrap"><table>
    <thead><tr><th>Servidor</th><th>Usuário externo</th><th>Usuário interno</th><th>Autenticação</th><th>Acesso</th><th>Status</th><th class="actions-column">Ações</th></tr></thead>
    <tbody>
    <?php foreach ($accesses as $access): ?>
      <?php
      $accessServer = null;
      foreach ($servers as $serverRow) {
          if ((int) $serverRow['id'] === (int) $access['server_id']) {
              $accessServer = $serverRow;
              break;
          }
      }
      ?>
      <tr>
        <td><?= e($access['server_name']) ?></td>
        <td><?= e($access['external_username']) ?></td>
        <td><?= e($access['internal_name'] ?: '-') ?></td>
        <td><?= e($access['auth_type']) ?></td>
        <td>
          <?php if ($accessServer && trim((string) $accessServer['host']) !== '' && $access['status'] === 'active'): ?>
            <a class="action-icon rdp-action" href="open_rdp.php?server_id=<?= (int) $access['server_id'] ?>" title="Abrir Area de Trabalho Remota" aria-label="Abrir Area de Trabalho Remota">
              <svg viewBox="0 0 24 24" aria-hidden="true">
                <rect x="3" y="4" width="18" height="13" rx="1.5"></rect>
                <path d="M8 21h8M12 17v4"></path>
                <path d="m9.5 8.5 2.5 2.5-2.5 2.5M14.5 13.5H12"></path>
              </svg>
            </a>
          <?php else: ?>
            <span class="rdp-disabled">—</span>
          <?php endif; ?>
        </td>
        <td><b class="status <?= $access['status'] === 'active' ? 'done' : 'waiting' ?>"><?= e($access['status']) ?></b></td>
        <td class="actions-column">
          <form method="post" class="inline-form" onsubmit="return confirm('Remover este acesso?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="access_delete">
            <input type="hidden" name="access_id" value="<?= (int) $access['id'] ?>">
            <button type="submit" class="action-icon action-delete" title="Excluir acesso" aria-label="Excluir acesso">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V4h6v3"></path><path d="M6.5 7l1 13h9l1-13"></path><path d="M10 11v5M14 11v5"></path></svg>
            </button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
</article>
<?php endif; ?>
<?php if (isset($_GET['action']) && $_GET['action'] === 'new' || $editServer): ?>
<div class="crud-backdrop open"><div class="modal">
  <div class="modal-header"><div><h2><?= $editServer ? 'Editar servidor' : 'Novo servidor' ?></h2><p>Dados de infraestrutura e acesso</p></div><a class="icon-button" href="servers.php">×</a></div>
  <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $editServer ? 'update' : 'create' ?>"><?php if ($editServer): ?><input type="hidden" name="id" value="<?= (int) $editServer['id'] ?>"><?php endif; ?>
    <div class="form-grid">
      <label>Cliente<select name="client_id"><?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>" <?= ($editServer['client_id'] ?? 0) == $client['id'] ? 'selected' : '' ?>><?= e($client['trade_name'] ?: $client['legal_name']) ?></option><?php endforeach; ?></select></label>
      <label>Nome do servidor<input name="name" value="<?= e($editServer['name'] ?? '') ?>" required></label>
      <label>Endereço / host<input name="host" value="<?= e($editServer['host'] ?? '') ?>"></label>
      <label>Tipo<input name="server_type" value="<?= e($editServer['server_type'] ?? '') ?>"></label>
      <label>Sistema operacional<input name="operating_system" value="<?= e($editServer['operating_system'] ?? '') ?>"></label>
      <label>Status<select name="status"><option value="online" <?= ($editServer['status'] ?? '') === 'online' ? 'selected' : '' ?>>Online</option><option value="attention" <?= ($editServer['status'] ?? '') === 'attention' ? 'selected' : '' ?>>Atencao</option><option value="offline" <?= ($editServer['status'] ?? 'offline') === 'offline' ? 'selected' : '' ?>>Offline</option></select></label>
      <label class="full">Observações<textarea name="observations"><?= e($editServer['observations'] ?? '') ?></textarea></label>
    </div>
    <div class="modal-actions"><a class="secondary" href="servers.php">Cancelar</a><button class="primary">Salvar servidor</button></div>
  </form>
</div></div>
<?php endif; ?>

<?php if ($viewServer): ?>
<div class="crud-backdrop open"><div class="modal view-modal">
  <div class="modal-header">
    <div><h2><?= e($viewServer['name']) ?></h2><p>Detalhes do servidor</p></div>
    <a class="icon-button" href="servers.php" title="Fechar">×</a>
  </div>
  <div class="view-content">
    <section class="view-section">
      <h3>Dados do servidor</h3>
      <div class="view-grid">
        <div><span>Cliente</span><strong><?= e($viewServer['trade_name'] ?: $viewServer['legal_name']) ?></strong></div>
        <div><span>Nome</span><strong><?= e($viewServer['name']) ?></strong></div>
        <div><span>Endereço / host</span><strong><?= e($viewServer['host']) ?></strong></div>
        <div><span>Tipo</span><strong><?= e($viewServer['server_type']) ?></strong></div>
        <div><span>Sistema operacional</span><strong><?= e($viewServer['operating_system']) ?></strong></div>
        <div><span>Status</span><strong><?= e(ucfirst($viewServer['status'])) ?></strong></div>
        <div><span>Último acesso</span><strong><?= e($viewServer['last_check_at'] ?: 'Nunca') ?></strong></div>
      </div>
    </section>
    <section class="view-section">
      <h3>Observações</h3>
      <p class="view-observations"><?= e($viewServer['observations'] ?: 'Nenhuma observação cadastrada.') ?></p>
    </section>
  </div>
  <div class="modal-actions">
    <a class="secondary" href="servers.php">Fechar</a>
    <a class="primary" href="servers.php?edit=<?= (int) $viewServer['id'] ?>">Editar servidor</a>
  </div>
</div></div>
<?php endif; ?>
<?php render_footer(); ?>
