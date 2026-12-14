<script setup lang="ts">
import Modal from "../../shared/modal/Modal.vue";
import {ModalState} from "../../composables/modalState";
import ModalHeader from "../../shared/modal/ModalHeader.vue";
import ModalBody from "../../shared/modal/ModalBody.vue";
import ModalFooter from "../../shared/modal/ModalFooter.vue";
import Button, {Variant} from "../../shared/Button.vue";


const props = defineProps<{
    originHtml: string,
    path: string,
    token: string,
    title?: string,
    variant?: Variant,
    buttonAction?: string
}>();

const modalState = new ModalState()

const handleAction = async () => {
    const response = await fetch(props.path, {method: "POST", headers: {'X-CSRF-Token': props.token},})
    if (response.status === 200) {
        modalState.close()
        window.navigation.reload()
    }
}

</script>

<template>
    <Modal :origin-html :modal-state="modalState" class="bg-neutral-400">
        <ModalHeader title="" :modal-state/>
        <ModalBody>
            <p class="text-lg">{{ title ? title : 'Soll das Gerät wirklich gelöscht werden' }}</p>

        </ModalBody>
        <ModalFooter>
            <Button @click="handleAction" :variant="variant??'red'">{{ buttonAction ?? 'Löschen' }}</Button>
            <Button @click="modalState.close()">Abbrechen</Button>
        </ModalFooter>
    </Modal>
</template>



