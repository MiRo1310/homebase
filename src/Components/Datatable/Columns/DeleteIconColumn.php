<?php

namespace App\Components\Datatable\Columns;

use App\Enum\ColumnType;

/**
 * @template T of object
 * @extends IconButtonColumn<T>
 */
class DeleteIconColumn extends IconButtonColumn
{

    /** @param \Closure(T): (string|int|float|null) $value */
    public function __construct(
        private readonly \Closure $value,
        public readonly \Closure  $params,
        private readonly string   $route
    )
    {
        parent::__construct("", $this->value, "trash", $this->route, $this->params, color: "text-red-400 hover:text-red-400/70");
    }

    public function renderComponent(): ?ColumnType
    {
        return ColumnType::DeleteAndModal;
    }
}
