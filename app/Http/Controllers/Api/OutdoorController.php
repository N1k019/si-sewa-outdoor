<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Outdoor\LayananSewa;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class OutdoorController extends Controller
{
    public function __construct(private readonly LayananSewa $layanan) {}

    public function equipment(): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'message' => 'Daftar alat outdoor berhasil diambil.', 'data' => $this->layanan->daftarPeralatan()]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'data' => null], 500);
        }
    }

    public function rentals(): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'message' => 'Daftar transaksi sewa berhasil diambil.', 'data' => $this->layanan->daftarTransaksi()]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'data' => null], 500);
        }
    }

    public function storeRental(Request $request): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'message' => 'Transaksi sewa berhasil dibuat.', 'data' => $this->layanan->buatSewa($request->all())], 201);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'data' => null], 422);
        }
    }

    public function returnRental(Request $request, int $id): JsonResponse
    {
        try {
            return response()->json(['success' => true, 'message' => 'Pengembalian alat berhasil diproses.', 'data' => $this->layanan->prosesPengembalian($id, $request->all())]);
        } catch (Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage(), 'data' => null], 404);
        }
    }
}
