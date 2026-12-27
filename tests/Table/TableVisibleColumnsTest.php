<?php

namespace App\Tests\Table;

use App\Components\Datatable\Sort;
use App\Components\Datatable\TableState;
use App\Log\Table\LogsTable;
use App\Tests\Helper\KernelTestCase;

class TableVisibleColumnsTest extends KernelTestCase
{
    private const array ALL_VISIBLE = [
        'level' => true,
        'count' => true,
        'channel' => true,
        'message' => true,
        'context' => true,
        'device' => true,
        'createdAt' => true,
        'lastSeenAt' => true,
    ];

    /**
     * @param array<string, bool>|null $cookie
     */
    private function createTable(?string $hidden, ?array $cookie = null): LogsTable
    {
        $table = new LogsTable(new TableState(new Sort(null, null), $hidden));
        $table->setVisibilityColumnsFromCookie($cookie);

        return $table;
    }

    /**
     * @param array<string, bool> $changes
     * @return array<string, bool>
     */
    private function expected(array $changes = []): array
    {
        return array_merge(self::ALL_VISIBLE, $changes);
    }

    public function testAllColumnsVisibleWithoutUrlAndCookie(): void
    {
        static::assertSame($this->expected(), $this->createTable(null)->visibleColumns());
    }

    public function testCookieIsUsedWhenUrlHasNoHiddenParameter(): void
    {
        $cookie = $this->expected(['context' => false]);

        static::assertSame($cookie, $this->createTable(null, $cookie)->visibleColumns());
    }

    public function testEmptyHiddenParameterShowsAllColumnsAndIgnoresCookie(): void
    {
        $cookie = $this->expected(['context' => false]);

        static::assertSame($this->expected(), $this->createTable('', $cookie)->visibleColumns());
    }

    public function testUrlWinsOverCookie(): void
    {
        $cookie = $this->expected(['context' => false]);

        static::assertSame($this->expected(['device' => false]), $this->createTable('device', $cookie)->visibleColumns());
    }

    public function testMultipleHiddenColumnsFromUrl(): void
    {
        static::assertSame(
            $this->expected(['device' => false, 'context' => false]),
            $this->createTable('device,context')->visibleColumns()
        );
    }

    public function testUnknownColumnInUrlIsIgnored(): void
    {
        static::assertSame($this->expected(), $this->createTable('quatsch')->visibleColumns());
    }

    public function testUnknownColumnInCookieIsIgnored(): void
    {
        $cookie = $this->expected(['context' => false]) + ['quatsch' => false];

        static::assertSame($this->expected(['context' => false]), $this->createTable(null, $cookie)->visibleColumns());
    }

    public function testColumnMissingInCookieIsVisible(): void
    {
        // z. B. eine Spalte, die erst nach dem Setzen des Cookies dazugekommen ist
        $cookie = $this->expected(['context' => false]);
        unset($cookie['lastSeenAt']);

        static::assertSame($this->expected(['context' => false]), $this->createTable(null, $cookie)->visibleColumns());
    }
}
