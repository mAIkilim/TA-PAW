<?php

namespace Tests\Support;

// Exercise the real HTTP middleware without its framework unit-test bypass.
class EnforcedCsrf extends \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken
{
    protected function runningUnitTests()
    {
        return false;
    }
}
