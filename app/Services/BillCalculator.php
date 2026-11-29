<?php

namespace App\Services;

use App\Models\House;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BillCalculator
{
    /**
     * 计算每个住户这个月要付多少。
     *
     * 规则：
     * 1. 自己房间的月租
     * 2. 每个共用空间：费用 ÷ 共用这个空间、而且有人住的房间数（空房不分摊）
     * 3. 水电网：总额 ÷ 住户人数
     *
     * @param  array{tnb: float, water: float, wifi: float}  $utilities
     * @return array<int, array{room: \App\Models\Space, tenancy: \App\Models\Tenancy, items: array, total: float}>
     */
    public static function calculate(House $house, array $utilities): array
    {
        $house->load(['spaces.currentTenancy.tenant', 'spaces.sharedBy.currentTenancy']);

        $occupiedRooms = $house->spaces
            ->where('type', 'room')
            ->filter(fn ($room) => $room->currentTenancy !== null);

        $tenantCount = $occupiedRooms->count();

        if ($tenantCount === 0) {
            throw ValidationException::withMessages(['tenants' => 'There are no tenants to bill yet.']);
        }

        $sharedSpaces = $house->spaces->where('type', '!=', 'room');
        $utilityLabels = ['tnb' => 'TNB electricity', 'water' => 'Water', 'wifi' => 'Wi-Fi'];
        $results = [];

        foreach ($occupiedRooms as $room) {
            // 1. 房租
            $items = [[
                'category' => 'room',
                'label' => "{$room->name} rent",
                'amount' => round($room->price, 2),
            ]];

            // 2. 共用空间
            foreach ($sharedSpaces as $shared) {
                $payingRooms = $shared->sharedBy->filter(fn ($r) => $r->currentTenancy !== null);

                if ($shared->price <= 0 || ! $payingRooms->contains('id', $room->id)) {
                    continue; // 免费的空间，或这间房没有用到
                }

                $n = $payingRooms->count();
                $items[] = [
                    'category' => 'shared',
                    'label' => "{$shared->name} ({$n} ".Str::plural('room', $n).')',
                    'amount' => round($shared->price / $n, 2),
                ];
            }

            // 3. 水电网
            foreach ($utilityLabels as $key => $label) {
                $amount = (float) ($utilities[$key] ?? 0);
                if ($amount <= 0) {
                    continue;
                }
                $items[] = [
                    'category' => 'utility',
                    'label' => "{$label} (split by {$tenantCount})",
                    'amount' => round($amount / $tenantCount, 2),
                ];
            }

            $results[] = [
                'room' => $room,
                'tenancy' => $room->currentTenancy,
                'items' => $items,
                'total' => round(array_sum(array_column($items, 'amount')), 2),
            ];
        }

        return $results;
    }
}