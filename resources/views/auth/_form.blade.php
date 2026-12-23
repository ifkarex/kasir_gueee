<form method="POST" action="{{ $action }}" data-once autocomplete="on" novalidate>
    @csrf
    <div class="f">
        <label for="identitas">{{ $label }}</label>
        <input id="identitas" name="identitas" class="in @error('identitas') bad @enderror" value="{{ old('identitas') }}"
               placeholder="{{ $placeholder }}" autocomplete="username" autocapitalize="none" autocorrect="off"
               spellcheck="false" required autofocus maxlength="150" @error('identitas') aria-invalid="true" @enderror>
    </div>
    <div class="f">
        <label for="password">Password</label>
        <div class="pw">
            <input id="password" name="password" type="password" class="in @error('identitas') bad @enderror" autocomplete="current-password"
                   placeholder="Masukkan password" required maxlength="200">
            <button type="button" data-toggle-pass="password" aria-pressed="false">Lihat</button>
        </div>
        @error('identitas')<div class="e" role="alert">{{ $message }}</div>@enderror
    </div>
    <div class="rowlink">
        @if ($role === 'kasir') <span class="swap nm">Lupa password? Hubungi Admin Tenant</span>
        @else <a href="{{ route('lupa') }}">Lupa Password?</a> @endif
    </div>
    <button class="btn" type="submit">Masuk</button>
</form>
