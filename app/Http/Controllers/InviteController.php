<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Models\Invite;
use App\Models\Space;
use App\Models\Tenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class InviteController extends Controller
{
    /** POST /api/houses/{house}/invites：房主为空房产生邀请码 */
    public function store(Request $request, House $house): JsonResponse
    {
        abort_unless($request->user()->owns($house), 403, 'Only the owner can invite tenants.');

        $data = $request->validate([
            'room_id' => [
                'required', 'integer',
                Rule::exists('spaces', 'id')->where('house_id', $house->id)->where('type', 'room'),
            ],
            'move_in' => ['required', 'date', 'after_or_equal:today'],
        ], [
            'room_id.required' => 'Choose a room.',
            'move_in.after_or_equal' => 'Choose today or a later date.',
        ]);

        $room = Space::find($data['room_id']);

        if ($room->currentTenancy()->exists()) {
            throw ValidationException::withMessages(['room_id' => 'This room already has a tenant.']);
        }

        // 一间房同时只有一个有效的邀请码：旧的还没用过的先删掉
        Invite::where('room_id', $room->id)->whereNull('used_at')->delete();

        $invite = Invite::create([
            'house_id' => $house->id,
            'room_id' => $room->id,
            'code' => $this->newCode($house->name),
            'move_in' => $data['move_in'],
            'expires_at' => now()->addDays(7),
        ]);

        return response()->json(['invite' => $this->present($invite)], 201);
    }

    /** GET /api/invites/{code}：住户加入前先预览（房屋、房间、租金） */
    public function show(string $code): JsonResponse
    {
        return response()->json(['invite' => $this->present($this->findValid($code))]);
    }

    /** POST /api/invites/join：住户用邀请码加入房间 */
    public function join(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'tenant', 403, 'Only tenants can join a house.');

        if ($user->currentTenancy()->exists()) {
            throw ValidationException::withMessages(['code' => 'You already live in a house.']);
        }

        $data = $request->validate(['code' => ['required', 'string']]);
        $invite = $this->findValid($data['code']);

        if ($invite->room->currentTenancy()->exists()) {
            throw ValidationException::withMessages(['code' => 'This room already has a tenant.']);
        }

        DB::transaction(function () use ($user, $invite) {
            Tenancy::create([
                'room_id' => $invite->room_id,
                'tenant_id' => $user->id,
                'move_in' => $invite->move_in,
            ]);
            $invite->update(['used_at' => now()]);
        });

        return response()->json(['house_id' => (int) $invite->house_id]);
    }

    // ---------- 共用的小方法 ----------

    private function findValid(string $code): Invite
    {
        $invite = Invite::with(['house', 'room'])
            ->where('code', strtoupper(trim($code)))
            ->first();

        if (! $invite || $invite->used_at || $invite->expires_at->isPast()) {
            throw ValidationException::withMessages(['code' => 'This code is not valid or has expired.']);
        }

        return $invite;
    }

    /** "Rumah Taman Seri" → "RTS-4821" */
    private function newCode(string $houseName): string
    {
        $letters = collect(preg_split('/\s+/', strtoupper($houseName)))
            ->map(fn ($word) => preg_replace('/[^A-Z]/', '', $word))
            ->filter()
            ->map(fn ($word) => $word[0])
            ->take(3)
            ->implode('');
        $letters = str_pad($letters, 3, 'X');

        do {
            $code = $letters.'-'.random_int(1000, 9999);
        } while (Invite::where('code', $code)->exists());

        return $code;
    }

    private function present(Invite $invite): array
    {
        return [
            'code' => $invite->code,
            'house_name' => $invite->house->name,
            'room_name' => $invite->room->name,
            'rent' => (float) $invite->room->price,
            'move_in' => $invite->move_in->toDateString(),
            'expires_at' => $invite->expires_at->toIso8601String(),
        ];
    }
}