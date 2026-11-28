<?php

namespace App\Http\Controllers;

use App\Http\Resources\HouseResource;
use App\Models\House;
use App\Models\Space;
use App\Support\HouseTemplates;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HouseController extends Controller
{
    /** POST /api/houses：从模板建立房屋 */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->role === 'owner', 403, 'Only house owners can create a house.');

        if ($user->houses()->exists()) {
            throw ValidationException::withMessages(['name' => 'You already have a house.']);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
            'template' => ['required', 'in:blank,3r1b,4r2b'],
        ]);

        $house = DB::transaction(function () use ($user, $data) {
            $house = $user->houses()->create([
                'name' => $data['name'],
                'address' => $data['address'] ?? null,
            ]);

            $template = HouseTemplates::get($data['template']);
            $ids = []; // 空间名称 => 新建立的 id

            foreach ($template['spaces'] as [$name, $type, $x, $y, $w, $h]) {
                $space = $house->spaces()->create([
                    'name' => $name, 'type' => $type,
                    'x' => $x, 'y' => $y, 'w' => $w, 'h' => $h,
                    'price' => 0,
                ]);
                $ids[$name] = $space->id;
            }

            foreach ($template['shares'] as $sharedName => $roomNames) {
                $roomIds = array_map(fn ($room) => $ids[$room], $roomNames);
                Space::find($ids[$sharedName])->sharedBy()->sync($roomIds);
            }

            return $house;
        });

        return response()->json(['house' => $this->present($house)], 201);
    }

    /** GET /api/houses/{house}：房屋和所有空间（房主和住户都能看） */
    public function show(Request $request, House $house): JsonResponse
    {
        abort_unless($request->user()->currentHouseId() === $house->id, 403, 'This is not your house.');

        return response()->json(['house' => $this->present($house)]);
    }

    /** PUT /api/houses/{house}：改名称或地址 */
    public function update(Request $request, House $house): JsonResponse
    {
        abort_unless($request->user()->owns($house), 403, 'Only the owner can change this house.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'address' => ['nullable', 'string', 'max:255'],
        ]);

        $house->update($data);

        return response()->json(['house' => $this->present($house)]);
    }

    private function present(House $house): HouseResource
    {
        // 一次载入所有关系，避免每个空间各查一次数据库
        $house->load(['spaces.sharedBy', 'spaces.currentTenancy.tenant']);

        return new HouseResource($house);
    }
}