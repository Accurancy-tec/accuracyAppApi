<?php

require_once __DIR__ . "/FormatService.php";

// Roulette easter egg: a European wheel (0 to 36) played with the fictitious general balance of
// the account. Pure functions, no database. Money is handled in cents to avoid float rounding.

const ROULETTE_MIN_NUMBER = 0;
const ROULETTE_MAX_NUMBER = 36;
const ROULETTE_MIN_BET_CENTS = 100;
const ROULETTE_MAX_BET_CENTS = 100000000;
const ROULETTE_RED_NUMBERS = [1, 3, 5, 7, 9, 12, 14, 16, 18, 19, 21, 23, 25, 27, 30, 32, 34, 36];
const ROULETTE_BET_TYPES = ["vermelho", "preto", "par", "impar", "baixo", "alto", "numero"];
const ROULETTE_SINGLE_NUMBER_BET = "numero";
const ROULETTE_INSUFFICIENT_BALANCE_MESSAGE = "Saldo insuficiente para essa aposta.";

/** The bet cannot be played; the message is shown to the user. */
final class RouletteBetException extends InvalidArgumentException
{
}

/**
 * Bet of the request body {valor, aposta, numero}: "numero" (0 to 36) only counts for the
 * single-number bet. Throws RouletteBetException with the message to show.
 *
 * @return array{type: string, number: ?int, amount_cents: int}
 */
function validateRouletteBet(array $body): array
{
    $amountCents = rouletteAmountCents($body["valor"] ?? null);
    if ($amountCents === null) {
        throw new RouletteBetException("Informe o valor da aposta com até 2 casas decimais.");
    }
    if ($amountCents < ROULETTE_MIN_BET_CENTS) {
        throw new RouletteBetException("A aposta mínima é " . formatCurrency(ROULETTE_MIN_BET_CENTS / 100) . ".");
    }
    if ($amountCents > ROULETTE_MAX_BET_CENTS) {
        throw new RouletteBetException("A aposta máxima é " . formatCurrency(ROULETTE_MAX_BET_CENTS / 100) . ".");
    }

    $type = is_string($body["aposta"] ?? null) ? strtolower(trim($body["aposta"])) : "";
    if (!in_array($type, ROULETTE_BET_TYPES, true)) {
        throw new RouletteBetException("Escolha a aposta: vermelho, preto, par, ímpar, baixo (1 a 18), alto (19 a 36) ou número.");
    }

    $number = null;
    if ($type === ROULETTE_SINGLE_NUMBER_BET) {
        $rawNumber = $body["numero"] ?? null;
        $number = is_bool($rawNumber) ? false : filter_var($rawNumber, FILTER_VALIDATE_INT, [
            "options" => ["min_range" => ROULETTE_MIN_NUMBER, "max_range" => ROULETTE_MAX_NUMBER],
        ]);
        if ($number === false || $number === null) {
            throw new RouletteBetException("Escolha um número de 0 a 36.");
        }
    }

    return ["type" => $type, "number" => $number, "amount_cents" => $amountCents];
}

/** Cents of an amount with up to 2 decimals (number or numeric text); null when it is not one. */
function rouletteAmountCents($value): ?int
{
    if (is_bool($value) || !is_numeric($value)) {
        return null;
    }

    $cents = (float) $value * 100;
    if (!is_finite($cents) || abs($cents - round($cents)) > 1e-6) {
        return null;
    }

    // Huge amounts stay huge (and fail the maximum) instead of overflowing the integer.
    return abs($cents) >= PHP_INT_MAX ? ($cents > 0 ? PHP_INT_MAX : PHP_INT_MIN) : (int) round($cents);
}

function rouletteColor(int $number): string
{
    if ($number === 0) {
        return "verde";
    }

    return in_array($number, ROULETTE_RED_NUMBERS, true) ? "vermelho" : "preto";
}

/** Even-money bets lose on 0; the single-number bet wins only on its number (0 included). */
function isRouletteWin(string $betType, ?int $betNumber, int $result): bool
{
    if ($betType === ROULETTE_SINGLE_NUMBER_BET) {
        return $result === $betNumber;
    }
    if ($result === 0) {
        return false;
    }

    return match ($betType) {
        "vermelho" => rouletteColor($result) === "vermelho",
        "preto" => rouletteColor($result) === "preto",
        "par" => $result % 2 === 0,
        "impar" => $result % 2 === 1,
        "baixo" => $result <= 18,
        "alto" => $result >= 19,
        default => false,
    };
}

/**
 * Outcome of a bet for the number drawn. "payout_cents" is what goes back to the balance, stake
 * included: 2x for even-money bets (1:1), 36x for a single number (35:1), 0 when it loses.
 */
function resolveRouletteSpin(array $bet, int $result): array
{
    if ($result < ROULETTE_MIN_NUMBER || $result > ROULETTE_MAX_NUMBER) {
        throw new InvalidArgumentException("Roulette number out of range: $result");
    }

    $won = isRouletteWin($bet["type"], $bet["number"], $result);
    $payoutCents = $won ? $bet["amount_cents"] * ($bet["type"] === ROULETTE_SINGLE_NUMBER_BET ? 36 : 2) : 0;

    return [
        "bet" => $bet,
        "number" => $result,
        "color" => rouletteColor($result),
        "won" => $won,
        "payout_cents" => $payoutCents,
        "net_cents" => $payoutCents - $bet["amount_cents"],
    ];
}

/** Body of POST carteiras/roleta for a resolved spin and the balance after it. */
function rouletteSpinResponse(array $spin, string $balance): array
{
    $net = (float) ($spin["net_cents"] / 100);
    $message = "Deu {$spin['number']} {$spin['color']}. " . ($spin["won"]
        ? "Você ganhou " . formatCurrency($net) . "!"
        : "Você perdeu " . formatCurrency(-$net) . ".");

    return [
        "success" => true,
        "numero" => $spin["number"],
        "cor" => $spin["color"],
        "ganhou" => $spin["won"],
        "premio" => (float) ($spin["payout_cents"] / 100),
        "resultado" => $net,
        "saldo_atual" => (float) $balance,
        "message" => $message,
    ];
}

function rouletteCentsToDecimal(int $cents): string
{
    return number_format($cents / 100, 2, ".", "");
}
