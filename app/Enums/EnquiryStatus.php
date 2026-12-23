<?php

namespace App\Enums;

enum EnquiryStatus: string
{
    case New = 'new';
    case Quoted = 'quoted';
    case Closed = 'closed';
}
