<script setup lang="ts">
import {Copy} from "@lucide/vue"
import {useNotificationStore} from "../store/notification-store";
import {useClipboard} from "@vueuse/core";

const {copy, copied, isSupported} = useClipboard({legacy: true})

const props = defineProps<{ value: string, originHtml: string }>()

const notificationStore = useNotificationStore()

const copyToClipboard = (): void => {
    copy(props.value);
    notificationStore.add({type: "info", message: "Wurde zur Zwischenablage hinzugefügt"})
}

</script>

<template>
    <div class="relative group w-full flex-1 pr-8">
        <span v-html="originHtml"/>
        <Copy class="absolute size-5 right-0 top-0 hidden group-hover:inline cursor-pointer" @click="copyToClipboard"/>
    </div>
</template>
