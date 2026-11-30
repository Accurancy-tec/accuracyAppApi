<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/Services/RouletteService.php';

final class RouletteServiceTest extends TestCase
{
    private function bet(string $type, int $amountCents = 1000, ?int $number = null): array
    {
        return ['type' => $type, 'number' => $number, 'amount_cents' => $amountCents];
    }

    private function assertRejected(array $body, string $message): void
    {
        try {
            validateRouletteBet($body);
            $this->fail('The bet should be rejected: ' . json_encode($body));
        } catch (RouletteBetException $error) {
            $this->assertSame($message, $error->getMessage());
        }
    }

    public function testColoursOfTheEuropeanWheel(): void
    {
        $this->assertSame('verde', rouletteColor(0));
        $this->assertSame('vermelho', rouletteColor(1));
        $this->assertSame('preto', rouletteColor(2));
        $this->assertSame('preto', rouletteColor(10));
        $this->assertSame('vermelho', rouletteColor(19));
        $this->assertSame('vermelho', rouletteColor(36));

        $colours = array_count_values(array_map('rouletteColor', range(1, 36)));
        $this->assertSame(['vermelho' => 18, 'preto' => 18], [
            'vermelho' => $colours['vermelho'],
            'preto' => $colours['preto'],
        ]);
    }

    public function testValidBets(): void
    {
        $this->assertSame($this->bet('vermelho', 100), validateRouletteBet(['valor' => 1, 'aposta' => 'vermelho']));
        $this->assertSame($this->bet('impar', 1050), validateRouletteBet(['valor' => '10.50', 'aposta' => ' IMPAR ']));
        $this->assertSame($this->bet('alto', 1010), validateRouletteBet(['valor' => 10.1, 'aposta' => 'alto', 'numero' => 7]));
        $this->assertSame($this->bet('numero', 100000000, 0), validateRouletteBet(['valor' => 1000000, 'aposta' => 'numero', 'numero' => 0]));
        $this->assertSame($this->bet('numero', 500, 36), validateRouletteBet(['valor' => 5, 'aposta' => 'numero', 'numero' => '36']));
    }

    public function testInvalidAmounts(): void
    {
        $decimals = 'Informe o valor da aposta com até 2 casas decimais.';
        $this->assertRejected(['aposta' => 'par'], $decimals);
        $this->assertRejected(['valor' => 'dez', 'aposta' => 'par'], $decimals);
        $this->assertRejected(['valor' => true, 'aposta' => 'par'], $decimals);
        $this->assertRejected(['valor' => 10.555, 'aposta' => 'par'], $decimals);

        $this->assertRejected(['valor' => 0.99, 'aposta' => 'par'], 'A aposta mínima é R$ 1,00.');
        $this->assertRejected(['valor' => -5, 'aposta' => 'par'], 'A aposta mínima é R$ 1,00.');
        $this->assertRejected(['valor' => 1000000.01, 'aposta' => 'par'], 'A aposta máxima é R$ 1.000.000,00.');
        $this->assertRejected(['valor' => 1e30, 'aposta' => 'par'], 'A aposta máxima é R$ 1.000.000,00.');
    }

    public function testInvalidBetTypeOrNumber(): void
    {
        $type = 'Escolha a aposta: vermelho, preto, par, ímpar, baixo (1 a 18), alto (19 a 36) ou número.';
        $this->assertRejected(['valor' => 10, 'aposta' => 'verde'], $type);
        $this->assertRejected(['valor' => 10], $type);
        $this->assertRejected(['valor' => 10, 'aposta' => 3], $type);

        $number = 'Escolha um número de 0 a 36.';
        $this->assertRejected(['valor' => 10, 'aposta' => 'numero'], $number);
        $this->assertRejected(['valor' => 10, 'aposta' => 'numero', 'numero' => 37], $number);
        $this->assertRejected(['valor' => 10, 'aposta' => 'numero', 'numero' => -1], $number);
        $this->assertRejected(['valor' => 10, 'aposta' => 'numero', 'numero' => 1.5], $number);
        $this->assertRejected(['valor' => 10, 'aposta' => 'numero', 'numero' => true], $number);
    }

    public function testEvenMoneyBetsPayDoubleAndLoseOnZero(): void
    {
        $red = resolveRouletteSpin($this->bet('vermelho'), 1);
        $this->assertTrue($red['won']);
        $this->assertSame(2000, $red['payout_cents']);
        $this->assertSame(1000, $red['net_cents']);

        foreach (['vermelho', 'preto', 'par', 'impar', 'baixo', 'alto'] as $type) {
            $zero = resolveRouletteSpin($this->bet($type), 0);
            $this->assertFalse($zero['won'], $type);
            $this->assertSame(0, $zero['payout_cents'], $type);
            $this->assertSame(-1000, $zero['net_cents'], $type);
        }

        $this->assertFalse(resolveRouletteSpin($this->bet('vermelho'), 2)['won']);
        $this->assertTrue(resolveRouletteSpin($this->bet('preto'), 2)['won']);
        $this->assertTrue(resolveRouletteSpin($this->bet('par'), 2)['won']);
        $this->assertTrue(resolveRouletteSpin($this->bet('impar'), 35)['won']);
        $this->assertTrue(resolveRouletteSpin($this->bet('baixo'), 18)['won']);
        $this->assertFalse(resolveRouletteSpin($this->bet('baixo'), 19)['won']);
        $this->assertTrue(resolveRouletteSpin($this->bet('alto'), 19)['won']);
        $this->assertFalse(resolveRouletteSpin($this->bet('alto'), 18)['won']);
    }

    public function testSingleNumberPaysThirtySixTimesTheStake(): void
    {
        $hit = resolveRouletteSpin($this->bet('numero', 1000, 17), 17);
        $this->assertTrue($hit['won']);
        $this->assertSame(36000, $hit['payout_cents']);
        $this->assertSame(35000, $hit['net_cents']);

        $this->assertTrue(resolveRouletteSpin($this->bet('numero', 1000, 0), 0)['won']);
        $this->assertFalse(resolveRouletteSpin($this->bet('numero', 1000, 17), 18)['won']);
    }

    public function testEveryBetReturnsThirtySixStakesOverTheThirtySevenNumbers(): void
    {
        $bets = array_merge(
            array_map(fn(string $type): array => $this->bet($type, 100), ['vermelho', 'preto', 'par', 'impar', 'baixo', 'alto']),
            [$this->bet('numero', 100, 0), $this->bet('numero', 100, 23)]
        );

        foreach ($bets as $bet) {
            $returned = 0;
            foreach (range(0, 36) as $number) {
                $returned += resolveRouletteSpin($bet, $number)['payout_cents'];
            }
            // European roulette: the house keeps 1 of every 37 stakes, whatever the bet.
            $this->assertSame(3600, $returned, json_encode($bet));
        }
    }

    public function testNumberOutsideTheWheelIsRefused(): void
    {
        $this->expectException(InvalidArgumentException::class);
        resolveRouletteSpin($this->bet('par'), 37);
    }

    public function testResponseOfAWinAndOfALoss(): void
    {
        $this->assertSame([
            'success' => true,
            'numero' => 17,
            'cor' => 'preto',
            'ganhou' => true,
            'premio' => 360.0,
            'resultado' => 350.0,
            'saldo_atual' => 1350.5,
            'message' => 'Deu 17 preto. Você ganhou R$ 350,00!',
        ], rouletteSpinResponse(resolveRouletteSpin($this->bet('numero', 1000, 17), 17), '1350.50'));

        $loss = rouletteSpinResponse(resolveRouletteSpin($this->bet('vermelho', 1010), 0), '989.90');
        $this->assertSame(0.0, $loss['premio']);
        $this->assertSame(-10.1, $loss['resultado']);
        $this->assertSame(989.9, $loss['saldo_atual']);
        $this->assertSame('verde', $loss['cor']);
        $this->assertSame('Deu 0 verde. Você perdeu R$ 10,10.', $loss['message']);
    }

    public function testCentsAsDecimalText(): void
    {
        $this->assertSame('1.00', rouletteCentsToDecimal(100));
        $this->assertSame('1000000.00', rouletteCentsToDecimal(100000000));
        $this->assertSame('36000000.00', rouletteCentsToDecimal(3600000000));
        $this->assertSame('10.10', rouletteCentsToDecimal(1010));
    }
}
