@extends('layouts.app', ['judul' => 'Transaksi ' . $transaction->kode])

@section('content')
    <div class="container">
        <div class="page-head">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <a href="{{ route('transactions.index') }}">Transaksi</a>
                <span>/</span>
                <span class="crumb-here">{{ $transaction->kode }}</span>
            </nav>
            <h1>{{ $transaction->kode }}</h1>
            <p>{{ $transaction->product?->judul }} · Rp {{ number_format($transaction->harga, 0, ',', '.') }}</p>
        </div>

        <div class="buy-panel escrow-panel">
            <div class="buy-rows">
                <div class="fee-row"><span>Pembeli</span><span>{{ $transaction->buyer?->name }}</span></div>
                <div class="fee-row"><span>Penjual</span><span>{{ $transaction->seller?->name }}</span></div>
                <div class="fee-row"><span>Escrow</span><span>Admin TriverseStore</span></div>
                <div class="fee-total"><span class="total-label">Status</span><span class="total-value">{{ $transaction->status }}</span></div>
            </div>

            <ol class="escrow-steps">
                <li class="{{ $transaction->status !== 'Menunggu Pembayaran' ? 'done' : '' }}">Pembeli membayar ke admin</li>
                <li class="{{ in_array($transaction->status, ['Dana Ditahan Admin', 'Akun Diserahkan', 'Selesai', 'Sengketa']) ? 'done' : '' }}">Admin menahan dana</li>
                <li class="{{ in_array($transaction->status, ['Akun Diserahkan', 'Selesai']) ? 'done' : '' }}">Penjual menyerahkan akun</li>
                <li class="{{ $transaction->status === 'Selesai' ? 'done' : '' }}">Pembeli konfirmasi, dana diteruskan ke penjual</li>
            </ol>

            @if ($transaction->catatan_admin)
                <p class="buy-note">Catatan admin: {{ $transaction->catatan_admin }}</p>
            @endif

            <div class="escrow-actions">
                @if (auth()->id() === $transaction->buyer_id && $transaction->status === 'Menunggu Pembayaran')
                    <form method="POST" action="{{ route('transactions.bayar', $transaction->id) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">Saya Sudah Bayar ke Admin</button>
                    </form>
                    <form method="POST" action="{{ route('transactions.batal', $transaction->id) }}"
                          onsubmit="return confirm('Batalkan transaksi ini?')">
                        @csrf
                        <button class="btn btn-secondary" type="submit">Batalkan</button>
                    </form>
                @endif

                @if (auth()->id() === $transaction->seller_id && $transaction->status === 'Dana Ditahan Admin')
                    <form method="POST" action="{{ route('transactions.serahkan', $transaction->id) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">Akun Sudah Saya Serahkan</button>
                    </form>
                @endif

                @if (auth()->id() === $transaction->buyer_id && $transaction->status === 'Akun Diserahkan')
                    <form method="POST" action="{{ route('transactions.terima', $transaction->id) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">Akun Diterima, Teruskan Dana</button>
                    </form>
                @endif

                @if (auth()->id() === $transaction->buyer_id && in_array($transaction->status, ['Dana Ditahan Admin', 'Akun Diserahkan']))
                    <form method="POST" action="{{ route('transactions.sengketa', $transaction->id) }}"
                          onsubmit="return confirm('Buka sengketa? Dana tetap ditahan admin selama mediasi.')">
                        @csrf
                        <button class="btn btn-danger" type="submit">Buka Sengketa</button>
                    </form>
                @endif

                @if (auth()->user()->is_admin && $transaction->status === 'Menunggu Verifikasi Admin')
                    <form method="POST" action="{{ route('admin.transactions.tahan', $transaction->id) }}">
                        @csrf
                        <button class="btn btn-primary" type="submit">Verifikasi &amp; Tahan Dana</button>
                    </form>
                @endif

                @if (auth()->user()->is_admin && $transaction->status === 'Sengketa')
                    <form method="POST" action="{{ route('admin.transactions.putusan', $transaction->id) }}" class="escrow-putusan">
                        @csrf
                        <input type="text" name="catatan_admin" maxlength="500" placeholder="Catatan mediasi (opsional)">
                        <button class="btn btn-primary" type="submit" name="putusan" value="Selesai">Teruskan ke Penjual</button>
                        <button class="btn btn-danger" type="submit" name="putusan" value="Refund">Refund Pembeli</button>
                    </form>
                @endif
            </div>

            <p class="buy-note">Admin hanya mengelola dan menahan dana sebagai escrow. Admin tidak ikut membeli atau menjual akun.</p>
        </div>
    </div>
@endsection
