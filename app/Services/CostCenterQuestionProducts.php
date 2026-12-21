<?php

namespace App\Services;

use App\Models\Product;
use App\Support\CostCenterFindings;

/**
 * Reconoce a qué productos se refiere la pregunta del productor (ej. "Dormex") para que el análisis
 * incluya su detalle completo aunque no figure entre las diferencias relevantes. Un mismo producto puede
 * estar registrado con varios nombres e ids, por eso también se incluyen los que comparten ingrediente activo.
 */
class CostCenterQuestionProducts
{
    private const STOPWORDS = [
        'analiza', 'analizar', 'incidencia', 'calibre', 'calibres', 'cuartel', 'cuarteles', 'mayor', 'menor',
        'mejor', 'peor', 'productos', 'producto', 'agroquimicos', 'agroquimico', 'fertilizantes', 'fertilizante',
        'aplicaciones', 'aplicacion', 'cual', 'cuales', 'como', 'donde', 'cuando', 'porque', 'para', 'tiene',
        'tienen', 'estan', 'esta', 'esos', 'esas', 'este', 'esta', 'entre', 'sobre', 'desde', 'hasta', 'cada',
        'dime', 'quiero', 'saber', 'efecto', 'relacion', 'costo', 'costos', 'kilos', 'hectarea', 'rendimiento',
        'produccion', 'cosecha', 'fecha', 'fechas', 'dosis', 'mojamiento', 'solo', 'otros', 'otro', 'usado',
        'usaron', 'aplicaron', 'aplico', 'diferencia', 'diferencias', 'explica', 'explicar', 'influye', 'influyo',
    ];

    /**
     * @return array{names: string[], terms: string[]} nombres normalizados de los productos mencionados
     *         (más los que comparten su ingrediente activo) y los términos de la pregunta que los identificaron
     */
    public function resolve(string $question, int $teamId): array
    {
        $tokens = collect(preg_split('/[^a-z0-9]+/', CostCenterFindings::normalize($question)))
            ->filter(fn($t) => strlen($t) >= 4 && !in_array($t, self::STOPWORDS, true))
            ->unique()
            ->values();

        if ($tokens->isEmpty()) {
            return ['names' => [], 'terms' => []];
        }

        $candidates = Product::where('team_id', $teamId)
            ->where(function ($query) use ($tokens) {
                foreach ($tokens as $token) {
                    $query->orWhere('name', 'like', "%{$token}%")->orWhere('active_ingredient', 'like', "%{$token}%");
                }
            })
            ->limit(300)
            ->get(['name', 'active_ingredient']);

        $names = $terms = $ingredients = [];
        foreach ($candidates as $product) {
            $words = array_merge(
                $this->words($product->name),
                $this->words((string) $product->active_ingredient)
            );
            // Coincidencia por palabra completa: "para" no debe encontrar "paraquat"
            $matched = $tokens->intersect($words);
            if ($matched->isEmpty()) {
                continue;
            }

            $terms = array_merge($terms, $matched->all());
            $names[] = CostCenterFindings::normalize($product->name);
            if (trim((string) $product->active_ingredient) !== '') {
                $ingredients[] = trim($product->active_ingredient);
            }
        }

        if ($ingredients) {
            $siblings = Product::where('team_id', $teamId)
                ->whereIn('active_ingredient', array_unique($ingredients))
                ->limit(300)
                ->pluck('name');
            foreach ($siblings as $name) {
                $names[] = CostCenterFindings::normalize($name);
            }
        }

        return [
            'names' => array_values(array_unique($names)),
            'terms' => array_values(array_unique($terms)),
        ];
    }

    private function words(string $value): array
    {
        return array_values(array_filter(preg_split('/[^a-z0-9]+/', CostCenterFindings::normalize($value))));
    }
}
