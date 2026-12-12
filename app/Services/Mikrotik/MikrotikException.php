<?php

namespace App\Services\Mikrotik;

/** Router unreachable, login refused or a command rejected; the message is shown to the user. */
class MikrotikException extends \RuntimeException
{
}
