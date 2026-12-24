<?php

namespace App\Components\Datatable;

use App\Enum\SortDirection;

final readonly class Sort
{
    public function __construct(public ?string $field, public ?SortDirection $dir)
    {
    }

    /**
     * @return array<string, 'desc'|'asc'>
     */
    public function orderBy(): array
    {
        return $this->field && $this->dir ? [($this->field) => $this->dir->value] : [];
    }
}
