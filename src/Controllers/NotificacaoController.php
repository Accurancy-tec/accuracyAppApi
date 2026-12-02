<?php

require_once __DIR__ . "/../../database/conexao.php";
require_once __DIR__ . "/../Middleware/Authentication.php";
require_once __DIR__ . "/../Services/NotificacaoService.php";

const NOTIFICACOES_LIMITE_PADRAO = 30;
const NOTIFICACOES_LIMITE_MAXIMO = 100;

function responderNotificacoes(int $status, array $corpo): void
{
    http_response_code($status);
    echo json_encode($corpo, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}

// GET /notificacoes/listar?limite=30
function listarNotificacoes(): void
{
    global $conexao;
    $idUsuario = (int) autenticar();

    $limite = filter_var($_GET["limite"] ?? NOTIFICACOES_LIMITE_PADRAO, FILTER_VALIDATE_INT);
    $limite = $limite === false ? NOTIFICACOES_LIMITE_PADRAO : max(1, min($limite, NOTIFICACOES_LIMITE_MAXIMO));

    try {
        responderNotificacoes(200, [
            "success" => true,
            "nao_lidas" => contarNotificacoesNaoLidas($conexao, $idUsuario),
            "notificacoes" => listarNotificacoesUsuario($conexao, $idUsuario, $limite),
        ]);
    } catch (Throwable $erro) {
        error_log("Erro ao listar notificações: " . $erro->getMessage());
        responderNotificacoes(500, ["success" => false, "message" => "Não foi possível carregar as notificações."]);
    }
}

// GET /notificacoes/contador  (leve, usado para o número no sino)
function contarNotificacoes(): void
{
    global $conexao;
    $idUsuario = (int) autenticar();

    try {
        responderNotificacoes(200, ["success" => true, "nao_lidas" => contarNotificacoesNaoLidas($conexao, $idUsuario)]);
    } catch (Throwable $erro) {
        error_log("Erro ao contar notificações: " . $erro->getMessage());
        responderNotificacoes(500, ["success" => false, "message" => "Não foi possível consultar as notificações."]);
    }
}

// POST /notificacoes/marcar-lidas   corpo: { "id_notificacao": 12 }  (sem id = todas)
function marcarNotificacoes(): void
{
    global $conexao;
    $idUsuario = (int) autenticar();

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        responderNotificacoes(405, ["success" => false, "message" => "Use POST."]);
        return;
    }

    $dados = json_decode(file_get_contents("php://input"), true) ?: [];
    $id = isset($dados["id_notificacao"]) ? filter_var($dados["id_notificacao"], FILTER_VALIDATE_INT) : null;

    if ($id === false || ($id !== null && $id <= 0)) {
        responderNotificacoes(400, ["success" => false, "message" => "Notificação inválida."]);
        return;
    }

    try {
        $alteradas = marcarNotificacoesLidas($conexao, $idUsuario, $id);

        responderNotificacoes(200, [
            "success" => true,
            "marcadas" => $alteradas,
            "nao_lidas" => contarNotificacoesNaoLidas($conexao, $idUsuario),
        ]);
    } catch (Throwable $erro) {
        error_log("Erro ao marcar notificações: " . $erro->getMessage());
        responderNotificacoes(500, ["success" => false, "message" => "Não foi possível atualizar as notificações."]);
    }
}

/** POST /notificacoes/registrar-dispositivo { token }: associates an FCM token with this JWT session. */
function registrarTokenFcm(): void
{
    global $conexao;

    if ($_SERVER["REQUEST_METHOD"] !== "POST") {
        responderNotificacoes(405, ["success" => false, "message" => "Use POST."]);
        return;
    }

    $idUsuario = (int) autenticar();
    $idSessao = (int) ($GLOBALS["current_session_id"] ?? 0);
    if ($idSessao <= 0) {
        responderNotificacoes(401, ["success" => false, "message" => "SessÃ£o nÃ£o identificada. Entre novamente."]);
        return;
    }

    $dados = json_decode(file_get_contents("php://input"), true) ?: [];
    $token = trim((string) ($dados["token"] ?? ""));
    if ($token === "" || strlen($token) < 20 || strlen($token) > 4096) {
        responderNotificacoes(422, ["success" => false, "message" => "Token FCM invÃ¡lido."]);
        return;
    }

    try {
        // One installation token belongs to the currently signed-in app session only.
        $clearPrevious = $conexao->prepare("
            UPDATE sessao_usuario
               SET token_fcm = NULL
             WHERE token_fcm = :token AND id_sessao <> :session_id
        ");
        $clearPrevious->execute([":token" => $token, ":session_id" => $idSessao]);

        $statement = $conexao->prepare("
            UPDATE sessao_usuario
               SET token_fcm = :token
             WHERE id_sessao = :session_id
               AND id_usuario = :user_id
               AND revogado_em IS NULL
               AND expira_em > NOW()
        ");
        $statement->execute([
            ":token" => $token,
            ":session_id" => $idSessao,
            ":user_id" => $idUsuario,
        ]);

        if ($statement->rowCount() < 1) {
            responderNotificacoes(404, ["success" => false, "message" => "SessÃ£o nÃ£o estÃ¡ mais ativa."]);
            return;
        }

        responderNotificacoes(200, ["success" => true, "message" => "Dispositivo registrado para notificaÃ§Ãµes."]);
    } catch (Throwable $erro) {
        error_log("Erro ao registrar token FCM: " . $erro->getMessage());
        responderNotificacoes(500, ["success" => false, "message" => "NÃ£o foi possÃ­vel registrar este dispositivo."]);
    }
}