@extends('layouts.app')

@section('content')

<div class="card">

    <div class="card-header">

        <h2>
            Ganti Password
        </h2>

        <p class="muted">
            Silakan ganti password Anda untuk melanjutkan.
        </p>

    </div>


    @if(session('warning'))

        <div class="alert alert-warning">
            {{ session('warning') }}
        </div>

    @endif


    <form
        method="POST"
        action="{{ route('profile.password.update') }}"
    >

        @csrf


        <div class="field">

            <label for="password_lama">
                Password Lama
            </label>

            <input
                type="password"
                id="password_lama"
                name="password_lama"
                autocomplete="current-password"
                required
            >

            @error('password_lama')

                <small class="text-danger">
                    {{ $message }}
                </small>

            @enderror

        </div>


        <div class="field">

            <label for="password">
                Password Baru
            </label>

            <input
                type="password"
                id="password"
                name="password"
                minlength="8"
                autocomplete="new-password"
                required
            >

            <small class="muted">
                Password minimal 8 karakter.
            </small>

            @error('password')

                <small class="text-danger">
                    {{ $message }}
                </small>

            @enderror

        </div>


        <div class="field">

            <label for="password_confirmation">
                Konfirmasi Password Baru
            </label>

            <input
                type="password"
                id="password_confirmation"
                name="password_confirmation"
                minlength="8"
                autocomplete="new-password"
                required
            >

        </div>


        <div class="form-actions">

            <button
                type="submit"
                class="btn btn-primary"
            >
                Simpan Password
            </button>

        </div>

    </form>

</div>

@endsection