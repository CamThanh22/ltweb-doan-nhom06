@extends('layout')

@section('title', 'Giỏ hàng · Chợ Sinh Viên')

@section('content')
<h1>Giỏ hàng</h1>
@if($ids)
    <p class="muted">Gửi yêu cầu theo từng món để liên hệ người đăng và hẹn gặp.</p>
@endif
@forelse($ids as $id)
    @php($item = $items->get($id))
    <article class="panel">
        <h2>{{ $item?->title ?? 'Tin đăng không còn hiển thị' }}</h2>
        @if($item)
            <p class="price">{{ $item->price ? number_format($item->price, 0, ',', '.').' ₫' : 'Cho tặng' }}</p>
        @endif
        <div class="lineup">
            @if($item && $item->status === 'live' && $item->expires_at > now()->toDateTimeString())
                <a class="btn" href="{{ route('listing.show', $id) }}">Xem chi tiết</a>
                <form method="post" action="{{ url('/tin/'.$id.'/yeu-cau') }}">
                    @include('partials.csrf')
                    <button class="primary">{{ $item->price ? 'Gửi yêu cầu mua' : 'Gửi yêu cầu nhận' }}</button>
                </form>
            @else
                <span class="muted">Món này hiện không khả dụng.</span>
            @endif
            <form method="post" action="{{ route('cart.remove', $id) }}">
                @include('partials.csrf')
                @method('DELETE')
                <button>Bỏ khỏi giỏ</button>
            </form>
        </div>
    </article>
@empty
    <div class="panel">
        <p>Giỏ hàng đang trống.</p>
        <a class="btn" href="{{ route('market') }}">Quay lại chợ</a>
    </div>
@endforelse
@endsection
