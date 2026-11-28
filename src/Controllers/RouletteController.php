<?php

require_once __DIR__ . "/../../database/conexao.php";
require_once __DIR__ . "/../Middleware/Authentication.php";
require_once __DIR__ . "/../Repositories/RouletteRepository.php";

function sendRouletteResponse(int $status, array $body): never
{
    http_response_code($status);
    header("Content-Type: application/json; charset=UTF-8");
    echo json_encode($body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** POST carteiras/roleta {valor, aposta, numero?}: spins the wheel with the general balance. */
function rouletteSpinController(): void
{
    global $conexao;
    $userId = (int) autenticar();
    $body = json_decode(file_get_contents("php://input"), true);

    try {
        $bet = validateRouletteBet(is_array($body) ? $body : []);
    } catch (RouletteBetException $error) {
        sendRouletteResponse(400, ["success" => false, "message" => $error->getMessage()]);
    }

    $spin = resolveRouletteSpin($bet, random_int(ROULETTE_MIN_NUMBER, ROULETTE_MAX_NUMBER));

    try {
        $balance = applyRouletteSpin($conexao, $userId, $spin);
    } catch (Throwable $error) {
        error_log("Roulette spin failed: " . $error->getMessage());
        sendRouletteResponse(500, ["success" => false, "message" => "Não foi possível girar a roleta agora."]);
    }

    if ($balance === null) {
        sendRouletteResponse(400, ["success" => false, "message" => ROULETTE_INSUFFICIENT_BALANCE_MESSAGE]);
    }

    sendRouletteResponse(200, rouletteSpinResponse($spin, $balance));
}

/** GET carteiras/roleta: general balance and the totals of the user's spins. */
function rouletteStatsController(): void
{
    global $conexao;
    $userId = (int) autenticar();

    try {
        $stats = findRouletteStats($conexao, $userId);
    } catch (Throwable $error) {
        error_log("Roulette stats failed: " . $error->getMessage());
        sendRouletteResponse(500, ["success" => false, "message" => "Não foi possível carregar a roleta agora."]);
    }

    if ($stats === null) {
        sendRouletteResponse(404, ["success" => false, "message" => "Usuário não encontrado."]);
    }

    sendRouletteResponse(200, ["success" => true] + $stats);
}
