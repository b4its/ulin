@php
    $skeletonVariant = $variant ?? 'public';
@endphp
<div id="ulin-boot-skeleton" aria-hidden="true">
    @if ($skeletonVariant === 'panel')
        <div class="ulin-skel-sb">
            <div style="display:flex;align-items:center;gap:12px;margin-bottom:8px;">
                <div class="ulin-shimmer-sb" style="width:34px;height:34px;border-radius:10px;"></div>
                <div style="flex:1;display:flex;flex-direction:column;gap:6px;">
                    <div class="ulin-shimmer-sb" style="height:14px;width:58%;"></div>
                    <div class="ulin-shimmer-sb" style="height:9px;width:82%;"></div>
                </div>
            </div>
            @for ($i = 0; $i < 7; $i++)
                <div class="ulin-shimmer-sb" style="height:36px;width:100%;"></div>
            @endfor
            <div style="margin-top:auto;">
                <div class="ulin-shimmer-sb" style="height:48px;width:100%;border-radius:12px;"></div>
            </div>
        </div>
    @endif

    <div class="ulin-skel-main" @if ($skeletonVariant !== 'panel') style="max-width:1280px;margin:0 auto;width:100%;" @endif>
        <div class="ulin-skel-box" style="display:flex;align-items:center;justify-content:space-between;gap:16px;">
            <div style="flex:1;display:flex;flex-direction:column;gap:8px;">
                <div class="ulin-shimmer" style="height:11px;width:140px;"></div>
                <div class="ulin-shimmer" style="height:22px;width:min(320px,70%);"></div>
            </div>
            <div style="display:flex;gap:10px;">
                <div class="ulin-shimmer" style="height:36px;width:36px;border-radius:10px;"></div>
                <div class="ulin-shimmer" style="height:36px;width:120px;border-radius:999px;"></div>
            </div>
        </div>

        <div class="ulin-skel-grid">
            @for ($k = 0; $k < 4; $k++)
                <div class="ulin-skel-box" style="display:flex;flex-direction:column;gap:10px;">
                    <div class="ulin-shimmer" style="height:11px;width:45%;"></div>
                    <div class="ulin-shimmer" style="height:28px;width:35%;"></div>
                    <div class="ulin-shimmer" style="height:10px;width:75%;"></div>
                </div>
            @endfor
        </div>

        <div class="ulin-skel-box" style="flex:1;display:flex;flex-direction:column;gap:14px;min-height:260px;">
            <div style="display:flex;justify-content:space-between;gap:12px;">
                <div class="ulin-shimmer" style="height:20px;width:220px;"></div>
                <div class="ulin-shimmer" style="height:34px;width:150px;border-radius:999px;"></div>
            </div>
            <div class="ulin-shimmer" style="height:12px;width:92%;"></div>
            <div class="ulin-shimmer" style="height:12px;width:85%;"></div>
            <div class="ulin-shimmer" style="height:140px;width:100%;border-radius:14px;"></div>
        </div>
    </div>
</div>
<script>
    (function () {
        var revealed = false;
        function revealBoot() {
            if (revealed) return;
            revealed = true;
            var root = document.documentElement;
            var sk = document.getElementById('ulin-boot-skeleton');
            if (sk) {
                sk.classList.add('ulin-skel-fade');
                setTimeout(function () {
                    if (sk && sk.parentNode) sk.parentNode.removeChild(sk);
                }, 180);
            }
            root.classList.remove('ulin-booting');
        }
        function stylesheetsReady() {
            var links = document.querySelectorAll('link[rel="stylesheet"]');
            var appCssFound = false;
            for (var i = 0; i < links.length; i++) {
                var href = links[i].getAttribute('href') || '';
                if (!href || href.indexOf('fonts.googleapis.com') !== -1 || links[i].getAttribute('media') === 'print') {
                    continue;
                }
                appCssFound = true;
                try {
                    if (!links[i].sheet) return false;
                } catch (e) {
                    return false;
                }
            }
            return appCssFound || document.readyState === 'complete';
        }
        window.__ulinRevealBoot = revealBoot;
        if (stylesheetsReady()) {
            requestAnimationFrame(revealBoot);
        } else {
            document.querySelectorAll('link[rel="stylesheet"]').forEach(function (link) {
                var href = link.getAttribute('href') || '';
                if (href.indexOf('fonts.googleapis.com') !== -1) return;
                link.addEventListener('load', function () {
                    if (stylesheetsReady()) requestAnimationFrame(revealBoot);
                }, { once: true });
                link.addEventListener('error', function () {
                    requestAnimationFrame(revealBoot);
                }, { once: true });
            });
            document.addEventListener('DOMContentLoaded', function () {
                if (stylesheetsReady()) requestAnimationFrame(revealBoot);
            }, { once: true });
            window.addEventListener('load', revealBoot, { once: true });
            setTimeout(revealBoot, 1800);
        }
    })();
</script>
