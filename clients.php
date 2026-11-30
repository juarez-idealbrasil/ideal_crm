<?php

declare(strict_types=1);

require_once __DIR__ . '/crud_layout.php';

function save_client_logo(int $clientId): ?string
{
    if (!isset($_FILES['logo']) || ($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES['logo'];
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Nao foi possivel enviar a logo.');
    }

    $allowedTypes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/svg+xml' => 'svg',
    ];

    $imageInfo = @getimagesize($file['tmp_name']);
    $mimeType = $imageInfo['mime'] ?? '';
    if (!isset($allowedTypes[$mimeType]) && $file['type'] !== 'image/svg+xml') {
        throw new RuntimeException('Selecione uma imagem JPG, PNG, WEBP ou SVG.');
    }

    if (($file['size'] ?? 0) > 2 * 1024 * 1024) {
        throw new RuntimeException('A logo deve ter no maximo 2 MB.');
    }

    $extension = $allowedTypes[$mimeType] ?? 'svg';
    $uploadDirectory = __DIR__ . '/uploads/clients';
    if (!is_dir($uploadDirectory) && !mkdir($uploadDirectory, 0755, true)) {
        throw new RuntimeException('Nao foi possivel criar a pasta de logos.');
    }

    $filename = 'client-' . $clientId . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
    $destination = $uploadDirectory . '/' . $filename;
    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        throw new RuntimeException('Nao foi possivel salvar a logo.');
    }

    return 'uploads/clients/' . $filename;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        flash('error', 'Sua sessao expirou. Tente novamente.');
        redirect($groupRedirect);
    }

    $action = (string) ($_POST['action'] ?? '');

    if (in_array($action, ['group_create', 'group_update', 'group_delete'], true)) {
        $groupName = post('group_name');
        $groupDescription = post('group_description');
        $groupId = filter_input(INPUT_POST, 'group_id', FILTER_VALIDATE_INT);
        $returnEditId = filter_input(INPUT_POST, 'return_edit_id', FILTER_VALIDATE_INT);
        $groupRedirect = $returnEditId
            ? 'clients.php?edit=' . (int) $returnEditId
            : 'clients.php';

        if ($action === 'group_create') {
            if ($groupName === '') {
                flash('error', 'Informe o nome do grupo.');
                redirect($groupRedirect);
            }
            try {
                database()->prepare(
                    'INSERT INTO client_groups (name, description) VALUES (?, ?)'
                )->execute([$groupName, $groupDescription ?: null]);
                flash('success', 'Grupo cadastrado com sucesso.');
            } catch (PDOException $exception) {
                flash('error', 'Não foi possível cadastrar: nome de grupo ja utilizado.');
            }
            redirect($groupRedirect);
        }

        if ($action === 'group_update' && $groupId) {
            if ($groupName === '') {
                flash('error', 'Informe o nome do grupo.');
                redirect($groupRedirect);
            }
            try {
                database()->prepare(
                    'UPDATE client_groups SET name = ?, description = ? WHERE id = ?'
                )->execute([$groupName, $groupDescription ?: null, $groupId]);
                flash('success', 'Grupo alterado com sucesso.');
            } catch (PDOException $exception) {
                flash('error', 'Não foi possível alterar o grupo.');
            }
            redirect($groupRedirect);
        }

        if ($action === 'group_delete' && $groupId) {
            $usageStatement = database()->prepare(
                'SELECT COUNT(*) FROM clients WHERE group_id = ?'
            );
            $usageStatement->execute([$groupId]);
            $usageCount = (int) $usageStatement->fetchColumn();

            if ($usageCount > 0) {
                flash('error', 'O grupo não pode ser excluído porque está vinculado a empresas.');
            } else {
                database()->prepare('DELETE FROM client_groups WHERE id = ?')->execute([$groupId]);
                flash('success', 'Grupo excluído com sucesso.');
            }
            redirect($groupRedirect);
        }
    }

    if ($action === 'delete') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($id) {
            $statement = database()->prepare('DELETE FROM clients WHERE id = ?');
            $statement->execute([$id]);
            flash('success', 'Cliente excluído com sucesso.');
        }
        redirect('clients.php');
    }

    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    $legalName = post('legal_name');
    $tradeName = post('trade_name');
    $documentNumber = post('document_number');
    $ieRg = post('ie_rg');
    $groupId = filter_input(INPUT_POST, 'group_id', FILTER_VALIDATE_INT);
    $phone = post('phone');
    $whatsapp = post('whatsapp');
    $email = post('email');
    $city = post('city');
    $state = post('state');
    $address = post('address');
    $addressNumber = post('address_number');
    $neighborhood = post('neighborhood');
    $zipCode = post('zip_code');
    $observations = post('observations');
    $status = (string) post('status', 'active');
    $segment = post('segment');
    $origin = post('origin');
    $responsibleName = post('responsible_name');
    $responsiblePosition = post('responsible_position');
    $responsibleWhatsapp = post('responsible_whatsapp');
    $responsibleEmail = post('responsible_email');
    $selectedProductIds = isset($_POST['product_ids']) && is_array($_POST['product_ids'])
        ? array_map('intval', $_POST['product_ids'])
        : [];

    if ($legalName === '') {
        flash('error', 'A razão social é obrigatória.');
        redirect('clients.php');
    }

    if (!in_array($status, ['active', 'under_review', 'inactive'], true)) {
        $status = 'active';
    }

    $tradeName = trim($tradeName);
    $legalName = trim($legalName);

    try {
        if ($action === 'create') {
            $statement = database()->prepare(
                'INSERT INTO clients
                 (legal_name, trade_name, document_number, phone, email, city, state,
                  address, address_number, neighborhood, zip_code, observations, status, whatsapp, ie_rg, group_id, segment, origin)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $statement->execute([
                $legalName, $tradeName, $documentNumber, $phone, $email,
                $city, strtoupper((string) $state), $address, $addressNumber,
                $neighborhood, preg_replace('/\D/', '', (string) $zipCode),
                $observations, $status, $whatsapp, $ieRg, $groupId ?: null, $segment ?: null, $origin ?: null,
            ]);
            $id = (int) database()->lastInsertId();
            flash('success', 'Cliente cadastrado com sucesso.');
        } elseif ($action === 'update' && $id) {
            $statement = database()->prepare(
                'UPDATE clients SET legal_name = ?, trade_name = ?, document_number = ?, ie_rg = ?, group_id = ?, phone = ?, whatsapp = ?,
                 email = ?, city = ?, state = ?, address = ?, address_number = ?, neighborhood = ?,
                 zip_code = ?, observations = ?, status = ?, segment = ?, origin = ? WHERE id = ?'
            );
            $statement->execute([
                $legalName, $tradeName, $documentNumber, $ieRg, $groupId ?: null, $phone, $whatsapp, $email,
                $city, strtoupper((string) $state), $address, $addressNumber,
                $neighborhood, preg_replace('/\D/', '', (string) $zipCode),
                $observations, $status, $segment ?: null, $origin ?: null, $id,
            ]);
            flash('success', 'Cliente atualizado com sucesso.');
        }

        if ($id && in_array($action, ['create', 'update'], true)) {
            try {
                $logoPath = save_client_logo((int) $id);
                if ($logoPath !== null) {
                    $logoStatement = database()->prepare(
                        'UPDATE clients SET logo_path = ? WHERE id = ?'
                    );
                    $logoStatement->execute([$logoPath, (int) $id]);
                }
            } catch (RuntimeException $logoException) {
                flash('error', $logoException->getMessage());
                redirect('clients.php');
            }

            $primaryContactStatement = database()->prepare(
                'SELECT id FROM client_contacts
                 WHERE client_id = ? AND is_primary = TRUE
                 ORDER BY id ASC LIMIT 1'
            );
            $primaryContactStatement->execute([$id]);
            $primaryContactId = $primaryContactStatement->fetchColumn();

            if ($responsibleName !== '') {
                if ($primaryContactId) {
                    database()->prepare(
                        'UPDATE client_contacts
                         SET name = ?, position = ?, whatsapp = ?, email = ?, is_primary = TRUE
                         WHERE id = ?'
                    )->execute([
                        $responsibleName,
                        $responsiblePosition ?: null,
                        $responsibleWhatsapp ?: null,
                        $responsibleEmail ?: null,
                        (int) $primaryContactId,
                    ]);
                } else {
                    database()->prepare(
                        'INSERT INTO client_contacts
                         (client_id, name, position, whatsapp, email, is_primary)
                         VALUES (?, ?, ?, ?, ?, TRUE)'
                    )->execute([
                        $id,
                        $responsibleName,
                        $responsiblePosition ?: null,
                        $responsibleWhatsapp ?: null,
                        $responsibleEmail ?: null,
                    ]);
                }
            }

            $deleteProducts = database()->prepare('DELETE FROM client_products WHERE client_id = ?');
            $deleteProducts->execute([$id]);

            if ($selectedProductIds) {
                $insertProduct = database()->prepare(
                    'INSERT INTO client_products (client_id, product_id, contracted_at, status)
                     VALUES (?, ?, CURDATE(), "active")'
                );
                foreach (array_unique($selectedProductIds) as $productId) {
                    if ($productId > 0) {
                        $insertProduct->execute([$id, $productId]);
                    }
                }
            }
        }
    } catch (PDOException $exception) {
        if ((int) $exception->errorInfo[1] === 1062) {
            flash('error', 'Ja existe um cliente com este CNPJ/documento.');
        } else {
            flash('error', 'Nao foi possivel salvar o cliente.');
        }
    }

    redirect('clients.php');
}

$search = trim((string) ($_GET['search'] ?? ''));
$params = [];
$allowedSorts = [
    'client' => 'COALESCE(c.trade_name, c.legal_name)',
    'document' => 'c.document_number',
    'contact' => 'c.email',
    'city' => 'c.city',
    'status' => 'c.status',
];
$sort = (string) ($_GET['sort'] ?? 'client');
if (!array_key_exists($sort, $allowedSorts)) {
    $sort = 'client';
}
$direction = strtolower((string) ($_GET['direction'] ?? 'asc')) === 'desc' ? 'DESC' : 'ASC';
$nextDirection = $direction === 'ASC' ? 'desc' : 'asc';
$sql = 'SELECT c.*, GROUP_CONCAT(DISTINCT p.name ORDER BY p.name SEPARATOR ", ") AS product_names
        FROM clients c
        LEFT JOIN client_products cp ON cp.client_id = c.id AND cp.status = "active"
        LEFT JOIN products p ON p.id = cp.product_id';

if ($search !== '') {
    $sql .= ' WHERE c.legal_name LIKE ? OR c.trade_name LIKE ? OR c.document_number LIKE ?';
    $term = '%' . $search . '%';
    $params = [$term, $term, $term];
}

$sql .= ' GROUP BY c.id ORDER BY ' . $allowedSorts[$sort] . ' ' . $direction;
$statement = database()->prepare($sql);
$statement->execute($params);
$clients = $statement->fetchAll();

$editClient = null;
$selectedClientProductIds = [];
$primaryContact = null;
$viewClient = null;
$viewContact = null;
$viewProducts = [];
$clientGroups = database()->query(
    'SELECT id, name, description FROM client_groups ORDER BY name'
)->fetchAll();
$groupModal = null;
$groupModalData = null;

if (isset($_GET['group_action'])) {
    $groupAction = (string) $_GET['group_action'];
    if (in_array($groupAction, ['new', 'edit', 'delete'], true)) {
        $groupModal = $groupAction;
        if (isset($_GET['group_id'])) {
            $groupModalId = filter_var($_GET['group_id'], FILTER_VALIDATE_INT);
            if ($groupModalId) {
                $groupStatement = database()->prepare(
                    'SELECT * FROM client_groups WHERE id = ?'
                );
                $groupStatement->execute([$groupModalId]);
                $groupModalData = $groupStatement->fetch() ?: null;
            }
        }
    }
}
if (isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId) {
        $statement = database()->prepare('SELECT * FROM clients WHERE id = ?');
        $statement->execute([$editId]);
        $editClient = $statement->fetch() ?: null;
        if ($editClient) {
            $contactStatement = database()->prepare(
                'SELECT name, position, whatsapp, email
                 FROM client_contacts
                 WHERE client_id = ? AND is_primary = TRUE
                 ORDER BY id ASC LIMIT 1'
            );
            $contactStatement->execute([$editId]);
            $primaryContact = $contactStatement->fetch() ?: null;

            $productStatement = database()->prepare(
                'SELECT product_id FROM client_products
                 WHERE client_id = ? AND status = "active"'
            );
            $productStatement->execute([$editId]);
            $selectedClientProductIds = array_map(
                'intval',
                $productStatement->fetchAll(PDO::FETCH_COLUMN)
            );
        }
    }
}

if (isset($_GET['view'])) {
    $viewId = filter_var($_GET['view'], FILTER_VALIDATE_INT);
    if ($viewId) {
        $statement = database()->prepare('SELECT * FROM clients WHERE id = ?');
        $statement->execute([$viewId]);
        $viewClient = $statement->fetch() ?: null;

        if ($viewClient) {
            $contactStatement = database()->prepare(
                'SELECT name, position, whatsapp, email
                 FROM client_contacts
                 WHERE client_id = ? AND is_primary = TRUE
                 ORDER BY id ASC LIMIT 1'
            );
            $contactStatement->execute([$viewId]);
            $viewContact = $contactStatement->fetch() ?: null;

            $productStatement = database()->prepare(
                'SELECT p.name
                 FROM client_products cp
                 INNER JOIN products p ON p.id = cp.product_id
                 WHERE cp.client_id = ? AND cp.status = "active"
                 ORDER BY p.name'
            );
            $productStatement->execute([$viewId]);
            $viewProducts = $productStatement->fetchAll(PDO::FETCH_COLUMN);
        }
    }
}

$products = database()->query(
    'SELECT id, name
     FROM products
     WHERE status = "active"
     ORDER BY name'
)->fetchAll();

$flash = consume_flash();
$clientSearch = '<form method="get" class="topbar-search">'
    . '<span>⌕</span>'
    . '<input type="search" name="search" value="' . e($search) . '" placeholder="Buscar cliente..." aria-label="Buscar cliente">'
    . '</form>'
    . '<a class="primary topbar-new-client" href="clients.php?action=new">+ Novo cliente</a>';
render_header('Clientes', 'Administracao', 'clients', $clientSearch);
?>

<?php if ($flash): ?>
  <div class="crud-alert <?= e($flash['type']) ?>" role="alert"><?= e($flash['message']) ?></div>
<?php endif; ?>

<?php if ($viewClient): ?>
  <div class="crud-backdrop open">
    <div class="modal view-modal">
      <div class="modal-header">
        <div>
          <h2><?= e($viewClient['trade_name'] ?: $viewClient['legal_name']) ?></h2>
          <p>Detalhes do cadastro do cliente</p>
        </div>
        <a class="icon-button" href="clients.php" title="Fechar">×</a>
      </div>
      <div class="view-content">
        <section class="view-section">
          <h3>Dados da empresa</h3>
          <div class="view-grid">
            <?php if (!empty($viewClient['logo_path'])): ?>
              <div class="view-logo"><span>Logo</span><img src="<?= e($viewClient['logo_path']) ?>" alt="Logo da empresa"></div>
            <?php endif; ?>
            <div><span>Razao social</span><strong><?= e($viewClient['legal_name']) ?></strong></div>
            <div><span>Nome fantasia</span><strong><?= e($viewClient['trade_name']) ?></strong></div>
            <div><span>CNPJ / documento</span><strong><?= e($viewClient['document_number']) ?></strong></div>
            <div><span>IE / RG</span><strong><?= e($viewClient['ie_rg']) ?></strong></div>
            <?php
            $viewGroupName = '';
            if ($viewClient['group_id']) {
                $viewGroupStatement = database()->prepare('SELECT name FROM client_groups WHERE id = ?');
                $viewGroupStatement->execute([(int) $viewClient['group_id']]);
                $viewGroupName = (string) ($viewGroupStatement->fetchColumn() ?: '');
            }
            ?>
            <div><span>Grupo</span><strong><?= e($viewGroupName) ?></strong></div>
            <div><span>Telefone</span><strong><?= e($viewClient['phone']) ?></strong></div>
            <div><span>WhatsApp</span><strong><?= e($viewClient['whatsapp']) ?></strong></div>
            <div><span>E-mail</span><strong><?= e($viewClient['email']) ?></strong></div>
            <div><span>Status</span><strong><?= $viewClient['status'] === 'active' ? 'Ativo' : ($viewClient['status'] === 'under_review' ? 'Em revisao' : 'Inativo') ?></strong></div>
            <div><span>Segmento</span><strong><?= e($viewClient['segment']) ?></strong></div>
            <div><span>Origem</span><strong><?= e($viewClient['origin']) ?></strong></div>
          </div>
        </section>

        <section class="view-section">
          <h3>Responsavel</h3>
          <div class="view-grid">
            <div><span>Nome</span><strong><?= e($viewContact['name'] ?? '') ?></strong></div>
            <div><span>Cargo</span><strong><?= e($viewContact['position'] ?? '') ?></strong></div>
            <div><span>WhatsApp</span><strong><?= e($viewContact['whatsapp'] ?? '') ?></strong></div>
            <div><span>E-mail</span><strong><?= e($viewContact['email'] ?? '') ?></strong></div>
          </div>
        </section>

        <section class="view-section">
          <h3>Endereco</h3>
          <div class="view-grid">
            <div><span>CEP</span><strong><?= e($viewClient['zip_code']) ?></strong></div>
            <div><span>Logradouro</span><strong><?= e($viewClient['address']) ?></strong></div>
            <div><span>Numero</span><strong><?= e($viewClient['address_number']) ?></strong></div>
            <div><span>Bairro</span><strong><?= e($viewClient['neighborhood']) ?></strong></div>
            <div><span>Cidade</span><strong><?= e($viewClient['city']) ?></strong></div>
            <div><span>Estado</span><strong><?= e($viewClient['state']) ?></strong></div>
          </div>
        </section>

        <section class="view-section">
          <h3>Produtos contratados</h3>
          <div class="view-products">
            <?php if ($viewProducts): ?>
              <?php foreach ($viewProducts as $productName): ?>
                <span class="product-chip"><?= e($productName) ?></span>
              <?php endforeach; ?>
            <?php else: ?>
              <span class="view-empty">Nenhum produto contratado</span>
            <?php endif; ?>
          </div>
        </section>

        <section class="view-section">
          <h3>Observacoes</h3>
          <p class="view-observations"><?= e($viewClient['observations'] ?: 'Nenhuma observacao cadastrada.') ?></p>
        </section>
      </div>
      <div class="modal-actions">
        <a class="secondary" href="clients.php">Fechar</a>
        <a class="primary" href="clients.php?edit=<?= (int) $viewClient['id'] ?>">Editar cliente</a>
      </div>
    </div>
  </div>
<?php endif; ?>

<article class="panel">
  <div class="table-wrap">
    <table>
      <thead>
        <?php
        $searchQuery = $search !== '' ? '&search=' . urlencode($search) : '';
        $sortableHeaders = [
            'client' => 'Cliente',
            'document' => 'Documento',
            'contact' => 'Contato',
            'city' => 'Cidade',
            'status' => 'Status',
        ];
        ?>
        <tr>
          <th>Logo</th>
        <?php foreach ($sortableHeaders as $sortKey => $headerLabel): ?>
          <?php
          $headerDirection = $sort === $sortKey ? $nextDirection : 'asc';
          $indicator = $sort === $sortKey ? ($direction === 'ASC' ? ' ▲' : ' ▼') : '';
          ?>
          <th>
            <a class="sortable-header" href="clients.php?sort=<?= e($sortKey) ?>&direction=<?= e($headerDirection) ?><?= e($searchQuery) ?>">
              <?= e($headerLabel) ?><?= e($indicator) ?>
            </a>
          </th>
        <?php endforeach; ?>
          <th class="actions-column">Ações</th>
        </tr>
      </thead>
      <tbody>
      <?php if (!$clients): ?>
        <tr><td colspan="7">Nenhum cliente encontrado.</td></tr>
      <?php endif; ?>
      <?php foreach ($clients as $client): ?>
        <tr>
          <td>
            <?php if (!empty($client['logo_path'])): ?>
              <div class="table-logo"><img src="<?= e($client['logo_path']) ?>" alt="Logo de <?= e($client['trade_name'] ?: $client['legal_name']) ?>"></div>
            <?php else: ?>
              <div class="table-logo table-logo-empty">-</div>
            <?php endif; ?>
          </td>
          <td><strong><?= e($client['trade_name'] ?: $client['legal_name']) ?></strong><span><?= e($client['legal_name']) ?></span></td>
          <td class="document-cell">
            <strong><?= e($client['document_number']) ?></strong>
            <?php if (!empty($client['ie_rg'])): ?>
              <span>IE/RG: <?= e($client['ie_rg']) ?></span>
            <?php else: ?>
              <span>IE/RG: -</span>
            <?php endif; ?>
          </td>
          <td><?= e($client['email']) ?><span><?= e($client['phone']) ?></span></td>
          <td><?= e(trim($client['city'] . ' ' . ($client['state'] ? '- ' . $client['state'] : ''))) ?></td>
          <td>
            <?php if ($client['status'] === 'active'): ?>
              <b class="status done">Ativo</b>
            <?php elseif ($client['status'] === 'under_review'): ?>
              <b class="status waiting">Em revisao</b>
            <?php else: ?>
              <b class="status waiting">Inativo</b>
            <?php endif; ?>
          </td>
          <td class="actions-column">
            <div class="row-actions" aria-label="Acoes para <?= e($client['trade_name'] ?: $client['legal_name']) ?>">
            <a class="action-icon action-view" href="clients.php?view=<?= (int) $client['id'] ?>" title="Exibir cliente" aria-label="Exibir cliente">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
            </a>
            <a class="action-icon action-edit" href="clients.php?edit=<?= (int) $client['id'] ?>" title="Editar cliente" aria-label="Editar cliente">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4l11-11-4-4L4 16v4Z"></path><path d="m13.5 6.5 4 4"></path></svg>
            </a>
            <form method="post" class="inline-form" onsubmit="return confirm('Excluir este cliente?');">
              <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete">
              <input type="hidden" name="id" value="<?= (int) $client['id'] ?>">
              <button type="submit" class="action-icon action-delete" title="Excluir cliente" aria-label="Excluir cliente">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V4h6v3"></path><path d="M6.5 7l1 13h9l1-13"></path><path d="M10 11v5M14 11v5"></path></svg>
              </button>
            </form>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</article>

<?php if (isset($_GET['action']) && $_GET['action'] === 'new' || $editClient): ?>
  <div class="crud-backdrop open">
    <div class="modal">
      <div class="modal-header">
        <div><h2><?= $editClient ? 'Editar cliente' : 'Novo cliente' ?></h2><p>Cadastro basico da empresa</p></div>
        <a class="icon-button" href="clients.php">×</a>
      </div>
      <form method="post" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editClient ? 'update' : 'create' ?>">
        <?php if ($editClient): ?><input type="hidden" name="id" value="<?= (int) $editClient['id'] ?>"><?php endif; ?>
        <div class="form-grid">
          <div class="client-top-row full">
            <div class="client-group-row">
            <label>Grupo
              <select name="group_id">
                <option value="">Selecione o grupo</option>
                <?php foreach ($clientGroups as $clientGroup): ?>
                  <option value="<?= (int) $clientGroup['id'] ?>" <?= ((int) ($editClient['group_id'] ?? 0) === (int) $clientGroup['id']) ? 'selected' : '' ?>><?= e($clientGroup['name']) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <div class="group-actions" aria-label="Acoes de grupos">
              <a class="action-icon action-view" href="clients.php?group_action=new<?= $editClient ? '&edit=' . (int) $editClient['id'] : '' ?>" title="Adicionar grupo" aria-label="Adicionar grupo">+</a>
              <a class="action-icon action-edit" id="edit-client-group-action" href="#" title="Alterar grupo" aria-label="Alterar grupo">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4l11-11-4-4L4 16v4Z"></path><path d="m13.5 6.5 4 4"></path></svg>
              </a>
              <a class="action-icon action-delete" href="clients.php?group_action=delete&group_id=<?= (int) ($editClient['group_id'] ?? 0) ?><?= $editClient ? '&edit=' . (int) $editClient['id'] : '' ?>" title="Excluir grupo" aria-label="Excluir grupo">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V4h6v3"></path><path d="M6.5 7l1 13h9l1-13"></path><path d="M10 11v5M14 11v5"></path></svg>
              </a>
            </div>
            </div>
            <label>Logo da empresa
              <?php if (!empty($editClient['logo_path'])): ?>
                <div class="logo-preview">
                  <img src="<?= e($editClient['logo_path']) ?>" alt="Logo atual">
                </div>
              <?php endif; ?>
              <input type="file" name="logo" accept="image/jpeg,image/png,image/webp,image/svg+xml" onchange="previewClientLogo(this)">
            </label>
          </div>
          <div class="client-identity-row full">
            <label>Razao social<input name="legal_name" value="<?= e($editClient['legal_name'] ?? '') ?>" required></label>
            <label>Nome fantasia<input name="trade_name" value="<?= e($editClient['trade_name'] ?? '') ?>"></label>
          </div>
          <div class="contact-fields full">
            <label>CNPJ / documento<input name="document_number" value="<?= e($editClient['document_number'] ?? '') ?>"></label>
            <label>IE / RG<input name="ie_rg" value="<?= e($editClient['ie_rg'] ?? '') ?>" placeholder="Inscricao estadual ou RG"></label>
            <label>Telefone<input name="phone" inputmode="tel" placeholder="(00) 0000-0000" value="<?= e($editClient['phone'] ?? '') ?>"></label>
            <label>WhatsApp<input name="whatsapp" inputmode="tel" placeholder="(00) 00000-0000" value="<?= e($editClient['whatsapp'] ?? '') ?>"></label>
          </div>
          <div class="responsible-fields full">
            <label>Responsavel<input name="responsible_name" value="<?= e($primaryContact['name'] ?? '') ?>" placeholder="Nome do responsavel"></label>
            <label>Cargo<input name="responsible_position" value="<?= e($primaryContact['position'] ?? '') ?>" placeholder="Cargo"></label>
            <label>WhatsApp<input name="responsible_whatsapp" inputmode="tel" placeholder="(00) 00000-0000" value="<?= e($primaryContact['whatsapp'] ?? '') ?>"></label>
            <label>E-mail<input type="email" name="responsible_email" value="<?= e($primaryContact['email'] ?? '') ?>" placeholder="responsavel@empresa.com"></label>
          </div>
          <div class="client-meta-fields full">
            <label>E-mail<input type="email" name="email" value="<?= e($editClient['email'] ?? '') ?>"></label>
            <label>Status
              <select name="status">
                <?php foreach (['active' => 'Ativo', 'under_review' => 'Em revisao', 'inactive' => 'Inativo'] as $value => $label): ?>
                  <option value="<?= $value ?>" <?= ($editClient['status'] ?? 'active') === $value ? 'selected' : '' ?>><?= $label ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Segmento
              <select name="segment">
                <?php foreach (['' => 'Selecione', 'Comercio' => 'Comercio', 'Servicos' => 'Servicos', 'Industria' => 'Industria', 'Saude' => 'Saude', 'Tecnologia' => 'Tecnologia', 'Educacao' => 'Educacao', 'Construcao' => 'Construcao', 'Distribuidora' => 'Distribuidora','Outros' => 'Outros'] as $value => $label): ?>
                  <option value="<?= e($value) ?>" <?= ($editClient['segment'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
            <label>Origem
              <select name="origin">
                <?php foreach (['' => 'Selecione', 'Indicacao' => 'Indicacao', 'Site' => 'Site', 'Redes sociais' => 'Redes sociais', 'Google' => 'Google', 'Evento' => 'Evento', 'Prospeccao' => 'Prospeccao', 'Parceiro' => 'Parceiro', 'Outro' => 'Outro'] as $value => $label): ?>
                  <option value="<?= e($value) ?>" <?= ($editClient['origin'] ?? '') === $value ? 'selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
              </select>
            </label>
          </div>
          <fieldset class="full address-fieldset">
            <legend>Endereco</legend>
            <div class="form-grid address-grid">
              <label>CEP
                <div class="cep-field">
                  <input id="zip-code-input" name="zip_code" maxlength="9" inputmode="numeric" value="<?= e($editClient['zip_code'] ?? '') ?>" placeholder="00000-000">
                  <button type="button" id="search-cep-button" class="primary">Buscar CEP</button>
                </div>
              </label>
              <label>Logradouro<input id="address-input" name="address" value="<?= e($editClient['address'] ?? '') ?>"></label>
              <label>Numero<input name="address_number" value="<?= e($editClient['address_number'] ?? '') ?>"></label>
              <label>Bairro<input id="neighborhood-input" name="neighborhood" value="<?= e($editClient['neighborhood'] ?? '') ?>"></label>
              <label>Cidade
                <div class="city-autocomplete">
                  <input id="city-input" name="city" value="<?= e($editClient['city'] ?? '') ?>" autocomplete="off" role="combobox" aria-autocomplete="list" aria-controls="city-options" aria-expanded="false">
                  <div id="city-options" class="city-options" role="listbox"></div>
                </div>
              </label>
              <label>Estado<input name="state" maxlength="2" value="<?= e($editClient['state'] ?? '') ?>"></label>
            </div>
            <div id="cep-status" class="cep-status" role="status"></div>
          </fieldset>
          <fieldset class="full product-fieldset">
            <legend>Produtos contratados</legend>
            <div class="product-options">
              <?php foreach ($products as $product): ?>
                <?php $checked = in_array((int) $product['id'], $selectedClientProductIds, true); ?>
                <label>
                  <input type="checkbox" name="product_ids[]" value="<?= (int) $product['id'] ?>" <?= $checked ? 'checked' : '' ?>>
                  <span><?= e($product['name']) ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <label class="full">Observacoes<textarea name="observations"><?= e($editClient['observations'] ?? '') ?></textarea></label>
        </div>
        <div class="modal-actions">
          <a class="secondary" href="clients.php">Cancelar</a>
          <button type="submit" class="primary">Salvar cliente</button>
        </div>
      </form>
    </div>
  </div>
<?php endif; ?>

<?php if ($groupModal): ?>
  <div class="crud-backdrop group-modal-backdrop open">
    <div class="modal group-modal">
      <div class="modal-header">
        <div>
          <h2><?= $groupModal === 'new' ? 'Adicionar grupo' : ($groupModal === 'edit' ? 'Alterar grupo' : 'Excluir grupo') ?></h2>
          <p>Cadastro de grupos de clientes</p>
        </div>
        <a class="icon-button" href="<?= $editClient ? 'clients.php?edit=' . (int) $editClient['id'] : 'clients.php' ?>" title="Fechar">×</a>
      </div>

      <?php if ($groupModal === 'delete'): ?>
        <div class="group-modal-body">
          <?php if ($groupModalData): ?>
            <p>Deseja excluir o grupo <strong><?= e($groupModalData['name']) ?></strong>?<br>
            Grupos vinculados a empresas nao poderao ser excluidos.</p>
          <?php else: ?>
            <p>Selecione um grupo no campo antes de utilizar esta opcao.</p>
          <?php endif; ?>
        </div>
        <form method="post" class="group-modal-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="group_delete">
          <input type="hidden" name="group_id" value="<?= (int) ($groupModalData['id'] ?? 0) ?>">
          <?php if ($editClient): ?><input type="hidden" name="return_edit_id" value="<?= (int) $editClient['id'] ?>"><?php endif; ?>
          <div class="modal-actions">
            <a class="secondary" href="<?= $editClient ? 'clients.php?edit=' . (int) $editClient['id'] : 'clients.php' ?>">Cancelar</a>
            <?php if ($groupModalData): ?><button type="submit" class="action-delete">Excluir grupo</button><?php endif; ?>
          </div>
        </form>
      <?php else: ?>
        <form method="post" class="group-modal-form">
          <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
          <input type="hidden" name="action" value="<?= $groupModal === 'edit' ? 'group_update' : 'group_create' ?>">
          <input type="hidden" name="group_id" value="<?= (int) ($groupModalData['id'] ?? 0) ?>">
          <?php if ($editClient): ?><input type="hidden" name="return_edit_id" value="<?= (int) $editClient['id'] ?>"><?php endif; ?>
          <div class="group-modal-body">
            <label>Nome do grupo
              <input name="group_name" value="<?= e($groupModalData['name'] ?? '') ?>" required>
            </label>
            <label>Observacoes
              <textarea name="group_description"><?= e($groupModalData['description'] ?? '') ?></textarea>
            </label>
          </div>
          <div class="modal-actions">
            <a class="secondary" href="<?= $editClient ? 'clients.php?edit=' . (int) $editClient['id'] : 'clients.php' ?>">Cancelar</a>
            <button type="submit" class="primary"><?= $groupModal === 'edit' ? 'Alterar grupo' : 'Adicionar grupo' ?></button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>

<script src="city-autocomplete.js"></script>
<script src="address-autocomplete.js"></script>
<script>
function previewClientLogo(input) {
  if (!input.files || !input.files[0]) return;
  var reader = new FileReader();
  reader.onload = function (event) {
    var formLabel = input.closest('label');
    if (!formLabel) return;
    var preview = formLabel.querySelector('.logo-preview');
    if (!preview) {
      preview = document.createElement('div');
      preview.className = 'logo-preview';
      preview.innerHTML = '<img alt="Previa da logo">';
      input.before(preview);
    }
    preview.querySelector('img').src = event.target.result;
  };
  reader.readAsDataURL(input.files[0]);
}
</script>
<script>
(function () {
  var editAction = document.getElementById('edit-client-group-action');
  var groupSelect = document.querySelector('select[name="group_id"]');
  if (!editAction || !groupSelect) return;

  function updateEditAction() {
    var groupId = groupSelect.value;
    if (!groupId) {
      editAction.removeAttribute('href');
      editAction.setAttribute('aria-disabled', 'true');
      editAction.style.cursor = 'not-allowed';
      return;
    }

    var returnEdit = '';
    var editInput = document.querySelector('input[name="id"]');
    if (editInput) returnEdit = '&edit=' + encodeURIComponent(editInput.value);
    editAction.href = 'clients.php?group_action=edit&group_id=' + encodeURIComponent(groupId) + returnEdit;
    editAction.removeAttribute('aria-disabled');
    editAction.style.cursor = 'pointer';
  }

  editAction.addEventListener('click', function (event) {
    if (!groupSelect.value) {
      event.preventDefault();
      alert('Selecione um grupo antes de alterar.');
    }
  });

  groupSelect.addEventListener('change', updateEditAction);
  updateEditAction();
})();
</script>
<?php
render_footer();
