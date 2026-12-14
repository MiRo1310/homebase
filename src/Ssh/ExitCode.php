<?php

namespace App\Ssh;

final class ExitCode
{

    /**
     * @param int|null $exitCode
     * @return string[]
     */
    public static function toFlash(?int $exitCode): array
    {
        return match ($exitCode) {
            null => ["error", "Es ist ein Fehler aufgetreten: " . $exitCode],
            0 => ["success", "Update gestartet: " . $exitCode],
            2 => ["error", "Syntaxfehler: " . $exitCode],
            126 => ["error", "Keine Berechtigung: " . $exitCode],
            127 => ["error", "Befehl nicht gefunden: " . $exitCode],
            default => ["error", "Nicht erfolgreich beendet: " . $exitCode]
        };
    }
}
