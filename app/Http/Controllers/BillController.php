<?php

namespace App\Http\Controllers;

use App\Models\Bill;
use App\Models\House;
use App\Models\Utility;
use App\Services\BillCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BillController extends Controller
{
    /** POST /api/houses/{house}/bills/preview：只计算，不存进数据库 */
    public function preview(Request $request, House $house): JsonResponse
    {
        $this->authorizeOwner($request, $house);
        $data = $this->validateUtilities($request, withMonth: false);

        $results = BillCalculator::calculate($house, $data);

        return response()->json([
            'bills' => collect($results)->map(fn ($r) => [
                'tenant_name' => $r['tenancy']->tenant->name,
                'room_name' => $r['room']->name,
                'total' => $r['total'],
            ])->values(),
        ]);
    }

    /** POST /api/houses/{house}/bills：建立这个月所有住户的账单 */
    public function store(Request $request, House $house): JsonResponse
    {
        $this->authorizeOwner($request, $house);
        $data = $this->validateUtilities($request, withMonth: true);

        $alreadySent = Bill::where('house_id', $house->id)->where('month', $data['month'])->exists();
        if ($alreadySent) {
            throw ValidationException::withMessages(['month' => 'Bills for this month have already been sent.']);
        }

        $results = BillCalculator::calculate($house, $data);

        DB::transaction(function () use ($house, $data, $results) {
            Utility::create([
                'house_id' => $house->id,
                'month' => $data['month'],
                'tnb' => $data['tnb'],
                'water' => $data['water'],
                'wifi' => $data['wifi'],
            ]);

            foreach ($results as $r) {
                $bill = Bill::create([
                    'house_id' => $house->id,
                    'tenancy_id' => $r['tenancy']->id,
                    'month' => $data['month'],
                    'due_date' => $data['due_date'],
                    'total' => $r['total'],
                ]);
                $bill->items()->createMany($r['items']);
            }
        });

        return response()->json(['message' => count($results).' bills sent.'], 201);
    }

    /** GET /api/houses/{house}/bills?month=2026-11：房主看某个月的账单 */
    public function index(Request $request, House $house): JsonResponse
    {
        $this->authorizeOwner($request, $house);
        $request->validate(['month' => ['nullable', 'date_format:Y-m']]);
        $month = $request->query('month', now()->format('Y-m'));

        $bills = Bill::with(['tenancy.tenant', 'tenancy.room', 'items'])
            ->where('house_id', $house->id)
            ->where('month', $month)
            ->get();

        return response()->json([
            'month' => $month,
            'bills' => $bills->map(fn (Bill $b) => $this->present($b))->values(),
        ]);
    }

    /** GET /api/me/bills：住户看自己所有的账单，最新的在前面 */
    public function mine(Request $request): JsonResponse
    {
        $bills = Bill::with(['tenancy.tenant', 'tenancy.room', 'items'])
            ->whereHas('tenancy', fn ($q) => $q->where('tenant_id', $request->user()->id))
            ->orderByDesc('month')
            ->get();

        return response()->json([
            'bills' => $bills->map(fn (Bill $b) => $this->present($b))->values(),
        ]);
    }

    /**
     * PUT /api/bills/{bill}/status
     * 住户：unpaid → checking（"我已付款"）
     * 房主：改成 paid（确认收到）或 unpaid（其实没收到）
     */
    public function updateStatus(Request $request, Bill $bill): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate(['status' => ['required', 'in:unpaid,checking,paid']]);

        $isTenant = (int) $bill->tenancy->tenant_id === (int) $user->id;
        $isOwner = $user->owns($bill->house);

        $allowed = ($isTenant && $bill->status === 'unpaid' && $data['status'] === 'checking')
            || ($isOwner && $data['status'] !== 'checking');

        abort_unless($allowed, 403, 'You cannot change this bill to that status.');

        $bill->update([
            'status' => $data['status'],
            'paid_at' => $data['status'] === 'paid' ? now() : null,
        ]);

        return response()->json([
            'bill' => $this->present($bill->load(['tenancy.tenant', 'tenancy.room', 'items'])),
        ]);
    }

    // ---------- 共用的小方法 ----------

    private function authorizeOwner(Request $request, House $house): void
    {
        abort_unless($request->user()->owns($house), 403, 'Only the owner can manage bills.');
    }

    private function validateUtilities(Request $request, bool $withMonth): array
    {
        $money = ['required', 'numeric', 'min:0', 'max:99999', 'decimal:0,2'];
        $rules = ['tnb' => $money, 'water' => $money, 'wifi' => $money];

        if ($withMonth) {
            $rules['month'] = ['required', 'date_format:Y-m'];
            $rules['due_date'] = ['required', 'date', 'after_or_equal:today'];
        }

        return $request->validate($rules, [
            'due_date.after_or_equal' => 'Choose today or a later date.',
        ]);
    }

    private function present(Bill $bill): array
    {
        return [
            'id' => $bill->id,
            'month' => $bill->month,
            'due_date' => $bill->due_date->toDateString(),
            'total' => $bill->total,
            'status' => $bill->status,
            'paid_at' => $bill->paid_at?->toIso8601String(),
            'tenant' => $bill->tenancy->tenant->only(['id', 'name', 'phone']),
            'room_name' => $bill->tenancy->room->name,
            'items' => $bill->items->map->only(['category', 'label', 'amount'])->values(),
        ];
    }
}