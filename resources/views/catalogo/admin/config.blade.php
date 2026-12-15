@extends('layouts.app')

@section('content')


<div class="container-fluid px-3">

    @include('catalogo.admin._tabs')

    <div class="card ui-card container-card my-4">

        <div class="card-header text-center pt-4">
            <h4 class="mb-0 fw-semibold">
                <i data-lucide="store" width="16" height="16" stroke-width="1.85" class="me-2 text-primary dz-icon"></i>
                Panel de Configuración del Catálogo
            </h4>
        </div>

        <div class="card-body px-4 pb-4">

            <form action="{{ route('catalogo.admin.config.update') }}" method="POST" enctype="multipart/form-data">
                @csrf

                <div class="row">

                    <!-- COLUMNA IZQUIERDA -->
                    <div class="col-md-6">

                        <div class="mb-3">
                            <label class="form-label">Nombre de Empresa</label>
                            <input type="text" name="nombre_empresa" class="form-control"
                                   value="{{ $config->nombre_empresa ?? '' }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Rubro</label>
                            <input type="text" name="rubro" class="form-control"
                                   value="{{ $config->rubro ?? '' }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Teléfono (WhatsApp)</label>
                            <input type="text" name="telefono" class="form-control"
                                   value="{{ $config->telefono ?? '' }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Correo</label>
                            <input type="email" name="correo" class="form-control"
                                   value="{{ $config->correo ?? '' }}">
                        </div>

                    </div>

                    <!-- COLUMNA DERECHA -->
                    <div class="col-md-6">

                        <div class="mb-3">
                            <label class="form-label">Dirección</label>
                            <textarea name="direccion" class="form-control"
                                      rows="2">{{ $config->direccion ?? '' }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Mensaje de Bienvenida</label>
                            <textarea name="mensaje_bienvenida" class="form-control"
                                      rows="3">{{ $config->mensaje_bienvenida ?? '' }}</textarea>
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Texto Botón WhatsApp</label>
                            <input type="text" name="texto_boton_whatsapp" class="form-control"
                                   value="{{ $config->texto_boton_whatsapp ?? 'Comprar por WhatsApp' }}">
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Logo del Catálogo</label>

                            @if(!empty($config->logo))
                                <div class="mb-2">
                                    <img src="{{ $config->logoUrl() }}" height="60">
                                </div>
                            @endif

                            <input type="file" name="logo" class="form-control">
                        </div>

                    </div>

                </div>

                @php($redes = $config->redes_sociales ?? [])
                <section class="catalog-social-settings" aria-labelledby="socialSettingsTitle">
                    <div class="catalog-social-settings-head">
                        <div>
                            <h5 id="socialSettingsTitle"><i data-lucide="globe" width="16" height="16" stroke-width="1.85" class="dz-icon"></i> Redes sociales</h5>
                            <p>Pega el enlace completo. Las redes sin enlace no aparecerán en el catálogo.</p>
                        </div>
                    </div>

                    <div class="catalog-social-settings-grid">
                        <label class="catalog-social-field">
                            <span class="catalog-social-brand social-facebook">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 22v-9h3l.5-3h-3.5V8.1c0-.9.3-1.6 1.8-1.6H17V3.8c-.3 0-1.5-.1-2.8-.1-2.8 0-4.7 1.7-4.7 4.8V10H6.4v3h3.1v9h4Z"/></svg>
                                Facebook
                            </span>
                            <input type="url" name="redes_sociales[facebook]" class="form-control"
                                   value="{{ old('redes_sociales.facebook', $redes['facebook'] ?? '') }}" placeholder="https://facebook.com/tu-pagina">
                        </label>

                        <label class="catalog-social-field">
                            <span class="catalog-social-brand social-instagram">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4.2"/><circle cx="17.4" cy="6.7" r="1" class="svg-fill"/></svg>
                                Instagram
                            </span>
                            <input type="url" name="redes_sociales[instagram]" class="form-control"
                                   value="{{ old('redes_sociales.instagram', $redes['instagram'] ?? '') }}" placeholder="https://instagram.com/tu-cuenta">
                        </label>

                        <label class="catalog-social-field">
                            <span class="catalog-social-brand social-tiktok">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 3c.4 2.3 1.8 3.7 4 4v4a9 9 0 0 1-4-1v6.2a6.2 6.2 0 1 1-5.4-6.1v4a2.3 2.3 0 1 0 1.4 2.1V3h4Z"/></svg>
                                TikTok
                            </span>
                            <input type="url" name="redes_sociales[tiktok]" class="form-control"
                                   value="{{ old('redes_sociales.tiktok', $redes['tiktok'] ?? '') }}" placeholder="https://tiktok.com/@tu-cuenta">
                        </label>

                        <label class="catalog-social-field">
                            <span class="catalog-social-brand social-youtube">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M22 12s0-4.1-.5-6c-.3-1.1-1.2-2-2.3-2.3C17.2 3.2 12 3.2 12 3.2s-5.2 0-7.2.5A3.3 3.3 0 0 0 2.5 6C2 7.9 2 12 2 12s0 4.1.5 6c.3 1.1 1.2 2 2.3 2.3 2 .5 7.2.5 7.2.5s5.2 0 7.2-.5a3.3 3.3 0 0 0 2.3-2.3c.5-1.9.5-6 .5-6Z"/><path d="m10 15.5 5-3.5-5-3.5v7Z" class="svg-cut"/></svg>
                                YouTube
                            </span>
                            <input type="url" name="redes_sociales[youtube]" class="form-control"
                                   value="{{ old('redes_sociales.youtube', $redes['youtube'] ?? '') }}" placeholder="https://youtube.com/@tu-canal">
                        </label>

                        <label class="catalog-social-field">
                            <span class="catalog-social-brand social-x">
                                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18.2 2H22l-8.3 9.5L23.5 22h-7.7l-6-7.8L3 22H-.8l8.9-10.2L-1.3 2h7.9l5.4 7.1L18.2 2Zm-1.3 18h2.1L5.5 3.9H3.2L16.9 20Z"/></svg>
                                X
                            </span>
                            <input type="url" name="redes_sociales[x]" class="form-control"
                                   value="{{ old('redes_sociales.x', $redes['x'] ?? '') }}" placeholder="https://x.com/tu-cuenta">
                        </label>
                    </div>
                </section>

                <div class="text-center mt-4">
                    <button type="submit" class="btn-soft btn-soft-success px-4">
                        <i data-lucide="save" width="16" height="16" stroke-width="1.85" class="me-1 dz-icon"></i>
                        Guardar Cambios
                    </button>
                </div>

            </form>

        </div>
    </div>

</div>

@endsection
