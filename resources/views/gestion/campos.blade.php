@foreach($campos as $clave => $campo)
    @php($valor = old($clave, data_get($registro, $clave)))
    @if(!empty($campo['multiple']))
        <div class="eco-gestion-campo ancho">@include('gestion.selector',['tituloSelector'=>$campo['name'],'nombreSelector'=>$clave,'opcionesSelector'=>$campo['options'],'seleccionSelector'=>$valor])</div>
    @elseif(($campo['type'] ?? '') === 'file')
        <div class="eco-gestion-campo ancho eco-gestion-imagen" data-imagen>
            <details class="eco-imagen-opciones">
                <summary>@include('navegacion.icono',['icono'=>'imagen']) {{ empty($imagen) ? 'Agregar imagen' : 'Cambiar imagen' }}</summary>
                <label>Subir desde mi dispositivo<input name="{{ $clave }}" type="file" accept="image/png,image/jpeg,image/webp"></label>
                @isset($galeria)
                    <fieldset class="eco-imagen-galeria">
                        <legend>Elegir de la galería de EcoSuma</legend>
                        @foreach($galeria as $id=>$nombre)
                            <label><input name="imagen_galeria" type="radio" value="{{ $id }}" data-imagen-galeria="{{ asset('ilustraciones/'.$id.'.svg') }}" @checked(old('imagen_galeria') === $id)>
                                <img src="{{ asset('ilustraciones/'.$id.'.svg') }}" alt="" loading="lazy">{{ $nombre }}</label>
                        @endforeach
                    </fieldset>
                @endisset
            </details>
            <img data-imagen-previa alt="Vista previa de la imagen" @if(!empty($imagen)) src="{{ $imagen }}" @else hidden @endif>
            <button type="button" class="eco-button-secondary" data-quitar-imagen hidden>Quitar archivo seleccionado</button>
            @if(!empty($imagen))<label><input type="checkbox" name="retirar_imagen" value="1" @checked(old('retirar_imagen'))> Retirar imagen guardada</label>@endif
        </div>
    @else
    <label class="eco-gestion-campo {{ ($campo['type'] ?? '') === 'textarea' || in_array($clave,['formulario','nombre'],true) ? 'ancho' : '' }}">{{ $campo['name'] }}
        @if(($campo['type'] ?? '') === 'textarea')
            <textarea name="{{ $clave }}" rows="4">{{ is_scalar($valor) ? $valor : '' }}</textarea>
        @elseif(isset($campo['options']))
            <select name="{{ $clave }}{{ !empty($campo['multiple']) ? '[]' : '' }}" @if(!empty($campo['multiple'])) multiple size="5" @endif>
                @foreach($campo['options'] as $id => $nombre)
                    <option value="{{ $id }}" @selected(in_array((string) $id, array_map('strval', array_filter((array) $valor, 'is_scalar')), true))>{{ $nombre }}</option>
                @endforeach
            </select>
        @else
            <input name="{{ $clave }}" type="{{ $campo['type'] ?? 'text' }}" @if(($campo['type'] ?? '') === 'number') step="any" @endif
                @if(($campo['type'] ?? '') === 'file') accept="image/png,image/jpeg,image/webp"
                @elseif(($campo['type'] ?? '') === 'password') autocomplete="new-password"
                @else value="{{ is_scalar($valor) ? $valor : '' }}" @endif
                @required(in_array('required', $campo['rules'] ?? [], true))>
        @endif
        @if($clave === 'formulario')<small>Vínculo de inscripción del taller. Se requiere una URL HTTPS de Google Forms para publicarlo.</small>@endif
        @isset($campo['ayuda'])<small>{{ $campo['ayuda'] }}</small>@endisset
        @error($clave)<small role="alert">{{ $message }}</small>@enderror
    </label>
    @endif
@endforeach
