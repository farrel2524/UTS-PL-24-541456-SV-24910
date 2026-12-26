<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\RunVerification;
use App\Models\Spddata;
use App\Support\LogContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RunVerificationController extends Controller
{
    /**
     * Store a verification or rejection for a speedrun record.
     */
    public function store(Request $request, Spddata $spddata)
    {
        $isRejected = $request->input('status') === 'rejected';

        $data = $this->validateOrLog($request, [
            'status' => ['required', 'string', Rule::in(['verified', 'rejected'])],
            'notes' => $isRejected
                ? ['required', 'string', 'min:5', 'max:1000']
                : ['nullable', 'string', 'max:1000'],
        ], 'create run verification');

        $runnerName = mb_strtolower(trim($spddata->Username));
        $reviewerName = mb_strtolower(trim((string) $request->user()->name));

        if ($runnerName === $reviewerName) {
            throw ValidationException::withMessages([
                'spddata' => ['You cannot verify your own speedrun.'],
            ]);
        }

        $alreadyExists = RunVerification::where('spddata_id', $spddata->id)
            ->where('user_id', $request->user()->id)
            ->exists();

        if ($alreadyExists) {
            return response()->json([
                'message' => 'You have already verified this speedrun.',
            ], 409);
        }

        $verification = RunVerification::create([
            'spddata_id' => $spddata->id,
            'user_id' => $request->user()->id,
            'status' => $data['status'],
            'notes' => $data['notes'] ?? null,
        ]);

        Log::info('run_verification.created', [
            'who' => LogContext::who($request->user()?->id),
            'what' => 'created a run verification record',
            'why' => 'an authenticated reviewer submitted a valid review',
            'spddata_id' => $spddata->id,
            'verification_id' => $verification->id,
            'status' => $verification->status,
        ]);

        return response()->json($verification, 201);
    }
}
