<?php

namespace App\Http\Controllers;

use App\Support\LogContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

abstract class Controller
{

    protected function validateOrLog(Request $request, array $rules, string $action): array
    {
        try {
            return $request->validate($rules);
        } catch (ValidationException $e) {
            Log::warning('validation.failed', [
                'who' => LogContext::who(),
                'what' => "validation of the '{$action}' request",
                'why' => 'submitted input did not satisfy the validation rules',
                'failed_fields' => array_keys($e->errors()),
            ]);

            throw $e;
        }
    }
}
