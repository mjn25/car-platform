{{-- §25 — the toast mount point: one per layout; the server flash
    (session('toast') = ['message', 'variant']) rides data-toast-payload.
    toast.js prints, caps at three and auto-dismisses. --}}
<div id="toasts" @if (session('toast')) data-toast-payload="{{ json_encode(session('toast'), JSON_UNESCAPED_UNICODE) }}" @endif
     class="pointer-events-none fixed inset-x-0 bottom-0 z-[90]"></div>
