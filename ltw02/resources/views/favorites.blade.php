@extends('layout')

@section('title', 'Tin đã lưu · Chợ Sinh Viên')

@section('content')
<h1>Tin đã lưu</h1>
@forelse($items as $item)
    <article class="panel">
        <p class="tag">{{ \App\Models\Listing::LABELS[$item->status] }}</p>
        <h2>{{ $item->title }}</h2>
        <p class="price">{{ $item->price ? number_format($item->price, 0, ',', '.').' ₫' : 'Cho tặng' }}</p>
        <div class="lineup">
            @if($item->status !== 'expired')
                <a class="btn" href="{{ route('listing.show', $item->id) }}">Xem chi tiết</a>
            @endif
            @include('partials.favorite-button', ['saved' => true, 'listingId' => $item->id, 'listingTitle' => $item->title])
        </div>
    </article>
@empty
    <p>Chưa có tin đã lưu.</p>
    <a class="btn" href="{{ route('market') }}">Quay lại chợ</a>
@endforelse
{{ $items->links() }}
@endsection
