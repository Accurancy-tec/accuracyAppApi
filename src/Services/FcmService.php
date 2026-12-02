<?php

require_once __DIR__ . "/../../vendor/autoload.php";

/** Builds a data-only Android FCM message. All data values must be strings. */
function montarMensagemFcm(string $token, int $idNotificacao, string $titulo, string $mensagem, string $tipo): array
{
    return [
        "message" => [
            "token" => $token,
            "data" => [
                "notification_id" => (string) $idNotificacao,
                "title" => mb_substr($titulo, 0, 120, "UTF-8"),
                "body" => mb_substr($mensagem, 0, 255, "UTF-8"),
                "type" => mb_substr($tipo, 0, 40, "UTF-8"),
            ],
            "android" => [
                "priority" => "HIGH",
            ],
        ],
    ];
}

/** Loads a service account from an environment variable or a file outside the repository. */
function carregarCredenciaisFcm(): ?array
{
    $json = trim((string) (getenv("FIREBASE_SERVICE_ACCOUNT_JSON") ?: ($_ENV["FIREBASE_SERVICE_ACCOUNT_JSON"] ?? "")));
    if ($json !== "") {
        $credentials = json_decode($json, true);
        if (!is_array($credentials) || empty($credentials["client_email"]) || empty($credentials["private_key"])) {
            throw new RuntimeException("FIREBASE_SERVICE_ACCOUNT_JSON não contém uma conta de serviço válida.");
        }
        return $credentials;
    }

    $path = trim((string) (
        getenv("FIREBASE_CREDENTIALS_PATH")
        ?: ($_ENV["FIREBASE_CREDENTIALS_PATH"] ?? "")
        ?: getenv("GOOGLE_APPLICATION_CREDENTIALS")
    ));
    if ($path === "") return null;
    if (!is_file($path) || !is_readable($path)) {
        throw new RuntimeException("O arquivo de credenciais do Firebase não existe ou não pode ser lido.");
    }

    $contents = file_get_contents($path);
    $credentials = json_decode((string) $contents, true);
    if (!is_array($credentials) || empty($credentials["client_email"]) || empty($credentials["private_key"])) {
        throw new RuntimeException("O arquivo de credenciais do Firebase não contém uma conta de serviço válida.");
    }
    return $credentials;
}

function respostaFcmTokenExpirado(array $body): bool
{
    foreach (($body["error"]["details"] ?? []) as $detail) {
        if (($detail["errorCode"] ?? "") === "UNREGISTERED") return true;
    }
    return false;
}

/**
 * Sends a best-effort push to every active Android session owned by the user.
 * Push delivery failures are logged and must never roll back the business operation.
 */
function enviarNotificacaoFcm(
    PDO $conexao,
    int $idUsuario,
    int $idNotificacao,
    string $titulo,
    string $mensagem,
    string $tipo
): void {
    try {
        $credentials = carregarCredenciaisFcm();
        if ($credentials === null) return;

        $projectId = trim((string) (
            getenv("FIREBASE_PROJECT_ID")
            ?: ($_ENV["FIREBASE_PROJECT_ID"] ?? "")
            ?: ($credentials["project_id"] ?? "")
        ));
        if ($projectId === "") {
            throw new RuntimeException("FIREBASE_PROJECT_ID não foi configurado.");
        }

        $statement = $conexao->prepare("
            SELECT id_sessao, token_fcm
              FROM sessao_usuario
             WHERE id_usuario = :user_id
               AND token_fcm IS NOT NULL
               AND BTRIM(token_fcm) <> ''
               AND revogado_em IS NULL
               AND expira_em > NOW()
        ");
        $statement->execute([":user_id" => $idUsuario]);
        $sessions = $statement->fetchAll(PDO::FETCH_ASSOC);
        if (!$sessions) return;

        $googleClient = new Google\Client();
        $googleClient->setAuthConfig($credentials);
        $googleClient->addScope("https://www.googleapis.com/auth/firebase.messaging");
        $access = $googleClient->fetchAccessTokenWithAssertion();
        $accessToken = (string) ($access["access_token"] ?? "");
        if ($accessToken === "") {
            throw new RuntimeException("O Google não retornou um access token para o FCM.");
        }

        $http = new GuzzleHttp\Client([
            "connect_timeout" => 2.0,
            "timeout" => 5.0,
        ]);
        $url = "https://fcm.googleapis.com/v1/projects/" . rawurlencode($projectId) . "/messages:send";

        foreach ($sessions as $session) {
            $deviceToken = trim((string) ($session["token_fcm"] ?? ""));
            if ($deviceToken === "") continue;

            $payload = montarMensagemFcm($deviceToken, $idNotificacao, $titulo, $mensagem, $tipo);
            try {
                $http->post($url, [
                    "headers" => [
                        "Authorization" => "Bearer " . $accessToken,
                        "Content-Type" => "application/json",
                    ],
                    "json" => $payload,
                ]);
            } catch (Throwable $sendError) {
                $status = 0;
                $body = [];
                if (method_exists($sendError, "getResponse") && $sendError->getResponse() !== null) {
                    $response = $sendError->getResponse();
                    $status = $response->getStatusCode();
                    $body = json_decode((string) $response->getBody(), true) ?: [];
                }

                if ($status === 404 && respostaFcmTokenExpirado($body)) {
                    $remove = $conexao->prepare("
                        UPDATE sessao_usuario
                           SET token_fcm = NULL
                         WHERE id_sessao = :session_id AND token_fcm = :token
                    ");
                    $remove->execute([
                        ":session_id" => (int) $session["id_sessao"],
                        ":token" => $deviceToken,
                    ]);
                }

                error_log("FCM: falha ao enviar notificação para a sessão "
                    . (int) $session["id_sessao"] . " (HTTP " . $status . ").");
            }
        }
    } catch (Throwable $error) {
        error_log("FCM indisponível para o usuário " . $idUsuario . ": " . $error->getMessage());
    }
}
