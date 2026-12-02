<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case AdminLogin = 'admin_login';
    case StorefrontLogin = 'storefront_login';
    case StoreOwnerMobileLogin = 'store_owner_mobile_login';
}
