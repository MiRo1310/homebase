<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFunction;

class VueRender
{
    /**
     * @param string $component
     * @param array<string, mixed>|null $props
     * @return string
     */
    #[AsTwigFunction('vue_component', isSafe: ['html'])]
    public function renderVueDataAttribute(string $component, ?array $props = []): string
    {

        $string = 'data-vue-component="' . $component . '"';
        if (!$props) {
            return $string;
        }
        $encoded = json_encode($props, JSON_THROW_ON_ERROR);

        return $string . ' data-vue-props="' . htmlspecialchars($encoded, ENT_QUOTES) . '"';
    }
}
