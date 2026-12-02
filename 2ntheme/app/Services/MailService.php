<?php

namespace App\Services;

class MailService
{
    /**
     * Static flag to bypass the SMTP disabled check during test dispatches.
     *
     * @var bool
     */
    public static bool $bypassStatusCheck = false;
}
