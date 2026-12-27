<?php

namespace App\Components\Datatable;

use App\Components\Datatable\Columns\Column;
use App\Components\Datatable\Filter\FilterGroup;
use App\Enum\SortDirection;

/** @template T of object */
abstract class Table
{
    /** Bis zu so vielen Seiten werden alle Buttons angezeigt. */
    private const int MAX_PAGINATION_BUTTONS = 9;
    /** Seiten links und rechts neben der aktuellen Seite. */
    private const int PAGINATION_NEIGHBOURS = 2;
    public const string PAGINATION_SEPARATOR = "-";

    public const int DEFAULT_ITEMS_PER_PAGE = 20;
    public const array ITEMS_PER_PAGE = [10, self::DEFAULT_ITEMS_PER_PAGE, 30, 50, 100];

    public const int MAX_ITEMS_PER_PAGE = 200;


    /** @var list<T> $rows */
    public array $rows = [];

    /**
     * @var list<string> $validColumnKeys
     */
    private array $validColumnKeys;

    private int $totalCount = 0;

    private bool $usePagination = false;

    /**
     * @var array<string,bool>|null
     */
    private ?array $visibilityColumnsFromCookie = null;

    public function __construct(private readonly TableState $tableState)
    {
        $this->validColumnKeys = array_values(
            array_filter(
                array_map(
                    fn($column) => $column->key,
                    $this->columns()),
                fn($column) => $column !== null)
        );
    }

    /**
     * @param list<T> $rows
     * @return void
     */
    public function setRows(array $rows): void
    {
        $this->rows = $rows;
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
        $hiddenState = $this->tableState->hidden;

        if ($hiddenState === null && $this->visibilityColumnsFromCookie !== null) {

            return $this->filterNonValidKeys(array_merge($defaultColumns, $this->visibilityColumnsFromCookie));
        }

        $hidden = explode(",", $hiddenState ?? "");

        foreach ($hidden as $state) {
            if (isset($defaultColumns[$state])) {
                $defaultColumns[$state] = false;
            }
        }

        return $this->filterNonValidKeys($defaultColumns);
    }

    /**
     * @param array<string, bool> $array
     * @return array<string, bool>
     */
    private function filterNonValidKeys(array $array): array
    {
        return array_filter(
            $array,
            fn(string $key) => in_array($key, $this->validColumnKeys, true),
            ARRAY_FILTER_USE_KEY
        );
    }


    /**
     * @param array<string, bool>|null $visibilityColumns
     * @return void
     */
    public function setVisibilityColumnsFromCookie(?array $visibilityColumns): void
    {
        $this->visibilityColumnsFromCookie = $visibilityColumns;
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
        return match ($this->tableState->sort->dir) {
            null, SortDirection::Asc => SortDirection::Desc->value,
            SortDirection::Desc => SortDirection::Asc->value,
        };
    }


    private function getDefaultSort(): Sort
    {
        return new Sort("createdAt", SortDirection::Desc);
    }


    public function activeSort(): Sort
    {
        if ($this->isValidColumKey($this->tableState->sort->field)) {
            return $this->tableState->sort;
        }

        if ($this->isValidColumKey($this->getDefaultSort()->field)) {
            return $this->getDefaultSort();
        }
        return new Sort(null, null);
    }

    private function isValidColumKey(?string $key): bool
    {
        if ($key === null) {
            return false;
        }

        return in_array($key, $this->validColumnKeys);
    }

    public function itemsPerPage(): int
    {
        return min(self::MAX_ITEMS_PER_PAGE, max(1, $this->tableState->perPage));
    }

    /**
     * @return array|int[]
     */
    public function itemsPerPageOptions(): array
    {
        $itemsPerPage = $this->itemsPerPage();
        if (in_array($itemsPerPage, self::ITEMS_PER_PAGE)) {
            return self::ITEMS_PER_PAGE;
        }
        $array = self::ITEMS_PER_PAGE;
        $array [] = $itemsPerPage;
        sort($array);
        return $array;
    }

    /**
     * Seitenleiste: erste Seite, ein Fenster um die aktuelle Seite, letzte Seite.
     * Lücken werden mit PAGINATION_SEPARATOR markiert, z. B. [1, "-", 8, 9, 10, 11, 12, "-", 50].
     * Das Fenster hat immer dieselbe Breite, damit die Leiste beim Blättern nicht springt.
     *
     * @return list<int|string>
     */
    public function pages(): array
    {
        $lastPage = $this->lastPage();
        if ($lastPage <= self::MAX_PAGINATION_BUTTONS) {
            return range(1, $lastPage);
        }

        $windowSize = self::PAGINATION_NEIGHBOURS * 2 + 1;
        $from = max(2, min($this->currentPage() - self::PAGINATION_NEIGHBOURS, $lastPage - $windowSize));
        $to = $from + $windowSize - 1;

        $pages = [1];
        if ($from > 2) {
            $pages[] = self::PAGINATION_SEPARATOR;
        }
        array_push($pages, ...range($from, $to));
        if ($to < $lastPage - 1) {
            $pages[] = self::PAGINATION_SEPARATOR;
        }
        $pages[] = $lastPage;

        return $pages;
    }

    public function setTotalCount(int $total): void
    {
        $this->totalCount = $total;
    }

    public function lastPage(): int
    {
        return max(1, (int)ceil($this->totalCount / $this->itemsPerPage()));
    }

    public function currentPage(): int
    {
        return max(1, min($this->tableState->page, $this->lastPage()));
    }

    public function offset(): int
    {
        return ($this->currentPage() - 1) * $this->itemsPerPage();
    }

    public function pageInfo(): string
    {
        return $this->currentPage() . " - " . $this->lastPage() . " von " . $this->totalCount;
    }

    public function enablePagination(): void
    {
        $this->usePagination = true;
    }

    public function usePagination(): bool
    {
        return $this->usePagination;
    }
}
