<?php

namespace App\Tests\Device\Parser;

use App\Device\Enum\UpgradeStatus;
use App\Device\Parser\UpdateLogParser;
use App\Tests\Helper\KernelTestCase;


class UpdateLogParserTest extends KernelTestCase
{
    public function test_exit_zero_returns_succeeded(): void
    {
        $status = $this->get(UpdateLogParser::class)->getUpdateLogMessage("EXIT=0\n");
        static::assertSame(UpgradeStatus::Succeeded, $status);
    }

    public function test_exit_non_zero_returns_failed(): void
    {
        $status = $this->get(UpdateLogParser::class)->getUpdateLogMessage("EXIT=100\n");
        static::assertSame(UpgradeStatus::Failed, $status);
    }

    public function test_apt_output_without_exit_returns_running(): void
    {
        $status = $this->get(UpdateLogParser::class)->getUpdateLogMessage("Entpacken von curl (8.5.0) ...\n");
        static::assertSame(UpgradeStatus::Running, $status);
    }

    public function test_empty_log_returns_running(): void
    {
        $status = $this->get(UpdateLogParser::class)->getUpdateLogMessage("");
        static::assertSame(UpgradeStatus::Running, $status);
    }

    public function test_missing_file_returns_log_missing(): void
    {
        $status = $this->get(UpdateLogParser::class)->getUpdateLogMessage("tail: cannot open '…': No such file or directory\n");
        static::assertSame(UpgradeStatus::LogMissing, $status);
    }
}
