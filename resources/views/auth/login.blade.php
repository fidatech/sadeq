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
    @php $apk = public_path('downloads/sadeq.apk'); @endphp
    @if (is_file($apk))
        {{-- the Android app of this company, installed straight from here (it is not on Google Play) --}}
        <a href="{{ asset_v('downloads/sadeq.apk') }}" class="app-download" download="sadeq.apk">
            <x-icon name="android" set="brands" />
            <span><strong>{{ __('ui.download_android_app') }}</strong><small>{{ __('ui.android_app_note', ['size' => number_format(filesize($apk) / 1048576, 1)]) }}</small></span>
            <x-icon name="download" class="ms-auto" />
        </a>
    @endif
    <div class="auth-languages">
        <a href="{{ route('lang.switch', 'en') }}" lang="en" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">English</a>
        <a href="{{ route('lang.switch', 'fa') }}" lang="fa" class="{{ app()->getLocale() === 'fa' ? 'active' : '' }}">دری</a>
        <a href="{{ route('lang.switch', 'ps') }}" lang="ps" class="{{ app()->getLocale() === 'ps' ? 'active' : '' }}">پښتو</a>
    </div>
</div>
@endsection
