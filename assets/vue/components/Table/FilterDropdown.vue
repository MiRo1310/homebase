<script setup lang="ts">
import {ActiveFilter, FilterGroup} from "./index";
import {ChevronDown} from "@lucide/vue";
import {ref} from "vue";
import Backdrop from "./Backdrop.vue";

defineProps<{ group: FilterGroup, activeFilters: ActiveFilter }>()
const emits = defineEmits(["filter"])

const open = ref(false);

</script>

<template>
    <Backdrop v-model:open="open"/>
    <div class="relative">
        <div
            :class="['rounded-xl px-2 py-1 text-xs border cursor-pointer flex items-center gap-1 bg-blue-900 text-blue-300 border-blue-500'  ]"
            @click="open = !open">
            {{ group.label }}
            <span class="p-0.5 size-4 rounded-full bg-blue-500 flex items-center justify-center text-white"> {{
                    activeFilters[group.filter]?.length ?? 0
                }}</span>
            <ChevronDown class="size-3"/>
        </div>
        <div v-if="open"
             class="absolute mt-1 left-0 rounded-md p-2 border border-neutral-500 bg-neutral-200 text-black z-9999">
            <div v-for="filter in group.filters" class="flex gap-2 hover:bg-neutral-300 px-1 rounded-md cursor-pointer"
                 @click="()=>{
                     emits('filter', {filter:filter.value, group:group.filter})
                    open = false
                 }">
                <input type="checkbox" :checked="activeFilters[group.filter]?.includes(filter.value)">
                <span class="whitespace-nowrap">{{ filter.label }}</span>
            </div>
        </div>
    </div>

</template>
