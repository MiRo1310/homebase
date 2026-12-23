<?php

namespace App\Components\Datatable;

use Symfony\Component\HttpFoundation\Request;

final readonly class TableState
{
    /**
     * @param string $hidden
     * @param array<mixed> $filters
     */
    public function __construct(public string $hidden = "[]", public array $filters = [])
    {
    }

    /**
     * @param Request $request
     * @return self
     */
    public static function fromRequest(Request $request): self
    {
        return new self($request->query->getString('hidden'), $request->query->all('filters'));
    }
}
