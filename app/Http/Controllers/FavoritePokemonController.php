<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class FavoritePokemonController extends Controller
{
     public function favorite(Request $request){
        $keyword = strtolower($request->get('keyword', ''));
        $favorites = Favorite::where('pokemon_name', 'like', "%{$keyword}%")->get();
        return response()->json([
            'success' => true,
            'data' => $favorites
        ]);
    }

    public function favoriteAbilities(){
        $favorites = Favorite::all();
        $abilities = [];

        foreach ($favorites as $fav) {
            foreach ($fav->pokemon_data['abilities'] as $a) {
                $abilities[] = $a['ability']['name'];
            }
        }

        $abilities = array_unique($abilities);
        return response()->json(array_values($abilities));
    }

    public function byAbility($ability){
        $favorites = Favorite::all();
        $result = [];

        foreach ($favorites as $fav) {
            foreach ($fav->pokemon_data['abilities'] as $a) {
                if ($a['ability']['name'] === strtolower($ability)) {
                    $result[] = $fav;
                }
            }
        }

        return response()->json($result);
    }
    public function listbyability($ability){
        $ability = strtolower(trim($ability));
        $cacheKey = "pokemon_ability_{$ability}";
        $data = Cache::remember($cacheKey, now()->addHours(2), function () use ($ability) {
        
        $response = Http::get("https://pokeapi.co/api/v2/ability/{$ability}");

        if ($response->failed()) {
            return ['error' => 'Ability not found', 'results' => []];
        }

        $abilityData = $response->json();

        
        $pokemons = collect($abilityData['pokemon'])->map(function ($p) {

        $pokemonResponse = Http::get($p['pokemon']['url']);
            if ($pokemonResponse->ok()) {
                $pokemonDetail = $pokemonResponse->json();
                return [
                    'id' => $pokemonDetail['id'],
                    'name' => $pokemonDetail['name'],
                    'sprites' => $pokemonDetail['sprites']['front_default'] ?? null,
                    'types' => collect($pokemonDetail['types'])->pluck('type.name')->toArray(),
                ];
            }
            return null;
        })->filter()->values();

        return ['results' => $pokemons];
    });

    return response()->json($data);
}

public function abilityList(){
    $cacheKey = "abilities_list";

    $data = Cache::remember($cacheKey, now()->addHours(6), function () {
        $response = Http::get("https://pokeapi.co/api/v2/ability?limit=400");
        return $response->json();
    });

    return response()->json($data);
}

}
