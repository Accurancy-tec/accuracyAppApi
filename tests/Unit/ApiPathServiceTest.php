<?php

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../src/Services/ApiPathService.php';

final class ApiPathServiceTest extends TestCase
{
    public function testBasePathAtTheRoot(): void
    {
        // php -S and Docker: public/ is the document root.
        $this->assertSame('', apiBasePath('/index.php'));
        $this->assertSame('', apiBasePath(''));
        $this->assertSame('', apiBasePath('index.php'));
        // Document root on the API folder itself, routed by its .htaccess.
        $this->assertSame('', apiBasePath('/public/index.php'));
    }

    public function testBasePathInsideAFolderOfTheHosting(): void
    {
        $this->assertSame('/accuracyApi', apiBasePath('/accuracyApi/public/index.php'));
        $this->assertSame('/api-tcc', apiBasePath('/api-tcc/public/index.php'));
        $this->assertSame('/sites/tcc/accuracyApi', apiBasePath('/sites/tcc/accuracyApi/public/index.php'));
        // A folder that happens to be named "public".
        $this->assertSame('/public', apiBasePath('/public/public/index.php'));
    }

    public function testWindowsBackslashesFromDirname(): void
    {
        $this->assertSame('', apiBasePath('\\index.php'));
        $this->assertSame('/accuracyApi', apiBasePath('\\accuracyApi\\public\\index.php'));
    }

    public function testRoutePathWithoutTheFolderAndTheQuery(): void
    {
        $this->assertSame('auth/login', apiRoutePath('/auth/login', ''));
        $this->assertSame('carteiras/roleta', apiRoutePath('/carteiras/roleta?x=1&y=/a', ''));
        $this->assertSame('auth/login', apiRoutePath('/accuracyApi/auth/login', '/accuracyApi'));
        $this->assertSame('brapi/get-quote', apiRoutePath('/accuracyApi/brapi/get-quote?symbol=PETR4', '/accuracyApi'));
        $this->assertSame('saude', apiRoutePath('/accuracyApi/saude/', '/accuracyApi'));
        $this->assertSame('', apiRoutePath('/accuracyApi/', '/accuracyApi'));
        $this->assertSame('', apiRoutePath('/accuracyApi', '/accuracyApi'));
        $this->assertSame('auth/login', apiRoutePath('/minha%20api/auth/login', '/minha api'));
    }

    public function testOnlyAWholeFolderNameIsRemoved(): void
    {
        $this->assertSame('accuracyApiX/auth/login', apiRoutePath('/accuracyApiX/auth/login', '/accuracyApi'));
        $this->assertSame('outra/auth/login', apiRoutePath('/outra/auth/login', '/accuracyApi'));
        $this->assertSame('public/index.php', apiRoutePath('/accuracyApi/public/index.php', '/accuracyApi'));
    }
}
