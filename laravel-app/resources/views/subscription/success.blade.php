<x-app-layout title="¡Bienvenido a Pro!">
    <div class="flex flex-col items-center justify-center min-h-64 text-center">
        <div class="w-20 h-20 rounded-full flex items-center justify-center mb-6"
            style="background:linear-gradient(135deg,var(--primary),#a855f7);box-shadow:0 8px 32px rgba(124,58,237,0.4);">
            <span class="ms text-white" style="font-size:40px;">workspace_premium</span>
        </div>
        <h1 class="text-3xl font-black mb-3"
            style="background:linear-gradient(135deg,#fbbf24,#f59e0b);-webkit-background-clip:text;-webkit-text-fill-color:transparent;">
            ¡Pago completado!
        </h1>
        <p class="text-base mb-8" style="color:var(--muted);">Bienvenido al plan Pro. Ya tienes mensajes TTS ilimitados.
        </p>
        <a href="{{ route('dashboard') }}"
            class="flex items-center gap-2 px-6 py-3 rounded-xl text-sm font-bold text-white"
            style="background:linear-gradient(135deg,var(--primary),#a855f7);box-shadow:0 4px 16px rgba(124,58,237,0.3);">
            <span class="ms" style="font-size:18px;">dashboard</span>
            Ir al panel de control
        </a>
    </div>
</x-app-layout>