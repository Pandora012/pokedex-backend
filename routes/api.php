<?php

use App\Http\Controllers\Controller;
use App\Http\Controllers\FavoritePokemonController;
use App\Http\Controllers\PokemonController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;


Route::get('/pokemons', [PokemonController::class, 'pokemonlist']);
Route::get('/pokemons/{name}', [PokemonController::class, 'showPokemon']);
Route::post('pokemons/favorite', [PokemonController::class, 'favoritepokemon'] );
Route::get('/pokemon/paporit',[FavoritePokemonController::class, 'favorite']);
Route::get('/pokemons/favorite/abilities',[FavoritePokemonController::class, 'favoriteAbilities']);
Route::get('/pokemons/ability/{ability}', [FavoritePokemonController::class, 'listbyability']);
Route::get('/pokemon/abilities', [FavoritePokemonController::class, 'abilityList']);
