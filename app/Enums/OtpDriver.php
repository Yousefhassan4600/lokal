<?php

namespace App\Enums;

enum OtpDriver: string
{
    case WhatsApp = 'WHATSAPP';
    case Sms = 'SMS';
    case Fixed = 'FIXED_OTP';
}
