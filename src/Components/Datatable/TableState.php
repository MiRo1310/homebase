<?php

namespace App\Components\Datatable;

use App\Enum\SortDirection;
use Symfony\Component\HttpFoundation\Request;

final readonly class TableState
{
    /**
     * @param string $hidden
     * @param array<mixed> $filters
     * @param Sort $sort
     */
    public function __construct(public Sort $sort, public string $hidden = "[]", public array $filters = [])
    {
    }

    /**
     * @param Request $request
     * @return self
     */
    public static function fromRequest(Request $request): self
    {
        $query = $request->query;
        /** @var string|null $sort */
        $sort = $query->get("sort");
        $dir = $query->get("dir");
        $dir = $dir ? SortDirection::tryFrom($dir) : null;

        return new self(new Sort($sort, $dir), $query->getString('hidden'), $query->all('filters'));
    }
}
