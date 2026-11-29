<?php

namespace App\Http\Controllers;

use App\Models\House;
use App\Models\Invite;
use App\Models\Space;
use App\Models\Tenancy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TenantController extends Controller
{
    /** GET /api/houses/{house}/tenants：每间房和它的住户（或空房 + 等待中的邀请码） */
    public function index(Request $request, House $house): JsonResponse
    {
        abort_unless($request->user()->owns($house), 403, 'Only the owner can see the tenant list.');

        $rooms = $house->spaces()
            ->where('type', 'room')
            ->with('currentTenancy.tenant')
            ->orderBy('name')
            ->get();

        $pendingInvites = Invite::where('house_id', $house->id)
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->get()
            ->keyBy('room_id');

        $result = $rooms->map(function (Space $room) use ($pendingInvites) {
            $tenancy = $room->currentTenancy;

            return [
                'room_id' => $room->id,
                'room_name' => $room->name,
                'rent' => $room->price,
                'tenancy' => $tenancy ? [
                    'id' => $tenancy->id,
                    'move_in' => $tenancy->move_in->toDateString(),
                    'tenant' => $tenancy->tenant->only(['id', 'name', 'email', 'phone']),
                ] : null,
                'invite_code' => $pendingInvites->get($room->id)?->code,
                'latest_bill' => ($bill = $tenancy?->bills()->orderByDesc('month')->first())
                    ? ['id' => $bill->id, 'month' => $bill->month, 'total' => $bill->total, 'status' => $bill->status]
                    : null,
            ];
        });

        return response()->json(['rooms' => $result->values()]);
    }

    /** DELETE /api/tenancies/{tenancy}：住户搬走 */
    public function destroy(Request $request, Tenancy $tenancy): Response
    {
        abort_unless($request->user()->owns($tenancy->room->house), 403, 'Only the owner can move a tenant out.');

        // 不真的删除租约，只记下搬走日期，旧账单才找得到当时住的人
        $tenancy->update(['move_out' => now()->toDateString()]);

        return response()->noContent();
    }
}