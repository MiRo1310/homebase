<?php

namespace App\Tests\Helper;

use Doctrine\ORM\EntityManager;

use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\Container;

/**
 * @phpstan-require-extends KernelTestCase
 */
trait ContainerTrait
{
    abstract protected static function getContainer(): Container;


    /**
     * @template T of object
     * @param class-string<T> $id
     * @return T
     */
    protected function get(string $id): object
    {
        return static::getContainer()->get($id);
    }

    /**
     * @return EntityManager
     */
    protected function entityManger(): object
    {
        return $this->get(EntityManagerInterface::class);
    }

    protected function client(?bool $followRedirect = false): KernelBrowser
    {
        $client = static::getContainer()->get('test.client');
        self::getClient($client);   // registrieren -> Assertions funktionieren

        if ($followRedirect) {
            $client->followRedirect();
        }

        return $client;
    }


}
