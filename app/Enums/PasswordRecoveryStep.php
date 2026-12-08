<?php

namespace App\Enums;

enum PasswordRecoveryStep
{
    case Forgot;
    case NewPassword;
    case ResendReset;
    case ResetCode;
    case SaveReset;
    case SendReset;
    case VerifyReset;
}
