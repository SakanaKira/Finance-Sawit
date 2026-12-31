<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReadReceiptOcrRequest;
use App\Services\InferHubReceiptReader;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use RuntimeException;

class ReceiptOcrController extends Controller
{
    public function __invoke(ReadReceiptOcrRequest $request, InferHubReceiptReader $reader): JsonResponse
    {
        if (! config('services.inferhub.key')) {
            return response()->json(['message' => 'InferHub belum dikonfigurasi. Isi INFERHUB_API_KEY di server.'], 503);
        }

        try {
            return response()->json($reader->read($request->file('photo'), $request->file('full_photo')));
        } catch (ConnectionException) {
            return response()->json(['message' => 'Koneksi ke InferHub gagal. Periksa penggunaan sebelum mencoba lagi.'], 502);
        } catch (RuntimeException $exception) {
            return response()->json(['message' => $exception->getMessage()], 502);
        }
    }
}
