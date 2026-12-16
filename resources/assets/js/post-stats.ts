interface PostStat {
    views?: number;
    likes?: number;
    comments?: number;
}

class PostStats {
    private static readonly REFRESH_INTERVAL = 30000;
    private static inFlight = false;

    public static init(): void {
        if (!document.querySelector('[data-post-stats][data-post-id]')) return;

        void PostStats.refresh();
        window.setInterval(() => {
            if (!document.hidden) void PostStats.refresh();
        }, PostStats.REFRESH_INTERVAL);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) void PostStats.refresh();
        });
        window.addEventListener('post-stats:refresh', () => void PostStats.refresh());
    }

    private static async refresh(): Promise<void> {
        if (PostStats.inFlight) return;

        const containers = Array.from(document.querySelectorAll<HTMLElement>('[data-post-stats][data-post-id]'));
        const url = containers.find((container) => container.dataset.postStats)?.dataset.postStats;
        const ids = Array.from(new Set(
            containers
                .map((container) => container.dataset.postId ?? '')
                .filter((id) => /^[1-9]\d*$/.test(id))
        ));
        if (!url || ids.length === 0) return;

        PostStats.inFlight = true;
        try {
            const response = await fetch(`${url}?ids=${ids.join(',')}`, {
                headers: {Accept: 'application/json'},
                cache: 'no-store'
            });
            if (!response.ok) throw new Error(`HTTP error: ${response.status}`);

            const payload = await response.json() as { stats?: Record<string, PostStat> };
            const stats = payload.stats ?? {};
            containers.forEach((container) => {
                const stat = stats[container.dataset.postId ?? ''];
                if (!stat) return;
                (Object.keys(stat) as Array<keyof PostStat>).forEach((key) => {
                    const value = stat[key];
                    if (typeof value !== 'number') return;
                    container.querySelectorAll<HTMLElement>(`[data-stat="${key}"]`).forEach((label) => {
                        label.textContent = String(value);
                    });
                });
            });
        } catch (error) {
            console.error('Post stats refresh failed:', error);
        } finally {
            PostStats.inFlight = false;
        }
    }
}

document.addEventListener('DOMContentLoaded', () => PostStats.init());
