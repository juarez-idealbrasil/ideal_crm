<?php

declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

function render_header(string $title, string $kicker = 'Administracao', string $activePage = 'clients', string $topbarActions = ''): void
{
    $user = current_user();
    $openTickets = (int) database()->query(
        "SELECT COUNT(*) FROM tickets WHERE status = 'open'"
    )->fetchColumn();
    ?>
<!doctype html>
<html lang="pt-BR">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($title) ?> - Ideal CRM</title>
  <link rel="stylesheet" href="styles.css?v=sidebar19">
</head>
<body>
  <aside class="sidebar">
    <div class="brand">
      <img class="brand-logo" src="IMG/Logo.jpg" alt="Ideal">
      <div class="brand-copy"><strong>Ideal</strong><span>Gestão de Clientes</span></div>
    </div>
    <nav>
      <a class="nav-item <?= $activePage === 'dashboard' ? 'active' : '' ?>" href="index.php"><span class="nav-icon">⌂</span><span>Visao geral</span></a>
      <a class="nav-item <?= $activePage === 'clients' ? 'active' : '' ?>" href="clients.php"><span class="nav-icon">◎</span><span>Clientes</span></a>
      <a class="nav-item <?= $activePage === 'servers' ? 'active' : '' ?>" href="servers.php"><span class="nav-icon">◇</span><span>Acessos</span></a>
      <a class="nav-item <?= $activePage === 'devices' ? 'active' : '' ?>" href="servers.php?section=devices"><span class="nav-icon">▦</span><span>Dispositivos</span></a>
      <a class="nav-item <?= $activePage === 'versions' ? 'active' : '' ?>" href="versions.php"><span class="nav-icon">≡</span><span>Versoes</span></a>
      <a class="nav-item <?= $activePage === 'tickets' ? 'active' : '' ?>" href="tickets.php"><span class="nav-icon">▤</span><span>Chamados</span><?php if ($openTickets > 0): ?><b class="nav-badge"><?= $openTickets ?></b><?php endif; ?></a>
      <?php if (is_admin()): ?>
        <a class="nav-item <?= $activePage === 'users' ? 'active' : '' ?>" href="users.php"><span class="nav-icon">♙</span><span>Usuarios</span></a>
      <?php endif; ?>
    </nav>
    <div class="sidebar-footer">
      <div class="avatar"><?= e(mb_strtoupper(mb_substr($user['name'], 0, 1))) ?></div>
      <div><strong><?= e($user['name']) ?></strong><span><?= e(ucfirst($user['role'])) ?></span><small class="system-version">v2.0.0</small></div>
      <a class="icon-button" href="logout.php" title="Sair">↗</a>
    </div>
  </aside>
  <main>
    <header class="topbar">
      <div class="topbar-title">
        <button type="button" class="sidebar-toggle" id="sidebar-toggle" title="Recolher menu" aria-label="Recolher menu">
          <span class="hamburger" aria-hidden="true"><i></i><i></i><i></i></span>
        </button>
        <div><span><?= e($kicker) ?></span><h1><?= e($title) ?></h1></div>
      </div>
      <?php if ($topbarActions !== ''): ?>
        <div class="topbar-actions"><?= $topbarActions ?></div>
      <?php endif; ?>
    </header>
    <section class="content">
    <?php
}

function render_footer(): void
{
    ?>
    </section>
  </main>
  <script>
  (function () {
    const body = document.body;
    const sidebar = document.querySelector('.sidebar');
    const toggle = document.getElementById('sidebar-toggle');
    if (!sidebar || !toggle) return;

    const stored = localStorage.getItem('ideal_crm_sidebar');
    if (stored === 'collapsed') {
      body.classList.add('sidebar-collapsed');
      toggle.setAttribute('title', 'Expandir menu');
      toggle.setAttribute('aria-label', 'Expandir menu');
    }

    toggle.addEventListener('click', function () {
      const collapsed = body.classList.toggle('sidebar-collapsed');
      localStorage.setItem('ideal_crm_sidebar', collapsed ? 'collapsed' : 'expanded');
      toggle.setAttribute('title', collapsed ? 'Expandir menu' : 'Recolher menu');
      toggle.setAttribute('aria-label', collapsed ? 'Expandir menu' : 'Recolher menu');
    });
  })();
  </script>
</body>
</html>
    <?php
}
