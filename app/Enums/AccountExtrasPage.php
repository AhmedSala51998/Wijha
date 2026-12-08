<?php

namespace App\Enums;

enum AccountExtrasPage: string
{
    case ProfileSettings = 'profile_settings';
    case Travelers = 'travelers';
    case Favorites = 'favorites';
    case Alerts = 'alerts';
    case Notifications = 'notifications';
    case Loyalty = 'loyalty';
}
