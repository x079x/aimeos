<?php
namespace App\Exceptions;

/** Carries per-field Arabic validation messages out of a multi-step operation. */
class MawkebFieldErrors extends \RuntimeException
{
    public function __construct(public array $errors)
    {
        parent::__construct('validation');
    }
}
