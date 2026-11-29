@props(['posts', 'commentsVerified', 'commentsNotVerified', 'analytics' => []])

<script>
    window.dashboardData = {{ \Illuminate\Support\Js::from([
        'posts' => $posts,
        'commentsVerified' => $commentsVerified,
        'commentsNotVerified' => $commentsNotVerified,
        ...$analytics,
    ]) }};
</script>
