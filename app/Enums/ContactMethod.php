<?php

namespace App\Enums;

enum ContactMethod: string
{
    case Phone = 'phone';
    case Mail = 'mail';
    case WhatsApp = 'wa';
}
