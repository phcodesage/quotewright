<?php

namespace App\Http\Controllers\Api;

use App\Models\User;
use App\Services\DemoWorkspace;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

class SessionController
{
    public function show(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->describe($request->user())]);
    }

    public function startDemo(Request $request, DemoWorkspace $demo): JsonResponse
    {
        $user = $demo->create();

        Auth::login($user);
        $request->session()->regenerate();

        return response()->json(['data' => $this->describe($user)], 201);
    }

    public function destroy(Request $request): Response
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->noContent();
    }

    private function describe(User $user): array
    {
        $business = $user->business;

        return [
            'name' => $user->name,
            'business' => [
                'name' => $business->name,
                'trade' => $business->trade,
                'timezone' => $business->timezone,
                'gst_basis_points' => (int) $business->gst_basis_points,
                'today' => $business->today()->toDateString(),
            ],
        ];
    }
}
