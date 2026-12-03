<?php

namespace EmailReputationAPI\Reputation\Enums;

enum Verdict: string
{
    /** Let the signup through. */
    case Allow = 'allow';

    /** Turn the signup away. */
    case Block = 'block';

    /** Suspicious but unconfirmed: hold it, add friction, or watch it. */
    case Review = 'review';
}
