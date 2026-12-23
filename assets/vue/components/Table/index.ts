export interface Item {
    value: string,
    label: string,
    colorClasses: string
}

export interface FilterGroup {
    label: string | null,
    filter: string,
    filters: Item[]
}

export type  ActiveFilter = Record<string, string[]>


