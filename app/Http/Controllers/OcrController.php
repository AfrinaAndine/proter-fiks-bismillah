<?php

namespace App\Http\Controllers;

use App\Exceptions\OcrException;
use App\Services\OcrTransactionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class OcrController extends Controller
{
    public function scan(Request $request, OcrTransactionService $service): JsonResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'document_type' => ['required', 'string', 'in:'.implode(',', OcrTransactionService::DOCUMENT_TYPES)],
        ]);

        try {
            $result = $service->scan($validated['file'], $validated['document_type']);

            return response()->json([
                'success' => true,
                'message' => 'Dokumen berhasil dipindai. Periksa kembali data sebelum menyimpan.',
                'result' => $result,
            ]);
        } catch (OcrException $exception) {
            return response()->json([
                'success' => false,
                'message' => $exception->getMessage(),
            ], $exception->httpStatus());
        } catch (Throwable $exception) {
            Log::error('OCR scan failed unexpectedly', ['exception' => $exception]);

            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses dokumen. Silakan coba lagi.',
            ], 500);
        }
    }
}
