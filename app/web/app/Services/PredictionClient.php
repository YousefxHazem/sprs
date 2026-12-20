<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/** Talks to the Python prediction service. */
class PredictionClient
{
    private function http()
    {
        return Http::baseUrl(config('sprs.service_url'))
            ->timeout(config('sprs.service_timeout'))
            ->withHeaders(['X-API-Key' => config('sprs.service_key')])
            ->acceptJson();
    }

    /** @return array{model: string, results: array} */
    public function predict(array $records): array
    {
        try {
            $res = $this->http()->post('/predict', ['records' => $records]);
        } catch (ConnectionException $e) {
            throw new RuntimeException('The prediction service is not reachable at '.config('sprs.service_url').'.');
        }
        if ($res->status() === 401) {
            throw new RuntimeException('The prediction service rejected the API key. Check SPRS_API_KEY in both .env files.');
        }
        if (! $res->successful()) {
            throw new RuntimeException('The prediction service returned an error ('.$res->status().').');
        }

        return $res->json();
    }

    public function health(): ?array
    {
        try {
            $res = $this->http()->timeout(3)->get('/health');

            return $res->successful() ? $res->json() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function modelCard(): ?array
    {
        try {
            $res = $this->http()->timeout(5)->get('/model');

            return $res->successful() ? $res->json() : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
