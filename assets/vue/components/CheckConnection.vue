<script setup lang="ts">
import {Check, X} from "@lucide/vue"
import {computed, onMounted, ref} from "vue";
import Button from "../shared/Button.vue";
import {useNotificationStore} from "../store/notification-store";

const props = defineProps<{ originHtml: string, token: string }>()


const valueKeys = ["device_name", "device_host", "device_port", "device_username"] as const

type ValueKey = (typeof valueKeys)[number]

const notify = useNotificationStore()

const formSelector = 'form[name="device"]'
const form = ref<null | HTMLElement>(null);

const values = ref<Partial<Record<ValueKey, string>>>({})
const testConnection = async () => {
    status.value = null;
    const response = await fetch("/device/testConnection", {
        method: "POST", headers: {
            "Content-Type": "application/json",
            "X-CSRF-Token": props.token,
        },
        body: JSON.stringify(values.value),
    })

    if (response.status === 200) {
        notify.add({message: "Verbindung wurde erfolgreich hergestellt", type: "success"})
        status.value = true;
        return
    }
    notify.add({message: "Verbindung konnte nicht hergestellt werden", type: "error"})
    status.value = false;
}

onMounted(() => {
    form.value = document.querySelector(formSelector)
    document.addEventListener("input", onInput)
    initUpdate()
})

const onInput = (event: InputEvent): void => {
    const target = event.target
    if (!(target instanceof Element)) return

    if (!form.value?.contains(target)) return

    const id = target.getAttribute("id")

    if (!isValueKey(id)) return

    values.value[id] = (target as HTMLInputElement).value
}

const initUpdate = () => {
    valueKeys.forEach((key) => {
        if (!form.value) return

        values.value[key] = (form.value.querySelector(`#${key}`) as HTMLInputElement)?.value
    })
}

const isValueKey = (id?: string | null): id is ValueKey =>
    id ? (valueKeys as readonly string[]).includes(id) : false

const status = ref<null | boolean>(null)

const disabled = computed((): boolean => {
    const value = values.value
    for (let valueKey in value) {
        if (!isValueKey(valueKey)) return true
        const currentValue = value[valueKey]
        if (!currentValue || currentValue === "") return true
    }
    return false;
})
</script>

<template>
    <div class="flex items-center gap-2">
        <Button :disabled="disabled" @click.prevent="testConnection">Verbindung testen</Button>
        <Check v-if="status" class="text-green-500"/>
        <X v-if="status === false" class="text-red-500"/>
    </div>
</template>
