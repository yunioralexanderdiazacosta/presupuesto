<?php

namespace Tests\Unit;

use App\Services\InvoiceOcrService;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class InvoiceOcrImageTest extends TestCase
{
    private function image(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('factura.png', base64_decode(
            'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l9sAAAAASUVORK5CYII='
        ));
    }

    private function service(array $data, array &$history): InvoiceOcrService
    {
        config(['openai.api_key' => 'test-key']);
        $response = new Response(200, [], json_encode([
            'choices' => [['message' => ['content' => json_encode($data)]]],
        ]));
        $stack = HandlerStack::create(new MockHandler([$response]));
        $stack->push(Middleware::history($history));
        $client = new Client(['base_uri' => 'https://example.test/', 'handler' => $stack]);

        return new class($client) extends InvoiceOcrService {
            public function __construct(private Client $client) {}

            protected function makeHttpClient(): Client
            {
                return $this->client;
            }
        };
    }

    public function test_invoice_image_extracts_all_product_lines_with_invoice_contract(): void
    {
        $history = [];
        $service = $this->service([
            'invoice_number' => '123',
            'supplier_tax_id' => '12.345.678-K',
            'customer_tax_id' => '76.543.210-1',
            'payment_info' => ['type' => 'contado', 'term_days' => 0],
            'product_lines' => [
                ['name' => 'Producto Uno', 'quantity' => 2, 'unit_price' => 100],
                ['name' => 'Producto Dos', 'quantity' => 3, 'unit_price' => 200],
            ],
        ], $history);

        $result = $service->extractInvoiceFromImage($this->image());

        $this->assertSame('123', $result['invoice_number']);
        $this->assertSame('12345678k', $result['supplier_tax_id']);
        $this->assertSame('765432101', $result['customer_tax_id']);
        $this->assertCount(2, $result['product_lines']);
        $this->assertSame(2.0, $result['product_lines'][0]['quantity']);
        $this->assertSame(200.0, $result['product_lines'][1]['unit_price']);
        $this->assertStringContainsString('contado', $result['full_text']);

        $request = json_decode((string) $history[0]['request']->getBody(), true);
        $this->assertStringContainsString('TODAS las líneas', $request['messages'][1]['content'][0]['text']);
        $this->assertStringStartsWith('data:image/png;base64,', $request['messages'][1]['content'][1]['image_url']['url']);
    }

    public function test_undetected_payment_is_not_filled_as_credit_for_image(): void
    {
        $history = [];
        $service = $this->service(['product_lines' => []], $history);

        $result = $service->extractInvoiceFromImage($this->image());

        $this->assertSame('', $result['full_text']);
        $this->assertNull($result['document_type']);
    }

    public function test_expense_receipt_still_uses_single_concept_contract(): void
    {
        $history = [];
        $service = $this->service([
            'document_number' => '45',
            'product_name' => 'Repuesto',
            'amount' => 5000,
        ], $history);

        $result = $service->extractFromImage($this->image());

        $this->assertSame('45', $result['document_number']);
        $this->assertSame('Repuesto', $result['product_name']);
        $this->assertSame(5000.0, $result['amount']);
        $request = json_decode((string) $history[0]['request']->getBody(), true);
        $this->assertStringContainsString('un solo producto', $request['messages'][1]['content'][0]['text']);
    }
}
