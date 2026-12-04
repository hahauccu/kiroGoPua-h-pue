<?php

namespace App\Support\Deployment;

/**
 * Result of one production check (DEPL-REQ-004).
 */
enum CheckStatus: string
{
    case Pass = 'pass';
    case Warn = 'warn';
    case Fail = 'fail';
}
