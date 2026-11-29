<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_login();
require_once __DIR__ . '/crud_layout.php';

$pdo = database();

$activeClients = (int) $pdo->query(
    "SELECT COUNT(*) FROM clients WHERE status = 'active'"
)->fetchColumn();

$openTickets = (int) $pdo->query(
    "SELECT COUNT(*) FROM tickets
     WHERE status NOT IN ('resolved', 'closed', 'cancelled')"
)->fetchColumn();

$urgentTickets = (int) $pdo->query(
    "SELECT COUNT(*) FROM tickets
     WHERE priority = 'urgent'
       AND status NOT IN ('resolved', 'closed', 'cancelled')"
)->fetchColumn();

$totalServers = (int) $pdo->query('SELECT COUNT(*) FROM servers')->fetchColumn();
$onlineServers = (int) $pdo->query(
    "SELECT COUNT(*) FROM servers WHERE status = 'online'"
)->fetchColumn();
$attentionServers = (int) $pdo->query(
    "SELECT COUNT(*) FROM servers WHERE status = 'attention'"
)->fetchColumn();
$offlineServers = (int) $pdo->query(
    "SELECT COUNT(*) FROM servers WHERE status = 'offline'"
)->fetchColumn();
$serverPercentage = $totalServers > 0
    ? (int) round(($onlineServers / $totalServers) * 100)
    : 0;

$pendingVersions = (int) $pdo->query(
    "SELECT COUNT(*) FROM client_versions
     WHERE status IN ('pending', 'scheduled')"
)->fetchColumn();

$scheduledVersions = (int) $pdo->query(
    "SELECT COUNT(*) FROM client_versions WHERE status = 'scheduled'"
)->fetchColumn();

$recentTickets = $pdo->query(
    'SELECT t.ticket_number, t.title, t.priority, t.status,
            COALESCE(c.trade_name, c.legal_name) AS client_name
     FROM tickets t
     INNER JOIN clients c ON c.id = t.client_id
     ORDER BY t.updated_at DESC
     LIMIT 5'
)->fetchAll();

$priorityLabels = [
    'low' => ['Baixa', 'low'],
    'normal' => ['Normal', 'normal'],
    'high' => ['Alta', 'high'],
    'urgent' => ['Urgente', 'urgent'],
];
$statusLabels = [
    'open' => ['Aberto', 'waiting'],
    'waiting' => ['Aguardando', 'waiting'],
    'in_progress' => ['Em andamento', 'progress'],
    'resolved' => ['Resolvido', 'done'],
    'closed' => ['Fechado', 'done'],
    'cancelled' => ['Cancelado', 'waiting'],
];

render_header('Visão geral', 'Painel principal', 'dashboard');
?>
<div class="metrics">
  <article class="metric">
    <div class="metric-icon blue">◎</div>
    <div><span>Clientes ativos</span><strong><?= $activeClients ?></strong></div>
    <em><?= $activeClients ?> cadastrados ativos</em>
  </article>
  <article class="metric">
    <div class="metric-icon orange">▤</div>
    <div><span>Chamados abertos</span><strong><?= $openTickets ?></strong></div>
    <em class="warning"><?= $urgentTickets ?> urgentes</em>
  </article>
  <article class="metric">
    <div class="metric-icon green">↥</div>
    <div><span>Servidores online</span><strong><?= $serverPercentage ?>%</strong></div>
    <em><?= $onlineServers ?> de <?= $totalServers ?></em>
  </article>
  <article class="metric">
    <div class="metric-icon purple">≡</div>
    <div><span>Versões pendentes</span><strong><?= $pendingVersions ?></strong></div>
    <em><?= $scheduledVersions ?> atualizações agendadas</em>
  </article>
</div>

<div class="dashboard-grid">
  <article class="panel tickets-panel">
    <div class="panel-header">
      <div><h2>Chamados recentes</h2><p>Últimos atendimentos registrados</p></div>
      <a class="text-button" href="tickets.php">Ver todos</a>
    </div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>Chamado</th><th>Cliente</th><th>Prioridade</th><th>Status</th></tr></thead>
        <tbody>
        <?php if (!$recentTickets): ?>
          <tr><td colspan="4">Nenhum chamado registrado</td></tr>
        <?php endif; ?>
        <?php foreach ($recentTickets as $ticket): ?>
          <?php
          [$priorityLabel, $priorityClass] = $priorityLabels[$ticket['priority']] ?? ['Normal', 'normal'];
          [$statusLabel, $statusClass] = $statusLabels[$ticket['status']] ?? ['Aberto', 'waiting'];
          ?>
          <tr>
            <td><strong><?= e($ticket['ticket_number']) ?></strong><span><?= e($ticket['title']) ?></span></td>
            <td><?= e($ticket['client_name']) ?></td>
            <td><b class="priority <?= e($priorityClass) ?>"><?= e($priorityLabel) ?></b></td>
            <td><b class="status <?= e($statusClass) ?>"><?= e($statusLabel) ?></b></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </article>

  <article class="panel health-panel">
    <div class="panel-header">
      <div><h2>Saúde dos servidores</h2><p>Status em tempo real</p></div>
    </div>
    <div class="health-score">
      <div class="gauge" style="background:conic-gradient(#4ea7ec 0 <?= $serverPercentage ?>%, #e8eef5 <?= $serverPercentage ?>% 100%)">
        <span><?= $serverPercentage ?>%</span>
      </div>
      <div>
        <strong><?= $totalServers ?> servidores</strong>
        <p>Operando normalmente</p>
      </div>
    </div>
    <div class="health-list">
      <div><span><i class="dot online"></i>Online</span><strong><?= $onlineServers ?></strong></div>
      <div><span><i class="dot warning-dot"></i>Atenção</span><strong><?= $attentionServers ?></strong></div>
      <div><span><i class="dot offline"></i>Offline</span><strong><?= $offlineServers ?></strong></div>
    </div>
  </article>
</div>
<?php render_footer(); ?>
