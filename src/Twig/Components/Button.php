<?php

namespace App\Twig\Components;


use App\Twig\Components\Enum\AsTag;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent(name: "button")]
class Button
{
    public ?string $class = "";
    public ?bool $disabled = false;

    public ?string $as = null;

    public ?string $link = null;

    public ?string $size = null;

    public ?string $variant = null;

    public ?string $route = null;

    /**
     * @var array<string,string|int>|null
     */
    public ?array $params = null;

    public ?string $type = null;


    public function getTag(): string
    {
        return $this->link !== null || $this->shouldUseRoute() ? AsTag::A->value : ($this->as ?? AsTag::BUTTON->value);
    }

    // Aussehen steht in assets/styles/components/button.css (gemeinsam mit assets/vue/shared/Button.vue)
    private function getVariantClasses(): string
    {
        return match ($this->variant) {
            "ghost" => "btn-ghost",
            "blue" => "btn-blue",
            "red" => "btn-red",
            default => "btn-default"
        };
    }

    private function getSizeClasses(): string
    {
        return match ($this->size) {
            "icon" => "btn-icon",
            default => "btn-md"
        };
    }

    private function getDisabledClasses(): string
    {
        return $this->disabled ? "btn-disabled" : "";
    }

    public function shouldUseRoute(): bool
    {
        return $this->route !== null && $this->params !== null;
    }

    private function getDefaultClasses(): string
    {
        return "btn";
    }

    public function getClasses(): string
    {
        return trim(str_replace("  ", " ", implode(" ", [$this->getDefaultClasses(), $this->getVariantClasses(), $this->getSizeClasses(), $this->getDisabledClasses(), $this->class])));
    }
}

