<?php

namespace App\Support;

/** The role middleware each family route declares. */
final class Role
{
    /** Everyone signed in: stewards, adults and children. */
    public const ANYONE = 'role:steward,adult,child';

    /** Adults and stewards. */
    public const GROWN_UP = 'role:steward,adult';

    public const STEWARD = 'role:steward';
}
