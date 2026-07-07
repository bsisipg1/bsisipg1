<?php

namespace App\Http\Controllers\App;

use App\Http\Controllers\Controller;
use App\Services\PsgcLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PhilippineLocationController extends Controller
{
    public function provinces(PsgcLocationService $psgc): JsonResponse
    {
        return response()->json([
            'data' => $psgc->provinces(),
        ]);
    }

    public function places(string $provinceCode, PsgcLocationService $psgc): JsonResponse
    {
        return response()->json([
            'data' => $psgc->citiesAndMunicipalities($provinceCode),
        ]);
    }

    public function barangays(Request $request, string $placeCode, PsgcLocationService $psgc): JsonResponse
    {
        $validated = $request->validate([
            'type' => ['nullable', 'string', 'max:50'],
        ]);

        return response()->json([
            'data' => $psgc->barangays($placeCode, $validated['type'] ?? null),
        ]);
    }

    public function search(Request $request, PsgcLocationService $psgc): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        return response()->json([
            'data' => $psgc->search($validated['q']),
        ]);
    }
}
