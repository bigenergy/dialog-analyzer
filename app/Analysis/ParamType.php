<?php

namespace App\Analysis;

enum ParamType: string
{
    case Integer = 'integer';
    case Keywords = 'keywords';
    case Choice = 'choice';
    case Boolean = 'boolean';
}
