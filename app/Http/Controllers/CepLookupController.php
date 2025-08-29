<?php

namespace App\Http\Controllers;

use App\Services\ViaCepService;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CepLookupController extends Controller
{
    public function __construct(private ViaCepService $viaCep) {}

    public function __invoke(Request $request, string $cep): JsonResponse
    {
        validator(['cep' => $cep], [
            'cep' => ['required', 'regex:/^\d{8}$/'],
        ])->validate();

        try {
            $data = $this->viaCep->lookup($cep);

            if (($data['erro'] ?? false) === true) {
                return response()->json(['message' => 'CEP não encontrado.'], 404);
            }

            return response()->json([
                'data' => [
                    'cep'        => $data['cep'] ?? preg_replace('/(\d{5})(\d{3})/', '$1-$2', $cep),
                    'logradouro' => $data['logradouro'] ?? null,
                    'bairro'     => $data['bairro'] ?? null,
                    'cidade'     => $data['localidade'] ?? null,
                    'uf'         => $data['uf'] ?? null,
                ],
            ], 200);

        } catch (ConnectionException $e) {
            report($e);
            return response()->json(['message' => 'Serviço externo indisponível.'], 503);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Erro interno.'], 500);
        }
    }
    public function multiple(Request $request): JsonResponse
{
    $ceps = $request->input('ceps'); // espera um array de CEPs

    if (!is_array($ceps) || empty($ceps)) {
        return response()->json(['message' => 'Informe um array de CEPs.'], 422);
    }

    $results = [];

    foreach ($ceps as $cep) {
        // validação de cada CEP
        if (!preg_match('/^\d{8}$/', $cep)) {
            $results[$cep] = ['erro' => 'CEP inválido'];
            continue;
        }

        try {
            $data = $this->viaCep->lookup($cep);

            if (($data['erro'] ?? false) === true) {
                $results[$cep] = ['erro' => 'CEP não encontrado'];
            } else {
                $results[$cep] = [
                    'cep'        => $data['cep'] ?? $cep,
                    'logradouro' => $data['logradouro'] ?? null,
                    'bairro'     => $data['bairro'] ?? null,
                    'cidade'     => $data['localidade'] ?? null,
                    'uf'         => $data['uf'] ?? null,
                ];
            }
        } catch (\Throwable $e) {
            $results[$cep] = ['erro' => 'Erro interno'];
        }
    }

    return response()->json(['results' => $results], 200);
    }
}
