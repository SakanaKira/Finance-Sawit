<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

class InferHubReceiptReader
{
    /** @return array<string, mixed> */
    public function read(UploadedFile $photo, ?UploadedFile $fullPhoto = null): array
    {
        $image = $this->imageDataUrl($photo);
        $prompt = 'Baca seluruh isi foto nota Indonesia. Nota bisa berupa tabel, daftar tulisan tangan bebas, kuitansi, atau satu keterangan dengan nominal. Garis tabel tidak diperlukan. '
            .'Ambil setiap pengeluaran atau item sesuai urutan baca. Jika ada tabel, gunakan kolom JUMLAH sebagai nominal. Jika hanya satu transaksi tanpa rincian, gunakan keterangan dan nominal transaksi sebagai satu item. '
            .'Untuk setiap item ambil keterangan, nominal sebagai integer rupiah, dan catatan jika ada tulisan meragukan. '
            .'Abaikan total sebagai item jika sudah ada rincian, serta tanda tangan dan sisa. Jangan menebak kata atau digit yang tidak terbaca. '
            .'Ambil tanggal nota dalam format YYYY-MM-DD, nama pihak atau toko sebagai party, dan ringkasan keperluan sebagai description. '
            .'Jika metadata tidak terbaca gunakan null. Jika ada dua gambar, gambar pertama adalah area pilihan dan gambar kedua nota lengkap untuk metadata. '
            .'Kembalikan JSON saja dengan format {"date":null,"party":null,"description":null,"items":[{"description":"keterangan","amount":500000,"note":""}]}. '
            .'Satu item dapat terdiri dari beberapa baris nama lalu qty x harga satuan = jumlah. Gabungkan baris tersebut. '
            .'Isi amount dengan jumlah harga baris setelah perkalian, bukan harga satuan. Sertakan quantity sebagai angka dan unit seperti pcs, kg atau sak jika tertulis. Jika tidak terbaca gunakan null. '
            .'Catat diskon terpisah pada note item terkait dan jangan mengurangi amount item dengan diskon. '
            .'Gunakan null untuk description atau amount yang tidak terbaca.';

        $contentParts = [
            ['type' => 'text', 'text' => $prompt],
            ['type' => 'image_url', 'image_url' => ['url' => $image]],
        ];
        if ($fullPhoto) {
            $contentParts[] = ['type' => 'image_url', 'image_url' => [
                'url' => $this->imageDataUrl($fullPhoto),
            ]];
        }

        $response = Http::withToken(config('services.inferhub.key'))
            ->connectTimeout(10)
            ->timeout(120)
            ->post('https://api.inferhub.dev/v1/chat/completions', [
                'model' => config('services.inferhub.model'),
                'max_tokens' => 4000,
                'messages' => [['role' => 'user', 'content' => $contentParts]],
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
            $data['items'] = array_map(function ($item): array {
                if (! is_array($item)) {
                    return ['description' => null, 'amount' => null, 'note' => 'Baris belum terbaca.'];
                }

                $amount = $this->rupiahAmount($item['amount'] ?? $item['nominal'] ?? null);

                return [
                    'description' => $item['description'] ?? $item['keterangan'] ?? null,
                    'amount' => $amount,
                    'note' => $item['note'] ?? $item['catatan'] ?? '',
                    'quantity' => $item['quantity'] ?? null,
                    'unit' => $item['unit'] ?? null,
                ];
            }, $data['items']);
        }
        $validator = Validator::make(is_array($data) ? $data : [], [
            'type' => ['nullable', 'in:Pemasukan,Pengeluaran,Kasbon,Pembelian'],
            'party' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:255'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['nullable', 'string', 'max:255'],
            'items.*.amount' => ['nullable', 'integer', 'min:0', 'max:9999999999'],
            'items.*.note' => ['nullable', 'string', 'max:255'],
            'items.*.quantity' => ['nullable', 'numeric', 'gt:0', 'max:999999999999'],
            'items.*.unit' => ['nullable', 'string', 'max:32'],
        ]);
        if ($validator->fails()) {
            throw new RuntimeException('Format hasil InferHub belum sesuai atau isi nota belum terbaca. Periksa foto sebelum mencoba lagi.');
        }

        return [...$validator->validated(), 'cost' => $response->json('usage.cost')];
    }

    private function imageDataUrl(UploadedFile $photo): string
    {
        $bytes = $photo->get();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new RuntimeException('Format foto tidak didukung. Gunakan JPG, PNG, atau WebP.');
        }

        return 'data:'.$mime.';base64,'.base64_encode($bytes);
    }

    private function rupiahAmount(mixed $value): ?int
    {
        if (is_int($value) || is_float($value)) {
            return $value >= 0 && $value <= 9999999999 && floor($value) === (float) $value ? (int) $value : null;
        }
        if (! is_string($value)) {
            return null;
        }

        $value = preg_replace('/^Rp\.?\s*/i', '', trim($value));
        if (! preg_match('/^\d+(?:[.,]\d{3})*(?:[.,]00)?$/', $value)) {
            return null;
        }
        $value = preg_replace('/[.,]00$/', '', $value);
        $amount = (int) preg_replace('/[.,]/', '', $value);

        return $amount <= 9999999999 ? $amount : null;
    }
}
