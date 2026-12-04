<?php

namespace EmailReputationAPI\Reputation\Enums;

enum DomainType: string
{
    case Disposable = 'disposable';
    case Abusive = 'abusive';
    case Personal = 'personal';
    case Business = 'business';
    case Government = 'government';
    case Education = 'education';
    case Unknown = 'unknown';
}
