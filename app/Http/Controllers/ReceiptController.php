<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreReceiptRequest;
use App\Models\Receipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReceiptController extends Controller
{
    public function store(StoreReceiptRequest $request): RedirectResponse
    {
        $this->saveReceipt($request, new Receipt);

        return back();
    }

    public function update(StoreReceiptRequest $request, Receipt $receipt): RedirectResponse
    {
        $this->saveReceipt($request, $receipt);

        return back();
    }

    public function destroy(Receipt $receipt): RedirectResponse
    {
        DB::transaction(function () use ($receipt) {
            Receipt::query()->lockForUpdate()->get(['id']);
            $receipt->delete();
            $this->validateStock();
        });

        return back();
    }

    public function recordFinance(Receipt $receipt): RedirectResponse
    {
        abort_unless(in_array($receipt->type, ['Pemasukan', 'Pengeluaran', 'Pembelian', 'Kasbon'], true), 422);
        $receipt->update(['financial_recorded' => true]);

        return back();
    }

    public function removeFinance(Receipt $receipt): RedirectResponse
    {
        $receipt->update(['financial_recorded' => false]);

        return back();
    }

    public function image(Receipt $receipt): StreamedResponse
    {
        abort_unless($receipt->image_path && Storage::disk('local')->exists($receipt->image_path), 404);

        return Storage::disk('local')->response($receipt->image_path);
    }

    private function saveReceipt(StoreReceiptRequest $request, Receipt $receipt): void
    {
        $data = $request->safe()->except(['photo', 'source']);
        if (! empty($data['ocr_lines']) && (in_array($data['type'], ['Pemasukan', 'Pengeluaran', 'Kasbon', 'Panen', 'Tanggungan'], true)
            || ($data['type'] === 'Pembelian' && ! $request->boolean('has_goods', true)))) {
            $data['amount'] = array_sum(array_column($data['ocr_lines'], 'amount'));
        }
        $data['amount'] = (int) ($data['amount'] ?? 0);
        $account = Receipt::FINANCE_ACCOUNTS[$data['type']] ?? null;
        $data['financial_recorded'] = $account !== null || ($data['financial_recorded'] ?? false);
        $data['account_code'] = $account;
        $data['paid'] = in_array($data['type'], ['Pembelian', 'Kasbon'], true) ? ($data['paid'] ?? true) : true;
        $data['has_goods'] = in_array($data['type'], ['Persediaan', 'Kasbon Barang'], true) || ($data['type'] === 'Pembelian' && $request->boolean('has_goods', true));
        $items = $data['has_goods'] ? ($data['items'] ?? null) : null;
        if ($data['type'] === 'Kasbon Barang' && $items) {
            $items = array_map(fn (array $item) => [...$item, 'unit' => $item['unit'] ?? 'unit'], $items);
        }
        $data['items'] = $items;
        $data['item'] = $items[0]['name'] ?? null;
        $data['quantity'] = $data['type'] === 'Panen' ? ($data['quantity'] ?? null) : null;
        $data['unit'] = trim($data['unit'] ?? '') ?: null;
        $data['block'] = $data['block'] ?? null;
        $data['movement'] = $data['type'] === 'Persediaan' ? $data['movement'] : null;
        if ($data['type'] === 'Pembelian' && $data['has_goods']) {
            $data['amount'] = array_sum(array_column($items, 'subtotal'));
        }
        if ($data['type'] === 'Persediaan') {
            $data['amount'] = 0;
        }
        if ($data['type'] === 'Kasbon Barang') {
            $data['amount'] = array_sum(array_column($items ?? [], 'subtotal'));
        }

        if ($request->hasFile('photo')) {
            $data['image_path'] = $request->file('photo')->store('receipts', 'local');
        }

        DB::transaction(function () use ($receipt, $data, $account) {
            Receipt::query()->lockForUpdate()->get(['id']);
            if ($account !== null && (! $receipt->finance_number || $receipt->account_code !== $account || $receipt->date?->format('Y-m-d') !== $data['date'])) {
                $data['finance_number'] = $this->nextFinanceNumber($account, $data['date']);
            } elseif ($account === null) {
                $data['finance_number'] = null;
            }
            if (! $receipt->exists) {
                $receiptCode = Receipt::RECEIPT_CODES[$data['type']] ?? null;
                $data['number'] = $receiptCode !== null
                    ? $this->nextReceiptNumber($receiptCode, $data['date'])
                    : 'NT-'.Str::ulid();
            }
            $receipt->fill($data)->save();
            $this->validateStock();
        });
    }

    private function nextFinanceNumber(string $account, string $date): string
    {
        $prefix = $account.'-'.str_replace('-', '', $date).'-';
        $numbers = Receipt::query()->where('finance_number', 'like', $prefix.'%')->pluck('finance_number');
        $sequence = $numbers->map(fn (string $number) => (int) substr($number, strlen($prefix)))->max() ?? 0;

        return $prefix.str_pad((string) ($sequence + 1), 3, '0', STR_PAD_LEFT);
    }

    private function nextReceiptNumber(string $code, string $date): string
    {
        $prefix = $code.'-'.str_replace('-', '', $date).'-';
        $numbers = Receipt::query()->where('number', 'like', $prefix.'%')->pluck('number');
        $sequence = $numbers->map(fn (string $number) => (int) substr($number, strlen($prefix)))->max() ?? 0;

        return $prefix.str_pad((string) ($sequence + 1), 3, '0', STR_PAD_LEFT);
    }

    private function validateStock(): void
    {
        $balances = [];
        foreach (Receipt::query()->whereIn('type', ['Pembelian', 'Persediaan'])->get() as $receipt) {
            if (! $receipt->has_goods) {
                continue;
            }
            foreach ($receipt->stockLines() as $line) {
                $key = mb_strtolower(trim($line['name'])).'|'.mb_strtolower(trim($line['unit']));
                $sign = $receipt->type === 'Pembelian' || $receipt->movement === 'in' ? 1 : -1;
                $balances[$key] = ($balances[$key] ?? 0) + $sign * (float) $line['quantity'];
            }
        }

        foreach ($balances as $balance) {
            if ($balance < -0.00001) {
                throw ValidationException::withMessages(['quantity' => 'Stok tidak mencukupi untuk perubahan ini.']);
            }
        }
    }
}
