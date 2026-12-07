<?php

namespace App\Twig;


use Symfony\Component\String\UnicodeString;
use Twig\Attribute\AsTwigFunction;
use function Symfony\Component\String\u;

class IconRender
{
    public function __construct(private readonly string $projectDir)
    {
    }

    #[AsTwigFunction('lucide_icon', isSafe: ['html'])]
    public function setIcon(string $icon, int $size = 24): string
    {
        $fileName = $this->projectDir . '/node_modules/lucide-static/icons/' . $this->stringToKebabCase($icon) . '.svg';
        $svg = file_get_contents($fileName) ?: "";

        return str_replace(
            ['width="24"', 'height="24"'],
            ['width="' . $size . '"', 'height="' . $size . '"'],
            $svg
        );
    }

    private function stringToKebabCase(string $string): UnicodeString
    {
        return u($string)->snake()->replace('_', '-');
    }
}
