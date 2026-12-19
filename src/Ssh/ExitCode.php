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
            null => ["error", "Es ist ein Fehler aufgetreten: Exitcode " . $exitCode],
            0 => ["success", "Update gestartet"],
            2 => ["error", "Syntaxfehler: Exitcode " . $exitCode],
            126 => ["error", "Keine Berechtigung: Exitcode " . $exitCode],
            127 => ["error", "Befehl nicht gefunden: Exitcode " . $exitCode],
            default => ["error", "Nicht erfolgreich beendet: Exitcode " . $exitCode]
        };
    }
}
