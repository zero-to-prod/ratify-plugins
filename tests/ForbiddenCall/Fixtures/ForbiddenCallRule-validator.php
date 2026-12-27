<?php

namespace Fixtures\ForbiddenCallRule;

use Illuminate\Contracts\Validation\Factory;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Support\Facades\Validator;

function validates(array $input, Factory $Factory, ValidatorContract $ValidatorContract, \Illuminate\Contracts\Translation\Translator $Translator): void
{
    Validator::make($input, []); // report
    \Validator::make($input, []); // report
    validator($input, []); // report
    validator()->make($input, []); // report
    $Factory->make($input, []); // report
    validator(...); // report
    Validator::make(...); // report
    new \Illuminate\Validation\Factory($Translator);
    $ValidatorContract->fails();
}
