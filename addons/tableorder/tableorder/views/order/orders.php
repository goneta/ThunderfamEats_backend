<?php
/* Universal QR "My Orders": the orders this browser placed. The browser keeps only the tracking tokens
   (UniversalQrStore.universal_orders); the list itself comes from OrderController::actionOrders (?format=json).
   Layout: with an uploaded restaurant banner the title sits on the banner, without one a plain header with the
   restaurant logo is used. */
$has_banner = !empty($banner_url);
$icon = function ($paths, $size = 18) {
    return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths . '</svg>';
};
$i_clock = '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>';
$i_check = '<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>';
$i_back = '<path d="M19 12H5"/><path d="m11 18-6-6 6-6"/>';
?>
<div id="universal-orders" class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] flex flex-col">

    <?php if ($has_banner): ?>
        <!-- restaurant banner with the title on it -->
        <section class="relative w-full overflow-hidden bg-ink-100" style="height: 150px;">
            <img src="<?php echo CHtml::encode($banner_url) ?>" alt="" class="absolute inset-0 w-full h-full object-cover">
            <div class="absolute inset-0" style="background: linear-gradient(90deg, rgba(0,0,0,.65) 0%, rgba(0,0,0,.25) 70%, rgba(0,0,0,0) 100%);"></div>
            <div class="relative px-5 pt-6 text-white">
                <p class="text-[11px] font-mono uppercase" style="letter-spacing: .28em; opacity: .85;"><?php echo CHtml::encode($merchant_name) ?></p>
                <h1 class="font-display text-[32px] font-bold leading-tight mt-1"><?php echo qt("My Orders") ?></h1>
                <p class="text-[13px]" style="opacity: .9;"><?php echo qt("View and track your recent orders.") ?></p>
            </div>
        </section>
    <?php else: ?>
        <!-- plain header -->
        <header class="bg-white border-b border-ink-100 px-4 py-3 flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-full bg-ember-500 text-white flex items-center justify-center shrink-0 overflow-hidden">
                <?php if (!empty($logo_url)): ?>
                    <img src="<?php echo CHtml::encode($logo_url) ?>" alt="" class="w-full h-full object-cover">
                <?php else: ?>
                    <span class="font-mono text-[15px] font-bold"><?php echo CHtml::encode($initials) ?></span>
                <?php endif; ?>
            </div>
            <div class="leading-none">
                <p class="font-display text-[15px] text-ink-950"><?php echo CHtml::encode($merchant_name) ?></p>
                <p class="text-[10px] text-ink-400 font-mono mt-0.5"><?php echo CHtml::encode($subtitle) ?></p>
            </div>
        </header>
        <div class="px-5 pt-5">
            <h1 class="font-display text-[30px] font-bold text-ink-950 leading-tight"><?php echo qt("My Orders") ?></h1>
            <p class="text-[13.5px] text-ink-500 mt-1"><?php echo qt("View and track your recent orders.") ?></p>
        </div>
    <?php endif; ?>

    <div class="px-4 pt-4 pb-6 flex-1">

        <!-- tabs -->
        <div class="flex border-b border-ink-100 mb-4" role="tablist">
            <button type="button" id="uo-tab-active" data-tab="active" role="tab"
                class="uo-tab flex-1 flex items-center justify-center gap-2 py-3 text-[14px] font-semibold rounded-t-2xl">
                <?php echo $icon($i_clock, 18) ?>
                <span><?php echo qt("Active Orders") ?></span>
                <span id="uo-count" class="rounded-full bg-ember-500 text-white text-[11px] font-bold flex items-center justify-center" style="min-width: 20px; height: 20px; padding: 0 6px;">0</span>
            </button>
            <button type="button" id="uo-tab-recent" data-tab="recent" role="tab"
                class="uo-tab flex-1 flex items-center justify-center gap-2 py-3 text-[14px] font-semibold rounded-t-2xl">
                <?php echo $icon($i_check, 18) ?>
                <span><?php echo qt("Completed Orders") ?></span>
            </button>
        </div>

        <p id="uo-loading" class="text-[13px] text-ink-500 text-center py-6"><?php echo qt("Loading") ?>...</p>
        <p id="uo-empty" class="rounded-2xl bg-white border border-ink-100 px-4 py-8 text-[13px] text-ink-500 text-center" style="display: none;"></p>
        <div id="uo-list" class="flex flex-col gap-3"></div>

        <a href="<?php echo CHtml::encode($menu_url) ?>" class="mt-5 w-full h-12 bg-white border border-ink-200 text-ink-950 text-[14px] font-semibold rounded-2xl flex items-center justify-center gap-2">
            <?php echo $icon($i_back, 18) ?>
            <span><?php echo qt("Back to menu") ?></span>
        </a>
    </div>
</div>

<style>
    #universal-orders .uo-tab { color: #8a8a85; border-bottom: 2px solid transparent; margin-bottom: -1px; }
    #universal-orders .uo-tab.is-on { color: #e8501a; background: #fff1ea; border-bottom-color: #e8501a; }
    #universal-orders .uo-pill { display: inline-flex; align-items: center; gap: 6px; border-radius: 9999px; padding: 5px 12px; font-size: 13px; font-weight: 600; background: #fff1ea; color: #e8501a; }
</style>

<script>
(function () {
    var statusUrl = <?php echo CJavaScript::encode($status_url) ?>;
    var merchantUuid = <?php echo CJavaScript::encode(basename(parse_url($menu_url, PHP_URL_PATH))) ?>;
    var text = {
        track: <?php echo CJavaScript::encode(qt("Track Order")) ?>,
        queue: <?php echo CJavaScript::encode(qt("Queue")) ?>,
        voided: <?php echo CJavaScript::encode(qt("Voided")) ?>,
        refundWallet: <?php echo CJavaScript::encode(qt("Refunded {amount} to your wallet.")) ?>,
        refundOriginal: <?php echo CJavaScript::encode(qt("Refunded {amount} to your original payment method.")) ?>,
        refundPending: <?php echo CJavaScript::encode(qt("Your refund of {amount} is being processed.")) ?>,
        reason: <?php echo CJavaScript::encode(qt("Reason")) ?>,
        noActive: <?php echo CJavaScript::encode(qt("No active orders")) ?>,
        noRecent: <?php echo CJavaScript::encode(qt("No completed orders yet")) ?>
    };
    var svg = function (paths, size) {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + paths + "</svg>";
    };
    var ICON = {
        bag: svg('<path d="M6 8h12l1 12H5L6 8Z"/><path d="M9 8V7a3 3 0 0 1 6 0v1"/>', 16),
        hourglass: svg('<path d="M6 3h12M6 21h12"/><path d="M7 3c0 5 5 6 5 9s-5 4-5 9"/><path d="M17 3c0 5-5 6-5 9s5 4 5 9"/>', 15),
        check: svg('<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>', 15),
        clock: svg('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', 15),
        pin: svg('<path d="M12 21s-6-5.2-6-10a6 6 0 1 1 12 0c0 4.8-6 10-6 10Z"/><circle cx="12" cy="11" r="2.2"/>', 18),
        info: svg('<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>', 16),
        chevron: svg('<path d="m9 6 6 6-6 6"/>', 18)
    };
    var data = { active: [], recent: [] };
    var tab = "active";
    var firstLoad = true;
    var timer = null;

    function el(id) { return document.getElementById(id); }
    function esc(value) {
        var d = document.createElement("div");
        d.textContent = value == null ? "" : value;
        return d.innerHTML;
    }

    // the tokens this browser remembers for this restaurant, last 24 hours
    function tokens() {
        if (userToken()) return [];
        try {
            var store = JSON.parse(localStorage.getItem("UniversalQrStore") || "{}");
            var since = Date.now() - 24 * 60 * 60 * 1000;
            return (store.universal_orders || []).filter(function (o) {
                return o.tracking_token && (!o.merchant_token || o.merchant_token === merchantUuid) && new Date(o.placed_at).getTime() > since;
            }).map(function (o) { return o.tracking_token; });
        } catch (e) {
            return [];
        }
    }

    function stateIcon(state) {
        if (state === "waiting_payment") return ICON.hourglass;
        if (state === "completed" || state === "ready") return ICON.check;
        return ICON.clock;
    }

    // the items of the order: a voided one stays, crossed out, with a VOIDED tag and its reason (like the status page)
    function itemsList(items) {
        if (!items || !items.length) return "";
        return '<div class="mt-3" style="padding-top: 10px; border-top: 1px solid #f1f1ee;">' + items.map(function (i) {
            if (!i.voided) {
                return '<p class="text-[13.5px] text-ink-950 leading-snug py-0.5"><span class="text-ink-500">' + i.qty + "&times;</span> " + esc(i.name) + "</p>";
            }
            return '<div class="py-0.5"><p class="text-[13.5px] leading-snug" style="color: #ef4444; text-decoration: line-through;"><span>' + i.qty + "&times;</span> " + esc(i.name) + "</p>" +
                '<p style="margin-top: 2px;"><span class="inline-flex items-center font-mono uppercase" style="font-size: 10px; font-weight: 700; letter-spacing: .05em; color: #dc2626; background: #fee2e2; border-radius: 4px; padding: 2px 6px;">' + esc(text.voided) + "</span></p>" +
                (i.void_reason ? '<p class="flex items-center gap-1.5" style="margin-top: 4px; padding: 4px 8px; font-size: 11px; font-weight: 500; color: #dc2626; background: #fef2f2; border: 1px solid #fee2e2; border-radius: 4px;">' +
                    '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex: none;"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>' +
                    "<span>" + esc(text.reason) + ": " + esc(i.void_reason) + "</span></p>" : "") + "</div>";
        }).join("") + "</div>";
    }

    // the money given back (wallet / gateway), one green line per kind, under the items
    function refundBox(refunds) {
        if (!refunds || !refunds.length) return "";
        return refunds.map(function (r) {
            var t = r.kind === "wallet" ? text.refundWallet : (r.kind === "pending" ? text.refundPending : text.refundOriginal);
            return '<p class="flex items-center gap-2 rounded-xl px-3 py-2 mt-3 text-[12.5px] leading-snug" style="background: #e9f6ec; color: #2f7d3c;">' +
                '<span style="flex: none; width: 18px; height: 18px; border-radius: 9999px; background: #3f9b4f; color: #fff; font-size: 12px; font-weight: 800; display: inline-flex; align-items: center; justify-content: center;">&#10003;</span>' +
                "<span>" + esc(t.replace("{amount}", r.amount)) + "</span></p>";
        }).join("");
    }

    function card(o) {
        var href = statusUrl + encodeURIComponent(o.token);
        return '<div class="rounded-3xl bg-white border border-ink-100 p-3" style="box-shadow: 0 1px 3px rgba(0,0,0,.05);">' +
            '<div class="flex gap-3">' +
            '<img src="' + esc(o.image) + '" alt="" class="shrink-0 object-cover" style="width: 88px; height: 88px; border-radius: 16px; background: #f1f1ee;">' +
            '<div class="min-w-0 flex-1">' +
            '<a href="' + href + '" class="flex items-start justify-between gap-2">' +
            '<span class="font-display text-[20px] font-bold text-ink-950 leading-tight">' + esc(o.display_order) + "</span>" +
            '<span class="flex items-center gap-1 shrink-0"><span class="font-display text-[18px] font-bold text-ink-950">' + esc(o.total) + '</span><span class="text-ink-400">' + ICON.chevron + "</span></span></a>" +
            '<p class="flex items-center gap-1.5 text-[13px] text-ink-500 mt-0.5"><span>' + ICON.bag + "</span><span>" + esc(o.service_name) + (o.queue_number ? " &middot; " + esc(text.queue) + " " + esc(o.queue_number) : "") + "</span></p>" +
            '<p class="mt-2"><span class="uo-pill">' + stateIcon(o.state) + "<span>" + esc(o.state_label) + "</span></span></p>" +
            "</div></div>" +
            itemsList(o.items) +
            refundBox(o.refunds) +
            (o.note ? '<p class="flex items-start gap-2 rounded-xl bg-ink-50 px-3 py-2.5 mt-3 text-[12.5px] text-ink-600 leading-snug"><span class="text-ink-500 mt-0.5 shrink-0">' + ICON.info + "</span><span>" + esc(o.note) + "</span></p>" : "") +
            '<a href="' + href + '" class="mt-3 w-full h-12 bg-ember-500 text-white text-[14.5px] font-semibold rounded-2xl flex items-center justify-center gap-2">' + ICON.pin + "<span>" + esc(text.track) + "</span></a></div>";
    }

    function render() {
        el("uo-loading").style.display = "none";
        el("uo-count").textContent = data.active.length;
        el("uo-tab-active").classList.toggle("is-on", tab === "active");
        el("uo-tab-recent").classList.toggle("is-on", tab === "recent");
        var list = data[tab];
        el("uo-empty").style.display = list.length ? "none" : "block";
        el("uo-empty").textContent = tab === "active" ? text.noActive : text.noRecent;
        el("uo-list").innerHTML = list.map(card).join("");
    }

    // a logged in customer sees the account's orders of the last 24 hours (other devices included) and not the remembered ones
    function userToken() {
        try {
            return JSON.parse(localStorage.getItem("UniversalQrStore") || "{}").user_token || "";
        } catch (e) {
            return "";
        }
    }

    function refresh() {
        var list = tokens();
        var user = userToken();
        if (!list.length && !user) {
            data = { active: [], recent: [] };
            render();
            return;
        }
        var headers = { Accept: "application/json" };
        if (user) headers["X-Customer-Token"] = user;
        fetch(location.pathname + "?format=json&tokens=" + list.join(","), { headers: headers })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                data = res.details || { active: [], recent: [] };
                listen(data.active.concat(data.recent).map(function (o) { return o.token; }));
                // nothing active but something finished: open the completed list first
                if (firstLoad && !data.active.length && data.recent.length) tab = "recent";
                firstLoad = false;
                render();
                clearTimeout(timer);
                if (data.active.length && !document.hidden) timer = setTimeout(refresh, 15000);
            })
            .catch(function () { el("uo-loading").style.display = "none"; });
    }

    document.querySelectorAll(".uo-tab").forEach(function (b) {
        b.addEventListener("click", function () { tab = b.getAttribute("data-tab"); render(); });
    });
    document.addEventListener("visibilitychange", function () { if (!document.hidden) refresh(); });

    // real time: an order of this customer changed (Pusher, one channel per order named from its secret token); the list
    // is read again and the QR ordering sound plays
    var pusher = null, listening = {};
    function listen(list) {
        if (typeof realtime_enabled === "undefined" || !realtime_enabled || typeof Pusher === "undefined") return;
        try {
            var rs = JSON.parse(realtime_settings);
            if (!pusher) pusher = new Pusher(rs.key, { cluster: rs.cluster });
            list.forEach(function (token) {
                if (!token || listening[token]) return;
                listening[token] = true;
                pusher.subscribe("universal-" + token).bind(rs.event, function (e) {
                    if (!e || e.notification_type !== "universal_order_update") return;
                    var a = document.getElementById("notification-sound");
                    if (a) { a.volume = 1; a.currentTime = 0; a.play().catch(function () {}); }
                    refresh();
                });
            });
        } catch (err) { /* the list still refreshes every 15 seconds */ }
    }
    listen(tokens());
    render();
    el("uo-loading").style.display = "block";
    refresh();
})();
</script>
