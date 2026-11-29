<?php

declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_login();

$serverId = filter_input(INPUT_GET, 'server_id', FILTER_VALIDATE_INT);
if (!$serverId) {
    http_response_code(400);
    exit('Servidor invalido.');
}

$statement = database()->prepare(
    'SELECT s.host, sa.external_username
     FROM server_accesses sa
     INNER JOIN servers s ON s.id = sa.server_id
     WHERE sa.server_id = ?
       AND sa.status = "active"
     ORDER BY sa.id ASC
     LIMIT 1'
);
$statement->execute([$serverId]);
$access = $statement->fetch();
$host = $access ? (string) $access['host'] : '';
$username = $access ? (string) $access['external_username'] : '';
$host = trim($host);

if ($host === '') {
    http_response_code(404);
    exit('Servidor sem endereco/host configurado.');
}

$host = preg_replace('/[\r\n]/', '', $host);
$rdpContent = "full address:s:" . $host . "\r\n";
if ($username !== '') {
    $rdpContent .= "username:s:" . $username . "\r\n";
}
$rdpContent .= "prompt for credentials:i:1\r\n"
    . "administrative session:i:0\r\n"
    . "drives to redirect:s:\r\n";

header('Content-Type: application/x-rdp');
header('Content-Disposition: attachment; filename="servidor-' . $serverId . '.rdp"');
header('Cache-Control: no-store');
echo $rdpContent;
