<?php

namespace App\Tests\Table;

use App\Components\Datatable\Sort;
use App\Components\Datatable\Table;
use App\Components\Datatable\TableState;
use App\Log\Table\LogsTable;
use App\Tests\Helper\KernelTestCase;
use PHPUnit\Framework\Attributes\DataProvider;

class TablePaginationTest extends KernelTestCase
{
    private function createTable(int $page, int $perPage, int $totalCount): LogsTable
    {
        $table = new LogsTable(new TableState(new Sort(null, null), "[]", [], $page, $perPage));
        $table->setTotalCount($totalCount);

        return $table;
    }

    // ---------- itemsPerPage ----------

    public function testItemsPerPageKeepsValidValue(): void
    {
        static::assertSame(130, $this->createTable(1, 130, 100)->itemsPerPage());
    }

    public function testItemsPerPageClampsTooHighValue(): void
    {
        static::assertSame(Table::MAX_ITEMS_PER_PAGE, $this->createTable(1, 230, 100)->itemsPerPage());
    }

    public function testItemsPerPageClampsZeroOrNegativeValue(): void
    {
        static::assertSame(1, $this->createTable(1, -1, 100)->itemsPerPage());
        static::assertSame(1, $this->createTable(1, 0, 100)->itemsPerPage());
    }

    // ---------- itemsPerPageOptions ----------

    public function testItemsPerPageOptionsUnchangedWhenValueIsInList(): void
    {
        static::assertSame(Table::ITEMS_PER_PAGE, $this->createTable(1, 20, 100)->itemsPerPageOptions());
    }

    public function testItemsPerPageOptionsContainsMaxItemsSorted(): void
    {
        $items = Table::ITEMS_PER_PAGE;
        $items[] = 200;
        sort($items);
        static::assertSame($items, $this->createTable(1, 220, 100)->itemsPerPageOptions());
    }

    public function testItemsPerPageOptionsContainsCustomValueSorted(): void
    {
        $items = Table::ITEMS_PER_PAGE;
        $items[] = 200;
        sort($items);
        static::assertSame($items, $this->createTable(1, 200, 100)->itemsPerPageOptions());
    }

    // ---------- lastPage ----------

    public function testLastPageRoundsUp(): void
    {
        static::assertSame(6, $this->createTable(1, 20, 102)->lastPage());
    }

    public function testLastPageIsOneWithoutEntries(): void
    {
        static::assertSame(1, $this->createTable(1, 20, 0)->lastPage());
    }

    // ---------- currentPage ----------

    public function testCurrentPageClampsTooHighPage(): void
    {
        static::assertSame(1, $this->createTable(10, 20, 1)->currentPage());
    }

    public function testCurrentPageClampsZeroOrNegativePage(): void
    {
        static::assertSame(1, $this->createTable(0, 20, 1)->currentPage());
        static::assertSame(1, $this->createTable(-10, 20, 1)->currentPage());
    }

    // ---------- offset ----------

    public function testOffsetOnFirstPageIsZero(): void
    {
        static::assertSame(0, $this->createTable(1, 20, 1)->offset());
    }

    public function testOffsetUsesClampedPage(): void
    {
        static::assertSame(80, $this->createTable(99, 20, 100)->offset());
    }

    // ---------- pages ----------

    /** @return iterable<string, array{int, int, int, list<int|string>}> */
    public static function pagesProvider(): iterable
    {
        yield 'keine Einträge' => [1, 20, 0, [1]];
        yield 'wenige Seiten' => [1, 2, 10, [1, 2, 3, 4, 5]];
        yield 'genau Maximum' => [1, 2, 18, [1, 2, 3, 4, 5, 6, 7, 8, 9]];
        yield 'viele, am Anfang' => [1, 2, 100, [1, 2, 3, 4, 5, 6, '-', 50]];
        yield 'viele, in der Mitte' => [25, 2, 100, [1, '-', 23, 24, 25, 26, 27, '-', 50]];
        yield 'viele, am Ende' => [50, 2, 100, [1, '-', 45, 46, 47, 48, 49, 50]];
        yield 'Seite zu hoch' => [999, 2, 100, [1, '-', 45, 46, 47, 48, 49, 50]];
    }

    /** @param list<int|string> $expected */
    #[DataProvider('pagesProvider')]
    public function testPages(int $page, int $perPage, int $totalCount, array $expected): void
    {
        static::assertSame($expected, $this->createTable($page, $perPage, $totalCount)->pages());
    }
}
