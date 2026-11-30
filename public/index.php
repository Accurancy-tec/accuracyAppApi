<?php
require_once __DIR__ . '/../config/cors.php';
require_once __DIR__ . '/../src/Services/ApiPathService.php';
header('Content-Type: application/json; charset=UTF-8');

$method = $_SERVER['REQUEST_METHOD'];

// A rota sem a pasta da API: funciona na raiz (Docker, php -S) e dentro de uma pasta da
// hospedagem, como /accuracyApi/auth/login.
$partes = explode('/', apiRoutePath($_SERVER['REQUEST_URI'] ?? '/', apiBasePath($_SERVER['SCRIPT_NAME'] ?? '')));

switch (true) {

    case $partes[0] === 'saude':
        require __DIR__ . '/../routes/saude.php';
        break;

    case $partes[0] === 'auth':
        require __DIR__ . '/../routes/auth.php';
        break;

    case $partes[0] === 'aportes':
        require __DIR__ . '/../routes/aportes.php';
        break;

    case $partes[0] === 'carteiras':
        require __DIR__ . '/../routes/carteira.php';
        break;

    case $partes[0] === 'favoritos':
        require __DIR__ . '/../routes/favoritos.php';
        break;

    case $partes[0] === 'brapi':
        require __DIR__ . '/../routes/brapi.php';
        break;

    case $partes[0] === 'vico':
        require __DIR__ . '/../routes/vico.php';
        break;
    
    case $partes[0] === 'automacao':
        require __DIR__ . '/../routes/automacao.php';
        break;
    
    case $partes[0] === 'cursos':
        require __DIR__ . '/../routes/cursos.php';
        break;

    case $partes[0] === 'notificacoes':
        require __DIR__ . '/../routes/notificacoes.php';
        break;

    case $partes[0] === 'noticias':
        require __DIR__ . '/../routes/noticias.php';
        break;

    case $partes[0] === 'relatorios':
        require __DIR__ . '/../routes/reports.php';
        break;

    default:

        http_response_code(404);
        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Rota não encontrada'
        ]);
}
