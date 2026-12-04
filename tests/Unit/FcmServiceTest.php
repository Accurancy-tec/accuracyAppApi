<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . "/../../src/Services/FcmService.php";

final class FcmServiceTest extends TestCase
{
    public function testBuildsHighPriorityDataMessageWithStringValues(): void
    {
        $payload = montarMensagemFcm(
            "fake-fcm-device-token",
            42,
            "Compra registrada",
            "Você comprou 2 cotas de ABCD11.",
            "Aporte"
        );

        self::assertSame("fake-fcm-device-token", $payload["message"]["token"]);
        self::assertSame("HIGH", $payload["message"]["android"]["priority"]);
        self::assertSame("42", $payload["message"]["data"]["notification_id"]);
        self::assertSame("Compra registrada", $payload["message"]["data"]["title"]);
        self::assertSame("Você comprou 2 cotas de ABCD11.", $payload["message"]["data"]["body"]);
        foreach ($payload["message"]["data"] as $value) {
            self::assertIsString($value);
        }
    }

    public function testRecognizesAnUnregisteredFcmToken(): void
    {
        self::assertTrue(respostaFcmTokenExpirado([
            "error" => [
                "details" => [["errorCode" => "UNREGISTERED"]],
            ],
        ]));

        self::assertFalse(respostaFcmTokenExpirado([
            "error" => [
                "details" => [["errorCode" => "INVALID_ARGUMENT"]],
            ],
        ]));
    }
}
