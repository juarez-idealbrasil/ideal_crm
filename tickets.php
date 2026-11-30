<?php

declare(strict_types=1);

require_once __DIR__ . '/crud_layout.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token((string) ($_POST['csrf_token'] ?? ''))) {
        flash('error', 'Sua sessão expirou.');
        redirect('tickets.php');
    }
    $action = (string) ($_POST['action'] ?? '');
    $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
    if ($action === 'delete' && $id) {
        database()->prepare('DELETE FROM tickets WHERE id=?')->execute([$id]);
        flash('success', 'Chamado excluído.');
        redirect('tickets.php');
    }
    $clientId = filter_input(INPUT_POST, 'client_id', FILTER_VALIDATE_INT);
    $assignedTo = filter_input(INPUT_POST, 'assigned_to', FILTER_VALIDATE_INT);
    $title = post('title');
    $description = post('description');
    $priority = (string) post('priority', 'normal');
    $status = (string) post('status', 'open');
    if (!$clientId || $title === '' || $description === '') {
        flash('error', 'Cliente, título e descrição são obrigatórios.');
        redirect('tickets.php');
    }
    try {
        if ($action === 'create') {
            $number = '#';
            $next = database()->query('SELECT COALESCE(MAX(CAST(REPLACE(ticket_number, "#", "") AS UNSIGNED)), 1000)+1 FROM tickets')->fetchColumn();
            $number .= (string) $next;
            database()->prepare(
                'INSERT INTO tickets (ticket_number, client_id, assigned_to, title, description, priority, status, opened_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, NOW())'
            )->execute([$number, $clientId, $assignedTo ?: null, $title, $description, $priority, $status]);
            flash('success', 'Chamado ' . $number . ' criado.');
        } elseif ($action === 'update' && $id) {
            database()->prepare(
                'UPDATE tickets SET client_id=?, assigned_to=?, title=?, description=?, priority=?, status=? WHERE id=?'
            )->execute([$clientId, $assignedTo ?: null, $title, $description, $priority, $status, $id]);
            flash('success', 'Chamado atualizado.');
        }
    } catch (PDOException $exception) {
        flash('error', 'Não foi possível salvar o chamado.');
    }
    redirect('tickets.php');
}

$search = trim((string) ($_GET['search'] ?? ''));
$ticketsQuery = 'SELECT t.*, c.trade_name, c.legal_name, u.name AS assigned_name
                 FROM tickets t
                 INNER JOIN clients c ON c.id=t.client_id
                 LEFT JOIN users u ON u.id=t.assigned_to';
$ticketParams = [];
if ($search !== '') {
    $ticketsQuery .= ' WHERE t.ticket_number LIKE ? OR t.title LIKE ? OR c.trade_name LIKE ? OR c.legal_name LIKE ?';
    $ticketSearch = '%' . $search . '%';
    $ticketParams = [$ticketSearch, $ticketSearch, $ticketSearch, $ticketSearch];
}
$ticketsQuery .= ' ORDER BY t.updated_at DESC';
$ticketsStatement = database()->prepare($ticketsQuery);
$ticketsStatement->execute($ticketParams);
$tickets = $ticketsStatement->fetchAll();
$clients = database()->query('SELECT id, trade_name, legal_name FROM clients ORDER BY trade_name')->fetchAll();
$users = database()->query('SELECT id, name FROM users WHERE status="active" ORDER BY name')->fetchAll();
$editTicket = null;
if (isset($_GET['edit'])) {
    $id = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($id) {
        $statement = database()->prepare('SELECT * FROM tickets WHERE id=?');
        $statement->execute([$id]);
        $editTicket = $statement->fetch() ?: null;
    }
}
$viewTicket = null;
if (isset($_GET['view'])) {
    $id = filter_var($_GET['view'], FILTER_VALIDATE_INT);
    if ($id) {
        $statement = database()->prepare(
            'SELECT t.*, c.trade_name, c.legal_name, u.name AS assigned_name
             FROM tickets t
             INNER JOIN clients c ON c.id=t.client_id
             LEFT JOIN users u ON u.id=t.assigned_to
             WHERE t.id=?'
        );
        $statement->execute([$id]);
        $viewTicket = $statement->fetch() ?: null;
    }
}
$flash = consume_flash();
$ticketStatusLabels = [
    'open' => 'Aberto',
    'waiting' => 'Aguardando',
    'in_progress' => 'Em andamento',
    'resolved' => 'Resolvido',
    'closed' => 'Fechado',
    'cancelled' => 'Cancelado',
];
$ticketActions = '<form method="get" class="topbar-search">'
    . '<span>⌕</span>'
    . '<input type="search" name="search" value="' . e($search) . '" placeholder="Pesquisar chamado..." aria-label="Pesquisar chamado" title="Pesquisa por número, título ou cliente">'
    . '</form>';
if ($search !== '') {
    $ticketActions .= '<a class="secondary topbar-new-client" href="tickets.php">Limpar</a>';
}
$ticketActions .= '<a class="primary topbar-new-client" href="tickets.php?action=new">+ Novo chamado</a>';
render_header('Chamados', 'Atendimento', 'tickets', $ticketActions);
?>
<?php if ($flash): ?><div class="crud-alert <?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<article class="panel"><div class="table-wrap"><table>
  <thead><tr><th>Chamado</th><th>Cliente</th><th>Responsável</th><th>Prioridade</th><th>Status</th><th class="actions-column ticket-actions-header">Ações</th></tr></thead>
  <tbody>
  <?php foreach ($tickets as $ticket): ?>
    <tr><td><strong><?= e($ticket['ticket_number']) ?></strong><span><?= e($ticket['title']) ?></span></td><td><?= e($ticket['trade_name'] ?: $ticket['legal_name']) ?></td><td><?= e($ticket['assigned_name'] ?: 'Não atribuido') ?></td>
      <td><b class="priority <?= $ticket['priority'] === 'urgent' ? 'urgent' : ($ticket['priority'] === 'high' ? 'high' : ($ticket['priority'] === 'low' ? 'low' : 'normal')) ?>"><?= e(ucfirst($ticket['priority'])) ?></b></td>
      <td><b class="status <?= in_array($ticket['status'], ['resolved','closed'], true) ? 'done' : ($ticket['status'] === 'in_progress' ? 'progress' : 'waiting') ?>"><?= e($ticketStatusLabels[$ticket['status']] ?? ucfirst($ticket['status'])) ?></b></td>
      <td class="actions-column">
        <div class="row-actions">
          <a class="action-icon action-view" href="tickets.php?view=<?= (int) $ticket['id'] ?>" title="Exibir chamado" aria-label="Exibir chamado">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M2.5 12s3.5-5 9.5-5 9.5 5 9.5 5-3.5 5-9.5 5-9.5-5-9.5-5Z"></path><circle cx="12" cy="12" r="2.5"></circle></svg>
          </a>
          <a class="action-icon action-edit" href="tickets.php?edit=<?= (int) $ticket['id'] ?>" title="Editar chamado" aria-label="Editar chamado">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 20h4l11-11-4-4L4 16v4Z"></path><path d="m13.5 6.5 4 4"></path></svg>
          </a>
          <form method="post" class="inline-form" onsubmit="return confirm('Excluir este chamado?');">
            <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="id" value="<?= (int) $ticket['id'] ?>">
            <button type="submit" class="action-icon action-delete" title="Excluir chamado" aria-label="Excluir chamado">
              <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M4 7h16"></path><path d="M9 7V4h6v3"></path><path d="M6.5 7l1 13h9l1-13"></path><path d="M10 11v5M14 11v5"></path></svg>
            </button>
          </form>
        </div>
      </td></tr>
  <?php endforeach; ?>
  </tbody>
</table></div></article>
<?php if (isset($_GET['action']) && $_GET['action'] === 'new' || $editTicket): ?>
<div class="crud-backdrop open"><div class="modal">
  <div class="modal-header"><div><h2><?= $editTicket ? 'Editar chamado' : 'Novo chamado' ?></h2><p>Registro e controle de atendimento</p></div><a class="icon-button" href="tickets.php">×</a></div>
  <form method="post"><input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="<?= $editTicket ? 'update' : 'create' ?>"><?php if ($editTicket): ?><input type="hidden" name="id" value="<?= (int) $editTicket['id'] ?>"><?php endif; ?>
    <div class="form-grid">
      <label>Cliente<select name="client_id"><?php foreach ($clients as $client): ?><option value="<?= (int) $client['id'] ?>" <?= ($editTicket['client_id'] ?? 0) == $client['id'] ? 'selected' : '' ?>><?= e($client['trade_name'] ?: $client['legal_name']) ?></option><?php endforeach; ?></select></label>
      <label>Responsável<select name="assigned_to"><option value="">Não atribuído</option><?php foreach ($users as $user): ?><option value="<?= (int) $user['id'] ?>" <?= ($editTicket['assigned_to'] ?? 0) == $user['id'] ? 'selected' : '' ?>><?= e($user['name']) ?></option><?php endforeach; ?></select></label>
      <label class="full">Titulo<input name="title" value="<?= e($editTicket['title'] ?? '') ?>" required></label>
      <label>Prioridade<select name="priority"><?php foreach (['low'=>'Baixa','normal'=>'Normal','high'=>'Alta','urgent'=>'Urgente'] as $value=>$label): ?><option value="<?= $value ?>" <?= ($editTicket['priority'] ?? 'normal') === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      <label>Status<select name="status"><?php foreach (['open'=>'Aberto','waiting'=>'Aguardando','in_progress'=>'Em andamento','resolved'=>'Resolvido','closed'=>'Fechado','cancelled'=>'Cancelado'] as $value=>$label): ?><option value="<?= $value ?>" <?= ($editTicket['status'] ?? 'open') === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
      <label class="full">Descrição<textarea name="description" required><?= e($editTicket['description'] ?? '') ?></textarea></label>
    </div>
    <div class="modal-actions"><a class="secondary" href="tickets.php">Cancelar</a><button class="primary">Salvar chamado</button></div>
  </form>
</div></div>
<?php endif; ?>
<?php if ($viewTicket): ?>
<div class="crud-backdrop open"><div class="modal view-modal">
  <div class="modal-header">
    <div><h2>Detalhes do chamado</h2><p><?= e($viewTicket['ticket_number']) ?> - <?= e($viewTicket['title']) ?></p></div>
    <a class="icon-button" href="tickets.php">×</a>
  </div>
  <div class="view-content">
    <section class="view-section">
      <h3>Informações</h3>
      <div class="view-grid">
        <div><span>Chamado</span><strong><?= e($viewTicket['ticket_number']) ?></strong></div>
        <div><span>Cliente</span><strong><?= e($viewTicket['trade_name'] ?: $viewTicket['legal_name']) ?></strong></div>
        <div><span>Responsável</span><strong><?= e($viewTicket['assigned_name'] ?: 'Não atribuído') ?></strong></div>
        <div><span>Prioridade</span><strong><?= e(ucfirst($viewTicket['priority'])) ?></strong></div>
        <div><span>Status</span><strong><?= e($ticketStatusLabels[$viewTicket['status']] ?? ucfirst($viewTicket['status'])) ?></strong></div>
        <div><span>Abertura</span><strong><?= e($viewTicket['opened_at'] ?: '-') ?></strong></div>
      </div>
    </section>
    <section class="view-section">
      <h3>Descrição</h3>
      <p class="view-observations"><?= nl2br(e($viewTicket['description'])) ?></p>
    </section>
  </div>
  <div class="modal-actions"><a class="secondary" href="tickets.php">Fechar</a></div>
</div></div>
<?php endif; ?>
<?php render_footer(); ?>
