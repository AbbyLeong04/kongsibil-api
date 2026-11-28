<?php

namespace App\Http\Controllers;

use App\Http\Resources\SpaceResource;
use App\Models\House;
use App\Models\Space;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class SpaceController extends Controller
{
    /** POST /api/houses/{house}/spaces：新增空间 */
    public function store(Request $request, House $house): JsonResponse
    {
        $this->authorizeOwner($request, $house);
        $data = $this->validateSpace($request, $house);

        $space = DB::transaction(function () use ($house, $data) {
            $space = $house->spaces()->create(Arr::except($data, 'shared_by'));
            $space->sharedBy()->sync($this->sharedIds($data));

            return $space;
        });

        return response()->json(['space' => $this->present($space)], 201);
    }

    /** PUT /api/spaces/{space}：修改名称、类型、位置、价格、共用房间 */
    public function update(Request $request, Space $space): JsonResponse
    {
        $this->authorizeOwner($request, $space->house);
        $data = $this->validateSpace($request, $space->house, $space);

        DB::transaction(function () use ($space, $data) {
            $space->update(Arr::except($data, 'shared_by'));
            $space->sharedBy()->sync($this->sharedIds($data));
        });

        return response()->json(['space' => $this->present($space)]);
    }

    /** DELETE /api/spaces/{space} */
    public function destroy(Request $request, Space $space): Response
    {
        $this->authorizeOwner($request, $space->house);

        if ($space->currentTenancy()->exists()) {
            throw ValidationException::withMessages([
                'space' => 'This room has a tenant. Move the tenant out before deleting it.',
            ]);
        }

        $space->delete(); // space_shares 里的相关资料会因为 cascadeOnDelete 一起删除

        return response()->noContent();
    }

    // ---------- 共用的小方法 ----------

    private function authorizeOwner(Request $request, House $house): void
    {
        abort_unless($request->user()->owns($house), 403, 'Only the owner can change this house.');
    }

    private function sharedIds(array $data): array
    {
        return $data['type'] === 'room' ? [] : ($data['shared_by'] ?? []);
    }

    private function present(Space $space): SpaceResource
    {
        return new SpaceResource($space->load(['sharedBy', 'currentTenancy.tenant']));
    }

    private function validateSpace(Request $request, House $house, ?Space $space = null): array
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:40',
                Rule::unique('spaces')->where('house_id', $house->id)->ignore($space?->id),
            ],
            'type' => ['required', 'in:room,bathroom,common'],
            'x' => ['required', 'numeric', 'min:0', 'max:10'],
            'y' => ['required', 'numeric', 'min:0', 'max:10'],
            'w' => ['required', 'numeric', 'min:0.5', 'max:10'],
            'h' => ['required', 'numeric', 'min:0.5', 'max:10'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999', 'decimal:0,2'],
            'shared_by' => ['array', 'required_unless:type,room'],
            'shared_by.*' => [
                'integer',
                Rule::exists('spaces', 'id')->where('house_id', $house->id)->where('type', 'room'),
            ],
        ], [
            'name.unique' => 'A space with this name already exists.',
            'shared_by.required_unless' => 'Choose at least one room.',
        ]);

        $gap = 0.001; // 小数计算的误差容许值

        // 规则 1：不能超出 10 × 10 网格
        if ($data['x'] + $data['w'] > 10 + $gap || $data['y'] + $data['h'] > 10 + $gap) {
            throw ValidationException::withMessages(['w' => 'The space must fit inside the 10 × 10 grid.']);
        }

        // 规则 2：不能和其他空间重叠
        $others = $house->spaces()->when($space, fn ($q) => $q->whereKeyNot($space->id))->get();

        foreach ($others as $other) {
            $overlaps = $data['x'] < $other->x + $other->w - $gap
                && $other->x < $data['x'] + $data['w'] - $gap
                && $data['y'] < $other->y + $other->h - $gap
                && $other->y < $data['y'] + $data['h'] - $gap;

            if ($overlaps) {
                throw ValidationException::withMessages(['x' => "This space overlaps {$other->name}."]);
            }
        }

        return $data;
    }
}