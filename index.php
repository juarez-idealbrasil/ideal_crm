<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_login();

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

$html = file_get_contents(__DIR__ . '/index.html');

$user = current_user();
$initial = mb_strtoupper(mb_substr($user['name'] ?? 'U', 0, 1));
$html = str_replace('>JS</div>', '>' . htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') . '</div>', $html);
$html = str_replace('<strong>Joao Silva</strong>', '<strong>' . htmlspecialchars($user['name'] ?? 'Usuario', ENT_QUOTES, 'UTF-8') . '</strong>', $html);
$html = str_replace('<span>Administrador</span>', '<span>' . htmlspecialchars(ucfirst($user['role'] ?? ''), ENT_QUOTES, 'UTF-8') . '</span>', $html);
$html = preg_replace(
    '/\s*<label class="search">.*?<\/label>/s',
    '',
    $html
) ?? $html;

if (!is_admin() && $html !== false) {
    $html = preg_replace(
        '/\s*<button class="nav-item" data-page="users">.*?<\\/button>/s',
        '',
        $html
    ) ?? $html;
}

if ($html !== false) {
    $metricsHtml =
        '<div class="metrics">
          <article class="metric">
            <div class="metric-icon blue">◎</div>
            <div><span>Clientes ativos</span><strong>' . $activeClients . '</strong></div>
            <em>' . $activeClients . ' cadastrados ativos</em>
          </article>
          <article class="metric">
            <div class="metric-icon orange">▤</div>
            <div><span>Chamados abertos</span><strong>' . $openTickets . '</strong></div>
            <em class="warning">' . $urgentTickets . ' urgentes</em>
          </article>
          <article class="metric">
            <div class="metric-icon green">↥</div>
            <div><span>Servidores online</span><strong>' . $serverPercentage . '%</strong></div>
            <em>' . $onlineServers . ' de ' . $totalServers . '</em>
          </article>
          <article class="metric">
            <div class="metric-icon purple">≡</div>
            <div><span>Versões pendentes</span><strong>' . $pendingVersions . '</strong></div>
            <em>' . $scheduledVersions . ' atualizacoes agendadas</em>
          </article>
        </div>';

    $html = preg_replace(
        '/<div class="metrics">.*?<\/div>\s*(?=<div class="dashboard-grid">)/s',
        $metricsHtml,
        $html
    ) ?? $html;

    $html = preg_replace(
        '/<b class="nav-badge">[^<]*<\/b>/',
        '<b class="nav-badge">' . $openTickets . '</b>',
        $html
    ) ?? $html;

    $html = preg_replace(
        '/<article class="metric">.*?<strong>128<\/strong>.*?<\/article>/s',
        '<article class="metric">
            <div class="metric-icon blue">◎</div>
            <div><span>Clientes ativos</span><strong>' . $activeClients . '</strong></div>
            <em>' . $activeClients . ' cadastrados ativos</em>
          </article>',
        $html
    ) ?? $html;

    $html = preg_replace(
        '/<article class="metric">.*?<strong>12<\/strong>.*?<\/article>/s',
        '<article class="metric">
            <div class="metric-icon orange">▤</div>
            <div><span>Chamados abertos</span><strong>' . $openTickets . '</strong></div>
            <em class="warning">' . $urgentTickets . ' urgentes</em>
          </article>',
        $html
    ) ?? $html;

    $html = preg_replace(
        '/<article class="metric">.*?<strong>96%<\/strong>.*?<\/article>/s',
        '<article class="metric">
            <div class="metric-icon green">↥</div>
            <div><span>Servidores online</span><strong>' . $serverPercentage . '%</strong></div>
            <em>' . $onlineServers . ' de ' . $totalServers . '</em>
          </article>',
        $html
    ) ?? $html;

    $html = preg_replace(
        '/<article class="metric">.*?<strong>7<\/strong>.*?<\/article>/s',
        '<article class="metric">
            <div class="metric-icon purple">≡</div>
            <div><span>Versões pendentes</span><strong>' . $pendingVersions . '</strong></div>
            <em>' . $scheduledVersions . ' atualizacoes agendadas</em>
          </article>',
        $html
    ) ?? $html;

    $ticketRows = '';
    foreach ($recentTickets as $ticket) {
        $priorityLabel = [
            'low' => ['Baixa', 'low'],
            'normal' => ['Normal', 'normal'],
            'high' => ['Alta', 'high'],
            'urgent' => ['Urgente', 'urgent'],
        ][$ticket['priority']] ?? ['Normal', 'normal'];

        $statusLabel = [
            'open' => ['Aberto', 'waiting'],
            'waiting' => ['Aguardando', 'waiting'],
            'in_progress' => ['Em andamento', 'progress'],
            'resolved' => ['Concluido', 'done'],
            'closed' => ['Fechado', 'done'],
            'cancelled' => ['Cancelado', 'waiting'],
        ][$ticket['status']] ?? ['Aberto', 'waiting'];

        $ticketRows .= '<tr>'
            . '<td><strong>' . htmlspecialchars($ticket['ticket_number'], ENT_QUOTES, 'UTF-8')
            . '</strong><span>' . htmlspecialchars($ticket['title'], ENT_QUOTES, 'UTF-8')
            . '</span></td>'
            . '<td>' . htmlspecialchars($ticket['client_name'], ENT_QUOTES, 'UTF-8') . '</td>'
            . '<td><b class="priority ' . $priorityLabel[1] . '">' . $priorityLabel[0] . '</b></td>'
            . '<td><b class="status ' . $statusLabel[1] . '">' . $statusLabel[0] . '</b></td>'
            . '</tr>';
    }

    if ($ticketRows === '') {
        $ticketRows = '<tr><td colspan="4">Nenhum chamado registrado</td></tr>';
    }

    $html = preg_replace(
        '/<tbody>\s*<tr><td><strong>#1048.*?<\/tbody>/s',
        '<tbody>' . $ticketRows . '</tbody>',
        $html
    ) ?? $html;

    $html = str_replace(
        '<div class="gauge"><span>96%</span></div>',
        '<div class="gauge" style="background:conic-gradient(#4ea7ec 0 ' . $serverPercentage . '%, #e8eef5 ' . $serverPercentage . '% 100%)"><span>' . $serverPercentage . '%</span></div>',
        $html
    );
    $html = preg_replace(
        '/<strong>86 servidores<\/strong>\s*<p>Operando normalmente<\/p>/',
        '<strong>' . $totalServers . ' servidores</strong><p>Operando normalmente</p>',
        $html
    ) ?? $html;
    $html = preg_replace(
        '/<div><span><i class="dot online"><\/i>Online<\/span><strong>86<\/strong><\/div>/',
        '<div><span><i class="dot online"></i>Online</span><strong>' . $onlineServers . '</strong></div>',
        $html
    ) ?? $html;
    $html = preg_replace(
        '/<div><span><i class="dot warning-dot"><\/i>Atencao<\/span><strong>2<\/strong><\/div>/',
        '<div><span><i class="dot warning-dot"></i>Atencao</span><strong>' . $attentionServers . '</strong></div>',
        $html
    ) ?? $html;
    $html = preg_replace(
        '/<div><span><i class="dot offline"><\/i>Offline<\/span><strong>1<\/strong><\/div>/',
        '<div><span><i class="dot offline"></i>Offline</span><strong>' . $offlineServers . '</strong></div>',
        $html
    ) ?? $html;
}

echo $html;
