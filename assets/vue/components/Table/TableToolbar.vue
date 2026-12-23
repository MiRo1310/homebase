<script setup lang="ts">
import {onMounted, ref} from "vue";
import FadeTransition from "../FadeTransition.vue";
import Columns from "./Columns.vue";
import FilterChip from "./FilterChip.vue";
import FilterDropdown from "./FilterDropdown.vue";
import {ActiveFilter, FilterGroup} from "./index";


const props = defineProps<{
    visibleColumns: Record<string, boolean>,
    columns: { label: string, key?: string | null, align: string }[]
    activeFilters: ActiveFilter
    filterGroups: FilterGroup[]
    originHtml: string
}>()

const _activeFilters = ref<ActiveFilter>({});

onMounted(() => {
    _activeFilters.value = {...props.activeFilters}
})

const urlParams = new URLSearchParams(window.location.search);
const toggleFilter = (filter: string, groupFilter: string) => {
    if (!_activeFilters.value[groupFilter]) {
        _activeFilters.value[groupFilter] = [filter];
    } else if (_activeFilters.value[groupFilter].includes(filter)) {
        _activeFilters.value[groupFilter] = _activeFilters.value[groupFilter]?.filter((f) => f !== filter)
    } else {
        _activeFilters.value[groupFilter].push(filter)
    }

    rewriteUrlParams();
}

const rewriteUrlParams = () => {
    Object.entries(_activeFilters.value).forEach(([group, values]) => {
        const name = `filters[${group}][]`
        urlParams.delete(name);
        values.forEach((v) => urlParams.append(name, v));
    });

    if (!Object.keys(_activeFilters.value).length) {
        props.filterGroups.forEach((group) => urlParams.delete(`filters[${group?.filter}][]`))
    }
    window.location.search = urlParams.toString()
        .replaceAll('%5B', '[')
        .replaceAll('%5D', ']')
        .replaceAll('%2C', ',');


}

const resetFilters = () => {
    _activeFilters.value = {};
    rewriteUrlParams();
}

</script>

<template>
    <div class="flex justify-between items-end" v-if="Object.keys(visibleColumns).length">
        <FadeTransition>
            <div class="flex flex-wrap gap-4 items-end">

                <div v-for="group in props.filterGroups" :key="group.filter">
                    <p class="mb-2" v-if="group.label">{{ group.label }}</p>
                    <div v-if="group.filters.length <= 3" class="flex flex-wrap gap-1">
                        <FilterChip v-for="filter in group.filters"
                                    :active="_activeFilters[group.filter]?.includes(filter.value)"
                                    :colorClasses="filter.colorClasses"
                                    @click="toggleFilter(filter.value, group.filter)" :key="filter.value"
                                    :label="filter.label">

                        </FilterChip>
                    </div>
                    <FilterDropdown v-else :group :active-filters
                                    @filter="(obj)=> toggleFilter(obj.filter, obj.group) "/>
                </div>

                <span v-if="Object.keys(_activeFilters).length"
                      class="text-xs underline mb-2 cursor-pointer" @click="resetFilters()">Filter zurücksetzen</span>
            </div>
        </FadeTransition>
        <Columns :visible-columns :columns/>
    </div>
</template>
