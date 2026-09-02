<?php

namespace App\Enums;

enum Gender: string
{
    case Male = 'male';
    case Driver = 'female';
    case Passenger = 'other';
}
