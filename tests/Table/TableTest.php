<?php

namespace App\Tests\Table;

use App\Components\Datatable\Sort;
use App\Components\Datatable\Table;
use App\Components\Datatable\TableState;
use App\Device\Table\DeviceResourcesTable;
use App\Device\Table\DevicesOsVersionTable;
use App\Device\Table\DevicesTable;
use App\EndOfLife\Table\EolTable;
use App\Entity\Device;
use App\Entity\Log;
use App\Entity\OsVersionSupport;
use App\Entity\ScheduledJob;
use App\Log\Table\LogsTable;
use App\ScheduledJob\Table\ScheduledJobsTable;
use App\Tests\Helper\KernelTestCase;
use PHPUnit\Framework\Attributes\DataProvider;


class TableTest extends KernelTestCase
{
    /** @return iterable<string, array{\Closure(): Table<*>, class-string}> */
    public static function tables(): iterable
    {
        $tableState = new TableState(new Sort(null, null), "[]", []);

        yield 'logs' => [fn() => new LogsTable($tableState), Log::class];
        yield 'devices' => [fn() => new DevicesTable($tableState, [], 'Geräte'), Device::class];
        yield 'scheduled' => [fn() => new ScheduledJobsTable($tableState), ScheduledJob::class];
        yield 'deviceResources' => [fn() => new DeviceResourcesTable($tableState, 'Ressourcen'), Device::class];
        yield 'devicesOsVersion' => [fn() => new DevicesOsVersionTable($tableState, [], 'Os-Versionen', 'debian'), Device::class];
        yield 'eol' => [fn() => new EolTable($tableState, 'End of Life', 'debian'), OsVersionSupport::class];
    }

    /**
     * @param \Closure(): Table<*> $createTable
     * @param class-string $entity
     */
    #[DataProvider('tables')]
    public function testSortableColumnsUseEntityFields(\Closure $createTable, string $entity): void
    {
        $table = $createTable();

        $metadata = $this->entityManger()->getClassMetadata($entity);
        $columns = $table->columns();

        $invalid = [];
        foreach ($columns as $column) {
            if ($column->sortable === true && ($column->key === null || !$metadata->hasField($column->key))) {
                $invalid[] = $column->key;
            }
        }

        static::assertSame([], $invalid, 'Ungültige Sort-Keys: ' . implode(', ', $invalid));
    }
}
