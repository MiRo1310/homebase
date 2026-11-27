<?php

namespace App\Ssh;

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

    public function connection(string $host, string $user, ?int $port ): SSH2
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
}
