<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

// Rekber/escrow: dana pembeli ditahan admin, diteruskan ke
// penjual sesudah pembeli mengonfirmasi akun diterima.
// Admin sendiri tidak ikut jual beli.
class TransactionController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $transactions = Transaction::with(['product', 'buyer', 'seller'])
            ->when(! $user->is_admin, fn ($q) => $q
                ->where('buyer_id', $user->id)
                ->orWhere('seller_id', $user->id))
            ->latest()
            ->get();

        return view('transactions.index', compact('transactions'));
    }

    // Pembeli membuat transaksi rekber dari sebuah listing.
    public function store(Request $request, int $productId)
    {
        $user = $request->user();
        abort_if($user->is_admin, 403, 'Admin hanya mengelola dan menjadi escrow, tidak ikut jual beli.');

        $product = Product::findOrFail($productId);
        abort_if(! $product->user_id || $product->user_id === $user->id, 422, 'Tidak bisa membeli listing sendiri.');
        abort_if($product->isTerjual(), 422, 'Listing sudah terjual.');

        $transaction = Transaction::create([
            'kode' => 'TRX-' . now()->format('ymd') . '-' . strtoupper(substr(md5(uniqid()), 0, 6)),
            'product_id' => $product->id,
            'buyer_id' => $user->id,
            'seller_id' => $product->user_id,
            'harga' => $product->harga,
            'status' => 'Menunggu Pembayaran',
        ]);

        $this->kabari($product->user_id, 'Pembeli baru via rekber',
            $user->name . ' membuat transaksi ' . $transaction->kode . ' untuk ' . $product->judul . '.',
            $transaction->id);
        $this->kabariAdmin('Transaksi rekber baru',
            $transaction->kode . ' · ' . $product->judul . ' · Rp ' . number_format($product->harga, 0, ',', '.'),
            $transaction->id);

        return redirect()->route('transactions.show', $transaction->id)
            ->with('sukses', 'Transaksi rekber dibuat. Lanjutkan pembayaran ke admin.');
    }

    public function show(Request $request, int $id)
    {
        $transaction = $this->bolehLihat($request, $id);
        $transaction->load(['product', 'buyer', 'seller']);

        return view('transactions.show', compact('transaction'));
    }

    // Pembeli menyatakan sudah membayar ke admin (demo, tanpa gateway).
    public function bayar(Request $request, int $id)
    {
        $transaction = $this->bolehLihat($request, $id);
        abort_unless($transaction->buyer_id === $request->user()->id
            && $transaction->status === 'Menunggu Pembayaran', 422);

        $transaction->update(['status' => 'Menunggu Verifikasi Admin']);
        $this->kabariAdmin('Pembayaran menunggu verifikasi',
            $transaction->kode . ' dinyatakan sudah dibayar pembeli. Verifikasi lalu tahan dananya.',
            $transaction->id);

        return back()->with('sukses', 'Pembayaran dicatat. Admin akan memverifikasi dan menahan dana.');
    }

    // Penjual menyerahkan akun sesudah dana ditahan admin.
    public function serahkan(Request $request, int $id)
    {
        $transaction = $this->bolehLihat($request, $id);
        abort_unless($transaction->seller_id === $request->user()->id
            && $transaction->status === 'Dana Ditahan Admin', 422);

        $transaction->update(['status' => 'Akun Diserahkan']);
        $this->kabari($transaction->buyer_id, 'Akun sudah diserahkan penjual',
            'Periksa akunnya, lalu konfirmasi terima di transaksi ' . $transaction->kode . '.',
            $transaction->id);

        return back()->with('sukses', 'Akun ditandai sudah diserahkan. Menunggu konfirmasi pembeli.');
    }

    // Pembeli mengonfirmasi akun diterima: dana diteruskan ke penjual.
    public function terima(Request $request, int $id)
    {
        $transaction = $this->bolehLihat($request, $id);
        abort_unless($transaction->buyer_id === $request->user()->id
            && $transaction->status === 'Akun Diserahkan', 422);

        $transaction->update(['status' => 'Selesai']);
        $transaction->product?->update(['status' => 'Terjual']);
        $this->kabari($transaction->seller_id, 'Transaksi selesai',
            'Pembeli mengonfirmasi akun diterima. Dana ' . $transaction->kode . ' diteruskan admin ke kamu.',
            $transaction->id);
        $this->kabariAdmin('Transaksi selesai, teruskan dana',
            $transaction->kode . ' selesai. Teruskan dana ke penjual.',
            $transaction->id);

        return back()->with('sukses', 'Transaksi selesai. Dana diteruskan admin ke penjual.');
    }

    // Pembeli membuka sengketa; admin yang memediasi sebagai escrow.
    public function sengketa(Request $request, int $id)
    {
        $transaction = $this->bolehLihat($request, $id);
        abort_unless($transaction->buyer_id === $request->user()->id
            && in_array($transaction->status, ['Dana Ditahan Admin', 'Akun Diserahkan'], true), 422);

        $transaction->update(['status' => 'Sengketa']);
        $this->kabariAdmin('Sengketa transaksi',
            $transaction->kode . ' disengketakan pembeli. Dana tetap ditahan sampai mediasi selesai.',
            $transaction->id);
        $this->kabari($transaction->seller_id, 'Transaksi disengketakan',
            $transaction->kode . ' masuk mediasi admin. Dana ditahan sementara.',
            $transaction->id);

        return back()->with('sukses', 'Sengketa dibuka. Admin akan memediasi, dana tetap ditahan.');
    }

    public function batal(Request $request, int $id)
    {
        $transaction = $this->bolehLihat($request, $id);
        abort_unless($transaction->buyer_id === $request->user()->id
            && $transaction->status === 'Menunggu Pembayaran', 422);

        $transaction->update(['status' => 'Batal']);
        $this->kabari($transaction->seller_id, 'Transaksi dibatalkan',
            $transaction->kode . ' dibatalkan pembeli sebelum pembayaran.',
            $transaction->id);

        return back()->with('sukses', 'Transaksi dibatalkan.');
    }

    // --- Aksi admin sebagai escrow ---

    // Admin memverifikasi pembayaran masuk dan menahan dana.
    public function adminTahan(Request $request, int $id)
    {
        $this->wajibAdmin($request);
        $transaction = Transaction::findOrFail($id);
        abort_unless($transaction->status === 'Menunggu Verifikasi Admin', 422);

        $transaction->update(['status' => 'Dana Ditahan Admin']);
        $this->kabari($transaction->seller_id, 'Dana sudah ditahan admin',
            'Dana ' . $transaction->kode . ' aman di admin. Silakan serahkan akun ke pembeli.',
            $transaction->id);
        $this->kabari($transaction->buyer_id, 'Dana ditahan admin',
            'Pembayaran ' . $transaction->kode . ' terverifikasi dan ditahan admin sampai akun kamu terima.',
            $transaction->id);

        return back()->with('sukses', 'Dana ditahan. Penjual diminta menyerahkan akun.');
    }

    // Putusan mediasi admin: teruskan ke penjual atau refund pembeli.
    public function adminPutusan(Request $request, int $id)
    {
        $this->wajibAdmin($request);
        $data = $request->validate([
            'putusan' => ['required', 'in:Selesai,Refund'],
            'catatan_admin' => ['nullable', 'string', 'max:500'],
        ]);
        $transaction = Transaction::findOrFail($id);
        abort_unless($transaction->status === 'Sengketa', 422);

        $transaction->update([
            'status' => $data['putusan'],
            'catatan_admin' => $data['catatan_admin'] ?? null,
        ]);
        if ($data['putusan'] === 'Selesai') {
            $transaction->product?->update(['status' => 'Terjual']);
        }

        foreach ([$transaction->buyer_id, $transaction->seller_id] as $userId) {
            $this->kabari($userId, 'Putusan mediasi admin',
                $transaction->kode . ' diputus: ' . $data['putusan'] . '.',
                $transaction->id);
        }

        return back()->with('sukses', 'Putusan mediasi disimpan.');
    }

    private function bolehLihat(Request $request, int $id): Transaction
    {
        $user = $request->user();
        $transaction = Transaction::findOrFail($id);
        abort_unless($user->is_admin
            || $transaction->buyer_id === $user->id
            || $transaction->seller_id === $user->id, 403);

        return $transaction;
    }

    private function wajibAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_admin, 403, 'Khusus admin.');
    }

    private function kabari(int $userId, string $title, string $body, int $transactionId): void
    {
        AppNotification::kirim($userId, 'rekber', $title, $body,
            route('transactions.show', $transactionId));
    }

    private function kabariAdmin(string $title, string $body, int $transactionId): void
    {
        foreach (User::where('is_admin', true)->pluck('id') as $adminId) {
            $this->kabari($adminId, $title, $body, $transactionId);
        }
    }
}
