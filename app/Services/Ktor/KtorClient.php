<?php

namespace App\Services\Ktor;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

final class KtorClient
{
    public function get(string $path, array $query = [], bool $collection = false): array
    {
        $url = rtrim(trim((string) config('services.ktor.url')), '/');
        $parts = parse_url($url);

        if (filter_var($url, FILTER_VALIDATE_URL) === false
            || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new KtorException(503, 'El catálogo estará disponible cuando se configure la conexión con EcoSuma.');
        }

        $request = Http::baseUrl($url)->acceptJson()->withoutRedirecting()
            ->connectTimeout(2)->timeout(5);

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $request->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }

        try {
            $response = $request->get($path, $query);
        } catch (ConnectionException) {
            throw new KtorException(503, 'La API de EcoSuma no respondió a tiempo o no está disponible. Intenta de nuevo.');
        }

        if ($response->notFound() && ! $collection) {
            throw new KtorException(404, 'Este elemento ya no está disponible en el catálogo.');
        }

        if (! $response->successful()) {
            throw new KtorException(502, 'La API de EcoSuma no pudo completar la consulta. Intenta de nuevo.');
        }

        if ($collection && $response->noContent()) {
            return [];
        }

        $payload = json_decode($response->body());

        if ($collection && is_array($payload)) {
            return $payload;
        }

        if (! $collection && $payload instanceof \stdClass) {
            return (array) $payload;
        }

        throw new KtorException(502, 'La API de EcoSuma devolvió una respuesta inesperada.');
    }
}
