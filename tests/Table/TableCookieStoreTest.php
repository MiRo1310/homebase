<?php

namespace App\Tests\Table;

use App\Components\Datatable\Enum\TableIdEnum;
use App\Components\Datatable\Service\TableCookieStore;
use App\Components\Datatable\TableUniqueIdentifier;
use App\Tests\Helper\KernelTestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

class TableCookieStoreTest extends KernelTestCase
{
    private function store(): TableCookieStore
    {
        return $this->get(TableCookieStore::class);
    }

    private function requestWithCookie(string $value): Request
    {
        return new Request(cookies: [TableIdEnum::Log->value => $value]);
    }

    private function getUniqueId(): TableUniqueIdentifier
    {
        return new TableUniqueIdentifier(TableIdEnum::Log);
    }

    public function testReadReturnsNullWithoutCookie(): void
    {
        static::assertNull($this->store()->read(new Request(), $this->getUniqueId()));
    }

    public function testReadReturnsArrayFromCookie(): void
    {
        $request = $this->requestWithCookie('{"context":false,"device":true}');

        static::assertSame(['context' => false, 'device' => true], $this->store()->read($request, $this->getUniqueId()));
    }

    public function testReadReturnsNullForInvalidJson(): void
    {
        static::assertNull($this->store()->read($this->requestWithCookie('{kaputt'), $this->getUniqueId()));
    }

    public function testReadReturnsNullForJsonThatIsNoObject(): void
    {
        static::assertNull($this->store()->read($this->requestWithCookie('5'), $this->getUniqueId()));
    }

    public function testWriteSetsCookieWithJsonValue(): void
    {
        $response = $this->store()->write(new Response(), $this->getUniqueId(), ['context' => false, 'device' => true]);

        $cookies = $response->headers->getCookies();
        static::assertCount(1, $cookies);

        $cookie = $cookies[0];
        static::assertSame($this->getUniqueId()->getIdentifier(), $cookie->getName());
        static::assertSame('{"context":false,"device":true}', $cookie->getValue());
        static::assertTrue($cookie->isHttpOnly());
        static::assertGreaterThan(time(), $cookie->getExpiresTime());
    }

    public function testWrittenCookieCanBeReadAgain(): void
    {
        $columns = ['context' => false, 'device' => true];
        $cookie = $this->store()->write(new Response(), $this->getUniqueId(), $columns)->headers->getCookies()[0];

        $request = $this->requestWithCookie((string)$cookie->getValue());

        static::assertSame($columns, $this->store()->read($request, $this->getUniqueId()));
    }
}
