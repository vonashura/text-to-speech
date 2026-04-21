<x-app-layout title="Planes y precios">

    <div class="max-w-4xl mx-auto">

        {{-- Hero --}}
        <div class="text-center mb-10">
            <h1 class="text-4xl font-black mb-2"
                style="background:linear-gradient(135deg,#e2d9ff,var(--accent));-webkit-background-clip:text;-webkit-text-fill-color:transparent;">
                Elige tu plan
            </h1>
            <p class="text-base" style="color:var(--muted);">Escucha los mensajes de tu chat en directo, con la voz perfecta.</p>
        </div>

        {{-- Plans grid --}}
        <div class="grid gap-6 mb-12" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr));">

            {{-- ── Plan Free ── --}}
            <div class="p-7 rounded-2xl transition hover:-translate-y-0.5"
                 style="background:var(--surface);border:1px solid var(--border);">

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold mb-4"
                      style="background:rgba(86,96,128,0.1);color:var(--muted);border:1px solid var(--border);">
                    <span class="ms" style="font-size:15px;">bolt</span> Free
                </span>

                <div class="flex items-baseline gap-1 mb-2">
                    <span class="text-5xl font-black">0€</span>
                    <span class="text-sm" style="color:var(--muted);">/mes</span>
                </div>
                <p class="text-sm mb-6" style="color:var(--muted);">Perfecto para empezar a streamear con TTS.</p>

                <ul class="space-y-3 mb-8">
                    @foreach([
                        [true,  '50 mensajes TTS al día'],
                        [true,  'Integración con Twitch'],
                        [true,  'Integración con TikTok Live'],
                        [true,  'Overlay para OBS'],
                        [false, 'Mensajes ilimitados'],
                        [false, 'Soporte prioritario'],
                    ] as [$inc, $feat])
                        <li class="flex items-center gap-2.5 text-sm">
                            <span class="ms" style="font-size:18px;color:{{ $inc ? 'var(--success)' : 'var(--muted)' }};opacity:{{ $inc ? '1' : '0.4' }};">
                                {{ $inc ? 'check_circle' : 'cancel' }}
                            </span>
                            <span style="color:{{ $inc ? 'var(--text)' : 'var(--muted)' }};">{{ $feat }}</span>
                        </li>
                    @endforeach
                </ul>

                @if(!$isPro)
                    <div class="flex items-center justify-center gap-2 py-3 rounded-xl text-sm font-semibold"
                         style="background:rgba(86,96,128,0.08);color:var(--muted);border:1px solid var(--border);">
                        <span class="ms" style="font-size:16px;">check</span> Plan actual
                    </div>
                @else
                    <form method="POST" action="{{ route('subscription.cancel') }}">
                        @csrf
                        <button type="submit"
                                class="w-full py-3 rounded-xl text-sm font-semibold transition-colors"
                                style="background:var(--surface2);color:var(--muted);border:1px solid var(--border);cursor:pointer;font-family:inherit;"
                                onclick="return confirm('¿Confirmar cancelación del plan Pro?')">
                            Cancelar plan Pro
                        </button>
                    </form>
                @endif
            </div>

            {{-- ── Plan Pro ── --}}
            <div class="p-7 rounded-2xl relative overflow-hidden transition hover:-translate-y-0.5"
                 style="background:linear-gradient(135deg,rgba(124,58,237,0.07) 0%,var(--surface) 60%);border:1px solid rgba(124,58,237,0.4);">

                {{-- Glow --}}
                <div style="position:absolute;top:-60px;right:-60px;width:220px;height:220px;background:radial-gradient(circle,rgba(124,58,237,0.2) 0%,transparent 70%);pointer-events:none;"></div>

                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold mb-4"
                      style="background:rgba(234,179,8,0.12);color:#fbbf24;border:1px solid rgba(234,179,8,0.25);">
                    <span class="ms" style="font-size:15px;">workspace_premium</span> Pro
                </span>

                <div class="flex items-baseline gap-1 mb-2">
                    <span class="text-5xl font-black">9,99€</span>
                    <span class="text-sm" style="color:var(--muted);">/mes</span>
                </div>
                <p class="text-sm mb-6" style="color:var(--muted);">Para streamers en serio. Sin límites, sin paradas.</p>

                <ul class="space-y-3 mb-8">
                    @foreach([
                        'Mensajes TTS ilimitados',
                        'Integración con Twitch',
                        'Integración con TikTok Live',
                        'Overlay premium para OBS',
                        'Soporte prioritario',
                        'Acceso a nuevas voces avant-première',
                    ] as $feat)
                        <li class="flex items-center gap-2.5 text-sm">
                            <span class="ms" style="font-size:18px;color:var(--success);">check_circle</span>
                            {{ $feat }}
                        </li>
                    @endforeach
                </ul>

                @if($isPro)
                    <div class="flex items-center justify-center gap-2 py-3 rounded-xl text-sm font-semibold mb-3"
                         style="background:rgba(124,58,237,0.12);color:var(--accent);border:1px solid rgba(124,58,237,0.3);">
                        <span class="ms" style="font-size:16px;">workspace_premium</span> Plan actual
                    </div>
                    <div class="text-center">
                        <a href="{{ route('subscription.billing') }}"
                           class="inline-flex items-center gap-1.5 text-sm transition-colors"
                           style="color:var(--muted);"
                           onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--muted)'">
                            <span class="ms" style="font-size:16px;">receipt_long</span>
                            Gestionar facturación
                        </a>
                    </div>
                @else
                    <form method="POST" action="{{ route('subscription.checkout') }}">
                        @csrf
                        <button type="submit"
                                class="w-full flex items-center justify-center gap-2 py-3 rounded-xl text-sm font-bold text-white"
                                style="background:linear-gradient(135deg,var(--primary),#a855f7);border:none;cursor:pointer;font-family:inherit;box-shadow:0 4px 20px rgba(124,58,237,0.35);">
                            <span class="ms" style="font-size:18px;">rocket_launch</span>
                            Suscribirse a Pro
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- FAQ --}}
        <div class="max-w-xl mx-auto">
            <h2 class="text-xl font-bold text-center mb-5">Preguntas frecuentes</h2>
            <div class="space-y-2" x-data="{ open: null }">
                @foreach([
                    ['¿Puedo cancelar cuando quiera?', 'Sí, puedes cancelar tu suscripción Pro en cualquier momento. Seguirás con acceso hasta el final del período de facturación actual.'],
                    ['¿Qué pasa si alcanzo el límite Free?', 'Cuando tu bot alcanza los 50 mensajes diarios, simplemente deja de procesar nuevos mensajes hasta el día siguiente. Se reinicia automáticamente cada día.'],
                    ['¿Cómo funciona el overlay de OBS?', 'Recibirás una URL única. Añádela como "Browser Source" en OBS Studio o Streamlabs con un tamaño de 800px de ancho. El fondo es transparente.'],
                    ['¿Qué plataformas están soportadas?', 'Actualmente soportamos Twitch (mediante OAuth) y TikTok Live (mediante tu nombre de usuario). Ambos funcionan simultáneamente.'],
                ] as $i => [$q, $a])
                    <div class="rounded-xl overflow-hidden" style="border:1px solid var(--border);">
                        <button class="w-full flex items-center justify-between gap-3 px-5 py-4 text-sm font-semibold text-left"
                                style="background:var(--surface);border:none;cursor:pointer;color:var(--text);font-family:inherit;"
                                onclick="toggleFaq({{ $i }})">
                            {{ $q }}
                            <span class="ms flex-shrink-0" style="color:var(--muted);font-size:20px;" id="faq-icon-{{ $i }}">expand_more</span>
                        </button>
                        <div id="faq-body-{{ $i }}" class="hidden px-5 pb-4 text-sm" style="color:var(--muted);line-height:1.8;background:var(--surface);">
                            {{ $a }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <script>
        function toggleFaq(i) {
            const body = document.getElementById('faq-body-' + i);
            const icon = document.getElementById('faq-icon-' + i);
            const open = !body.classList.contains('hidden');
            body.classList.toggle('hidden', open);
            icon.textContent = open ? 'expand_more' : 'expand_less';
        }
    </script>
</x-app-layout>
