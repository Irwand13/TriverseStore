<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\Product;
use App\Models\TopUpOrder;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function dashboard(Request $request)
    {
        $this->wajibAdmin($request);

        $stats = [
            'produk' => Product::count(),
            'produk_tersedia' => Product::where('status', 'Tersedia')->count(),
            'pengguna' => User::count(),
            'topup_menunggu' => TopUpOrder::where('status', 'Menunggu')->count(),
            'escrow_aktif' => Transaction::whereNotIn('status', ['Selesai', 'Refund', 'Batal'])->count(),
            'dana_ditahan' => Transaction::whereIn('status', ['Dana Ditahan Admin', 'Akun Diserahkan', 'Sengketa'])->sum('harga'),
        ];
        $products = Product::with('user')->latest()->paginate(20, ['*'], 'produk');
        $users = User::withCount('products')->latest()->paginate(20, ['*'], 'pengguna');
        $topups = TopUpOrder::with('user')->latest()->paginate(20, ['*'], 'topup');
        $transactions = Transaction::with(['product', 'buyer', 'seller'])->latest()->paginate(20, ['*'], 'transaksi');

        return view('admin.dashboard', compact('stats', 'products', 'users', 'topups', 'transactions'));
    }

    public function productStatus(Request $request, int $id)
    {
        $this->wajibAdmin($request);
        $data = $request->validate([
            'status' => ['required', 'in:Tersedia,Stok Terbatas,Terjual'],
        ]);
        $product = Product::findOrFail($id);
        $product->update(['status' => $data['status']]);

        if ($product->user_id && $product->user_id !== $request->user()->id) {
            AppNotification::kirim(
                $product->user_id,
                'admin',
                'Status listing diubah admin',
                $product->judul . ' sekarang berstatus ' . $data['status'] . '.',
                route('products.show', $product->id)
            );
        }

        return back()->with('sukses', 'Status listing diperbarui.');
    }

    public function productDestroy(Request $request, int $id)
    {
        $this->wajibAdmin($request);
        $product = Product::findOrFail($id);
        $judul = $product->judul;
        $pemilik = $product->user_id;
        $product->delete();

        if ($pemilik && $pemilik !== $request->user()->id) {
            AppNotification::kirim(
                $pemilik,
                'admin',
                'Listing dihapus admin',
                $judul . ' dihapus oleh admin.',
                route('akun')
            );
        }

        return back()->with('sukses', 'Listing dihapus.');
    }

    public function topupStatus(Request $request, int $id)
    {
        $this->wajibAdmin($request);
        $data = $request->validate([
            'status' => ['required', 'in:Menunggu,Diproses,Selesai,Gagal'],
        ]);
        $order = TopUpOrder::findOrFail($id);
        $order->update(['status' => $data['status']]);

        if ($order->user_id) {
            AppNotification::kirim(
                $order->user_id,
                'topup',
                'Status top up diperbarui',
                'Order top up kamu sekarang berstatus ' . $data['status'] . '.',
                route('akun')
            );
        }

        return back()->with('sukses', 'Status top up diperbarui.');
    }

    public function userToggleAdmin(Request $request, int $id)
    {
        $this->wajibAdmin($request);
        $user = User::findOrFail($id);
        abort_if($user->id === $request->user()->id, 422, 'Tidak bisa mengubah peran sendiri.');
        $user->update(['is_admin' => ! $user->is_admin]);

        return back()->with('sukses', 'Peran pengguna diperbarui.');
    }

    private function wajibAdmin(Request $request): void
    {
        abort_unless($request->user()?->is_admin, 403, 'Khusus admin.');
    }
}
