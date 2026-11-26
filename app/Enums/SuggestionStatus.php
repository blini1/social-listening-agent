<?php

namespace App\Enums;

enum SuggestionStatus: string
{
    case New = 'new';
    case Edited = 'edited';
    case Approved = 'approved';
    case Dismissed = 'dismissed';
}
