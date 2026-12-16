import {NotificationClass} from "./notification-store.ts";

export interface NotificationStoreState {
    notifications: NotificationClass []
}

export interface NotificationMessage {
    message: string,
    type: NotificationType
    timeoutSeconds?: number
}

export type NotificationType = (typeof NOTIFICATION_TYPES)[number]

export const NOTIFICATION_TYPES = ["error", "success", "info"] as const
