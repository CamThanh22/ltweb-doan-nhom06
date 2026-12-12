@extends('layout')
@section('content')
<h1>Hồ sơ {{ $person->name }}</h1>
<h2>Đánh giá sau giao dịch</h2>
@forelse($reviews as $review)<article class="panel"><strong>{{ $review->rating }}/5</strong><p>{{ $review->body }}</p></article>
@empty<p>Chưa có đánh giá.</p>@endforelse
{{ $reviews->links() }}
@endsection
