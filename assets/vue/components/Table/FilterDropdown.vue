<script setup lang="ts">
import {ActiveFilter, FilterGroup} from "./index";
import {ChevronDown} from "@lucide/vue";
import {ref} from "vue";
import DropDown from "./DropDown.vue";

defineProps<{ group: FilterGroup, activeFilters: ActiveFilter }>()
const emits = defineEmits(["filter"])

const open = ref(false);

</script>

<template>
    <DropDown v-model:open="open">
        <template #trigger>
            <div
                :class="['rounded-xl px-2 py-1 text-xs border cursor-pointer flex items-center gap-1 bg-blue-900 text-blue-300 border-blue-500'  ]"
            >
                {{ group.label }}
                <span class="p-0.5 size-4 rounded-full bg-blue-500 flex items-center justify-center text-white"> {{
                        activeFilters[group.filter]?.length ?? 0
                    }}</span>
                <ChevronDown class="size-3"/>
            </div>
        </template>
        <template #default>
            <div v-for="filter in group.filters" class="flex gap-2 hover:bg-neutral-300 px-1 rounded-md cursor-pointer"
                 @click="()=>{
                     emits('filter', {filter:filter.value, group:group.filter})
                    open = false
                 }">
                <input type="checkbox" :checked="activeFilters[group.filter]?.includes(filter.value)">
                <span class="whitespace-nowrap">{{ filter.label }}</span>
            </div>
        </template>
    </DropDown>
</template>
