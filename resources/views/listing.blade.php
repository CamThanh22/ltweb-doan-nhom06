@extends('layout')
@section('content')
<section class="panel">
<span class="tag">{{ \App\Models\Listing::LABELS[$item->status] }}</span>
<h1>{{ $item->title }}</h1>
<p class="price">{{ $item->price ? number_format($item->price, 0, ',', '.').' ₫' : 'Cho tặng' }}</p>
@php($sample = config('listing_photos')[$item->title] ?? null)
@if($images->isNotEmpty() || $sample)
<div class="images">
    @forelse($images as $image)
        <img src="{{ asset('storage/'.$image) }}" alt="Ảnh {{ $item->title }}">
    @empty
        <img src="{{ asset('assets/market-theme/photos/'.$sample) }}" alt="Ảnh minh họa {{ $item->title }}">
    @endforelse
</div>
@endif
<p>{{ $item->description }}</p><p class="muted">{{ $item->category }} · {{ $item->area }} · {{ $item->condition }}</p>
<div class="lineup">
<a href="{{ url('/ho-so/'.$item->user_id) }}">Hồ sơ người đăng</a>
@if(auth()->user() && !auth()->user()->admin && !auth()->user()->locked && in_array($item->status, ['live', 'held', 'sold'], true))
    @include('partials.favorite-button', ['saved' => $saved, 'listingId' => $item->id, 'listingTitle' => $item->title])
@endif
</div>
@if($item->reason && (auth()->id() === $item->user_id || auth()->user()?->admin))<p>Lý do: {{ $item->reason }}</p>@endif
</section>
@auth
@if(!auth()->user()->locked && !auth()->user()->admin)
@if(auth()->id() === $item->user_id)
<div class="lineup">
@if(in_array($item->status, ['pending', 'live', 'rejected', 'expired'], true))<a class="btn" href="{{ url('/dang-tin/'.$item->id) }}">Sửa tin</a>@endif
@if($item->status === 'expired')<form method="post" action="{{ url('/tin/'.$item->id.'/gia-han') }}">@include('partials.csrf')<button class="primary">Gia hạn</button></form>@endif
</div>
@elseif($item->status === 'live')
<div class="lineup"><form method="post" action="{{ url('/tin/'.$item->id.'/yeu-cau') }}">@include('partials.csrf')<button class="primary">{{ $item->price ? 'Gửi yêu cầu mua' : 'Gửi yêu cầu nhận' }}</button></form>
<form method="post" action="{{ route('cart.add', $item->id) }}">
    @include('partials.csrf')
    <button>Thêm vào giỏ</button>
</form>
</div>
<details><summary>Báo cáo vi phạm</summary><form class="panel stack" method="post" action="{{ url('/tin/'.$item->id.'/bao-cao') }}">@include('partials.csrf')<label>Lý do<textarea name="reason" required maxlength="500"></textarea></label><button>Gửi báo cáo</button></form></details>
@endif
@endif
@endauth
@guest @if($item->status === 'live')<a class="btn primary" href="{{ url('/dang-nhap') }}">Đăng nhập để gửi yêu cầu</a>@endif @endguest
@endsection
