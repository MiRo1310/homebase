import {defineStore} from 'pinia'
import {NotificationMessage, NotificationStoreState, NotificationType} from "./types.ts";


export const useNotificationStore = defineStore('notification', {
    state: (): NotificationStoreState => {
        return {
            notifications: []
        }
    },

    actions: {
        add({message, type, timeoutSeconds}: NotificationMessage) {
            this.notifications.push(new NotificationClass(this.remove, message, type, timeoutSeconds))
        },
        remove(id: number) {
            this.notifications = this.notifications.filter((notification) => notification.id !== id)
        }
    },

    getters: {
        getNotifications(state) {
            return state.notifications
        }
    }
})


export class NotificationClass {
    private readonly _id: number

    private readonly timeToClear: number

    constructor(private remove: (id: number) => void, public message: string, public type: NotificationType, private timeoutSeconds: number = 6) {
        this._id = Date.now()

        this.timeToClear = Date.now() + timeoutSeconds * 1000;
        this.startTimeout()
    }

    get id() {
        return this._id
    }

    startTimeout() {
        let intervall = setInterval(() => {
            if (Date.now() > this.timeToClear) {
                this.remove(this.id)
                clearInterval(intervall)
            }
        }, 1000)
    }
}
