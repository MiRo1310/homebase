<script setup lang="ts">
import {onMounted, ref} from "vue";
import Button from "../../shared/Button.vue";
import FadeTransition from "../FadeTransition.vue";
import Columns from "./Columns.vue";

interface Item {
    value: string,
    label: string
}

type  ActiveFilter = Record<string, string[]>

const props = defineProps<{
    visibleColumns: Record<string, boolean>,
    columns: { label: string, key?: string | null, align: string }[]
    activeFilters: ActiveFilter
    filterGroups: { label: string | null, filter: string, filters: Item[] }[]
    originHtml: string
}>()

const setFilters = ref<ActiveFilter>({});

onMounted(() => {
    setFilters.value = {...props.activeFilters}
})

const urlParams = new URLSearchParams(window.location.search);
const toggleFilter = (filter: string, groupFilter: string) => {
    if (!setFilters.value[groupFilter]) {
        setFilters.value[groupFilter] = [filter];
    } else if (setFilters.value[groupFilter].includes(filter)) {
        setFilters.value[groupFilter] = setFilters.value[groupFilter]?.filter((f) => f !== filter)
    } else {
        setFilters.value[groupFilter].push(filter)
    }

    Object.entries(setFilters.value).forEach(([group, values]) => {
        const name = `filters[${group}][]`
        urlParams.delete(name);
        values.forEach((v) => urlParams.append(name, v));
    });
    if (!setFilters.value.length) {
        urlParams.delete("filters[]")
    }
    // urlParams.toString().replaceAll('%2C', ','); todo
    window.location.search = urlParams.toString();
}

</script>

<template>

    <div class="flex justify-between items-end" v-if="Object.keys(visibleColumns).length">
        <FadeTransition>
            <div class="flex flex-wrap gap-4 items-end">
                <div v-for="group in props.filterGroups" :key="group.filter">
                    <p class="mb-2" v-if="group.label">{{ group.label }}</p>
                    <div class="flex flex-wrap">
                        <Button v-for="filter in group.filters"
                                :variant="!setFilters[group.filter]?.includes(filter.value) ? 'inactive' : 'active'"
                                @click="toggleFilter(filter.value, group.filter)" :key="filter.value">
                            <span class="whitespace-nowrap">  {{ filter.label }}</span>
                        </Button>
                    </div>
                </div>
            </div>
        </FadeTransition>
        <Columns :visible-columns :columns/>
    </div>
</template>
