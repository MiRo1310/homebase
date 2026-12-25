<script setup lang="ts">

import FadeTransition from "../FadeTransition.vue";
import Backdrop from "./Backdrop.vue";
import {nextTick, ref, watch} from "vue";


defineProps<{ label?: string }>()
const open = defineModel<boolean>("open", {default: false})

const container = ref<HTMLDivElement>()
const content = ref<HTMLDivElement>()

const fitsLeft = ref(true)

watch(open, async (isOpen) => {
    if (!isOpen) return
    await nextTick()
    const right = container.value?.getBoundingClientRect().right ?? 0
    const width = content.value?.getBoundingClientRect().width ?? 0
    fitsLeft.value = right - width > 16
})
</script>

<template>
    <Backdrop v-model:open="open"/>

    <div class="w-auto relative" ref="container">
        <FadeTransition>
            <div @click="open= !open">
                <slot name="trigger"/>
            </div>
        </FadeTransition>
        <div v-show="open" ref="content"
             :class="['absolute mt-1 rounded-md p-2 border border-neutral-500 bg-neutral-200 text-black z-9999',{'fit-left' :fitsLeft,'fit-right' :!fitsLeft,}]">
            <slot/>
        </div>
    </div>
</template>

<style scoped lang="scss">
.fit-right {
    left: 0;
}

.fit-left {
    right: 0;
}
</style>
