<script setup lang="ts">
const open = defineModel<boolean>("open", {required: true, default: false})
</script>

<template>
    <div v-if="open" class="fixed top-0 left-0 w-full h-full z-9998" @click="open = false"/>
</template>


