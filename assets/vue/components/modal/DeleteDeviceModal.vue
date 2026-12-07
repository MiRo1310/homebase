<script setup lang="ts">
import Modal from "../../shared/modal/Modal.vue";
import {ModalState} from "../../composables/modalState";
import ModalHeader from "../../shared/modal/ModalHeader.vue";
import ModalBody from "../../shared/modal/ModalBody.vue";
import ModalFooter from "../../shared/modal/ModalFooter.vue";
import {useNotificationStore} from "../../store/notification-store";
import Button from "../../shared/Button.vue";

const notificationStore = useNotificationStore()

const props = defineProps<{ originHtml: string, path: string, token: string }>();

const modalState = new ModalState()

const handleDelete = async () => {
    const response = await fetch(props.path, {method: "POST", headers: {'X-CSRF-Token': props.token},})
    if (response.status === 200) {
        modalState.close()
        window.navigation.reload()
    }
}

</script>

<template>
    <Modal :origin-html :modal-state="modalState" class="bg-neutral-400">
        <ModalHeader title="Gerät Löschen" :modal-state/>
        <ModalBody>
            <p class="text-lg">Soll das Gerät wirklich gelöscht werden?</p>


        </ModalBody>
        <ModalFooter>
            <Button @click="handleDelete" variant="red">Löschen</Button>
            <Button @click="modalState.close()">Abbrechen</Button>
        </ModalFooter>
    </Modal>
</template>



