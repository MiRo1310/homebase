<script setup lang="ts">
import {computed} from "vue";

// Gegenstück zur Twig-Komponente src/Twig/Components/Button.php
// Aussehen steht in assets/styles/components/button.css – hier nur Zuordnung Prop -> Klassenname
// Zusätzliche Klassen einfach per class="..." setzen: Vue hängt sie automatisch ans Wurzelelement an
export type Variant = "ghost" | "blue" | "red" | "inactive" | "active";
type Size = "icon";

const props = withDefaults(defineProps<{
    variant?: Variant | null,
    size?: Size | null,
    disabled?: boolean,
    link?: string | null,     // gesetzt -> <a href="...">, sonst <button>
    as?: string | null,       // anderes Tag erzwingen (nur ohne link)
}>(), {
    variant: null,
    size: null,
    disabled: false,
    link: null,
    as: null,
})

const tag = computed(() => props.link ? "a" : (props.as ?? "button"))

const variantClass = computed(() => props.variant ? `btn-${props.variant}` : "btn-default")

const sizeClass = computed(() => props.size === "icon" ? "btn-icon" : "btn-md")

const classes = computed(() => ["btn", variantClass.value, sizeClass.value, props.disabled && "btn-disabled"])
</script>

<template>
    <component
        :is="tag"
        :class="classes"
        :href="link ?? undefined"
        :disabled="tag === 'button' ? disabled : undefined"
    >
        <slot/>
    </component>
</template>
