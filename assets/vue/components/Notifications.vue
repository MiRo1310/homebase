<script setup lang="ts">
import Notification from "./notification/Notification.vue";
import {useNotificationStore} from "../store/notification-store";
import {onMounted} from "vue";
import {NOTIFICATION_TYPES, NotificationMessage, NotificationType} from "../store/types";

interface Messages {
    error: string[],
    success: string[]
}

const props = defineProps<{ messages: Messages | unknown[] }>()

const notificationStore = useNotificationStore();

onMounted(() => {
    const messages = props.messages
    if (Array.isArray(messages)) {
        return
    }
    let notifications: NotificationMessage[] = [];
    Object.keys(props.messages).forEach((key) => {
        if (!isNotificationType(key)) {
            console.warn(`Missing Notification type for: ${key} `)
            return
        }
        notifications = messages[key as keyof typeof messages]?.map((message): NotificationMessage => ({
            message,
            type: key as NotificationType
        }))
    })

    notifications.forEach((notification) =>
        notificationStore.add(notification)
    )
})

function isNotificationType(value: string): value is NotificationType {
    return (NOTIFICATION_TYPES as readonly string[]).includes(value);
}
</script>

<template>
    <!--    <Button @click="notificationStore.add({message:'Test', type: 'success'}, )">Add</Button>-->
    <div class="absolute top-4 right-4 h-screen flex flex-col gap-4">
        <!--
            TransitionGroup: animiert jedes Kind (jede Meldung) einzeln beim Hinzufügen/Entfernen; braucht :key
            enter-from-class:   Startzustand einer neuen Meldung (unsichtbar, etwas nach rechts verschoben)
            enter-active-class: liegt während des Einblendens an -> wie animiert wird (Dauer, Kurve)
            leave-active-class: liegt während des Ausblendens an -> wie animiert wird (Dauer, Kurve)
            leave-to-class:     Endzustand einer gehenden Meldung (unsichtbar, nach rechts hinaus)
            move-class:         liegt an den übrigen Meldungen, wenn sie ihre Position ändern (nachrutschen)
        -->
        <TransitionGroup
            tag="div"
            class="fixed right-4 flex flex-col gap-4"
            enter-from-class="opacity-0 translate-x-24"
            enter-active-class="transition duration-600 ease-out"
            leave-active-class="transition duration-700 ease-in absolute"
            leave-to-class="opacity-0 translate-x-[1000px]"
            move-class="transition duration-300"
        >
            <Notification v-for="{message, type, id} in notificationStore.getNotifications" :message :type
                          :key="id"/>
        </TransitionGroup>
    </div>
</template>

