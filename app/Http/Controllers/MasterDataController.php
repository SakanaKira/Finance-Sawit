<?php

namespace App\Http\Controllers;

use App\Models\MasterData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MasterDataController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $this->validatedData($request);
        $model = MasterData::CATEGORY_MODELS[$data['category']];
        $model::create($data);

        return back();
    }

    public function update(Request $request, MasterData $masterData): RedirectResponse
    {
        $masterData->update($this->validatedData($request, $masterData));

        return back();
    }

    public function destroy(MasterData $masterData): RedirectResponse
    {
        $masterData->delete();

        return back();
    }

    /** @return array<string, string> */
    private function validatedData(Request $request, ?MasterData $masterData = null): array
    {
        $request->merge(['name' => trim((string) $request->input('name'))]);
        $unique = Rule::unique('master_data', 'name')->where('category', $request->input('category'));
        if ($masterData) {
            $unique->ignore($masterData);
        }

        return $request->validate([
            'category' => ['required', 'string', Rule::in(MasterData::CATEGORIES)],
            'name' => ['required', 'string', 'max:255', $unique],
        ]);
    }
}
