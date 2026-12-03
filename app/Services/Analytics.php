<?php

namespace App\Services;

use App\Enums\AnalyticKey;
use App\Models\Analytic;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Throwable;

/**
 * Único punto de escritura de analíticas. Un fallo al registrar nunca
 * interrumpe la petición del cliente: se reporta y se sigue.
 */
class Analytics
{
    public const VISITOR_COOKIE = 'visitor_id';

    private const VISITOR_MINUTES = 60 * 24 * 90;

    public function track(
        AnalyticKey $key,
        ?Product $product = null,
        ?Order $order = null,
        array $properties = [],
        ?int $userId = null,
        bool $anonymous = false,
    ): void {
        try {
            Analytic::create([
                ...$this->context($userId, $anonymous),
                'key' => $key,
                'product_id' => $product?->getKey(),
                'order_id' => $order?->getKey(),
                'properties' => $properties ?: null,
            ]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * Registra en una sola consulta los productos mostrados en un listado.
     *
     * @param  iterable<Product>  $products
     */
    public function impressions(iterable $products): void
    {
        try {
            $context = $this->context();
            $rows = [];

            foreach ($products as $product) {
                $rows[] = [
                    ...$context,
                    'key' => AnalyticKey::ProductImpression->value,
                    'product_id' => $product->getKey(),
                ];
            }

            if ($rows !== []) {
                Analytic::insert($rows);
            }
        } catch (Throwable $e) {
            report($e);
        }
    }

    /**
     * $anonymous: eventos que no pertenecen a quien hace la petición (p. ej. un
     * administrador), para no mezclar su identificador de visitante.
     */
    private function context(?int $userId = null, bool $anonymous = false): array
    {
        $request = request();

        return [
            'visitor_id' => $anonymous ? null : $this->visitorId(),
            'user_id' => $anonymous ? $userId : ($userId ?? auth()->id()),
            'path' => Str::limit('/'.ltrim($request->path(), '/'), 250, ''),
            'created_at' => now(),
        ];
    }

    /**
     * Identificador seudónimo en cookie propia: permite unir los pasos de antes
     * y después de iniciar sesión.
     */
    private function visitorId(): string
    {
        $request = request();
        $id = $request->attributes->get(self::VISITOR_COOKIE) ?? $request->cookie(self::VISITOR_COOKIE);

        if (! is_string($id) || ! Str::isUuid($id)) {
            $id = (string) Str::uuid();
            Cookie::queue(self::VISITOR_COOKIE, $id, self::VISITOR_MINUTES);
        }

        $request->attributes->set(self::VISITOR_COOKIE, $id);

        return $id;
    }
}
