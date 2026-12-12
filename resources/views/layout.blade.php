<!doctype html>
<html lang="vi">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}"><title>@yield('title', 'Chợ Sinh Viên')</title><link rel="stylesheet" href="{{ asset('assets/bootstrap.min.css') }}"><link rel="stylesheet" href="{{ asset('assets/market.css') }}">@stack('scripts')<script src="{{ asset('assets/market.js') }}" defer></script></head>
<body>
<header><nav class="shell" aria-label="Điều hướng">
<a class="brand" href="{{ route('market') }}">Chợ Sinh Viên<small>Đồ cũ quanh trường</small></a>
@guest
<a class="btn" href="{{ url('/dang-nhap') }}">Đăng nhập</a><a class="btn primary" href="{{ url('/dang-ky') }}">Đăng ký</a>
@endguest
@auth
<span>{{ auth()->user()->name }}</span>
@if(auth()->user()->locked)
<span class="tag">Tài khoản đã bị khóa</span>
@elseif(auth()->user()->admin)
<a class="btn" href="{{ url('/quan-tri') }}">Kiểm duyệt</a>
@else
<a class="btn" href="{{ url('/tin-cua-toi') }}">Tin của tôi</a><a class="btn" href="{{ route('favorites.index') }}">Tin đã lưu</a><a class="btn" href="{{ route('cart.index') }}">Giỏ hàng ({{ count(session('carts.'.auth()->id(), [])) }})</a><a class="btn" href="{{ url('/giao-dich') }}">Giao dịch</a><a class="btn primary" href="{{ url('/dang-tin') }}">Đăng tin</a>
@endif
@if(!auth()->user()->locked)<a href="{{ url('/mat-khau') }}">Đổi mật khẩu</a>@endif
<form action="{{ url('/dang-xuat') }}" method="post">@include('partials.csrf')<button>Đăng xuất</button></form>
@endauth
</nav></header>
<main class="shell">
@if(session('notice'))<p class="notice" role="status">{{ session('notice') }}</p>@endif
@if($errors->any())<div class="notice error" role="alert"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')
</main>
<footer class="shell">Chợ đồ cũ sinh viên · Hẹn gặp và giao dịch trực tiếp</footer>
</body></html>
