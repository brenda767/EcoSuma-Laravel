<section class="eco-card" aria-labelledby="eco-cuentas-centro">
    <h2 id="eco-cuentas-centro">Cuentas de acopio asignadas</h2>
    @forelse($encargados as $cuenta)
        <div>
            <strong>{{ $cuenta->name }}</strong>
            <p>{{ ! $cuenta->activo ? 'Cuenta inactiva' : ($cuenta->password_pending ? 'Pendiente de establecer contraseña' : 'Cuenta activada') }}</p>
            @if($cuenta->password_pending && $cuenta->activo && $centro->activo)
                <p>{{ match($cuenta->invitation_delivery) {
                    'smtp_aceptado' => 'Correo aceptado por SMTP',
                    'error', 'destino_distinto' => 'Error de envío',
                    'simulado' => 'Envío simulado',
                    default => 'Correo pendiente de envío',
                } }}</p>
                <form method="post" action="{{ route('gestion.centros.encargados.reenviar', [$centro, $cuenta->public_id]) }}">
                    @csrf
                    <button class="eco-button-secondary">Reenviar correo de bienvenida</button>
                </form>
            @endif
        </div>
    @empty
        <p>Este centro todavía no tiene una cuenta de acopio asignada.</p>
    @endforelse
</section>
