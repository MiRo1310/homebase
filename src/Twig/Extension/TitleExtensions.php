<?php

namespace App\Twig\Extension;

use Twig\Attribute\AsTwigFunction;

class TitleExtensions
{
    #[AsTwigFunction("page_title", isSafe: ['html'])]
    function php_test_attribute(string $title): string
    {
        return $title . " - Homebase";
    }
}
