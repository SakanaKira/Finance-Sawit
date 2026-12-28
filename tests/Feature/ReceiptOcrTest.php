<?php

namespace Tests\Feature;

use App\Models\Receipt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ReceiptOcrTest extends TestCase
{
    use RefreshDatabase;

    public function test_inferhub_returns_receipt_lines_without_saving_a_receipt(): void
    {
        config(['services.inferhub.key' => 'test-key', 'services.inferhub.model' => 'mistral-5-flash']);
        Http::fake(['api.inferhub.dev/*' => Http::response([
            'choices' => [['message' => ['content' => json_encode([
                'type' => 'Pengeluaran', 'party' => null, 'date' => null,
                'items' => [['description' => 'Upah panen', 'amount' => 1200000, 'note' => '']],
            ])]]],
            'usage' => ['cost' => 0.001],
        ])]);

        $this->post(route('receipt-ocr.read'), ['photo' => UploadedFile::fake()->image('nota.png')], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonPath('items.0.description', 'Upah panen')
            ->assertJsonPath('items.0.amount', 1200000)->assertJsonPath('cost', 0.001);
        Http::assertSent(fn ($request) => $request->url() === 'https://api.inferhub.dev/v1/chat/completions'
            && $request['model'] === 'mistral-5-flash' && $request['messages'][0]['content'][1]['type'] === 'image_url');
        $this->assertDatabaseCount('receipts', 0);
    }

    public function test_inferhub_is_not_called_without_configuration(): void
    {
        config(['services.inferhub.key' => null]);
        Http::fake();

        $this->post(route('receipt-ocr.read'), ['photo' => UploadedFile::fake()->image('nota.png')], ['Accept' => 'application/json'])
            ->assertServiceUnavailable();
        Http::assertNothingSent();
    }

    public function test_invalid_inferhub_response_is_reported(): void
    {
        config(['services.inferhub.key' => 'test-key']);
        Http::fake(['api.inferhub.dev/*' => Http::response(['choices' => [['message' => ['content' => 'invalid']]]])]);

        $this->post(route('receipt-ocr.read'), ['photo' => UploadedFile::fake()->image('nota.png')], ['Accept' => 'application/json'])
            ->assertStatus(502);
        Http::assertSentCount(1);
    }

    public function test_receipt_stores_ocr_lines_and_sums_their_amounts(): void
    {
        $this->post(route('receipts.store'), [
            'date' => '2026-12-25', 'type' => 'Pengeluaran', 'party' => 'Kebun', 'description' => 'Nota pengeluaran', 'amount' => 1,
            'ocr_lines' => [
                ['description' => 'Upah panen', 'amount' => 1200000, 'note' => ''],
                ['description' => 'Konsumsi panen', 'amount' => 382000, 'note' => ''],
            ],
        ])->assertSessionHasNoErrors();

        $receipt = Receipt::firstOrFail();
        $this->assertSame(1582000, $receipt->amount);
        $this->assertSame('Upah panen', $receipt->ocr_lines[0]['description']);
    }
}
