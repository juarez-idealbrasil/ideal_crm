<?php

declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

$cities = [
    ['Aracaju', 'SE'], ['Belem', 'PA'], ['Belo Horizonte', 'MG'], ['Boa Vista', 'RR'],
    ['Brasilia', 'DF'], ['Campinas', 'SP'], ['Campo Grande', 'MS'], ['Cuiaba', 'MT'],
    ['Curitiba', 'PR'], ['Florianopolis', 'SC'], ['Fortaleza', 'CE'], ['Goiania', 'GO'],
    ['Guarulhos', 'SP'], ['Joao Pessoa', 'PB'], ['Londrina', 'PR'], ['Macapa', 'AP'],
    ['Maceio', 'AL'], ['Manaus', 'AM'], ['Natal', 'RN'], ['Niteroi', 'RJ'],
    ['Osasco', 'SP'], ['Palmas', 'TO'], ['Porto Alegre', 'RS'], ['Porto Velho', 'RO'],
    ['Recife', 'PE'], ['Ribeirao Preto', 'SP'], ['Rio Branco', 'AC'], ['Rio de Janeiro', 'RJ'],
    ['Salvador', 'BA'], ['Santos', 'SP'], ['Sao Bernardo do Campo', 'SP'], ['Sao Jose dos Campos', 'SP'],
    ['Sao Luis', 'MA'], ['Sao Paulo', 'SP'], ['Sao Jose do Rio Preto', 'SP'], ['Sorocaba', 'SP'],
    ['Teresina', 'PI'], ['Uberlandia', 'MG'], ['Vitoria', 'ES'], ['Americana', 'SP'],
    ['Anapolis', 'GO'], ['Arapiraca', 'AL'], ['Barueri', 'SP'], ['Blumenau', 'SC'],
    ['Caxias do Sul', 'RS'], ['Contagem', 'MG'], ['Feira de Santana', 'BA'], ['Jundiai', 'SP'],
    ['Juazeiro do Norte', 'CE'], ['Maringa', 'PR'], ['Montes Claros', 'MG'], ['Piracicaba', 'SP'],
    ['Petropolis', 'RJ'], ['Ponta Grossa', 'PR'], ['Ribeirao das Neves', 'MG'], ['Sao Caetano do Sul', 'SP'],
    ['Taubate', 'SP'], ['Uberaba', 'MG'], ['Vitoria da Conquista', 'BA'], ['Volta Redonda', 'RJ']
];

$query = mb_strtolower(trim((string) ($_GET['q'] ?? '')), 'UTF-8');
if (strlen($query) < 1) {
    echo json_encode([], JSON_UNESCAPED_UNICODE);
    exit;
}

$matches = [];
foreach ($cities as [$city, $state]) {
    $normalizedCity = mb_strtolower($city, 'UTF-8');
    if (strpos($normalizedCity, $query) !== false) {
        $matches[] = ['city' => $city, 'state' => $state];
    }
    if (count($matches) >= 10) {
        break;
    }
}

echo json_encode($matches, JSON_UNESCAPED_UNICODE);
