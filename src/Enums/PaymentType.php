<?php

namespace Luisalbertomurciasolivella\Payments\Enums;

enum PaymentType: string
{
    case API = 'api';
    case REDIRECT = 'redirect';
    case ALTERNATIVE = 'alternative';
}

