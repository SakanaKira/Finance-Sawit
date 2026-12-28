<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class InferHubReceiptReader
{
    /** @return array<string, mixed> */
    public function read(UploadedFile $photo): array
    {
        $image = 'data:'.$photo->getMimeType().';base64,'.base64_encode($photo->get());
        $prompt = 'Baca hanya baris item pada tabel foto nota Indonesia sesuai urutan. '
            .'Untuk setiap baris ambil keterangan, nominal dari kolom JUMLAH sebagai integer rupiah, dan catatan jika ada tulisan meragukan. '
            .'Abaikan judul, total, tanda tangan dan sisa. Jangan menebak kata atau digit yang tidak terbaca. '
            .'Kembalikan JSON saja dengan format {"items":[{"description":"keterangan","amount":500000,"note":""}]}. '
            .'Jika jumlah kuantitas terlihat, sertakan quantity sebagai angka, jika tidak gunakan null. '
            .'Gunakan null untuk description atau amount yang tidak terbaca. Jangan sertakan jenis nota, tanggal, atau pihak.';

        $response = Http::withToken(config('services.inferhub.key'))
            ->connectTimeout(10)
            ->timeout(120)
            ->post('https://api.inferhub.dev/v1/chat/completions', [
                'model' => config('services.inferhub.model'),
                'max_tokens' => 4000,
                'messages' => [['role' => 'user', 'content' => [
                    ['type' => 'text', 'text' => $prompt],
                    ['type' => 'image_url', 'image_url' => ['url' => $image]],
                ]]],
            ]);

        if (! $response->successful()) {
            $message = match ($response->status()) {
                401, 403 => 'InferHub menolak API key atau akses model. Periksa konfigurasi key dan model.',
                402 => 'Saldo InferHub tidak mencukupi.',
                404 => 'Model InferHub tidak ditemukan. Periksa INFERHUB_OCR_MODEL.',
                422 => 'Batas pengeluaran atau harga InferHub tercapai. Periksa pengaturan key.',
                429 => 'InferHub sedang membatasi permintaan. Coba lagi setelah beberapa saat.',
                default => 'InferHub belum dapat membaca foto. Periksa status layanan sebelum mencoba lagi.',
            };
            throw new RuntimeException($message);
        }

        $content = $response->json('choices.0.message.content');
        if (! is_string($content)) {
            throw new RuntimeException('InferHub tidak mengembalikan teks hasil pembacaan.');
        }
        $content = trim($content);
        if (str_starts_with($content, '```')) {
            $content = preg_replace('/^```(?:json)?\s*|\s*```$/i', '', $content);
        }
        $data = json_decode($content, true);
        if (! is_array($data)) {
            $start = strpos($content, '{');
            $end = strrpos($content, '}');
            if ($start !== false && $end !== false && $end > $start) {
                $data = json_decode(substr($content, $start, $end - $start + 1), true);
            }
        }
        if (is_array($data) && isset($data['items']) && is_array($data['items'])) {
            $data = ['items' => array_map(function ($item): array {
                if (! is_array($item)) {
                    return ['description' => null, 'amount' => null, 'note' => 'Baris belum terbaca.'];
                }

                $amount = $item['amount'] ?? $item['nominal'] ?? null;
                if (is_string($amount) && preg_match('/^(?:Rp\.?\s*)?\d{1,3}(?:[.,]\d{3})+$/i', trim($amount))) {
                    $amount = (int) preg_replace('/\D/', '', $amount);
                }

                return [
                    'description' => $item['description'] ?? $item['keterangan'] ?? null,
                    'amount' => $amount,
                    'note' => $item['note'] ?? $item['catatan'] ?? '',
                    'quantity' => $item['quantity'] ?? null,
                ];
            }, $data['items'])];
        }
        $validator = Validator::make(is_array($data) ? $data : [], [
            'type' => ['nullable', 'in:Pemasukan,Pengeluaran,Kasbon,Pembelian'],
            'party' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.amount' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'numeric', 'gt:0', 'max:999999999999'],
        ]);
        if ($validator->fails()) {
            throw new RuntimeException('Format hasil InferHub belum sesuai atau tabel tidak terbaca. Periksa foto sebelum mencoba lagi.');
        }

        return [...$validator->validated(), 'cost' => $response->json('usage.cost')];
    }
}
