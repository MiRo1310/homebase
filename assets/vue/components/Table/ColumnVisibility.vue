<script setup lang="ts">
import {Check} from "@lucide/vue"
import {onMounted, ref} from "vue";
import Button from "../../shared/Button.vue";

const props = defineProps<{
    visibleColumns: Record<string, boolean>,
    columns: { label: string, key?: string | null, align: string }[]
    originHtml: string
}>()
const open = ref(false);
const hidden = ref<string[]>([]);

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
    const urlParams = new URLSearchParams(window.location.search);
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
    <div class="flex justify-end" v-if="Object.keys(visibleColumns).length">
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
