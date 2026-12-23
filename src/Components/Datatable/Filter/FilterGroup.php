<?php

namespace App\Components\Datatable\Filter;

class FilterGroup implements \JsonSerializable
{
    /**
     * @param string $filter
     * @param array<FilterItem> $filterItems
     */
    public function __construct(public string $filter, public array $filterItems, public ?string $label = null)
    {
    }

    /**
     * Übernimmt nur Werte, die als FilterItem definiert sind.
     *
     * @return list<string>|null null, wenn kein gültiger Wert dabei ist
     */
    public function sanitize(mixed $raw): ?array
    {
        if (!is_array($raw)) {
            return null;
        }

        $allowed = array_map(fn(FilterItem $item) => $item->value, $this->filterItems);
        $values = array_values(array_intersect(array_filter($raw, 'is_string'), $allowed));

        return $values === [] ? null : $values;
    }

    /** @return array{filter:string, filters: array{value: string, label: string}[]} */
    public function jsonSerialize(): array
    {
        return ['label' => $this->label, 'filter' => $this->filter, 'filters' => array_map(fn(FilterItem $item) => ['value' => $item->value, 'label' => $item->getLabel(), 'colorClasses' => $item->getColorType()->chipClasses()], $this->filterItems)];
    }

    /**
     * @param class-string<\BackedEnum&HasLabel&HasColor> $enum
     */
    public static function fromEnum(string $filter, string $enum, ?string $label = null): self
    {
        $filterItems = array_map(fn(\BackedEnum $item) => new FilterItem((string)$item->value, $item->color(), $item->label()), $enum::cases());
        return new self($filter, $filterItems, $label);
    }
}
