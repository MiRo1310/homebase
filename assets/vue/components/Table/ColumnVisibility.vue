<script setup lang="ts">
import {Check} from "@lucide/vue"
import {onMounted, ref} from "vue";
import Button from "../../shared/Button.vue";

interface Item {
    value: string,
    label: string
}

type  ActiveFilter = Record<string, string[]>

const props = defineProps<{
    visibleColumns: Record<string, boolean>,
    activeFilters: ActiveFilter
    columns: { label: string, key?: string | null, align: string }[]
    filterGroups: { filter: string, filters: Item[] }[]
    originHtml: string
}>()
const open = ref(false);
const hidden = ref<string[]>([]);
const setFilters = ref<ActiveFilter>({});

onMounted(() => {
    Object.keys(props.visibleColumns).forEach((column) => {
        if (props.visibleColumns[column] === false) {
            hidden.value.push(column)
        }
    })
    setFilters.value = {...props.activeFilters}

})
const clickColumn = (key: string) => {
    changeHidden(key)
    setHidden()
}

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
        urlParams.delete(`filters[${group}][]`);
        values.forEach((v) => urlParams.append(`filters[${group}][]`, v));
    });
    if (!setFilters.value.length) {
        urlParams.delete("filters[]")
    }
    // urlParams.toString().replaceAll('%2C', ','); todo
    window.location.search = urlParams.toString();
}

const setHidden = () => {
    urlParams.set('hidden', hidden.value.join(","));

    if (!hidden.value.length) {
        urlParams.delete("hidden")
    }

    window.location.search = urlParams.toString();
}

const changeHidden = (key: string): void => {
    if (hidden.value.includes(key)) {
        hidden.value = hidden.value.filter((val) => val !== key)
        return
    }
    hidden.value.push(key)
}

const reset = () => {
    hidden.value = []
    setHidden();
}
</script>

<template>
    <div v-if="open" class="fixed top-0 left-0 w-full h-full z-9998" @click="open = false"/>
    <div class="flex justify-between" v-if="Object.keys(visibleColumns).length">
        <div>

            <div v-for="group in props.filterGroups" :key="group.filter">

                <Button v-for="filter in group.filters"
                        :variant="!setFilters[group.filter]?.includes(filter.value) ? null : 'blue'"
                        @click="toggleFilter(filter.value, group.filter)" :key="filter.value">
                    {{ filter.label }}
                </Button>
            </div>
        </div>
        <div class="w-auto relative">
            <Transition
                appear
                enter-active-class="transition-opacity duration-400"
                enter-from-class="opacity-0"
                leave-active-class="transition-opacity duration-400"
                leave-to-class="opacity-0"
            >
                <Button @click="open = !open">Spalten</Button>
            </Transition>
            <div v-show="open"
                 class="absolute mt-1 right-0 rounded-md p-2 border border-neutral-500 bg-neutral-200 text-black z-9999">
                <span @click="reset()"
                      class="flex gap-2 cursor-pointer justify-between hover:bg-neutral-300 px-1 rounded-md whitespace-nowrap">Zurücksetzen</span>
                <span class="inline-block border border-b-neutral-300 w-full"></span>
                <div v-for="column in Object.keys( visibleColumns)"
                     class="flex gap-2 cursor-pointer justify-between hover:bg-neutral-300 px-1 rounded-md whitespace-nowrap"
                     @click="clickColumn(column)">

                    <span> {{ columns.find((c) => c.key === column)?.label }}</span>
                    <Check class="size-4" v-if="visibleColumns[column]"/>
                </div>
            </div>
        </div>
    </div>
</template>
