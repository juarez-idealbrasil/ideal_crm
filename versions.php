<?php

declare(strict_types=1);

require_once __DIR__ . '/crud_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        flash('error', 'Sua sessao expirou.');
        redirect('versions.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $returnEditId = filter_input(INPUT_POST, 'return_edit_id', FILTER_VALIDATE_INT);
    $versionRedirect = $returnEditId
        ? 'versions.php?edit=' . (int) $returnEditId
        : 'versions.php';

    if (in_array($action, ['change_create', 'change_update', 'change_delete'], true)) {
        $clientVersionId = filter_input(INPUT_POST, 'client_version_id', FILTER_VALIDATE_INT);
        $changeId = filter_input(INPUT_POST, 'change_id', FILTER_VALIDATE_INT);
        $releaseVersion = post('release_version');
        $releaseDate = post('release_date');
        $releaseTime = post('release_time');
        $changeType = (string) post('change_type', 'improvement');
        $description = post('description');

        if (!in_array($changeType, ['feature', 'improvement', 'bugfix'], true)) {
            $changeType = 'improvement';
        }

        if ($action === 'change_delete' && $changeId) {
            database()->prepare('DELETE FROM version_changes WHERE id=?')->execute([$changeId]);
            flash('success', 'Alteracao excluida.');
            redirect($versionRedirect);
        }

        if (!$clientVersionId || $releaseVersion === '' || $description === '') {
            flash('error', 'Versão, descrição e identificação da versão são obrigatórios.');
            redirect($versionRedirect);
        }

        $releaseDate = $releaseDate !== '' ? $releaseDate : null;
        $releaseTime = $releaseTime !== '' ? $releaseTime : null;

        try {
            if ($action === 'change_create') {
                database()->prepare(
                    'INSERT INTO version_changes
                     (client_version_id, release_version, release_date, release_time, change_type, description)
                     VALUES (?, ?, ?, ?, ?, ?)'
                )->execute([
                    $clientVersionId,
                    $releaseVersion,
                    $releaseDate,
                    $releaseTime,
                    $changeType,
                    $description,
                ]);
                flash('success', 'Alteracao adicionada.');
            } elseif ($action === 'change_update' && $changeId) {
                database()->prepare(
                    'UPDATE version_changes
                     SET release_version=?, release_date=?, release_time=?, change_type=?, description=? 
                     WHERE id=? AND client_version_id=?'
                )->execute([
                    $releaseVersion,
                    $releaseDate,
                    $releaseTime,
                    $changeType,
                    $description,
                    $changeId,
                    $clientVersionId,
                ]);
                flash('success', 'Alteracao atualizada.');
            }
        } catch (PDOException $exception) {
            flash('error', 'Nao foi possivel salvar a alteracao.');
        }
        redirect($versionRedirect);
    }

    if ($action === 'delete' && $id) {
        database()->prepare('DELETE FROM client_versions WHERE id=?')->execute([$id]);
        flash('success', 'Registro de versão excluído.');
        redirect('versions.php');
    }
    $clientId = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);
    $product = post('product_name');
    $current = post('current_version');
    $available = post('available_version');
    $status = (string) post('status', 'updated');
    $scheduledAt = post('scheduled_at');
    $installedAt = post('installed_at');
    $observations = post('observations');

    if (!$clientId || $product === '' || $current === '') {
        flash('error', 'Cliente, produto e versão atual são obrigatórios.');
        redirect('versions.php');
    }

    if (!in_array($status, ['updated', 'pending', 'scheduled', 'failed'], true)) {
        $status = 'updated';
    }

    $scheduledAt = $scheduledAt !== '' ? str_replace('T', ' ', $scheduledAt) . ':00' : null;
    $installedAt = $installedAt !== '' ? str_replace('T', ' ', $installedAt) . ':00' : null;

    try {
        if ($action === 'create') {
            database()->prepare(
                'INSERT INTO client_versions
                 (client_id, product_name, current_version, available_version, status, scheduled_at, installed_at, observations)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                $clientId,
                $product,
                $current,
                $available ?: null,
                $status,
                $scheduledAt,
                $installedAt,
                $observations ?: null,
            ]);
            flash('success', 'Versão registrada.');
        } elseif ($action === 'update' && $id) {
            database()->prepare(
                'UPDATE client_versions
                 SET client_id=?, product_name=?, current_version=?, available_version=?,
                     status=?, scheduled_at=?, installed_at=?, observations=? 
                 WHERE id=?'
            )->execute([
                $clientId,
                $product,
                $current,
                $available ?: null,
                $status,
                $scheduledAt,
                $installedAt,
                $observations ?: null,
                $id,
            ]);
            flash('success', 'Versão atualizada.');
        }
    } catch (PDOException $exception) {
        if ((int) $exception->errorInfo[1] === 1062) {
            flash('error', 'Já existe uma versão deste produto para o cliente.');
        } else {
            flash('error', 'Não foi possível salvar o registro.');
        }
    }
    redirect('versions.php');
}

$search = trim((string) ($_GET['search'] ?? ''));
$allowedSorts = [
    'client' => 'COALESCE(c.trade_name, c.legal_name)',
    'product' => 'v.product_name',
    'current' => 'v.current_version',
    'available' => 'v.available_version',
    'status' => 'v.status',
];
$sort = (string) ($_GET['sort'] ?? 'client');
if (!array_key_exists($sort, $allowedSorts)) {
    $sort = 'client';
}
$direction = strtolower((string) ($_GET['direction'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
$nextDirection = $direction === 'ASC' ? 'desc' : 'asc';

$sql = 'SELECT v.*, c.trade_name, c.legal_name
        FROM client_versions v
        INNER JOIN clients c ON c.id = v.client_id';
$params = [];
if ($search !== '') {
    $sql .= ' WHERE c.trade_name LIKE ? OR c.legal_name LIKE ? OR v.product_name LIKE ?
              OR v.current_version LIKE ? OR v.available_version LIKE ?';
    $term = '%' . $search . '%';
    $params = [$term, $term, $term, $term, $term];
}
$sql .= ' ORDER BY ' . $allowedSorts[$sort] . ' ' . $direction;
$statement = database()->prepare($sql);
$statement->execute($params);
$versions = $statement->fetchAll();

$clients = database()->query('SELECT id, trade_name, legal_name FROM clients ORDER BY trade_name')->fetchAll();
$products = database()->query('SELECT id, name FROM products WHERE status = "active" ORDER BY name')->fetchAll();

$editVersion = null;
$viewVersion = null;
$viewChanges = [];
$versionChanges = [];

function compare_release_versions_desc(array $left, array $right): int
{
    $leftVersion = preg_replace('/[^0-9.]/', '', (string) ($left['release_version'] ?? ''));
    $rightVersion = preg_replace('/[^0-9.]/', '', (string) ($right['release_version'] ?? ''));

    $leftParts = array_map('intval', array_values(array_filter(
        explode('.', $leftVersion),
        static function (string $part): bool {
            return $part !== '';
        }
    )));
    $rightParts = array_map('intval', array_values(array_filter(
        explode('.', $rightVersion),
        static function (string $part): bool {
            return $part !== '';
        }
    )));

    $length = max(count($leftParts), count($rightParts));
    for ($index = 0; $index < $length; $index++) {
        $leftNumber = $leftParts[$index] ?? 0;
        $rightNumber = $rightParts[$index] ?? 0;
        if ($leftNumber !== $rightNumber) {
            return $rightNumber <=> $leftNumber;
        }
    }

    $leftDateTime = trim(($left['release_date'] ?? '') . ' ' . ($left['release_time'] ?? ''));
    $rightDateTime = trim(($right['release_date'] ?? '') . ' ' . ($right['release_time'] ?? ''));
    if ($leftDateTime !== $rightDateTime) {
        return strcmp($rightDateTime, $leftDateTime);
    }

    return (int) ($right['id'] ?? 0) <=> (int) ($left['id'] ?? 0);
}
$changeModal = null;
$changeModalData = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $statement = database()->prepare('SELECT * FROM client_versions WHERE id=?');
        $statement->execute([$id]);
        $editVersion = $statement->fetch() ?: null;
        if ($editVersion) {
            $changeStatement = database()->prepare(
                'SELECT * FROM version_changes
                 WHERE client_version_id = ?'
            );
            $changeStatement->execute([$id]);
            $versionChanges = $changeStatement->fetchAll();
            usort($versionChanges, 'compare_release_versions_desc');
        }
    }
}

if (isset($_GET['change_action']) && $editVersion) {
    $changeAction = (string) $_GET['change_action'];
    if (in_array($changeAction, ['new', 'edit', 'delete'], true)) {
        $changeModal = $changeAction;
        if (isset($_GET['change_id'])) {
            $changeId = filter_var($_GET['change_id'], FILTER_VALIDATE_INT);
            if ($changeId) {
                $changeStatement = database()->prepare(
                    'SELECT * FROM version_changes
                     WHERE id = ? AND client_version_id = ?'
                );
                $changeStatement->execute([$changeId, (int) $editVersion['id']]);
                $changeModalData = $changeStatement->fetch() ?: null;
            }
        }
    }
}

$ifView = isset($_GET['view']) ? filter_var($_GET['view'], FILTER_VALIDATE_INT) : null;
if ($ifView) {
    $statement = database()->prepare(
        'SELECT v.*, c.trade_name, c.legal_name
         FROM client_versions v
         INNER JOIN clients c ON c.id = v.client_id
         WHERE v.id = ?'
    );
    $statement->execute([$ifView]);
    $viewVersion = $statement->fetch() ?: null;
    if ($viewVersion) {
        $changeStatement = database()->prepare(
            'SELECT * FROM version_changes
             WHERE client_version_id = ?'
        );
        $changeStatement->execute([$ifView]);
        $viewChanges = $changeStatement->fetchAll();
        usort($viewChanges, 'compare_release_versions_desc');
    }
}

$flash = consume_flash();
$versionStatusLabels = [
    'updated' => 'Atualizado',
    'pending' => 'Pendente',
    'scheduled' => 'Agendada',
    'failed' => 'Falhou',
];
$versionActions = '<form method="get" class="topbar-search">'
    . '<span>⌕</span>'
    . '<input type="search" name="search" value="' . e($search) . '" placeholder="Buscar cliente, produto ou versão..." aria-label="Buscar versões">'
    . '</form>'
    . '<a class="primary topbar-new-client" href="versions.php?action=new">+ Registrar versão</a>';
render_header('Controle de versões', 'Distribuição', 'versions', $versionActions);
?>
<?php if ($flash): ?><div class="crud-alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<article class="panel"><div class="table-wrap"><table>
  <thead>
    <?php
    $searchQuery = $search !== '' ? '&search=' . urlencode($search) : '';
    $sortableHeaders = [
        'client' => 'Cliente',
        'product' => 'Produto',
        'current' => 'Versão atual',
        'available' => 'Disponível',
        'status' => 'Status',
    ];
    ?>
    <tr>
    <?php foreach ($sortableHeaders as $sortKey => $headerLabel): ?>
      <?php
      $headerDirection = $sort === $sortKey ? $nextDirection : 'asc';
      $indicator = $sort === $sortKey ? ($direction === 'ASC' ? ' ▲' : ' ▼') : '';
      ?>
      <th>
        <a class="sortable-header" href="versions.php?sort=<?= e($sortKey) ?>&direction=<?= e($headerDirection) ?><?= e($searchQuery) ?>">
          <?= e($headerLabel) ?><?= e($indicator) ?>
        </a>
      </th>
    <?php endforeach; ?>
      <th class="actions-column ticket-actions-header">Ações</th>
    </tr>
  </thead>
  <tbody>
  <?php if (!$versions): ?>
    <tr><td colspan="6">Nenhum registro de versão encontrado.</td></tr>
  <?php endif; ?>
  <?php foreach ($versions as $version): ?>
    <tr>
      <td><strong><?= e($version['trade_name'] ?: $version['legal_name']) ?></strong></td><td><?= e($version['product_name']) ?></td>
      <td><strong><?= e($version['current_version']) ?></strong></td>
      <td>
        <?php
        $availableValue = trim((string) ($version['available_version'] ?? ''));
        $currentValue = trim((string) ($version['current_version'] ?? ''));
        $hasUpdateAvailable = $availableValue !== ''
            && $currentValue !== ''
            && version_compare($availableValue, $currentValue, '>');
        ?>
        <?php if ($hasUpdateAvailable): ?>
          <strong class="available-update"><?= e($availableValue) ?></strong>
        <?php else: ?>
          <?= e($availableValue) ?>
        <?php endif; ?>
      </td>
      <td><b class="status <?= $version['status'] === 'updated' ? 'done' : 'waiting' ?>"><?= e($versionStatusLabels[$version['status']] ?? ucfirst($version['status'])) ?></b></td>
      <td class="actions-column">
        <div class="row-actions">
          <a class="action-icon action-view" href="versions.php?view=<?= (int) $version['id'] ?>" title="Exibir versão" aria-label="Exibir versão">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
          </a>
          <a class="action-icon action-edit" href="versions.php?edit=<?= (int) $version['id'] ?>" title="Editar versão" aria-label="Editar versão">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4l11-11-4-4L4 16v4Z"></path><path d="m13.5 6.5 4 4"></path></svg>
          </a>
          <form method="post" class="inline-form" onsubmit="return confirm('Excluir este registro?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $version['id'] ?>">
            <button type="submit" class="action-icon action-delete" title="Excluir versão" aria-label="Excluir versão">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V4h6v3"></path><path d="M6.5 7l1 13h9l1-13"></path><path d="M10 11v5M14 11v5"></path></svg>
            </button>
          </form>
        </div>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div></article>
<?php if (isset($_GET['action']) && $_GET['action'] === 'new' || $editVersion): ?>
<div class="crud-backdrop open"><div class="modal version-edit-modal">
  <div class="modal-header"><div><h2><?= $editVersion ? 'Editar versão' : 'Registrar versão' ?></h2><p>Versionamento por cliente e produto</p></div><a class="icon-button" href="versions.php">×</a></div>
  <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $editVersion ? 'update' : 'create' ?>"><?php if ($editVersion): ?><input type="hidden" name="id" value="<?= (int) $editVersion['id'] ?>"><?php endif; ?>
    <div class="form-grid">
      <div class="version-row version-row-primary full">
        <label>Cliente<select name="client_id"><?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>" <?= ($editVersion['client_id'] ?? 0) == $client['id'] ? 'selected' : '' ?>><?= e($client['trade_name'] ?: $client['legal_name']) ?></option><?php endforeach; ?></select></label>
        <label>Produto
          <select name="product_name" required>
            <?php
            $editProductName = (string) ($editVersion['product_name'] ?? '');
            $productNames = array_map(
                static function (array $product): string {
                    return $product['name'];
                },
                $products
            );
            if ($editProductName !== '' && !in_array($editProductName, $productNames, true)):
            ?>
              <option value="<?= e($editProductName) ?>" selected><?= e($editProductName) ?></option>
            <?php endif; ?>
            <?php foreach ($products as $product): ?>
              <option value="<?= e($product['name']) ?>" <?= ($editVersion['product_name'] ?? '') === $product['name'] ? 'selected' : '' ?>><?= e($product['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label>Instalação<input type="datetime-local" name="installed_at" value="<?= $editVersion && $editVersion['installed_at'] ? e(substr(str_replace(' ', 'T', $editVersion['installed_at']), 0, 16)) : '' ?>"></label>
      </div>
      <div class="version-row version-row-secondary full">
        <label>Versão atual<input name="current_version" value="<?= e($editVersion['current_version'] ?? '') ?>" required></label>
        <label>Versão disponível<input name="available_version" value="<?= e($editVersion['available_version'] ?? '') ?>"></label>
        <label>Agendamento<input type="datetime-local" name="scheduled_at" value="<?= $editVersion && $editVersion['scheduled_at'] ? e(substr(str_replace(' ', 'T', $editVersion['scheduled_at']), 0, 16)) : '' ?>"></label>
        <label>Status<select name="status"><?php foreach (['updated'=>'Atualizado','pending'=>'Pendente','scheduled'=>'Agendada','failed'=>'Falhou'] as $value=>$label): ?><option value="<?= $value ?>" <?= ($editVersion['status'] ?? 'updated') === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      </div>
      <label class="full">Observações<textarea name="observations"><?= e($editVersion['observations'] ?? '') ?></textarea></label>
      <?php if ($editVersion): ?>
      <fieldset class="full version-changes-fieldset">
        <legend>Alterações da versão</legend>
        <div class="version-change-toolbar">
          <span>Lista de novidades, melhorias e correções</span>
          <a class="action-icon action-view" href="versions.php?edit=<?= (int) $editVersion['id'] ?>&change_action=new" title="Adicionar alteracao" aria-label="Adicionar alteracao">+</a>
        </div>
        <div class="version-change-list">
          <?php if (!$versionChanges): ?>
            <p class="view-empty">Nenhuma alteracao cadastrada.</p>
          <?php endif; ?>
          <?php foreach ($versionChanges as $change): ?>
            <?php
            $changeLabels = [
                'feature' => ['+', 'Novo recurso'],
                'improvement' => ['*', 'Recurso modificado/melhorado'],
                'bugfix' => ['-', 'Correcao de bug'],
            ];
            $changeLabel = $changeLabels[$change['change_type']] ?? ['*', 'Alteracao'];
            ?>
            <div class="version-change-item">
              <div class="change-marker change-<?= e($change['change_type']) ?>">[<?= e($changeLabel[0]) ?>]</div>
              <div class="change-content">
                <strong><?= e($change['release_version'] ?: $editVersion['current_version']) ?></strong>
                <?php if ($change['release_date'] || $change['release_time']): ?>
                  <span>
                    <?= $change['release_date'] ? 'Data: ' . e(date('d/m/Y', strtotime($change['release_date']))) : '' ?>
                    <?= $change['release_time'] ? '  Hora: ' . e(substr($change['release_time'], 0, 5)) : '' ?>
                  </span>
                <?php endif; ?>
                <p><?= e($change['description']) ?></p>
              </div>
              <div class="change-actions">
                <a class="action-icon action-edit" href="versions.php?edit=<?= (int) $editVersion['id'] ?>&change_action=edit&change_id=<?= (int) $change['id'] ?>" title="Editar alteracao" aria-label="Editar alteracao">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4l11-11-4-4L4 16v4Z"></path><path d="m13.5 6.5 4 4"></path></svg>
                </a>
                <a class="action-icon action-delete" href="versions.php?edit=<?= (int) $editVersion['id'] ?>&change_action=delete&change_id=<?= (int) $change['id'] ?>" title="Excluir alteracao" aria-label="Excluir alteracao">
                  <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V4h6v3"></path><path d="M6.5 7l1 13h9l1-13"></path><path d="M10 11v5M14 11v5"></path></svg>
                </a>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php endif; ?>
    </div>
    <div class="modal-actions"><a class="secondary" href="versions.php">Cancelar</a><button class="primary">Salvar versão</button></div>
  </form>
</div></div>
<?php endif; ?>

<?php if ($changeModal && $editVersion): ?>
<div class="crud-backdrop change-modal-backdrop open"><div class="modal change-modal">
  <div class="modal-header">
    <div><h2><?= $changeModal === 'edit' ? 'Editar alteracao' : 'Adicionar alteracao' ?></h2><p><?= e($editVersion['product_name']) ?> - <?= e($editVersion['current_version']) ?></p></div>
    <a class="icon-button" href="versions.php?edit=<?= (int) $editVersion['id'] ?>">×</a>
  </div>
  <?php if ($changeModal === 'delete'): ?>
  <form method="post" class="change-modal-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="change_delete">
    <input type="hidden" name="client_version_id" value="<?= (int) $editVersion['id'] ?>">
    <input type="hidden" name="change_id" value="<?= (int) ($changeModalData['id'] ?? 0) ?>">
    <input type="hidden" name="return_edit_id" value="<?= (int) $editVersion['id'] ?>">
    <div class="group-modal-body">
      <p>Deseja excluir esta alteracao<?= $changeModalData ? ':' : '?' ?></p>
      <?php if ($changeModalData): ?>
        <p><strong>[<?= e(['feature' => '+', 'improvement' => '*', 'bugfix' => '-'][$changeModalData['change_type']] ?? '*') ?>]</strong> <?= e($changeModalData['description']) ?></p>
      <?php endif; ?>
    </div>
    <div class="modal-actions">
      <a class="secondary" href="versions.php?edit=<?= (int) $editVersion['id'] ?>">Cancelar</a>
      <?php if ($changeModalData): ?><button type="submit" class="action-delete">Excluir alteração</button><?php endif; ?>
    </div>
  </form>
  <?php else: ?>
  <form method="post" class="change-modal-form">
    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
    <input type="hidden" name="action" value="<?= $changeModal === 'edit' ? 'change_update' : 'change_create' ?>">
    <input type="hidden" name="client_version_id" value="<?= (int) $editVersion['id'] ?>">
    <input type="hidden" name="change_id" value="<?= (int) ($changeModalData['id'] ?? 0) ?>">
    <input type="hidden" name="return_edit_id" value="<?= (int) $editVersion['id'] ?>">
    <div class="form-grid">
      <label>Versão
        <input name="release_version" value="<?= e($changeModalData['release_version'] ?? $editVersion['current_version']) ?>" required>
      </label>
      <label>Tipo
        <select name="change_type">
          <?php foreach (['feature' => '[+] Novo recurso', 'improvement' => '[*] Recurso modificado/melhorado', 'bugfix' => '[-] Correcao de bug'] as $value => $label): ?>
            <option value="<?= e($value) ?>" <?= ($changeModalData['change_type'] ?? 'improvement') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>Data
        <input type="date" name="release_date" value="<?= e($changeModalData['release_date'] ?? '') ?>">
      </label>
      <label>Hora
        <input type="time" name="release_time" value="<?= e($changeModalData['release_time'] ?? '') ?>">
      </label>
      <label class="full">Alteracao
        <textarea name="description" required><?= e($changeModalData['description'] ?? '') ?></textarea>
      </label>
    </div>
    <div class="modal-actions">
      <a class="secondary" href="versions.php?edit=<?= (int) $editVersion['id'] ?>">Cancelar</a>
      <button type="submit" class="primary"><?= $changeModal === 'edit' ? 'Salvar alteração' : 'Adicionar alteração' ?></button>
    </div>
  </form>
  <?php endif; ?>
</div></div>
<?php endif; ?>

<?php if ($viewVersion): ?>
<div class="crud-backdrop open"><div class="modal view-modal">
  <div class="modal-header">
    <div><h2>Detalhes da versão</h2><p><?= e($viewVersion['trade_name'] ?: $viewVersion['legal_name']) ?> - <?= e($viewVersion['product_name']) ?></p></div>
    <a class="icon-button" href="versions.php">×</a>
  </div>
  <div class="view-content">
    <section class="view-section">
      <h3>Informacoes</h3>
      <div class="view-grid">
        <div><span>Cliente</span><strong><?= e($viewVersion['trade_name'] ?: $viewVersion['legal_name']) ?></strong></div>
        <div><span>Produto</span><strong><?= e($viewVersion['product_name']) ?></strong></div>
        <div><span>Versão atual</span><strong><?= e($viewVersion['current_version']) ?></strong></div>
        <div><span>Versão disponível</span><strong><?= e($viewVersion['available_version'] ?: '-') ?></strong></div>
        <div><span>Status</span><strong><?= e($versionStatusLabels[$viewVersion['status']] ?? ucfirst($viewVersion['status'])) ?></strong></div>
        <div><span>Agendamento</span><strong><?= e($viewVersion['scheduled_at'] ?: '-') ?></strong></div>
        <div><span>Instalação</span><strong><?= e($viewVersion['installed_at'] ?: '-') ?></strong></div>
      </div>
    </section>
    <section class="view-section">
      <h3>Alterações da versão</h3>
      <?php if (!empty($viewChanges)): ?>
        <div class="version-change-list">
          <?php foreach ($viewChanges as $change): ?>
            <?php
            $changeMarkers = ['feature' => '+', 'improvement' => '*', 'bugfix' => '-'];
            $marker = $changeMarkers[$change['change_type']] ?? '*';
            ?>
            <div class="version-change-item view-change-item">
              <div class="change-marker change-<?= e($change['change_type']) ?>">[<?= e($marker) ?>]</div>
              <div class="change-content">
                <strong><?= e($change['release_version']) ?></strong>
                <?php if ($change['release_date'] || $change['release_time']): ?>
                  <span>
                    <?= $change['release_date'] ? 'Data: ' . e(date('d/m/Y', strtotime($change['release_date']))) : '' ?>
                    <?= $change['release_time'] ? '  Hora: ' . e(substr($change['release_time'], 0, 5)) : '' ?>
                  </span>
                <?php endif; ?>
                <p><?= e($change['description']) ?></p>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <p class="view-empty">Nenhuma alteração cadastrada.</p>
      <?php endif; ?>
    </section>
    <section class="view-section">
      <h3>Observações</h3>
      <p class="view-observations"><?= e($viewVersion['observations'] ?: 'Nenhuma observação cadastrada.') ?></p>
    </section>
  </div>
  <div class="modal-actions">
    <a class="secondary" href="versions.php">Fechar</a>
    <a class="primary" href="versions.php?edit=<?= (int) $viewVersion['id'] ?>">Editar versão</a>
  </div>
</div></div>
<?php endif; ?>

<?php render_footer(); ?>
