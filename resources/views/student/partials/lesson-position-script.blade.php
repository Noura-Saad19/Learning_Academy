{{--
    Reports how far into a video the student has got.

    A row that only says "opened" tells a trainer nothing about whether the
    student watched four minutes or forty, and there are no live sessions to
    ask. The player says where it is every fifteen seconds while it plays and
    once when it stops; the server keeps the deepest point it has been told and
    nothing else.

    It is the student's own report about their own reading. It never marks the
    lesson finished, and a report that fails to send is not worth interrupting a
    lesson for, so failures are ignored.
--}}
<script>
(function () {
    var player = document.getElementById('lesson-player');
    if (!player) { return; }

    var url = @json(route('student.lessons.position', $lesson));
    var token = @json(csrf_token());
    var deepest = 0;
    var timer = null;

    function send() {
        if (!player.duration || !isFinite(player.duration)) { return; }

        var seconds = Math.floor(player.currentTime || 0);
        if (seconds <= deepest) { return; }
        deepest = seconds;

        fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify({seconds: seconds, duration: Math.round(player.duration)}),
            credentials: 'same-origin',
            keepalive: true
        }).catch(function () {});
    }

    player.addEventListener('timeupdate', function () {
        if (timer !== null) { return; }
        timer = setTimeout(function () { timer = null; send(); }, 15000);
    });
    player.addEventListener('pause', send);
    player.addEventListener('ended', send);
})();
</script>
