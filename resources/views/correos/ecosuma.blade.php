<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $asunto }}</title>
</head>
<body style="margin:0;background:#ebf3df;color:#18362a;font-family:Arial,sans-serif">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background:#ebf3df">
        <tr><td align="center" style="padding:24px 12px">
            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background:#fff;border-radius:12px">
                <tr><td align="center" style="padding:24px 20px 12px">
                    <img src="{{ $message->embed(public_path('imagenes/logo-ecosuma-pdf.jpg')) }}" alt="EcoSuma" width="208" style="display:block;width:208px;max-width:100%;height:auto">
                </td></tr>
                <tr><td style="padding:12px 24px 28px;font-size:16px;line-height:1.55">
                    <h1 style="margin:0 0 16px;font-size:25px;line-height:1.25">{{ $asunto }}</h1>
                    <p>Hola, {{ $nombre }}.</p>
                    @foreach($parrafos as $parrafo)
                        <p>{{ $parrafo }}</p>
                    @endforeach
                    @if($enlace)
                        <p style="margin:24px 0">
                            <a href="{{ $enlace }}" style="display:inline-block;padding:12px 20px;border-radius:6px;background:#245c43;color:#fff;font-weight:bold;text-decoration:none">{{ $accion }}</a>
                        </p>
                    @endif
                </td></tr>
                <tr><td align="center" style="padding:18px;border-top:1px solid #ebf3df;font-weight:bold">Cada acción suma</td></tr>
            </table>
        </td></tr>
    </table>
</body>
</html>
