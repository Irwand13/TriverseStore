@extends('layouts.app', ['judul' => 'Panel Admin'])

@section('content')
    <div class="container">
        <div class="page-head">
            <h1>Panel Admin</h1>
            <p>Kelola listing, pengguna, dan order top up.</p>
        </div>

        <div class="stats-4">
            <div class="stat-card"><div class="stat-label">Total listing</div><div class="stat-value">{{ $stats['produk'] }}</div><div class="stat-note">{{ $stats['produk_tersedia'] }} tersedia</div></div>
            <div class="stat-card"><div class="stat-label">Pengguna</div><div class="stat-value">{{ $stats['pengguna'] }}</div><div class="stat-note">akun terdaftar</div></div>
            <div class="stat-card"><div class="stat-label">Top up menunggu</div><div class="stat-value clay">{{ $stats['topup_menunggu'] }}</div><div class="stat-note">perlu diproses</div></div>
            <div class="stat-card"><div class="stat-label">Escrow aktif</div><div class="stat-value sage">{{ $stats['escrow_aktif'] }}</div><div class="stat-note">dana ditahan Rp {{ number_format($stats['dana_ditahan'], 0, ',', '.') }}</div></div>
        </div>

        <h2 class="admin-head">Transaksi Rekber (Escrow)</h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Kode</th><th>Listing</th><th>Pembeli</th><th>Penjual</th><th>Dana</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($transactions as $transaction)
                    <tr>
                        <td><a href="{{ route('transactions.show', $transaction->id) }}">{{ $transaction->kode }}</a></td>
                        <td>{{ $transaction->product?->judul ?? '-' }}</td>
                        <td>{{ $transaction->buyer?->name }}</td>
                        <td>{{ $transaction->seller?->name }}</td>
                        <td>Rp {{ number_format($transaction->harga, 0, ',', '.') }}</td>
                        <td>{{ $transaction->status }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6">Belum ada transaksi rekber.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $transactions->links() }}

        <h2 class="admin-head">Listing</h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Listing</th><th>Penjual</th><th>Harga</th><th>Status</th><th>Aksi</th></tr></thead>
                <tbody>
                @forelse ($products as $product)
                    <tr>
                        <td><a href="{{ route('products.show', $product->id) }}">{{ $product->judul }}</a></td>
                        <td>{{ $product->user?->name ?? $product->seller_nama }}</td>
                        <td>Rp {{ number_format($product->harga, 0, ',', '.') }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.products.status', $product->id) }}" class="inline-form">
                                @csrf @method('PUT')
                                <select name="status" onchange="this.form.submit()">
                                    @foreach (['Tersedia', 'Stok Terbatas', 'Terjual'] as $status)
                                        <option value="{{ $status }}" @selected($product->status === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('admin.products.destroy', $product->id) }}"
                                  onsubmit="return confirm('Hapus listing ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-danger btn-sm" type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5">Belum ada listing.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $products->links() }}

        <h2 class="admin-head">Pengguna</h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Nama</th><th>Email</th><th>Listing</th><th>Peran</th><th>Aksi</th></tr></thead>
                <tbody>
                @foreach ($users as $user)
                    <tr>
                        <td>{{ $user->name }}</td>
                        <td>{{ $user->email }}</td>
                        <td>{{ $user->products_count }}</td>
                        <td>{{ $user->is_admin ? 'Admin' : 'Pengguna' }}</td>
                        <td>
                            @if ($user->id !== auth()->id())
                                <form method="POST" action="{{ route('admin.users.toggleAdmin', $user->id) }}">
                                    @csrf @method('PUT')
                                    <button class="btn btn-secondary btn-sm" type="submit">
                                        {{ $user->is_admin ? 'Cabut admin' : 'Jadikan admin' }}
                                    </button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
        {{ $users->links() }}

        <h2 class="admin-head">Order Top Up</h2>
        <div class="admin-table-wrap">
            <table class="admin-table">
                <thead><tr><th>Order</th><th>Pengguna</th><th>Status</th></tr></thead>
                <tbody>
                @forelse ($topups as $order)
                    <tr>
                        <td>#{{ $order->id }} · {{ $order->game ?? 'Top up' }}</td>
                        <td>{{ $order->user?->name ?? '-' }}</td>
                        <td>
                            <form method="POST" action="{{ route('admin.topup.status', $order->id) }}" class="inline-form">
                                @csrf @method('PUT')
                                <select name="status" onchange="this.form.submit()">
                                    @foreach (['Menunggu', 'Diproses', 'Selesai', 'Gagal'] as $status)
                                        <option value="{{ $status }}" @selected($order->status === $status)>{{ $status }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3">Belum ada order top up.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        {{ $topups->links() }}
    </div>
@endsection
