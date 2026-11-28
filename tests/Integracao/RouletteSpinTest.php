<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/Repositories/RouletteRepository.php';

/**
 * Roulette spins on the general balance (usuario.saldo), with the number drawn fixed by the test.
 * Runs only with a local DB_HOST and the roulette_spin table.
 */
final class RouletteSpinTest extends TestCase
{
    private PDO $connection;
    private int $userId;

    protected function setUp(): void
    {
        $connection = conexaoBancoDeTeste();

        if ($connection === null) {
            $this->markTestSkipped('Defina DB_HOST com um banco local para rodar os testes de integração.');
        }

        $this->connection = $connection;
        $this->userId = (int) $connection->query(
            "INSERT INTO usuario (nome_usuario, email_usuario, saldo)
             VALUES ('Teste roleta', 'roleta-" . bin2hex(random_bytes(4)) . "@accuracy.test', 100)
             RETURNING id_usuario"
        )->fetchColumn();
    }

    protected function tearDown(): void
    {
        if (isset($this->connection)) {
            $this->connection->prepare('DELETE FROM usuario WHERE id_usuario = ?')->execute([$this->userId]);
        }
    }

    private function spin(array $body, int $number): ?string
    {
        return applyRouletteSpin($this->connection, $this->userId, resolveRouletteSpin(validateRouletteBet($body), $number));
    }

    private function balance(): string
    {
        $statement = $this->connection->prepare('SELECT saldo FROM usuario WHERE id_usuario = ?');
        $statement->execute([$this->userId]);

        return (string) $statement->fetchColumn();
    }

    private function spins(): array
    {
        $statement = $this->connection->prepare(
            'SELECT bet_type, bet_number, amount, result_number, payout FROM roulette_spin WHERE user_id = ? ORDER BY id'
        );
        $statement->execute([$this->userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function testWinCreditsThePayoutAndLossKeepsTheStake(): void
    {
        $this->assertSame('110.00', $this->spin(['valor' => 10, 'aposta' => 'vermelho'], 1));
        $this->assertSame('100.00', $this->spin(['valor' => 10, 'aposta' => 'numero', 'numero' => 5], 6));
        $this->assertSame('450.00', $this->spin(['valor' => 10, 'aposta' => 'numero', 'numero' => 0], 0));

        $this->assertSame('450.00', $this->balance());
        $this->assertSame([
            ['bet_type' => 'vermelho', 'bet_number' => null, 'amount' => '10.00', 'result_number' => 1, 'payout' => '20.00'],
            ['bet_type' => 'numero', 'bet_number' => 5, 'amount' => '10.00', 'result_number' => 6, 'payout' => '0.00'],
            ['bet_type' => 'numero', 'bet_number' => 0, 'amount' => '10.00', 'result_number' => 0, 'payout' => '360.00'],
        ], $this->spins());
    }

    public function testBetAboveTheBalanceChangesNothing(): void
    {
        $this->assertNull($this->spin(['valor' => 100.01, 'aposta' => 'par'], 2));

        $this->assertSame('100.00', $this->balance());
        $this->assertSame([], $this->spins());
        $this->assertFalse($this->connection->inTransaction());
    }

    public function testTheWholeBalanceCanBeLostButNeverGoesNegative(): void
    {
        $this->assertSame('0.00', $this->spin(['valor' => 100, 'aposta' => 'alto'], 18));
        $this->assertNull($this->spin(['valor' => 1, 'aposta' => 'alto'], 36));

        $this->assertSame('0.00', $this->balance());
        $this->assertCount(1, $this->spins());
    }

    public function testStatsAndNoBalanceTransactionForSpins(): void
    {
        $this->assertSame(
            ['saldo_atual' => 100.0, 'giros' => 0, 'apostado' => 0.0, 'resultado_total' => 0.0],
            findRouletteStats($this->connection, $this->userId)
        );

        $this->spin(['valor' => 10, 'aposta' => 'preto'], 2);    // +10
        $this->spin(['valor' => 25.5, 'aposta' => 'impar'], 4);  // -25.50

        $this->assertSame(
            ['saldo_atual' => 84.5, 'giros' => 2, 'apostado' => 35.5, 'resultado_total' => -15.5],
            findRouletteStats($this->connection, $this->userId)
        );
        $this->assertNull(findRouletteStats($this->connection, $this->userId + 1000000));

        $statement = $this->connection->prepare('SELECT COUNT(*) FROM transacao_saldo WHERE id_usuario = ?');
        $statement->execute([$this->userId]);
        $this->assertSame(0, (int) $statement->fetchColumn());
    }

    public function testSpinsGoAwayWithTheAccount(): void
    {
        $this->spin(['valor' => 1, 'aposta' => 'baixo'], 3);
        $this->connection->prepare('DELETE FROM usuario WHERE id_usuario = ?')->execute([$this->userId]);

        $this->assertSame([], $this->spins());
    }
}
