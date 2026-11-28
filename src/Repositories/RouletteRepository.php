<?php

require_once __DIR__ . "/../Services/RouletteService.php";

/**
 * Charges the bet and credits the payout on the general balance (usuario.saldo) in one transaction,
 * with the user row locked, and records the spin. Returns the new balance, or null when the
 * balance does not cover the bet. Nothing goes to transacao_saldo: its deposits feed the report.
 */
function applyRouletteSpin(PDO $connection, int $userId, array $spin): ?string
{
    $amount = rouletteCentsToDecimal($spin["bet"]["amount_cents"]);
    $payout = rouletteCentsToDecimal($spin["payout_cents"]);

    $connection->beginTransaction();

    try {
        $statement = $connection->prepare("
            SELECT saldo >= CAST(:amount AS numeric) AS covers
              FROM usuario
             WHERE id_usuario = :user_id
               FOR UPDATE
        ");
        $statement->execute([":amount" => $amount, ":user_id" => $userId]);

        if ($statement->fetchColumn() !== true) {
            $connection->rollBack();
            return null;
        }

        $statement = $connection->prepare("
            UPDATE usuario
               SET saldo = saldo - CAST(:amount AS numeric) + CAST(:payout AS numeric)
             WHERE id_usuario = :user_id
               AND saldo >= CAST(:minimum AS numeric)
         RETURNING saldo
        ");
        $statement->execute([":amount" => $amount, ":payout" => $payout, ":user_id" => $userId, ":minimum" => $amount]);
        $balance = $statement->fetchColumn();

        if ($balance === false) {
            $connection->rollBack();
            return null;
        }

        $connection->prepare("
            INSERT INTO roulette_spin (user_id, bet_type, bet_number, amount, result_number, payout)
            VALUES (:user_id, :bet_type, :bet_number, CAST(:amount AS numeric), :result_number, CAST(:payout AS numeric))
        ")->execute([
            ":user_id" => $userId,
            ":bet_type" => $spin["bet"]["type"],
            ":bet_number" => $spin["bet"]["number"],
            ":amount" => $amount,
            ":result_number" => $spin["number"],
            ":payout" => $payout,
        ]);

        $connection->commit();

        return (string) $balance;
    } catch (Throwable $error) {
        if ($connection->inTransaction()) {
            $connection->rollBack();
        }
        throw $error;
    }
}

/** General balance and roulette totals of the user; null when the user does not exist. */
function findRouletteStats(PDO $connection, int $userId): ?array
{
    $statement = $connection->prepare("
        SELECT u.saldo,
               COUNT(s.id) AS spins,
               COALESCE(SUM(s.amount), 0) AS wagered,
               COALESCE(SUM(s.payout - s.amount), 0) AS net
          FROM usuario u
          LEFT JOIN roulette_spin s ON s.user_id = u.id_usuario
         WHERE u.id_usuario = :user_id
         GROUP BY u.id_usuario, u.saldo
    ");
    $statement->execute([":user_id" => $userId]);
    $row = $statement->fetch(PDO::FETCH_ASSOC);

    return $row ? [
        "saldo_atual" => (float) $row["saldo"],
        "giros" => (int) $row["spins"],
        "apostado" => (float) $row["wagered"],
        "resultado_total" => (float) $row["net"],
    ] : null;
}
