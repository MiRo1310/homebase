<?php

namespace App\Components\Datatable\Columns;

/**
 * @template T of object
 * @extends IconButtonColumn<T>
 */
class NavigationIconColumn extends IconButtonColumn
{

    /** @param \Closure(T): (string|int|float|null) $value */
    public function __construct(
        private readonly \Closure $value,
        public readonly \Closure  $params,
        private readonly string   $route
    )
    {
        parent::__construct("", $this->value, "arrow-big-right", $this->route, $this->params, color: "text-blue-400 hover:text-blue-400/70");
    }
}
