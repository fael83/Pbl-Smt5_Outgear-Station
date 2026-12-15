<?php

namespace App\Http\Controllers;

use App\Models\Pembayaran;
use App\Services\MidtransService;
use App\Services\PembayaranService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Menerima HTTP Notification dari Midtrans (atur URL-nya di dashboard sandbox:
 * Settings > Configuration > Payment Notification URL).
 */
class MidtransWebhookController extends Controller
{
    public function __invoke(Request $request, MidtransService $midtrans, PembayaranService $layanan): JsonResponse
    {
        $data = $request->all();

        if (! $midtrans->signatureValid($data)) {
            // Jangan pernah mencatat signature_key atau Server Key; cukup petunjuk penyebabnya.
            Log::warning('Midtrans webhook: signature tidak valid (cek MIDTRANS_SERVER_KEY dan MIDTRANS_IS_PRODUCTION)', [
                'order_id' => $data['order_id'] ?? null,
                'status_code' => $data['status_code'] ?? null,
                'transaction_status' => $data['transaction_status'] ?? null,
                'ip' => $request->ip(),
            ]);

            return response()->json(['message' => 'Signature tidak valid'], 403);
        }

        $orderId = (string) ($data['order_id'] ?? '');

        $pembayaran = Pembayaran::query()->where('transaction_id', $orderId)->first();

        // Pelanggan sempat "ganti metode" (order baru dibuat), tapi order lamanya malah dibayar:
        // kenali lewat awalan kode booking, hanya untuk pembayaran yang BERHASIL.
        if ($pembayaran === null
            && in_array($data['transaction_status'] ?? '', ['settlement', 'capture'], true)
            && preg_match('/^(ORD-\d{8}-[A-Z0-9]+)-DP/', $orderId, $m)) {
            $pembayaran = Pembayaran::query()
                ->where('transaction_id', 'like', $m[1].'-DP%')
                ->where('status_transaksi', 'pending')
                ->first();
        }

        // Order tak dikenal (mis. tombol "Test notification" Midtrans): balas 200 agar tidak diulang.
        if ($pembayaran === null) {
            Log::info('Midtrans webhook: order tidak dikenal, diabaikan', ['order_id' => $orderId]);

            return response()->json(['message' => 'OK']);
        }

        try {
            $layanan->terapkanDariMidtrans($pembayaran, $data);
        } catch (\Throwable $e) {
            Log::error('Midtrans webhook: gagal menerapkan status', [
                'order_id' => $orderId,
                'transaction_status' => $data['transaction_status'] ?? null,
                'payment_type' => $data['payment_type'] ?? null,
                'jenis' => $e::class,
                'pesan' => $e->getMessage(),
            ]);

            // 500 supaya Midtrans mengulang notifikasi setelah masalahnya diperbaiki.
            return response()->json(['message' => 'Gagal memproses'], 500);
        }

        return response()->json(['message' => 'OK']);
    }
}
