<?php

namespace App\Http\Controllers\ExpenseReports;

use App\Http\Controllers\Controller;
use App\Models\ExpenseReport;
use App\Models\Supplier;
use App\Models\TypeDocument;
use App\Services\InvoiceOcrService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ExtractExpenseReportItemController extends Controller
{
    public function __invoke(Request $request, ExpenseReport $expenseReport, InvoiceOcrService $ocrService)
    {
        $user = Auth::user();

        if ($expenseReport->team_id !== $user->team_id) {
            abort(403);
        }

        if ($expenseReport->status !== 'borrador') {
            return response()->json([
                'message' => 'Solo se pueden leer comprobantes en rendiciones en borrador.',
            ], 422);
        }

        $validated = $request->validate([
            'receipt' => 'required|file|mimes:jpg,jpeg,png|max:5120',
        ]);

        try {
            $extracted = $ocrService->extractFromImage($validated['receipt']);

            return response()->json([
                'data' => [
                    'date' => $this->validDate($extracted['date']),
                    'supplier_id' => $this->findSupplierId($extracted, $user->team_id),
                    'supplier_name' => $extracted['supplier_name'],
                    'type_document_id' => $this->findTypeDocumentId($extracted),
                    'document_number' => $extracted['document_number'],
                    'product_name' => $extracted['product_name'],
                    'description' => $extracted['description'],
                    'amount' => $extracted['amount'],
                ],
            ]);
        } catch (\Throwable $exception) {
            Log::error('No se pudo leer comprobante de rendición', [
                'expense_report_id' => $expenseReport->id,
                'team_id' => $user->team_id,
                'error' => $exception->getMessage(),
            ]);

            return response()->json([
                'message' => 'No se pudo leer el comprobante. Verifica la imagen y la configuración de OpenAI e inténtalo nuevamente.',
            ], 500);
        }
    }

    private function validDate(?string $date): ?string
    {
        if (!$date) {
            return null;
        }

        $parsed = \DateTime::createFromFormat('!Y-m-d', $date);
        return $parsed && $parsed->format('Y-m-d') === $date ? $date : null;
    }

    private function findSupplierId(array $extracted, int $teamId): ?int
    {
        $suppliers = Supplier::where('team_id', $teamId)->get(['id', 'name', 'rut']);
        $taxId = $extracted['supplier_tax_id'];

        if ($taxId) {
            $supplier = $suppliers->first(function ($candidate) use ($taxId) {
                $candidateTaxId = strtolower(preg_replace('/[^0-9kK]/', '', $candidate->rut ?? ''));
                return $candidateTaxId !== '' && $candidateTaxId === $taxId;
            });

            if ($supplier) {
                return $supplier->id;
            }
        }

        if (!$extracted['supplier_name']) {
            return null;
        }

        $supplierName = Str::lower(Str::ascii($extracted['supplier_name']));
        $matches = $suppliers->filter(function ($candidate) use ($supplierName) {
            $candidateName = Str::lower(trim(Str::ascii($candidate->name ?? '')));
            return $candidateName !== '' && $candidateName === $supplierName;
        });

        return $matches->count() === 1 ? $matches->first()->id : null;
    }

    private function findTypeDocumentId(array $extracted): ?int
    {
        $code = $extracted['document_type_code'];
        if ($code) {
            $typeDocument = TypeDocument::where('code', $code)->first();
            if ($typeDocument) {
                return $typeDocument->id;
            }
        }

        $typeName = Str::lower(Str::ascii($extracted['document_type'] ?? ''));
        if (!$typeName) {
            return null;
        }

        $typeDocuments = TypeDocument::all(['id', 'name']);
        $exactMatch = $typeDocuments->first(
            fn($candidate) => Str::lower(Str::ascii($candidate->name)) === $typeName
        );

        if ($exactMatch) {
            return $exactMatch->id;
        }

        $aliases = [
            'factura exenta' => ['factura exenta', 'factura no afecta'],
            'factura' => ['factura', 'factura electronica', 'factura afecta'],
            'boleta' => ['boleta', 'boleta electronica', 'boleta de venta'],
            'nota credito' => ['nota credito', 'nota de credito'],
            'nota debito' => ['nota debito', 'nota de debito'],
        ];

        foreach ($aliases as $key => $names) {
            if (!in_array($typeName, $names, true)) {
                continue;
            }

            $matchedName = $typeDocuments->first(
                fn($candidate) => Str::lower(Str::ascii($candidate->name)) === $key
            );

            if ($matchedName) {
                return $matchedName->id;
            }
        }

        return null;
    }
}
