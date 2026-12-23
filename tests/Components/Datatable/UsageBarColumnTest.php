<?php

namespace App\Tests\Components\Datatable;

use App\Components\Datatable\Columns\UsageBarColumn;
use phpDocumentor\Reflection\Types\Object_;
use PHPUnit\Framework\TestCase;

/**
 * Tipp: Die Spalte braucht keine echte Entity. Eine Closure, die das Array direkt zurückgibt,
 * und ein beliebiges Objekt als Zeile reichen, z. B.:
 *   $column = new UsageBarColumn('RAM', fn (object $row) => ['total' => 4000, 'current' => 1000]);
 *   $column->render(new \stdClass());
 */
class UsageBarColumnTest extends TestCase
{
    public function test_total_0_returns_0_without_error(): void
    {
        $column = new UsageBarColumn("Cpu Usage", fn() => ["total" => 0, "current" => null]);
        static::assertSame("0.00", $column->render(new Object_())["value"]);
    }

    public function test_total_0_as_float_returns_0_without_error(): void
    {
        $column = new UsageBarColumn("Cpu Usage", fn() => ["total" => 0.0, "current" => 0]);
        static::assertSame("0.00", $column->render(new Object_())["value"]);
    }

    public function test_total_higher_than_0_as_float_returns_0_without_error(): void
    {
        $column = new UsageBarColumn("Cpu Usage", fn() => ["total" => 0.2, "current" => 0]);
        static::assertSame("0.00", $column->render(new Object_())["value"]);
    }

    public function test_null_values_return_0(): void
    {
        $column = new UsageBarColumn("Cpu Usage", fn() => ["total" => null, "current" => null]);
        static::assertSame("0.00", $column->render(new Object_())["value"]);
    }

    public function test_closure_returns_null_returns_0(): void
    {
        $column = new UsageBarColumn("Cpu Usage", fn() => null);
        static::assertSame("0.00", $column->render(new Object_())["value"]);
    }

    public function test_quarter_usage_returns_25(): void
    {
        $column = new UsageBarColumn("Cpu Usage", fn() => ["total" => 4000, "current" => 1000]);
        static::assertSame("25.00", $column->render(new Object_())["value"]);
    }

    public function test_full_usage_returns_100(): void
    {
        $column = new UsageBarColumn("Cpu Usage", fn() => ["total" => 4000, "current" => 4000]);
        static::assertSame("100.00", $column->render(new Object_())["value"]);
    }

    public function test_more_than_total_shows_125(): void
    {
        $column = new UsageBarColumn("Cpu Usage", fn() => ["total" => 4000, "current" => 5000]);
        static::assertSame("125.00", $column->render(new Object_())["value"]);
    }
}
