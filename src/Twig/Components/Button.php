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

    private function getColorClasses(): string
    {
        return match ($this->color) {
            "blue" => 'bg-blue-800 hover:bg-blue-800/70',
            "red" => 'bg-red-800 hover:bg-red-800/70',
            "black", null => 'bg-black/80 hover:bg-black/30',
            default => 'bg-neutral-800 hover:bg-black/30',
        };
    }

    public function getTag(): string
    {
        return $this->link !== null ? AsTag::A->value : ($this->as ?? AsTag::BUTTON->value);
    }

    private function getVariantClasses(): string
    {
        return match ($this->variant) {
            "icon" => "p-2 rounded-md",
            default => "px-6 py-2 rounded-md text-base"
        };
    }

    private function disabled(): string
    {
        return $this->disabled ? "bg-black/20 text-black/40 cursor-not-allowed" : "";
    }

    public function getClasses(): string
    {
        $string = "";
        foreach ([$this->getColorClasses(), $this->getVariantClasses(), $this->disabled()] as $classes) {
            $string = $string . " " . $classes;
        }
        return trim(str_replace("  ", " ", $string));
    }
}
