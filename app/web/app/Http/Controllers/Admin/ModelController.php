<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\PredictionClient;

class ModelController extends Controller
{
    public function index(PredictionClient $client)
    {
        $card = $client->modelCard() ?? $this->localCard();

        return view('admin.model', ['card' => $card, 'online' => $client->health() !== null]);
    }

    /** Chart images produced by ml/train.py. */
    public function chart(string $name)
    {
        abort_unless(in_array($name, ['confusion_matrix', 'roc_curve', 'feature_importance'], true), 404);
        $path = base_path("../ml/artifacts/{$name}.png");
        abort_unless(is_file($path), 404);

        return response()->file($path, ['Cache-Control' => 'max-age=3600']);
    }

    private function localCard(): ?array
    {
        $path = base_path('../ml/artifacts/model_card.json');

        return is_file($path) ? json_decode(file_get_contents($path), true) : null;
    }
}
