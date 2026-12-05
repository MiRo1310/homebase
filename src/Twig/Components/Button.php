<?php

namespace App\Twig\Components;


use App\Twig\Components\Enum\AsTag;
use Symfony\UX\TwigComponent\Attribute\AsTwigComponent;

#[AsTwigComponent(name: "button")]
class Button
{
    public ?string $class = "";
    public ?string $color = null;
    public ?bool $disabled = false;

    public ?string $as = null;

    public ?string $link = null;

    public ?string $variant = null;

    public ?string $route = null;

    /**
     * @var array<string,string|int>|null
     */
    public ?array $params = null;


    private function getColorClasses(): string
    {
        return match ($this->color) {
            "blue" => 'bg-blue-800 hover:bg-blue-800/70',
            "red" => 'bg-red-800 hover:bg-red-800/70',
            default => 'bg-neutral-900 hover:bg-neutral-900/50',
        };
    }

    public function getTag(): string
    {
        return $this->link !== null || $this->shouldUseRoute() ? AsTag::A->value : ($this->as ?? AsTag::BUTTON->value);
    }

    private function getVariantClasses(): string
    {
        return match ($this->variant) {
            "icon" => "p-2 rounded-md",
            default => "px-6 py-2 rounded-md text-base"
        };
    }

    private function getDisabledClasses(): string
    {
        return $this->disabled ? "bg-black/20 text-black/40 cursor-not-allowed" : "";
    }

    public function shouldUseRoute(): bool
    {
        return $this->route !== null && $this->params !== null;
    }

    private function getDefaultClasses(): string
    {
        return "inline-block cursor-pointer text-white border border-neutral-700";
    }

    public function getClasses(): string
    {
        return trim(str_replace("  ", " ", implode(" ", [$this->getDefaultClasses(), $this->getColorClasses(), $this->getVariantClasses(), $this->getDisabledClasses(), $this->class])));
    }
}

