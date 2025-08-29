<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class ViaCepService
{
    public function lookup(string $cep): array
    {
        $cacheKey = "viacep:{$cep}";

        return Cache::remember($cacheKey, now()->addHours(12), function () use ($cep) {
            $base = rtrim(config('services.viacep.base_url'), '/');
            $url  = "{$base}/ws/{$cep}/json/";

            $response = Http::timeout(5)->acceptJson()->get($url);

            if ($response->successful()) {
                return $response->json(); // ViaCEP retorna {"erro": true} quando não encontra
            }

            if ($response->status() === 404) {
                return ['erro' => true];
            }

            $response->throw();
            return [];
        });
    }
}
