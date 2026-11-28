<?php

require_once __DIR__ . '/../src/Controllers/CarteiraController.php';
require_once __DIR__ . '/../src/Controllers/AuthController.php';
require_once __DIR__ . '/../src/Controllers/RouletteController.php';

$acao = $partes[1] ?? null;

switch ($acao) {
    case 'criar-carteira':
        criarCarteira();
        break;

    case 'buscar-carteiras':
        buscarCarteiras();
        break;

    case 'resumo':
        resumoPatrimonio();
        break;

    case 'depositar-simulacao':
        depositarSimulacaoController();
        break;

    case 'buscar-posicoes':
        itemInvestimento();
        break;

    case 'distribuicao':
        distribuicaoCarteira();
        break;

    case 'excluir-carteira':
        excluirCarteira();
        break;

    case 'renomear-carteira':
        renameWalletController();
        break;

    case 'posicao-ativo':
        buscarPosicaoAtivoUsuario();
        break;

    case 'adicionar-saldo':
        adicionarSaldoController();
        break;

    case 'saldo':
        buscarSaldoController();
        break;

    case 'roleta':
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            rouletteStatsController();
        } elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
            rouletteSpinController();
        } else {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Método não permitido. Use GET ou POST.'], JSON_UNESCAPED_UNICODE);
        }
        break;

    default:
        http_response_code(404);

        echo json_encode([
            'sucesso' => false,
            'mensagem' => 'Ação não encontrada'
        ]);
        break;
}
