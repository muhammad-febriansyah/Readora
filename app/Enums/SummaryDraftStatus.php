<?php

namespace App\Enums;

enum SummaryDraftStatus: string
{
    case Queued = 'queued';
    case Generating = 'generating';
    case Ready = 'ready';
    case Applied = 'applied';
    case Failed = 'failed';
}
