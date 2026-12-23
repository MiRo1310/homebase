<?php

namespace App\Components\Datatable;

use App\Components\Datatable\Columns\Column;
use App\Components\Datatable\Filter\FilterGroup;
use App\Enum\SortDirection;

/** @template T of object */
abstract class Table
{
    /** @param list<T> $rows */
    public function __construct(public readonly array $rows, private readonly TableState $tableState)
    {
    }


    /** @return list<Column<T>> */
    abstract public function columns(): array;

    abstract public function tableHeader(): string|null;

    /**
     * @return array<FilterGroup>
     */
    public function filterGroups(): array
    {
        return [];
    }

    /**
     * @return array<string, bool>
     */
    public function visibleColumns(): array
    {
        $defaultColumns = $this->defaultColumns();
        $hidden = explode(",", $this->tableState->hidden);
        foreach ($hidden as $state) {
            if (isset($defaultColumns[$state])) {
                $defaultColumns[$state] = false;
            }
        }

        return $defaultColumns;
    }

    /**
     * @return array<string, string|list<string>|array<string, string>>
     */
    public function activeFilters(): array
    {
        $filter = [];
        foreach ($this->filterGroups() as $group) {
            $value = $group->sanitize($this->tableState->filters[$group->filter] ?? null);
            if ($value !== null) {
                $filter[$group->filter] = $value;
            }
        }

        return $filter;
    }


    /**
     * @return array<string, bool>
     */
    private function defaultColumns(): array
    {
        $columns = [];
        foreach ($this->columns() as $column) {
            if ($column->key !== null) {
                $columns[$column->key] = true;
            }
        }
        return $columns;
    }

    public function nextSortDir(): string
    {
        return match ($this->tableState->dir) {
            null, SortDirection::Asc->value => SortDirection::Desc->value,
            SortDirection::Desc->value => SortDirection::Asc->value,
            default => SortDirection::Desc->value
        };
    }

}
