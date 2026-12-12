@extends('layout')
@section('content')
@php($title = ['login'=>'Đăng nhập','register'=>'Đăng ký','password'=>'Đổi mật khẩu'][$mode])
<h1>{{ $title }}</h1>
<form class="panel stack" method="post">
@include('partials.csrf')
@if($mode === 'register')<label>Họ tên<input name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name"></label>@endif
@if($mode !== 'password')<label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
@else<label>Mật khẩu hiện tại<input type="password" name="current_password" required autocomplete="current-password"></label>@endif
<label>{{ $mode === 'password' ? 'Mật khẩu mới' : 'Mật khẩu' }}<input type="password" name="password" required @if($mode !== 'login') minlength="8" maxlength="72" autocomplete="new-password" @else autocomplete="current-password" @endif></label>
@if($mode !== 'login')<label>Nhập lại mật khẩu<input type="password" name="password_confirmation" required minlength="8" maxlength="72" autocomplete="new-password"></label>@endif
<button class="primary">{{ $title }}</button>
</form>
@endsection
