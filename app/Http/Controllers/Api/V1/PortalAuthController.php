<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ClientPortalAccess;
use App\Support\Portal\PortalAccessGuard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class PortalAuthController extends Controller
{
    public function store(Request $request, PortalAccessGuard $guard): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $access = ClientPortalAccess::findForPortalLogin($data['email'], $data['password']);

        if ($access === null) {
            throw ValidationException::withMessages(['email' => ['As credenciais informadas não conferem.']]);
        }

        $reason = $guard->denialReason($access);

        if ($reason !== null) {
            return response()->json(['message' => $guard->message($access, $reason)], Response::HTTP_FORBIDDEN);
        }

        $token = $access->createToken(
            $data['device_name'] ?? 'portal-api',
            ['portal'],
            now()->addMinutes((int) config('docflow.portal_api.token_minutes')),
        );

        return response()->json([
            'data' => [
                'token' => $token->plainTextToken,
                'token_type' => 'Bearer',
                'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            ],
        ]);
    }

    public function destroy(Request $request): Response
    {
        $request->user()->currentAccessToken()?->delete();

        return response()->noContent();
    }
}
