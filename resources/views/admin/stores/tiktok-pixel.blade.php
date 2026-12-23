@extends('layouts.admin')

@section('meta_title', 'Integraciones | TikTok Pixel')

@section('content')
<div class="integration-page">
    <style>
        .integration-page { max-width: 860px; margin: 0 auto; padding-bottom: 90px; }
        .integration-hero { display:flex; align-items:center; justify-content:space-between; gap:20px; margin-bottom:20px; }
        .integration-title { display:flex; align-items:center; gap:14px; }
        .integration-title h1 { margin:0; color:#172033; font-size:clamp(1.55rem, 3vw, 2rem); }
        .integration-title p { margin:6px 0 0; color:#718096; }
        .integration-back { display:grid; place-items:center; width:40px; height:40px; border:1px solid #dce3ec; border-radius:12px; color:#172033; text-decoration:none; }
        .integration-back svg { width:20px; height:20px; }
        .integration-card { padding:24px; background:#fff; border:1px solid #e4e9f0; border-radius:16px; box-shadow:0 8px 24px rgba(23,32,51,.05); }
        .integration-card h2 { margin:0; color:#172033; font-size:1.15rem; }
        .integration-card > p { margin:7px 0 22px; color:#718096; }
        .integration-field { display:grid; gap:8px; margin-top:16px; }
        .integration-field label { color:#263449; font-size:.9rem; font-weight:700; }
        .integration-field input { width:100%; min-height:46px; padding:10px 12px; border:1px solid #d7e0ea; border-radius:10px; box-sizing:border-box; color:#172033; font:inherit; }
        .integration-field small { color:#718096; font-size:.88rem; }
        .integration-actions { display:flex; justify-content:flex-end; margin-top:22px; }
        .integration-submit { min-height:46px; padding:0 22px; border:0; border-radius:10px; background:#111827; color:#fff; font-weight:800; cursor:pointer; }
        @media (max-width:760px) { .integration-page { padding:0 14px 90px; } .integration-hero { align-items:flex-start; } .integration-card { padding:18px; border-radius:12px; } .integration-submit { width:100%; } }
    </style>

    <div class="integration-hero">
        <div class="integration-title">
            <a href="{{ route('admin.configuration') }}" class="integration-back" aria-label="Volver a configuración">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
            </a>
            <div>
                <h1>TikTok Pixel</h1>
                <p>Mide visitas, productos agregados y compras de tu tienda.</p>
            </div>
        </div>
        <span class="plan-pill">{{ $store->planLabel() }}</span>
    </div>

    @if (session('success'))<div class="flash success">{{ session('success') }}</div>@endif
    @if ($errors->any())<div class="flash error">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif

    @if(auth()->user()->stores()->count() > 1)
        <form method="GET" action="{{ route('admin.integrations.tiktok-pixel') }}" style="margin-bottom:16px">
            <label for="tiktok_store_id" style="display:block;margin-bottom:8px;color:#263449;font-size:.9rem;font-weight:700">Tienda</label>
            <select id="tiktok_store_id" name="store_id" onchange="this.form.submit()" style="width:100%;min-height:46px;padding:10px 12px;border:1px solid #d7e0ea;border-radius:10px;color:#172033;font:inherit">
                @foreach(auth()->user()->stores()->orderBy('name')->get() as $userStore)
                    <option value="{{ $userStore->id }}" @selected($userStore->id === $store->id)>{{ $userStore->name }}</option>
                @endforeach
            </select>
        </form>
    @endif

    <section class="integration-card">
        <h2>Configuración de TikTok</h2>
        <p>El Pixel ID se publica en la tienda. El token de Events API se guarda cifrado y nunca se expone al navegador.</p>

        @if($store->allowsTikTokPixel())
            <form method="POST" action="{{ route('admin.integrations.tiktok-pixel.update') }}">
                @csrf
                <input type="hidden" name="store_id" value="{{ $store->id }}">
                <div class="integration-field">
                    <label for="tiktok_pixel_id">Pixel ID</label>
                    <input id="tiktok_pixel_id" type="text" name="tiktok_pixel_id" value="{{ old('tiktok_pixel_id', $store->tiktok_pixel_id) }}" maxlength="100" placeholder="Ej: ABC123XYZ">
                    <small>Obtén este valor en TikTok Ads Manager → Assets → Events → Web Events.</small>
                </div>

                <div class="integration-field">
                    <label for="tiktok_events_api_token">Access Token de Events API (opcional)</label>
                    <input id="tiktok_events_api_token" type="password" name="tiktok_events_api_token" value="" placeholder="{{ $store->tiktok_events_api_token ? 'Guardado. Escribe uno nuevo para cambiarlo.' : 'Token de TikTok' }}">
                    <small>Solo es necesario para enviar conversiones desde el servidor.</small>
                </div>

                @if($store->tiktok_events_api_token)
                    <label class="integration-checkbox">
                        <input type="checkbox" name="clear_tiktok_events_api_token" value="1">
                        <span>Eliminar el token guardado</span>
                    </label>
                @endif

                <div class="integration-field">
                    <label for="tiktok_test_event_code">Test Event Code (opcional)</label>
                    <input id="tiktok_test_event_code" type="text" name="tiktok_test_event_code" value="{{ old('tiktok_test_event_code', $store->tiktok_test_event_code) }}" maxlength="100" placeholder="Código de prueba">
                </div>

                <div class="integration-actions"><button type="submit" class="integration-submit">Guardar TikTok</button></div>
            </form>
        @else
            <p><small>Actualiza a Premium para activar TikTok Pixel.</small></p>
        @endif
    </section>
</div>
@endsection
