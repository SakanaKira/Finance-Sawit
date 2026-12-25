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

    public function image(Receipt $receipt): StreamedResponse
    {
        abort_unless($receipt->image_path && Storage::disk('local')->exists($receipt->image_path), 404);

        return Storage::disk('local')->response($receipt->image_path);
    }

    private function saveReceipt(StoreReceiptRequest $request, Receipt $receipt): void
    {
        $data = $request->safe()->except('photo');
        $data['amount'] = (int) ($data['amount'] ?? 0);
        $data['paid'] = in_array($data['type'], ['Pembelian', 'Kasbon'], true) ? ($data['paid'] ?? true) : true;
        $data['item'] = in_array($data['type'], ['Pembelian', 'Persediaan'], true) ? trim($data['item']) : null;
        $data['quantity'] = in_array($data['type'], ['Pembelian', 'Persediaan', 'Panen'], true) ? $data['quantity'] : null;
        $data['unit'] = $data['quantity'] !== null ? trim($data['unit']) : null;
        $data['block'] = $data['type'] === 'Panen' ? $data['block'] : null;
        $data['movement'] = $data['type'] === 'Persediaan' ? $data['movement'] : null;

        if (! $receipt->exists) {
            $data['number'] = 'NT-'.Str::ulid();
        }

        if ($request->hasFile('photo')) {
            $data['image_path'] = $request->file('photo')->store('receipts', 'local');
        }

        DB::transaction(function () use ($receipt, $data) {
            Receipt::query()->lockForUpdate()->get(['id']);
            $receipt->fill($data)->save();
            $this->validateStock();
        });
    }

    private function validateStock(): void
    {
        $balances = [];
        foreach (Receipt::query()->whereIn('type', ['Pembelian', 'Persediaan'])->get() as $receipt) {
            $key = mb_strtolower(trim($receipt->item)).'|'.mb_strtolower(trim($receipt->unit));
            $sign = $receipt->type === 'Pembelian' || $receipt->movement === 'in' ? 1 : -1;
            $balances[$key] = ($balances[$key] ?? 0) + $sign * (float) $receipt->quantity;
        }

        foreach ($balances as $balance) {
            if ($balance < -0.00001) {
                throw ValidationException::withMessages(['quantity' => 'Stok tidak mencukupi untuk perubahan ini.']);
            }
        }
    }
}
