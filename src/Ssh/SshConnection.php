<?php

namespace App\Ssh;

use App\Entity\Device;
use phpseclib4\Crypt\PublicKeyLoader;
use phpseclib4\Net\SSH2;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

class SshConnection
{

    public function __construct(
        #[Autowire(env: "SSH_PATH")]
        private readonly string $path,
    )
    {
    }

    /**
     * Baut die SSH-Verbindung auf. Nach $ssh->exec() liefert $ssh->getExitStatus() den Exit-Code des Befehls:
     *
     *   0    Erfolg
     *   1    allgemeiner Fehler, z. B. "unbekannte Anwendung" im Starter oder
     *        "sudo: a password is required" (sudo -n ohne passende sudoers-Zeile)
     *   2    falsche Benutzung, z. B. Syntaxfehler im Shell-Befehl
     *   126  Datei gefunden, aber nicht ausführbar (fehlendes x-Recht / permission denied)
     *   127  Befehl nicht gefunden (falscher Pfad, Tippfehler)
     *   128+n  durch Signal n beendet, z. B. 130 = Strg+C, 137 = kill -9
     *   null kein Exit-Code empfangen (Verbindung abgebrochen oder Timeout)
     *
     * Achtung: 0 ist in PHP falsy, also bei Prüfungen `=== 0` statt `if ($status)` verwenden.
     *
     * @param string $host
     * @param string $user
     * @param int|null $port
     * @return SSH2
     */
    public function connection(string $host, string $user, ?int $port): SSH2
    {
        $keyContent = file_get_contents($this->path);
        if ($keyContent === false) {
            throw new \RuntimeException("SSH-Key konnte nicht gelesen werden: {$this->path}");
        }

        $key = PublicKeyLoader::load($keyContent);

        $ssh = new SSH2($host, $port ?? 22);

        if (!$ssh->login($user, $key)) {
            throw new AuthenticationException("Error login, check user");
        }

        return $ssh;
    }

    public function connectToDevice(Device $device): SSH2
    {
        return $this->connection($device->getHost(), $device->getUsername(), $device->getPort());
    }
}
