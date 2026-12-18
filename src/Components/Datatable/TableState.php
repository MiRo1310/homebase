<?php

namespace App\Components\Datatable;

use Symfony\Component\HttpFoundation\Request;

final readonly class TableState
{
    /** @param string $hidden */
    public function __construct(public string $hidden = "[]")
    {
    }

    /**
     * @param Request $request
     * @return self
     */
    public static function fromRequest(Request $request): self
    {
        return new self($request->query->getString('hidden'));
    }
}
