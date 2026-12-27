<?php

namespace App\Components\Datatable;

use App\Enum\SortDirection;
use Symfony\Component\HttpFoundation\Request;

final readonly class TableState
{
    /**
     * @param Sort $sort
     * @param string $hidden
     * @param array<mixed> $filters
     * @param int $page
     * @param int $perPage
     */
    public function __construct(public Sort $sort, public ?string $hidden = null, public array $filters = [], public int $page = 1, public int $perPage = Table::DEFAULT_ITEMS_PER_PAGE)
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

        $page = $query->get("page");
        $perPage = $query->get("perPage");
        $hidden = $query->get('hidden');

        return new self(new Sort($sort, $dir), $hidden, $query->all('filters'), (int)$page, (int)($perPage ?? Table::DEFAULT_ITEMS_PER_PAGE));
    }
}
