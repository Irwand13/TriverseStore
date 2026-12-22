@extends('layouts.app', ['judul' => 'Transaksi Rekber'])

@section('content')
    <div class="container">
        <div class="page-head">
            <h1>Transaksi Rekber</h1>
            <p>{{ auth()->user()->is_admin ? 'Semua transaksi yang dananya kamu tahan sebagai escrow.' : 'Transaksi belanja dan penjualanmu, dana ditahan admin sampai akun diterima.' }}</p>
        </div>

        @forelse ($transactions as $transaction)
            <a class="chat-row" href="{{ route('transactions.show', $transaction->id) }}">
                <div class="chat-row-main">
                    <div class="chat-row-top">
                        <strong>{{ $transaction->kode }}</strong>
                        <span>{{ $transaction->created_at->diffForHumans() }}</span>
                    </div>
                    <div class="chat-row-product">{{ $transaction->product?->judul ?? 'Listing dihapus' }}</div>
                    <div class="chat-row-preview">
                        Pembeli {{ $transaction->buyer?->name }} · Penjual {{ $transaction->seller?->name }}
                        · Rp {{ number_format($transaction->harga, 0, ',', '.') }}
                    </div>
                </div>
                <span class="badge">{{ $transaction->status }}</span>
            </a>
        @empty
            <div class="state-box">
                <p>Belum ada transaksi. Beli akun di Market lewat tombol Beli via Rekber.</p>
                <a class="btn btn-primary" href="{{ route('market') }}">Ke Market</a>
            </div>
        @endforelse
    </div>
@endsection
