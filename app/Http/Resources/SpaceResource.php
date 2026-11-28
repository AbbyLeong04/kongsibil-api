<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class SpaceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $viewer = $request->user();
        $tenancy = $this->currentTenancy;

        // 隐私：住户看不到别人房间的租金
        $hidePrice = $viewer?->role === 'tenant'
            && $this->type === 'room'
            && (int) $tenancy?->tenant_id !== (int) $viewer->id;

        return [
            'id' => $this->id,
            'name' => $this->name,
            'type' => $this->type,
            'x' => $this->x,
            'y' => $this->y,
            'w' => $this->w,
            'h' => $this->h,
            'price' => $hidePrice ? null : $this->price,
            'shared_by' => $this->sharedBy->pluck('id'),
            'tenant' => $tenancy?->tenant?->only(['id', 'name']),
        ];
    }
}