<?php

namespace App\Components\Datatable;

use App\Enum\SortDirection;
use Symfony\Component\HttpFoundation\Request;

final readonly class TableState
{
    /**
     * @param string $hidden
     * @param array<mixed> $filters
     * @param array<string,'asc'|'desc'>|null $orderBy
     * @param string|null $dir
     */
    public function __construct(public string $hidden = "[]", public array $filters = [], public ?array $orderBy = null, public ?string $dir = null)
    {
    }

    /**
     * @param Request $request
     * @return self
     */
    public static function fromRequest(Request $request): self
    {
        $query = $request->query;
        $sort = $query->get("sort");
        $dir = $query->get("dir");
        $dir = $dir ? SortDirection::tryFrom($dir) : null;

        $orderBy = $sort && $dir ? [($sort) => $dir->value] : null;
        return new self($query->getString('hidden'), $query->all('filters'), $orderBy, $dir?->value);
    }
}
