<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvitationController extends Controller
{
    public function upsert(Request $request): JsonResponse
    {
        $data = $request->validate([
            'partner_a' => ['required', 'string', 'max:60'],
            'partner_b' => ['required', 'string', 'max:60'],
            'wedding_date' => ['nullable', 'date_format:Y-m-d'],
            'date_estimated' => ['sometimes', 'boolean'],
            'color_hex' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'footer' => ['nullable', 'string', 'max:60'],
            'locale' => ['nullable', 'in:en,pt'],
            'theme' => ['nullable', 'in:rose,burgundy,ivory,ruby'],
            'details' => ['nullable', 'array'],
            'details.schedule' => ['sometimes', 'array', 'max:8'],
            'details.schedule.*.time' => ['sometimes', 'string', 'max:10'],
            'details.schedule.*.label' => ['sometimes', 'string', 'max:40'],
            'details.venue' => ['sometimes', 'array'],
            'details.venue.name' => ['sometimes', 'string', 'max:80'],
            'details.venue.address' => ['sometimes', 'string', 'max:160'],
            'details.venue.maps_url' => ['sometimes', 'nullable', 'url', 'max:500', 'starts_with:https://'],
            'details.dress_code' => ['sometimes', 'string', 'max:200'],
            'details.gifts' => ['sometimes', 'string', 'max:200'],
            'details.rsvp_url' => ['sometimes', 'nullable', 'url', 'max:500', 'starts_with:https://'],
        ]);

        $invitation = Invitation::updateOrCreate(
            ['user_id' => $request->user()->id],
            $data,
        );

        return response()->json([
            'token' => $invitation->token,
            'url' => route('invitation.show', $invitation->token),
        ]);
    }
}
