<?php

namespace App\Tests\Helper;


use Symfony\Bundle\FrameworkBundle\Test\WebTestAssertionsTrait;

abstract class KernelTestCase extends \Symfony\Bundle\FrameworkBundle\Test\KernelTestCase
{
    use ContainerTrait;
    use WebTestAssertionsTrait;
    use EntityFactoryTrait;
}
