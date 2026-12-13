<?php

namespace App\Release;

class ReleaseParser
{
    /**
     * @param string|null $containerString
     * @return array<string, string|null>
     */
    public function parseContainerWithRelease(?string $containerString): array
    {
        if (!$containerString) {
            return [];
        }
        $rows = explode("\n", $containerString);
        $containers = [];
        foreach ($rows as $row) {
            $rowValues = explode("\t", $row);

            $containers[$rowValues[0]] = $rowValues[1] ?? null;
        };

        return $containers;
    }
}
