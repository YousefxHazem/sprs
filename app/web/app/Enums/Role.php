<?php

namespace App\Enums;

enum Role: string
{
    case Student = 'student';
    case Instructor = 'instructor';
    case Advisor = 'advisor';
    case Admin = 'admin';

    public function label(): string
    {
        return ucfirst($this->value);
    }
}
