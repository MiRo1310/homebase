<?php

namespace App\Device\Resource;

use App\Device\Dto\CpuUsage;
use App\Device\Dto\DiskUsage;
use App\Device\Dto\MemoryUsage;
use App\Device\Dto\OsRelease;
use App\Device\Dto\ResourceDto;
use App\Device\Service\DeviceService;

class ResourceUsageParser
{
    private const array MEMORY = ["MemTotal", "MemAvailable", "SwapTotal", "SwapFree"];


    public function parseResourceList(string $resourceList): ResourceDto
    {
        $sections = explode("=====\n", $resourceList);

        return new ResourceDto(
            memory: $this->parseMemUsage(explode("\n", $sections[0])),
            diskUsage: $this->parseDiskUsage(explode("\n", $sections[1])),
            cpuUsage: $this->parseCpuUsage(explode("\n", $sections[2])),
            uptimeSeconds: (int)explode(" ", $sections[3])[0],
            osRelease: $this->parseOsRelease(explode("\n", $sections[4])),
            nodeVersion: $this->parseNodeVersion($sections[5])
        );
    }

    private function parseNodeVersion(string $list): ?string
    {
        $first = explode("\n", $list)[0];
        return $first === DeviceService::NO_NODE_VERSION ? null : $first;
    }

    /**
     * @param array<string> $list
     * @return OsRelease
     */
    private function parseOsRelease(array $list): OsRelease
    {
        $values = [];

        foreach (["PRETTY_NAME", "NAME", "VERSION", "VERSION_CODENAME", "VERSION_ID", "ID"] as $name) {
            $filteredRows = array_values(array_filter($list, fn(string $row) => str_starts_with($row, $name . "=")));
            $values[$name] = trim(str_replace([$name . "=", '"'], "", $filteredRows[0]));
        }

        return new OsRelease(
            prettyName: $values["PRETTY_NAME"],
            name: $values["NAME"],
            version: $values["VERSION"],
            versionCodeName: $values["VERSION_CODENAME"],
            versionId: $values["VERSION_ID"],
            id: $values["ID"],
        );
    }

    /**
     * @param array<string> $list
     * @return CpuUsage
     */
    private function parseCpuUsage(array $list): CpuUsage
    {
        return new CpuUsage(
            timeStartNs: (int)$list[0],
            timeEndNs: (int)$list[2],
            usageStartUsec: $this->valueAfterKey($list[1]),
            usageEndUsec: $this->valueAfterKey($list[3]),
            cores: $this->effectiveCores((int)$list[4], $list[5]),
        );
    }

    /**
     * "usage_usec 1892784842" → 1892784842
     */
    private function valueAfterKey(string $row): int
    {
        return (int)explode(" ", trim($row))[1];
    }

    /**
     * cpu.max hat das Format "<Kontingent> <Periode>", z. B. "150000 100000" → 1,5 Kerne.
     * Steht dort "max ...", gibt es kein Limit und es gilt nproc.
     */
    private function effectiveCores(int $nproc, string $cpuMax): float
    {
        [$quota, $period] = explode(" ", trim($cpuMax));

        if ($quota === "max") {
            return $nproc;
        }
        if ((int)$period === 0) {
            return 0;
        }
        return (int)$quota / (int)$period;
    }

    /**
     * @param array<string> $list
     * @return DiskUsage
     */
    private function parseDiskUsage(array $list): DiskUsage
    {
        $diskValues = array_values(array_filter(
            explode(" ", $list[1]),
            fn(string $val) => $val !== ""
        ));

        return new DiskUsage(
            filesystem: $diskValues[0],
            oneBlocks: $this->changeKbToByte((int)$diskValues[1]),
            used: $this->changeKbToByte((int)$diskValues[2]),
            available: $this->changeKbToByte((int)$diskValues[3]),
            capacity: $diskValues[4],
            mountedOn: $diskValues[5]
        );
    }

    /**
     * @return ($kb is null ? null : int)
     */
    private function changeKbToByte(?int $kb): int|null
    {
        if ($kb === null) {
            return null;
        }
        return $kb * 1024;
    }

    /**
     * @param array<string> $list
     * @return MemoryUsage
     */
    private function parseMemUsage(array $list): MemoryUsage
    {
        $memory = [];
        foreach (self::MEMORY as $resource) {
            $memory[$resource] = $this->filterIntFromRow($list, $resource);
        }
        return new MemoryUsage(
            memTotal: $this->changeKbToByte($memory["MemTotal"]),
            memAvailable: $this->changeKbToByte($memory["MemAvailable"]),
            swapTotal: $this->changeKbToByte($memory["SwapTotal"]),
            swapFree: $this->changeKbToByte($memory["SwapFree"])
        );
    }

    /**
     * @param array<string> $list
     * @param string $resource
     * @return int|null
     */
    private function filterIntFromRow(array $list, string $resource): int|null
    {
        $filteredRow = array_find($list, function (string $row) use ($resource) {
            return str_starts_with($row, $resource);
        });

        if ($filteredRow === null) {
            return null;
        }

        $filteredValue = explode(":", $filteredRow)[1];

        $string = str_replace("kB", "", $filteredValue);
        return (int)trim($string);
    }
}
