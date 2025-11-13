<?php

namespace App\Http\Controllers;

use App\Models\Favorite;
use Exception;
use Illuminate\Http\Request;
use PokePHP\PokeApi;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PokemonController extends Controller
{
    protected $api;

    public function __construct()
    {
        $this->api = new PokeApi();
    }
public function pokemonlist(Request $request)
{
    $limit = $request->input('limit', 20);
    $offset = $request->input('offset', 0);
    $search = $request->input('search');

    
    if ($search) {
        $search = strtolower(trim($search));

        $cacheKey = "pokemon_search_{$search}";
        $data = Cache::remember($cacheKey, now()->addHours(2), function () use ($search) {
            $response = Http::get("https://pokeapi.co/api/v2/pokemon/{$search}");

            if ($response->failed()) {
                return ['results' => []];
            }

            $pokemon = $response->json();
            return [
                'results' => [[
                    'name' => $pokemon['name'],
                    'url' => "https://pokeapi.co/api/v2/pokemon/{$pokemon['id']}/",
                ]],
            ];
        });

        return response()->json($data);
    }

    $cacheKey = "pokemons_{$limit}_{$offset}";
    $data = Cache::remember($cacheKey, now()->addHours(2), function () use ($limit, $offset) {
        $response = $this->api->resourceList('pokemon', $limit, $offset);
        return json_decode($response, true);
    });

    return response()->json($data);
}
    public function showpokemon($name)
    {
       $cacheKey = "pokemon_{$name}";

        try {
            if (Cache::has($cacheKey)) {
                $cached = Cache::get($cacheKey);
                if (!is_array($cached)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Pokémon not found '
                    ], 404);
                }

                return response()->json([
                    'success' => true,
                    'data' => $cached
                ]);
            }

            $api = new PokeApi();
            $response = $api->pokemon($name);

            if (trim($response) === 'An error has occured.')
             {
                return response()->json([
                    'success' => false,
                    'message' => 'Pokémon not found '
                ], 404);
            }

            $decoded = json_decode($response, true);

            if (!is_array($decoded) || isset($decoded['detail'])) {
                return response()->json([
                    'success' => false,
                    'message' => 'Pokémon not found.'
                ], 404);
            }

            Cache::put($cacheKey, $decoded, now()->addHours(2));

            return response()->json([
                'success' => true,
                'data' => $decoded
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error connecting to Pokémon API.',
                'error' => $e->getMessage()
            ], 500);
        }
    }
    public function favoritepokemon(Request $request)
    {
        $request->validate(['pokemon_name' => 'required|string']);
        DB::beginTransaction();
        $name = strtolower($request->pokemon_name);

        if (Favorite::where('pokemon_name', $name)->exists()) {
            return response()->json(['message' => 'Already in favorites'], 400);
        }

        $pokemon = Cache::remember("pokemon_{$name}", now()->addHours(2), function () use ($name) {
            $response = $this->api->pokemon($name);
            return json_decode($response, true);
        });

        if (isset($pokemon['detail'])) {
            return response()->json([
                'message' => 'Pokémon not found'
            ], 404);
        }

        $fav = Favorite::create([
            'pokemon_name' => $name,
            'pokemon_data' => $pokemon,
        ]);
        DB::commit();
        return response()->json([
            'message' => 'Pokémon added to favorites',
            'favorite' => $fav
        ]);
    }
    
}
