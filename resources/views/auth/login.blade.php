@extends('layouts.auth')

@section('content')
<div class="auth-card">
    @if (! empty($setting?->logo))
        <div class="text-center mb-3 d-none d-lg-block"><img src="{{ asset('images/' . $setting->logo) }}" alt="{{ $setting->company_name }}" style="max-height:72px;max-width:240px"></div>
    @else
        <div class="ac-icon"><x-icon name="right-to-bracket" /></div>
    @endif
    <h2>{{ __('ui.welcome_back') }}</h2>
    <p class="ac-sub">{{ __('ui.sign_in_text') }}</p>

    <form id="formAuthentication" method="POST" action="{{ route('login') }}">
        @csrf
        <div class="mb-3">
            <label class="form-label" for="username">{{ __('ui.username') }}</label>
            <div class="auth-field"><x-icon name="user" set="regular" /><input type="text" id="username" name="username" dir="ltr" value="{{ old('username') }}" class="form-control @error('username') is-invalid @enderror" autocomplete="username" minlength="4" required autofocus></div>
            @error('username')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <div class="mb-4">
            <label class="form-label" for="password">{{ __('ui.password') }}</label>
            <div class="auth-field"><x-icon name="lock" /><input type="password" id="password" name="password" dir="ltr" class="form-control @error('password') is-invalid @enderror" autocomplete="current-password" required><button type="button" class="field-eye" data-toggle-password aria-label="{{ __('ui.show_password') }}"><x-icon name="eye" set="regular" /></button></div>
            @error('password')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        </div>
        <button type="submit" class="btn btn-gradient btn-lg w-100">{{ __('ui.sign_in') }} <x-icon name="arrow-right" class="ms-1" /></button>
    </form>
    <div class="auth-languages">
        <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">English</a>
        <a href="{{ route('lang.switch', 'fa') }}" lang="fa" class="{{ app()->getLocale() === 'fa' ? 'active' : '' }}">دری</a>
        <a href="{{ route('lang.switch', 'ps') }}" lang="ps" class="{{ app()->getLocale() === 'ps' ? 'active' : '' }}">پښتو</a>
    </div>
</div>
@endsection
