<?php

namespace App\Services\Ktor;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

final class KtorClient
{
    public function get(string $path, array $query = [], bool $collection = false): array
    {
        $response = $this->send($this->client(), 'GET', $path, ['query' => $query]);
        if ($response->notFound() && ! $collection) {
            throw new KtorException(404, 'Este elemento ya no está disponible en el catálogo.');
        }
        if (! $response->successful()) {
            throw new KtorException(502, 'La API de EcoSuma no pudo completar la consulta. Intenta de nuevo.');
        }

        return $this->decode($response, $collection);
    }

    public function login(#[\SensitiveParameter] array $credentials): array
    {
        return $this->web('POST', '/api/auth/web/login', body: $credentials);
    }

    public function web(string $method, string $path, ?string $token = null, #[\SensitiveParameter] array|string|null $body = null,
        array $query = [], bool $collection = false, int|array $expected = 200): array
    {
        $request = $this->client(https: true);
        if ($token !== null) {
            $request->withToken($token);
        }
        $options = ['query' => $query];
        if (is_array($body)) {
            $options['json'] = $body;
        } elseif (is_string($body)) {
            $request->withBody($body, 'application/json');
        }

        $response = $this->send($request, $method, $path, $options);
        if (! in_array($response->status(), (array) $expected, true)) {
            $status = $response->status();
            if (in_array($status, [400, 401, 403, 404, 409, 422, 429], true)) {
                throw new KtorException($status, match ($status) {
                    401 => 'La sesión o las credenciales no son válidas.',
                    403 => 'La cuenta no tiene permiso para esta operación.',
                    404 => 'El recurso ya no está disponible.',
                    409 => 'El recurso cambió. Consulta su estado actual antes de continuar.',
                    429 => 'Hay demasiadas solicitudes. Intenta más tarde.',
                    default => 'EcoSuma rechazó los datos enviados. Verifica la información.',
                });
            }
            throw new KtorException(502, 'La API de EcoSuma no pudo confirmar la operación.');
        }

        $payload = $response->noContent() ? [] : $this->decode($response, $collection);
        if ($collection && array_filter($payload, static fn ($fila) => ! ($fila instanceof \stdClass))) {
            throw new KtorException(502, 'La API de EcoSuma devolvió una respuesta inesperada.');
        }

        return $payload;
    }

    public function listasWeb(array $consultas, #[\SensitiveParameter] string $token): array
    {
        if ($consultas === []) {
            return ['listas' => [], 'incompletas' => false];
        }
        $url = $this->url(https: true);
        $respuestas = Http::pool(function (Pool $pool) use ($consultas, $token, $url): array {
            $peticiones = [];
            foreach ($consultas as $nombre => [$ruta, $query]) {
                $peticiones[] = $this->configurar($pool->as((string) $nombre), $url)->withToken($token)->get($ruta, $query);
            }

            return $peticiones;
        }, concurrency: 6);

        $listas = [];
        $incompletas = false;
        foreach ($consultas as $nombre => $consulta) {
            $respuesta = $respuestas[$nombre] ?? null;
            if ($respuesta instanceof Response && $respuesta->unauthorized()) {
                throw new KtorException(401, 'La sesión terminó. Inicia sesión para continuar.');
            }
            if (! ($respuesta instanceof Response) || ! $respuesta->ok()) {
                $incompletas = true;
                continue;
            }

            try {
                $filas = $this->decode($respuesta, true);
                if (array_filter($filas, static fn ($fila) => ! ($fila instanceof \stdClass))) {
                    throw new KtorException(502, 'La API de EcoSuma devolvió una respuesta inesperada.');
                }
                $listas[$nombre] = $filas;
            } catch (KtorException) {
                $incompletas = true;
            }
        }

        return ['listas' => $listas, 'incompletas' => $incompletas];
    }

    private function client(bool $https = false): PendingRequest
    {
        return $this->configurar(Http::withOptions([]), $this->url($https));
    }

    private function url(bool $https): string
    {
        $url = rtrim(trim((string) config('services.ktor.url')), '/');
        $parts = parse_url($url);

        if (filter_var($url, FILTER_VALIDATE_URL) === false
            || ! in_array($parts['scheme'] ?? null, ($https || app()->isProduction()) ? ['https'] : ['http', 'https'], true)
            || isset($parts['user']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new KtorException(503, 'El catálogo estará disponible cuando se configure la conexión con EcoSuma.');
        }

        return $url;
    }

    private function configurar(PendingRequest $request, string $url): PendingRequest
    {
        $request->baseUrl($url)->acceptJson()->withoutRedirecting()->connectTimeout(2)->timeout(5);

        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $request->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }

        return $request;
    }

    private function send(PendingRequest $request, string $method, string $path, array $options): Response
    {
        try {
            return $request->send($method, $path, $options);
        } catch (ConnectionException) {
            throw new KtorException(503, 'La API de EcoSuma no respondió a tiempo o no está disponible. Intenta de nuevo.');
        }
    }

    private function decode(Response $response, bool $collection): array
    {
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
