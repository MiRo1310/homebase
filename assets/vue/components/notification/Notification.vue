<script setup lang="ts">

import {NotificationType} from "../../store/types";

const props = defineProps<{ message: string, type: NotificationType }>()

const getMessageColors = () => {
    switch (props.type) {
        case "error": {
            return "bg-red-200 border-l-red-700"
        }
        case "success": {
            return "bg-green-100 border-l-green-700"
        }
        default: {
            return ""
        }
    }
}
</script>

<template>
    <div :class="['w-80 h-30 border-l-4 rounded-md p-4', getMessageColors()]">
        <p class="text-lg font-medium">Ein Fehler ist aufgetreten</p>
        <p>{{ message }}</p>
    </div>
</template>
