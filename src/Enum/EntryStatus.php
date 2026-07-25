<?php

namespace App\Enum;

enum EntryStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Archived = 'archived';
}
