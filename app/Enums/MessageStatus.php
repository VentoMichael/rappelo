<?php

namespace App\Enums;

enum MessageStatus: string
{
    case Sent = 'sent';
    case Failed = 'failed';
    case Blocked = 'blocked';
}
