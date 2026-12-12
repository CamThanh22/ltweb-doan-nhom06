@extends('layout')
@section('content')
<h1>Yêu cầu và lịch hẹn</h1>
@forelse($deals as $deal)
<article class="panel"><h2>{{ $deal->title }}</h2><p>{{ ['pending'=>'Chờ phản hồi','accepted'=>'Đã giữ món','declined'=>'Đã từ chối','done'=>'Đã giao dịch'][$deal->status] }} @if($deal->unread) · {{ $deal->unread }} tin chưa đọc @endif</p><a class="btn" href="{{ route('deal.show', $deal->id) }}">Mở cuộc trò chuyện</a></article>
@empty<p>Chưa có yêu cầu giao dịch.</p>@endforelse
{{ $deals->links() }}
@endsection
