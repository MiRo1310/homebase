<?php

namespace App\Twig\Extension;

use Twig\Attribute\AsTwigFunction;

class TwigExtensions
{
    #[AsTwigFunction("php_test_attribute", isSafe: ['html'])]
    function php_test_attribute(string $attribute): string
    {
        return "data-test-attribute=\"$attribute\"";
    }
}
