{{-- N §5.1 — the impressions beacon (one request per page load, after
    load); unchanged from the previous markup, just shared. --}}
<script>
window.addEventListener('load', function () {
    var ids = {{ Js::from($ids) }};
    if (ids.length === 0) return;
    fetch({{ Js::from(url('/e')) }}, {
        method: 'POST',
        keepalive: true,
        headers: {'Content-Type': 'application/json'},
        body: JSON.stringify({t: 'imp', ids: ids})
    });
});
</script>
