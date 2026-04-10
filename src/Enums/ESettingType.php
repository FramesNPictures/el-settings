<?php

namespace Fnp\Settings\Enums;

enum ESettingType: int
{
    case String = 10;
    case Bool = 15;
    case Number = 20;
    case Array = 30;
    case Object = 40;
    case EncryptedString = 50;
}
