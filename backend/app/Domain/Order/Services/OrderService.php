<?php

namespace App\Domain\Order\Services;

use App\Domain\Menu\Models\Menu;
use App\Domain\Order\Models\Order;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Semua aturan order ada di sini (FR-02 s.d. FR-06).
 * Pengendali hanya meneruskan.
 *
 * Uang dihitung dalam sen (bilangan bulat) supaya bebas galat pembulatan
 * desimal, lalu disimpan sebagai decimal(15,2) (keputusan T4).
 */
class OrderService
{
    /**
     * @param  array{tanggal?: string|null, kasir_id?: int|string|null}  $filter
     */
    public function paginate(array $filter, int $perPage = 15): LengthAwarePaginator
    {
        return Order::query()
            ->with('items')
            ->when($filter['tanggal'] ?? null, fn ($q, $tgl) => $q->whereDate('created_at', $tgl))
            ->when($filter['kasir_id'] ?? null, fn ($q, $id) => $q->where('kasir_id', $id))
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /**
     * Simpan order + pembayaran sekaligus. Bila $kunci (header Idempotency-Key)
     * sudah pernah dipakai oleh kasir yang sama, order yang sudah ada
     * dikembalikan, tidak dibuat ganda.
     *
     * @param  array<string, mixed>  $data  hasil validasi OrderRequest
     */
    public function simpan(User $kasir, array $data, ?string $kunci = null): Order
    {
        $kunci = $this->normalisasiKunci($kunci);

        if ($kunci === null) {
            return $this->buat($kasir, $data);
        }

        $lama = $this->cariIdempoten($kasir, $kunci);

        if ($lama) {
            return $lama;
        }

        $lockKey = 'order-idempotency:'.$kasir->id.':'.sha1($kunci).':lock';

        return Cache::lock($lockKey, 10)->block(5, function () use ($kasir, $data, $kunci) {
            $lama = $this->cariIdempoten($kasir, $kunci);

            if ($lama) {
                return $lama;
            }

            try {
                return $this->buat($kasir, $data, $kunci);
            } catch (UniqueConstraintViolationException $e) {
                $lama = $this->cariIdempoten($kasir, $kunci);

                if ($lama) {
                    return $lama;
                }

                throw $e;
            }
        });
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function buat(User $kasir, array $data, ?string $kunci = null): Order
    {
        $items = $data['items'];

        // Hanya menu yang belum dihapus (soft delete) yang bisa dipesan.
        $menus = Menu::query()
            ->with('category')
            ->whereIn('id', collect($items)->pluck('menu_id')->unique())
            ->get()
            ->keyBy('id');
        $galat = [];

        foreach ($items as $i => $item) {
            $menu = $menus->get($item['menu_id']);

            if (! $menu) {
                $galat["items.$i.menu_id"] = 'Menu tidak ditemukan atau sudah dihapus.';
            } elseif (! $menu->status_aktif) {
                $galat["items.$i.menu_id"] = "Menu \"{$menu->nama_menu}\" sedang nonaktif.";
            }
        }

        if ($galat) {
            throw ValidationException::withMessages($galat);
        }

        // Harga jual dan HPP diambil dari database saat ini (snapshot), bukan dari klien.
        $baris = [];
        $subtotal = 0;

        foreach ($items as $item) {
            $menu = $menus->get($item['menu_id']);
            $jual = $this->sen($menu->harga_jual);
            $subtotalItem = $jual * (int) $item['jumlah'];
            $subtotal += $subtotalItem;

            $baris[] = [
                'menu_id' => $menu->id,
                'nama_menu' => $menu->nama_menu,
                'jumlah' => (int) $item['jumlah'],
                'harga_jual_satuan' => $jual / 100,
                'hpp_satuan' => $this->sen($menu->harga_beli_hpp) / 100,
                'subtotal_item' => $subtotalItem / 100,
                // Isi preferensi ditentukan jenis kategori menu, bukan kiriman klien (T13 + T28).
                'tingkat_gula' => $menu->category->pakaiGulaEs() ? ($item['tingkat_gula'] ?? 'normal') : null,
                'tingkat_es' => $menu->category->pakaiGulaEs() ? ($item['tingkat_es'] ?? 'normal') : null,
                'jumlah_shot' => $menu->category->pakaiShot() ? ($item['jumlah_shot'] ?? null) : null,
                'catatan_tambahan' => $item['catatan_tambahan'] ?? null,
            ];
        }

        // Diskon: rupiah manual, 0 <= diskon <= subtotal (T1, T7).
        $diskon = $this->sen($data['diskon'] ?? 0);

        if ($diskon > $subtotal) {
            throw ValidationException::withMessages([
                'diskon' => 'Diskon tidak boleh melebihi subtotal.',
            ]);
        }

        $total = $subtotal - $diskon;

        // Pembayaran (FR-06): tunai wajib cukup; QRIS dikonfirmasi manual oleh kasir (T2).
        if ($data['metode_pembayaran'] === 'cash') {
            $dibayar = $this->sen($data['jumlah_dibayar'] ?? 0);

            if ($dibayar < $total) {
                throw ValidationException::withMessages([
                    'jumlah_dibayar' => 'Jumlah dibayar kurang dari total tagihan.',
                ]);
            }
        } else {
            $dibayar = $total;
        }

        $waktuTransaksi = null;

        if (! empty($data['waktu_transaksi'])) {
            $waktuTransaksi = Carbon::parse($data['waktu_transaksi'])
                ->timezone(config('app.timezone'));
            $sekarang = now();

            if ($waktuTransaksi->gt($sekarang)) {
                $waktuTransaksi = $sekarang;
            }
        }

        return DB::transaction(function () use ($kasir, $data, $kunci, $waktuTransaksi, $baris, $subtotal, $diskon, $total, $dibayar) {
            $order = new Order([
                'kasir_id' => $kasir->id,
                'idempotency_key' => $kunci,
                'nama_kasir' => $kasir->nama,
                'nama_pelanggan' => $this->kosongJadiNull($data['nama_pelanggan'] ?? null),
                'catatan' => $this->kosongJadiNull($data['catatan'] ?? null),
                'tipe_order' => $data['tipe_order'],
                'subtotal' => $subtotal / 100,
                'diskon' => $diskon / 100,
                'total_bayar' => $total / 100,
                'metode_pembayaran' => $data['metode_pembayaran'],
                'jumlah_dibayar' => $dibayar / 100,
                'kembalian' => ($dibayar - $total) / 100,
            ]);

            if ($waktuTransaksi !== null) {
                $order->created_at = $waktuTransaksi;
                $order->updated_at = $waktuTransaksi;
            }

            $order->save();

            // Nomor order dari id yang sudah pasti unik (T19).
            Order::withoutTimestamps(function () use ($order) {
                $order->update([
                    'nomor_order' => 'A'.str_pad((string) $order->id, 3, '0', STR_PAD_LEFT),
                ]);
            });

            $order->items()->createMany($baris);

            return $order->load('items');
        });
    }

    private function cariIdempoten(User $kasir, string $kunci): ?Order
    {
        return Order::with('items')
            ->where('kasir_id', $kasir->id)
            ->where('idempotency_key', $kunci)
            ->first();
    }

    private function normalisasiKunci(?string $kunci): ?string
    {
        if ($kunci === null) {
            return null;
        }

        $kunci = trim($kunci);

        if ($kunci === '') {
            return null;
        }

        return strlen($kunci) > 191 ? 'sha256:'.hash('sha256', $kunci) : $kunci;
    }

    private function sen(mixed $nilai): int
    {
        return (int) round(((float) $nilai) * 100);
    }

    private function kosongJadiNull(?string $teks): ?string
    {
        $teks = $teks === null ? null : trim($teks);

        return $teks === '' ? null : $teks;
    }
}
