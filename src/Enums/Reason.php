<?php

namespace EmailReputationAPI\Reputation\Enums;

enum Reason: string
{
    case InvalidSyntax = 'invalid_syntax';
    case DisposableDomain = 'disposable_domain';
    case AbusiveDomain = 'abusive_domain';
    case ReportedDomain = 'reported_domain';
    case UnknownTld = 'unknown_tld';
}
