<?php

namespace App\Http\Controllers\Dompet;

use App\Domain\Dompet\Models\WalletTransaction;
use App\Domain\Dompet\Services\WalletService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    public function __construct(private readonly WalletService $dompet) {}

    public function index(Request $request): JsonResponse
    {
        $input = $request->validate(['page' => ['sometimes', 'integer', 'min:1']]);

        return response()->json($this->dompet->tampil($input['page'] ?? 1));
    }

    public function store(Request $request): JsonResponse
    {
        $request->merge(['idempotency_key' => $request->header('Idempotency-Key') ?? (string) Str::uuid()]);
        $input = $request->validate([
            'idempotency_key' => ['required', 'string', 'max:100'],
            'jenis' => ['required', 'in:masuk,keluar'],
            'nominal' => ['required', 'integer', 'min:1', 'max:9999999999999'],
            'keterangan' => ['required', 'string', 'max:255'],
            'tanggal' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:today'],
        ], [
            'nominal.*' => 'Masukkan nominal rupiah bulat lebih dari nol, maksimal 13 digit.',
            'keterangan.*' => 'Isi keterangan maksimal 255 karakter.',
            'tanggal.*' => 'Pilih tanggal transaksi yang valid hingga hari ini.',
        ]);

        $transaksi = WalletTransaction::firstOrCreate([
            'user_id' => $request->user()->id,
            'idempotency_key' => $input['idempotency_key'],
        ], [
            'jenis' => $input['jenis'],
            'nominal' => $input['nominal'],
            'keterangan' => $input['keterangan'],
            'waktu_transaksi' => $input['tanggal'].' '.now()->toTimeString(),
        ]);

        if ($transaksi->jenis !== $input['jenis'] || $transaksi->nominal !== (int) $input['nominal']
            || $transaksi->keterangan !== $input['keterangan'] || $transaksi->waktu_transaksi->toDateString() !== $input['tanggal']) {
            return response()->json(['message' => 'Data transaksi berbeda. Periksa riwayat sebelum menyimpan kembali.'], 409);
        }

        return response()->json($this->dompet->tampil(), $transaksi->wasRecentlyCreated ? 201 : 200);
    }
}
