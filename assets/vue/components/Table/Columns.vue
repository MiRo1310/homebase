<script setup lang="ts">
import {Check} from "@lucide/vue"
import FadeTransition from "../FadeTransition.vue";
import Button from "../../shared/Button.vue";
import {onMounted, ref} from "vue";
import Backdrop from "./Backdrop.vue";

const props = defineProps<{
    visibleColumns: Record<string, boolean>,
    columns: { label: string, key?: string | null, align: string }[]
}>()

const open = ref(false);
const hidden = ref<string[]>([]);


const urlParams = new URLSearchParams(window.location.search);
onMounted(() => {
    Object.keys(props.visibleColumns).forEach((column) => {
        if (props.visibleColumns[column] === false) {
            hidden.value.push(column)
        }
    })
})
const clickColumn = (key: string) => {
    changeHidden(key)
    setHidden()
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
    <Backdrop v-model:open="open"/>

    <div class="w-auto relative">
        <FadeTransition>
            <Button @click="open = !open">Spalten</Button>
        </FadeTransition>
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
</template>
