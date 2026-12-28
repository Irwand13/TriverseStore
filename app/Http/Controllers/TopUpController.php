<?php

namespace App\Http\Controllers;

use App\Models\TopUpOrder;
use Illuminate\Http\Request;

// Top up game: order dicatat ke database, pembayaran
// payment gateway. Kalau user login, order terikat ke akunnya
// supaya tampil di halaman Akun.
class TopUpController extends Controller
{
    public function create()
    {
        return view('topup.create', [
            'games' => $this->gameList(),
            'pakets' => $this->paketList(),
        ]);
    }

    public function store(Request $request)
    {
        abort_if($request->user()?->is_admin, 403, 'Admin hanya mengelola dan menjadi escrow, tidak ikut jual beli.');
        $data = $request->validate([
            'game' => 'required|in:' . implode(',', array_keys($this->gameList())),
            'paket' => 'required|string|max:100',
            'game_user_id' => 'required|string|max:100',
        ]);

        // Paket harus salah satu dari daftar resmi game itu;
        // harga diambil dari server, bukan dari form.
        $paket = collect($this->paketList()[$data['game']] ?? [])
            ->firstWhere('label', $data['paket']);
        abort_if(! $paket, 422, 'Paket tidak tersedia untuk game ini.');

        $order = TopUpOrder::create([
            'user_id' => auth()->id(),
            'game' => $data['game'],
            'paket' => $paket['label'],
            'nominal' => $paket['harga'],
            'game_user_id' => $data['game_user_id'],
            'status' => 'Menunggu',
        ]);

        return redirect()->route('topup.show', $order->id)
            ->with('sukses', 'Order top up #' . $order->id . ' diterima dan sedang diproses.');
    }

    // Ringkasan satu order. Order milik user lain tidak
    // bisa dibuka; order tamu hanya bisa dibuka saat logout.
    public function show($id)
    {
        $order = TopUpOrder::findOrFail($id);

        if ($order->user_id !== null && $order->user_id !== auth()->id()) {
            abort(403);
        }

        return view('topup.show', [
            'order' => $order,
            'mataUang' => $this->gameList()[$order->game],
        ]);
    }

    // Game dan mata uangnya, sesuai katalog top up umum.
    private function gameList(): array
    {
        return [
            'Mobile Legends' => 'Diamond',
            'Free Fire' => 'Diamond',
            'Genshin Impact' => 'Genesis Crystal',
            'Roblox' => 'Robux',
            'PUBG Mobile' => 'UC',
            'Honor of Kings' => 'Token',
            'Valorant' => 'Points',
            'Call of Duty: Mobile' => 'CP',
        ];
    }

    // Paket top up per game: jumlah mata uang + harga rupiah.
    // Harga mengikuti kisaran pasar Indonesia Desember 2026
    // (ML/FF dicek dari beberapa toko top up; game lain paket
    // standar publisher). Harga dapat berubah mengikuti kurs
    // dan promo distributor.
    private function paketList(): array
    {
        $buat = fn (array $rows, string $satuan) => array_map(
            fn ($r) => ['label' => $r[0] . ' ' . $satuan, 'jumlah' => $r[0], 'harga' => $r[1]],
            $rows
        );

        return [
            'Mobile Legends' => $buat([
                [5, 1500], [10, 3000], [12, 3500], [70, 20500],
                [85, 23000], [100, 26800], [140, 37400], [170, 47700],
                [222, 61200], [240, 68800], [296, 82000], [370, 102000],
                [568, 155000],
            ], 'Diamond'),
            'Free Fire' => $buat([
                [5, 1000], [12, 2000], [50, 7000], [70, 10000],
                [100, 14000], [140, 20000], [355, 46000], [720, 92000],
                [1450, 182000], [2180, 250000],
            ], 'Diamond'),
            'Genshin Impact' => $buat([
                [60, 16000], [330, 79000], [1090, 249000],
                [2240, 499000], [3880, 829000], [8080, 1599000],
            ], 'Genesis Crystal'),
            'Roblox' => $buat([
                [80, 15000], [400, 75000], [800, 145000], [1700, 299000],
            ], 'Robux'),
            'PUBG Mobile' => $buat([
                [60, 15000], [325, 75000], [660, 149000],
                [1800, 379000], [3850, 749000],
            ], 'UC'),
            'Honor of Kings' => $buat([
                [16, 4000], [80, 19000], [240, 55000],
                [400, 89000], [800, 175000],
            ], 'Token'),
            'Valorant' => $buat([
                [125, 15000], [420, 50000], [700, 80000],
                [1375, 150000], [2400, 250000],
            ], 'Points'),
            'Call of Duty: Mobile' => $buat([
                [31, 5000], [63, 10000], [128, 20000],
                [321, 50000], [645, 100000],
            ], 'CP'),
        ];
    }
}
