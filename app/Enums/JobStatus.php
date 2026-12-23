<?php

namespace App\Enums;

enum JobStatus: string
{
    case ToBook = 'to_book';
    case Booked = 'booked';
    case InProgress = 'in_progress';
    case Done = 'done';
}
