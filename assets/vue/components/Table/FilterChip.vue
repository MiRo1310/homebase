<script setup lang="ts">
import {Check} from '@lucide/vue';

defineProps<{ colorClasses: string, active?: boolean, label: string }>()
</script>

<template>
    <div
        :class="['rounded-xl px-2 py-1 text-xs border cursor-pointer flex items-center gap-1', {'bg-black text-neutral-300 border-neutral-300':!active, [colorClasses]:active} ]">
        <Check v-if="active" class="size-4"/>
        <span> {{ label }}</span>
    </div>
</template>

