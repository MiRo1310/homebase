<?php

namespace App\Enum;

enum ColorType: string
{
    case Neutral = 'neutral';
    case Red = 'red';
    case Yellow = 'yellow';
    case Green = 'green';
    case Blue = 'blue';


    public function badgeClasses(): string
    {
        return match ($this) {
            self::Neutral => 'bg-neutral-600 text-neutral-300',
            self::Red => "bg-red-900/60 text-red-300",
            self::Yellow => 'bg-yellow-900/60 text-yellow-300',
            self::Green => 'bg-green-900/60 text-green-300',
            self::Blue => 'bg-blue-900/60 text-blue-300',
        };
    }

    public function chipClasses(): string
    {
        return match ($this) {
            self::Neutral => 'bg-neutral-600 text-neutral-300',
            self::Red => "bg-red-900/60 text-red-300",
            self::Yellow => 'bg-yellow-900/60 text-yellow-300',
            self::Green => 'bg-green-900/60 text-green-300 border-green-300',
            self::Blue => 'bg-blue-900/60 text-blue-300',
        };
    }

}
