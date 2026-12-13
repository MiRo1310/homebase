<?php

namespace App\Release;

final class DockerCommand
{
    /** Muss genau zur sudoers-Regel in /etc/sudoers.d/... auf dem Docker-LXC passen. */
    public const string CONTAINER_VERSIONS = 'sudo -n /usr/local/bin/container-versions';
}
