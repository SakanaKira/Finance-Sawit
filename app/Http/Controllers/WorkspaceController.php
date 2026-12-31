<?php

namespace App\Http\Controllers;

use App\Models\Receipt;
use App\Models\MasterData;
use Illuminate\Database\Eloquent\Collection;
use Inertia\Inertia;
use Inertia\Response;

class WorkspaceController extends Controller
{
    public function __invoke(string $section = 'dashboard'): Response
    {
        $receipts = Receipt::query()->orderByDesc('date')->orderByDesc('id')->get();

        return Inertia::render('Workspace', [
            'section' => $section,
            'receipts' => $receipts,
            'masterData' => MasterData::query()->orderBy('category')->orderBy('name')->get(),
            'summary' => $this->summarize($receipts),
            'inferHubConfigured' => (bool) config('services.inferhub.key'),
        ]);
    }

    /** @return array<string, mixed> */
    private function summarize(Collection $receipts): array
    {
        $cashIn = 0;
        $cashOut = 0;
        $stock = [];
        $monthly = [];
        foreach ($receipts as $receipt) {
            $income = $receipt->financial_recorded && $receipt->paid && $receipt->type === 'Pemasukan' ? $receipt->amount : 0;
            $expense = $receipt->financial_recorded && $receipt->paid && in_array($receipt->type, ['Pengeluaran', 'Pembelian', 'Kasbon', 'Tanggungan', 'Panen', 'Kasbon Barang'], true) ? $receipt->amount : 0;
            $cashIn += $income;
            $cashOut += $expense;
            $month = $receipt->date->format('Y-m');
            $monthly[$month] ??= ['income' => 0, 'expense' => 0, 'kasbon' => 0];
            $monthly[$month]['income'] += $income;
            $monthly[$month]['expense'] += $expense;
            $monthly[$month]['kasbon'] += $receipt->type === 'Kasbon' ? $receipt->amount : 0;

            if ($receipt->has_goods && in_array($receipt->type, ['Pembelian', 'Persediaan'], true)) {
                foreach ($receipt->stockLines() as $line) {
                    $key = mb_strtolower(trim($line['name'])).'|'.mb_strtolower(trim($line['unit']));
                    $stock[$key] ??= ['item' => $line['name'], 'unit' => $line['unit'], 'quantity' => 0];
                    $direction = $receipt->type === 'Pembelian' || $receipt->movement === 'in' ? 1 : -1;
                    $stock[$key]['quantity'] += $direction * (float) $line['quantity'];
                }
            }
        }

        return ['cashIn' => $cashIn, 'cashOut' => $cashOut, 'stock' => array_values($stock), 'monthly' => $monthly];
    }
}
