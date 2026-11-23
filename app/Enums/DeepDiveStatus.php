<?php

namespace App\Enums;

enum DeepDiveStatus: string
{
    case Queued = 'queued';
    case Generating = 'generating';
    case Draft = 'draft';
    case Published = 'published';
    case Failed = 'failed';
}
