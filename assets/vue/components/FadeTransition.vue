<script setup lang="ts">

</script>

<template>
    <Transition
        appear
        enter-active-class="transition-opacity duration-400"
        enter-from-class="opacity-0"
        leave-active-class="transition-opacity duration-400"
        leave-to-class="opacity-0"
    >
        <slot/>
    </Transition>
</template>

