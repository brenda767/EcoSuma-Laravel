<section class="eco-card eco-google-perfil" aria-labelledby="titulo-vinculos">
    <h2 id="titulo-vinculos">Cuentas vinculadas</h2>
    <p>Google · {{ $cuenta->google_subject ? 'Cuenta vinculada' : 'Sin vincular' }}</p>
    @if($cuenta->google_subject)
        <p>Correo asociado <strong>{{ $cuenta->email }}</strong></p>
        <details><summary>Desvincular cuenta de Google</summary>
            <form class="eco-google-form" method="post" action="{{ route('google.desvincular') }}">
                @csrf
                @method('DELETE')
                <label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label>
                <label><input type="checkbox" name="confirmar" value="1" required> Confirmo que quiero desvincular Google</label>
                <button class="eco-button-secondary" type="submit">Desvincular cuenta</button>
            </form>
        </details>
    @elseif(\App\Http\Controllers\GoogleAuthController::disponible())
        <form class="eco-google-form" method="post" action="{{ route('google.vincular') }}">
            @csrf
            <p>Usa la cuenta de Google con el mismo correo de EcoSuma.</p>
            <label>Contraseña actual<input type="password" name="current_password" autocomplete="current-password" required></label>
            <button class="eco-button-secondary" type="submit">Vincular cuenta de Google</button>
        </form>
    @else
        <p>Google aún no está disponible.</p>
    @endif
</section>
