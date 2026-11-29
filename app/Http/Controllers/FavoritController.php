<?php

namespace App\Http\Controllers;

use App\Models\Favorit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FavoritController extends Controller
{
    public function daftar(Request $request): JsonResponse
    {
        $ids = Favorit::where('user_id', $request->user()->id)->pluck('unit_id');

        return response()->json(['ids' => $ids]);
    }

    public function simpan(Request $request): JsonResponse
    {
        $tervalidasi = $request->validate([
            'unit_id' => ['required', 'integer', 'exists:unit,id'],
            'aktif' => ['required', 'boolean'],
        ]);

        $query = Favorit::where('user_id', $request->user()->id)->where('unit_id', $tervalidasi['unit_id']);

        if ($tervalidasi['aktif']) {
            Favorit::firstOrCreate(['user_id' => $request->user()->id, 'unit_id' => $tervalidasi['unit_id']]);
        } else {
            $query->delete();
        }

        return response()->json(['ok' => true]);
    }

    public function sinkron(Request $request): JsonResponse
    {
        $tervalidasi = $request->validate([
            'ids' => ['present', 'array'],
            'ids.*' => ['integer', 'exists:unit,id'],
        ]);

        $user = $request->user();
        $serverIds = Favorit::where('user_id', $user->id)->pluck('unit_id')->all();
        $gabungan = array_values(array_unique(array_merge($serverIds, $tervalidasi['ids'])));

        Favorit::where('user_id', $user->id)->whereNotIn('unit_id', $gabungan)->delete();
        foreach ($gabungan as $id) {
            Favorit::firstOrCreate(['user_id' => $user->id, 'unit_id' => $id]);
        }

        return response()->json(['ids' => $gabungan]);
    }
}
