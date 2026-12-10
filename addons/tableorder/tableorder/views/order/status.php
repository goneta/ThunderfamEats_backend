<?php
/* Universal QR order status page. $data comes from OrderController::statusData(); the script below
   refreshes it from the same address (?format=json) while the order is still moving.
   Layout follows the "Payment Waiting Screen" mock-up (docs/screenshot). */
?>
<div id="universal-status" class="mx-auto relative min-h-screen bg-ink-50 shadow-2xl max-w-[480px] flex flex-col">

    <header class="bg-white border-b border-ink-100 px-4 py-3 flex items-center gap-2.5">
        <div id="us-logo" class="w-9 h-9 rounded-full bg-ember-500 text-white flex items-center justify-center shrink-0 overflow-hidden"></div>
        <div class="leading-none">
            <p id="us-merchant" class="font-display text-[15px] text-ink-950"></p>
            <p id="us-subtitle" class="text-[10px] text-ink-400 font-mono mt-0.5"></p>
        </div>
    </header>

    <div class="px-4 pt-6 pb-6 flex-1">
        <div class="text-center mb-4">
            <h1 id="us-state" class="font-display text-[28px] font-bold text-ink-950 leading-tight"></h1>
            <p id="us-service" class="text-[14px] text-ink-500 mt-1"></p>
        </div>

        <!-- "Notify when ready" -->
        <div id="us-ready" class="us-ready" role="status" aria-live="polite" style="display: none;">
            <span class="us-ready-icon"><svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"/></svg></span>
            <div>
                <p class="us-ready-title"><?php echo qt("Your order is ready!") ?></p>
                <p id="us-ready-text" class="us-ready-text"><?php echo qt("Please collect it at the counter.") ?></p>
            </div>
        </div>

        <!-- status + numbers -->
        <div class="rounded-3xl bg-white border border-ink-100 px-4 pt-5 pb-4" style="box-shadow: 0 1px 3px rgba(0,0,0,.05);">
            <div id="us-wait" class="flex flex-col items-center pb-4 mb-4 border-b border-ink-100" style="display: none;">
                <div id="us-wait-icon" class="rounded-full flex items-center justify-center" style="width: 56px; height: 56px; background: #fff1ea; color: #e8501a;"></div>
                <span id="us-wait-pill" class="mt-3 rounded-full px-4 py-1.5 text-[14px] font-semibold" style="background: #fff1ea; color: #e8501a;"></span>
            </div>

            <div id="us-steps-card" class="rounded-2xl bg-leaf-50 border border-leaf-100 p-4 mb-4" style="display: none;">
                <div id="us-steps" class="flex items-center justify-between"></div>
            </div>

            <div class="flex items-stretch">
                <div class="flex-1 text-center">
                    <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Order number") ?></p>
                    <p id="us-order" class="font-display text-[24px] font-bold text-ink-950 mt-1"></p>
                </div>
                <div id="us-queue-box" class="flex-1 text-center border-l border-ink-100" style="display: none;">
                    <p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono"><?php echo qt("Queue number") ?></p>
                    <p id="us-queue" class="font-display font-bold text-ember-600" style="font-size: 40px; line-height: 1.1;"></p>
                </div>
            </div>
        </div>

        <!-- items -->
        <div class="rounded-3xl bg-white border border-ink-100 p-3 mt-3" style="box-shadow: 0 1px 3px rgba(0,0,0,.05);">
            <div class="flex gap-3">
                <img id="us-photo" src="" alt="" class="shrink-0 object-cover" style="width: 88px; height: 88px; border-radius: 16px; background: #f1f1ee; display: none;">
                <div class="min-w-0 flex-1">
                    <div id="us-items"></div>
                    <p class="mt-2"><span id="us-paid-pill" class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-[13px] font-semibold" style="background: #fff1ea; color: #e8501a;"></span></p>
                </div>
            </div>
            <div class="border-t border-ink-100 mt-3 pt-2 text-right">
                <span id="us-total" class="font-display text-[20px] font-bold text-ink-950"></span>
            </div>
        </div>

        <button type="button" id="us-details-open" class="mt-3 w-full h-12 bg-white border border-ink-200 text-ink-950 text-[14px] font-semibold rounded-2xl flex items-center justify-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 3h8l3 3v15H5V3h3Z"/><path d="M9 11h6M9 15h6M9 7h3"/></svg>
            <span><?php echo qt("View order details") ?></span>
        </button>

        <!-- notes -->
        <div id="us-expired" class="us-note" style="display: none;">
            <span class="us-note-icon">!</span>
            <p><?php echo qt("This order was cancelled because the payment was not completed in time.") ?></p>
        </div>
        <div id="us-refund" class="us-note" style="display: none; background: #e9f6ec; color: #2f7d3c;">
            <span class="us-note-icon" style="background: #3f9b4f;">&#10003;</span>
            <p id="us-refund-text"></p>
        </div>
        <div id="us-counter" class="us-note" style="display: none;">
            <span class="us-note-icon">!</span>
            <p><?php echo qt("Please pay at the counter. Your order goes to the kitchen once your payment is received.") ?></p>
        </div>
        <div id="us-instruction-box" class="us-note" style="display: none;">
            <span class="us-note-icon">!</span>
            <p id="us-instruction"></p>
        </div>

        <a id="us-pay" href="#" class="mt-4 w-full h-12 bg-ember-500 text-white text-[14.5px] font-semibold rounded-2xl flex items-center justify-center" style="display: none;">
            <?php echo qt("Complete payment") ?>
        </a>
        <a id="us-menu" href="#" class="mt-4 w-full h-12 bg-white border border-ink-200 text-ink-950 text-[14px] font-semibold rounded-2xl flex items-center justify-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"/><path d="m11 18-6-6 6-6"/></svg>
            <span><?php echo qt("Back to menu") ?></span>
        </a>
    </div>
</div>

<!-- ORDER DETAILS: a sheet over the page, its header and button stay, only the body scrolls, the page behind does not -->
<div id="us-details" style="display: none; position: fixed; inset: 0; z-index: 60;" role="dialog" aria-modal="true" aria-labelledby="us-details-title">
    <div id="us-details-backdrop" style="position: absolute; inset: 0; background: rgba(0,0,0,.5);"></div>
    <div class="bg-ink-50" style="position: absolute; left: 0; right: 0; bottom: 0; margin: 0 auto; max-width: 480px; max-height: 88vh; display: flex; flex-direction: column; border-radius: 24px 24px 0 0; box-shadow: 0 -8px 30px rgba(0,0,0,.2);">
        <div class="px-4 py-3 flex items-center justify-between" style="flex: none;">
            <h2 id="us-details-title" class="font-display text-[17px] font-semibold text-ink-950"><?php echo qt("Order details") ?></h2>
            <button type="button" id="us-details-x" aria-label="<?php echo qt("Close") ?>" class="w-8 h-8 rounded-full bg-ink-100 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <div id="us-details-body" class="px-4 pb-3" style="flex: 1 1 auto; overflow-y: auto; min-height: 0;"></div>
        <div class="px-4 py-3 border-t border-ink-100" style="flex: none;">
            <button type="button" id="us-details-close" class="w-full h-12 bg-ember-500 text-white text-[14.5px] font-semibold rounded-2xl"><?php echo qt("Close") ?></button>
        </div>
    </div>
</div>

<style>
    #universal-status .us-ready { display: flex; align-items: center; gap: 12px; margin-bottom: 12px; padding: 14px 16px; border-radius: 20px; background: #16a34a; color: #fff; animation: us-pop .5s ease-out; }
    #universal-status .us-ready-icon { flex: none; width: 40px; height: 40px; border-radius: 9999px; background: rgba(255,255,255,.22); display: flex; align-items: center; justify-content: center; }
    #universal-status .us-ready-title { font-weight: 800; font-size: 17px; line-height: 1.2; }
    #universal-status .us-ready-text { font-size: 13px; opacity: .92; margin-top: 2px; }
    @keyframes us-pop { 0% { transform: scale(.94); opacity: 0; } 100% { transform: scale(1); opacity: 1; } }
    #universal-status .us-note { display: flex; align-items: center; gap: 12px; margin-top: 12px; padding: 14px 16px; border-radius: 20px; background: #fff1ea; color: #3f3f3a; font-size: 14px; line-height: 1.45; }
    #universal-status .us-note-icon { flex: none; width: 36px; height: 36px; border-radius: 9999px; background: #ff6b35; color: #fff; font-weight: 800; font-size: 20px; display: flex; align-items: center; justify-content: center; }
</style>

<script>
(function () {
    var text = {
        paid: <?php echo CJavaScript::encode(qt("Paid")) ?>,
        unpaid: <?php echo CJavaScript::encode(qt("Not paid yet")) ?>,
        awaitCounter: <?php echo CJavaScript::encode(qt("Awaiting counter payment")) ?>,
        voided: <?php echo CJavaScript::encode(qt("Voided")) ?>,
        refundWallet: <?php echo CJavaScript::encode(qt("Refunded {amount} to your wallet.")) ?>,
        refundOriginal: <?php echo CJavaScript::encode(qt("Refunded {amount} to your original payment method.")) ?>,
        refundPending: <?php echo CJavaScript::encode(qt("Your refund of {amount} is being processed.")) ?>,
        refundedWalletLabel: <?php echo CJavaScript::encode(qt("Refunded to wallet")) ?>,
        refundedOriginalLabel: <?php echo CJavaScript::encode(qt("Refunded to original payment method")) ?>,
        refundPendingLabel: <?php echo CJavaScript::encode(qt("Refund being processed")) ?>,
        reason: <?php echo CJavaScript::encode(qt("Reason")) ?>,
        awaitOnline: <?php echo CJavaScript::encode(qt("Awaiting payment")) ?>,
        cancelled: <?php echo CJavaScript::encode(qt("Cancelled")) ?>,
        ready: <?php echo CJavaScript::encode(qt("Your order is ready!")) ?>,
        order: <?php echo CJavaScript::encode(qt("Order")) ?>,
        orderNo: <?php echo CJavaScript::encode(qt("Order number")) ?>,
        queue: <?php echo CJavaScript::encode(qt("Queue number")) ?>,
        type: <?php echo CJavaScript::encode(qt("Order type")) ?>,
        placed: <?php echo CJavaScript::encode(qt("Placed on")) ?>,
        status: <?php echo CJavaScript::encode(qt("Status")) ?>,
        items: <?php echo CJavaScript::encode(qt("Items")) ?>,
        summary: <?php echo CJavaScript::encode(qt("Price details")) ?>,
        customer: <?php echo CJavaScript::encode(qt("Customer")) ?>,
        name: <?php echo CJavaScript::encode(qt("Name")) ?>,
        mobile: <?php echo CJavaScript::encode(qt("Mobile number")) ?>,
        email: <?php echo CJavaScript::encode(qt("Email")) ?>,
        payment: <?php echo CJavaScript::encode(qt("Payment")) ?>,
        method: <?php echo CJavaScript::encode(qt("Payment method")) ?>,
        paidStatus: <?php echo CJavaScript::encode(qt("Payment status")) ?>,
        notes: <?php echo CJavaScript::encode(qt("Notes")) ?>,
        loading: <?php echo CJavaScript::encode(qt("Loading")) ?>,
        noDetails: <?php echo CJavaScript::encode(qt("The order details are not available right now.")) ?>
    };
    var data = <?php echo CJavaScript::encode(json_encode($data)) ?>;
    data = typeof data === "string" ? JSON.parse(data) : data;
    var finished = ["completed", "cancelled"];
    var timer = null;
    var svg = function (paths, size) {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="' + size + '" height="' + size + '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + paths + "</svg>";
    };
    var ICON = {
        hourglass: svg('<path d="M6 3h12M6 21h12"/><path d="M7 3c0 5 5 6 5 9s-5 4-5 9"/><path d="M17 3c0 5-5 6-5 9s5 4 5 9"/>', 28),
        cancel: svg('<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>', 28),
        clock: svg('<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>', 15),
        check: svg('<circle cx="12" cy="12" r="9"/><path d="m8.5 12.5 2.5 2.5 4.5-5"/>', 15)
    };

    function el(id) { return document.getElementById(id); }
    function esc(value) {
        var d = document.createElement("div");
        d.textContent = value == null ? "" : value;
        return d.innerHTML;
    }

    function render(d) {
        el("us-merchant").textContent = d.merchant_name;
        el("us-subtitle").textContent = d.subtitle;
        el("us-logo").innerHTML = d.logo_url
            ? '<img src="' + esc(d.logo_url) + '" alt="" class="w-full h-full object-cover">'
            : '<span class="font-mono text-[15px] font-bold">' + esc(d.initials) + "</span>";
        el("us-state").textContent = d.state_label;
        el("us-service").textContent = d.service_name;
        el("us-order").textContent = d.display_order;
        el("us-queue-box").style.display = d.queue_number ? "block" : "none";
        el("us-queue").textContent = d.queue_number;
        el("us-total").textContent = d.total;
        el("us-menu").href = d.menu_url;

        // waiting for the payment, or cancelled: an icon with a pill; otherwise the progress steps
        var waiting = d.state === "waiting_payment", cancelled = d.state === "cancelled";
        el("us-wait").style.display = waiting || cancelled ? "flex" : "none";
        if (waiting || cancelled) {
            el("us-wait-icon").innerHTML = waiting ? ICON.hourglass : ICON.cancel;
            el("us-wait-pill").textContent = cancelled ? text.cancelled : (d.pay_at_counter ? text.awaitCounter : text.awaitOnline);
        }

        // same look as the progress of the table ordering page (components/order-details.php)
        var check = '<svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6 9 17l-5-5"/></svg>';
        el("us-steps-card").style.display = d.steps.length ? "block" : "none";
        el("us-steps").innerHTML = d.steps.map(function (st, index) {
            var next = d.steps[index + 1];
            var html = '<div class="flex flex-col items-center gap-1.5 flex-1">' +
                '<div class="step-dot w-7 h-7 rounded-full flex items-center justify-center text-[13px] ' + (st.done ? "bg-leaf-500 text-white" : "bg-ink-200 text-ink-400") + '">' + (st.done ? check : "") + "</div>" +
                '<span class="text-[9.5px] text-leaf-700 text-center">' + esc(st.label) + "</span></div>";
            if (next) {
                html += '<div class="flex-1 h-[2px] mx-2 -mt-4 ' + (st.done && next.done ? "bg-leaf-300" : "bg-ink-200") + '"></div>';
            }
            return html;
        }).join("");

        var first = d.items[0];
        el("us-photo").style.display = first && first.image ? "block" : "none";
        if (first && first.image) el("us-photo").src = first.image;
        el("us-items").innerHTML = d.items.map(function (i) {
            return itemLine(i);
        }).join("");

        var pill = el("us-paid-pill");
        pill.innerHTML = (d.paid ? ICON.check : ICON.clock) + "<span>" + esc(d.paid ? text.paid : text.unpaid) + "</span>";
        pill.style.background = d.paid ? "#e9f6ec" : "#fff1ea";
        pill.style.color = d.paid ? "#2f7d3c" : "#e8501a";

        el("us-instruction-box").style.display = d.instruction ? "flex" : "none";
        el("us-instruction").textContent = d.instruction;
        el("us-counter").style.display = d.pay_at_counter ? "flex" : "none";
        el("us-expired").style.display = d.expired ? "flex" : "none";
        // the money given back (wallet / gateway), one line per kind
        var refundLines = (d.refunds || []).map(function (r) {
            var t = r.kind === "wallet" ? text.refundWallet : (r.kind === "pending" ? text.refundPending : text.refundOriginal);
            return esc(t.replace("{amount}", r.amount));
        });
        el("us-refund").style.display = refundLines.length ? "flex" : "none";
        el("us-refund-text").innerHTML = refundLines.join("<br>");
        el("us-ready").style.display = d.notify_ready && d.state === "ready" ? "flex" : "none";
        if (d.instruction) el("us-ready-text").textContent = d.instruction;
        el("us-pay").style.display = d.pay_url ? "flex" : "none";
        if (d.pay_url) el("us-pay").href = d.pay_url;
    }

    // the order has just become ready: a short double beep, a vibration and the tab title (the browser may refuse the
    // sound until the customer has touched the page, the green banner is always shown)
    var titleTimer = null;
    // the sound of the QR ordering pages (the layout holds the audio element); false when there is none
    function playNotify() {
        var a = document.getElementById("notification-sound");
        if (!a) return false;
        a.volume = 1;
        a.currentTime = 0;
        a.play().catch(function () {});
        return true;
    }

    function alertReady() {
        try { if (navigator.vibrate) navigator.vibrate([250, 120, 250]); } catch (e) {}
        if (playNotify()) {
            // the shared sound plays; the title below still flashes
        } else try {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            if (Ctx) {
                var ctx = new Ctx();
                [0, 0.28].forEach(function (at) {
                    var osc = ctx.createOscillator(), gain = ctx.createGain();
                    osc.frequency.value = 880;
                    gain.gain.setValueAtTime(0.0001, ctx.currentTime + at);
                    gain.gain.exponentialRampToValueAtTime(0.35, ctx.currentTime + at + 0.02);
                    gain.gain.exponentialRampToValueAtTime(0.0001, ctx.currentTime + at + 0.22);
                    osc.connect(gain); gain.connect(ctx.destination);
                    osc.start(ctx.currentTime + at); osc.stop(ctx.currentTime + at + 0.25);
                });
            }
        } catch (e) {}
        var original = document.title, on = false;
        clearInterval(titleTimer);
        titleTimer = setInterval(function () {
            document.title = (on = !on) ? text.ready : original;
            if (!document.hidden && !on) { clearInterval(titleTimer); document.title = original; }
        }, 1000);
    }

    // ---- order details sheet ----
    function money(d) { return esc(d); }
    function section(title, html) {
        return '<div class="rounded-2xl bg-white border border-ink-100 px-3.5 py-3 mb-3"><p class="text-[11px] uppercase tracking-wider text-ink-400 font-mono mb-2">' + esc(title) + "</p>" + html + "</div>";
    }
    function row(label, value) {
        return value ? '<div class="flex items-start justify-between gap-3 text-[13px] py-0.5"><span class="text-ink-500">' + esc(label) + '</span><span class="text-ink-950 text-right" style="word-break: break-word;">' + esc(value) + "</span></div>" : "";
    }

    // a voided item stays in the list, crossed out with a "voided" tag and the reason below it (like the table page)
    function voidTag() {
        return '<span class="inline-flex items-center font-mono uppercase" style="font-size: 10px; font-weight: 700; letter-spacing: .05em; color: #dc2626; background: #fee2e2; border-radius: 4px; padding: 2px 6px; margin-left: 6px;">' + esc(text.voided) + "</span>";
    }
    function voidReason(reason) {
        return reason ? '<p class="flex items-center gap-1.5" style="margin-top: 4px; padding: 4px 8px; font-size: 11px; font-weight: 500; color: #dc2626; background: #fef2f2; border: 1px solid #fee2e2; border-radius: 4px;">' +
            '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="flex: none;"><path d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>' +
            "<span>" + esc(text.reason) + ": " + esc(reason) + "</span></p>" : "";
    }
    function itemLine(i) {
        if (!i.voided) {
            return '<p class="text-[14.5px] text-ink-950 leading-snug py-0.5"><span class="text-ink-500">' + i.qty + "&times;</span> " + esc(i.name) + "</p>";
        }
        return '<div class="py-0.5"><p class="text-[14.5px] leading-snug" style="color: #ef4444; text-decoration: line-through;"><span>' + i.qty + "&times;</span> " + esc(i.name) + "</p>" +
            '<p style="margin-top: 2px;">' + voidTag() + "</p>" + voidReason(i.void_reason) + "</div>";
    }

    function renderDetails(x) {
        var html = section(text.order, row(text.orderNo, data.display_order) + row(text.queue, data.queue_number) + row(text.type, data.service_name) +
            row(text.placed, x.placed_on) + row(text.status, data.state_label));

        html += section(text.items, x.items.map(function (i) {
            var extra = (i.size ? '<p class="text-[12px] text-ink-500">' + esc(i.size) + "</p>" : "") +
                i.addons.map(function (a) { return '<p class="text-[12px] text-ink-500">+ ' + esc(a.name) + (a.qty > 1 ? " &times;" + a.qty : "") + "</p>"; }).join("") +
                (i.notes ? '<p class="text-[12px] text-ink-500" style="font-style: italic;">' + esc(i.notes) + "</p>" : "");
            var name = i.voided
                ? '<p class="text-[13.5px]" style="color: #ef4444; text-decoration: line-through;"><span>' + i.qty + "&times;</span> " + esc(i.name) + "</p><p style=\"margin-top: 2px;\">" + voidTag() + "</p>" + voidReason(i.void_reason)
                : '<p class="text-[13.5px] text-ink-950"><span class="text-ink-500">' + i.qty + "&times;</span> " + esc(i.name) + "</p>";
            return '<div class="flex items-start gap-3 py-2" style="border-top: 1px solid #f1f1ee;"><img src="' + esc(i.image) + '" alt="" style="width: 44px; height: 44px; border-radius: 10px; object-fit: cover; background: #f1f1ee;' + (i.voided ? " opacity: .55;" : "") + '">' +
                '<div class="min-w-0 flex-1">' + name + extra + "</div>" +
                '<span class="font-mono text-[12.5px] shrink-0"' + (i.voided ? ' style="text-decoration: line-through; color: #ef4444;"' : "") + ">" + money(i.price) + "</span></div>";
        }).join(""));

        html += section(text.summary, x.summary.map(function (l) {
            var total = l.type === "total";
            return '<div class="flex items-center justify-between py-0.5 ' + (total ? "text-[15px] font-semibold" : "text-[12.5px] text-ink-600") + '"' + (total ? ' style="border-top: 1px solid #f1f1ee; margin-top: 6px; padding-top: 8px;"' : "") + "><span>" + esc(l.name) + '</span><span class="font-mono ' + (total ? "text-ember-600" : "") + '">' + esc(l.value) + "</span></div>";
        }).join(""));

        var cust = row(text.name, x.customer_name) + row(text.mobile, x.contact_number) + row(text.email, x.contact_email);
        if (cust) html += section(text.customer, cust);
        // the money given back, one row per kind, under the payment
        var refundRows = (x.refunds || []).map(function (r) {
            return row(r.kind === "wallet" ? text.refundedWalletLabel : (r.kind === "pending" ? text.refundPendingLabel : text.refundedOriginalLabel), r.amount);
        }).join("");
        html += section(text.payment, row(text.method, x.payment) + row(text.paidStatus, data.paid ? text.paid : text.unpaid) + refundRows);
        if (x.notes) html += section(text.notes, '<p class="text-[13px] text-ink-800">' + esc(x.notes) + "</p>");
        el("us-details-body").innerHTML = html;
    }

    function openDetails() {
        el("us-details").style.display = "block";
        document.body.style.overflow = "hidden";
        el("us-details-body").innerHTML = '<p class="text-[13px] text-ink-500 text-center py-6">' + esc(text.loading) + "...</p>";
        fetch(location.pathname + "?format=json&details=1", { headers: { Accept: "application/json" } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.code == 1) renderDetails(res.details);
                else el("us-details-body").innerHTML = '<p class="text-[13px] text-ink-500 text-center py-6">' + esc(text.noDetails) + "</p>";
            })
            .catch(function () { el("us-details-body").innerHTML = '<p class="text-[13px] text-ink-500 text-center py-6">' + esc(text.noDetails) + "</p>"; });
    }

    function closeDetails() {
        el("us-details").style.display = "none";
        document.body.style.overflow = "";
    }

    el("us-details-open").addEventListener("click", openDetails);
    el("us-details-close").addEventListener("click", closeDetails);
    el("us-details-x").addEventListener("click", closeDetails);
    el("us-details-backdrop").addEventListener("click", closeDetails);
    document.addEventListener("keydown", function (e) { if (e.key === "Escape") closeDetails(); });

    function refresh() {
        fetch(location.pathname + "?format=json", { headers: { Accept: "application/json" } })
            .then(function (r) { return r.json(); })
            .then(function (res) {
                if (res.code == 1) {
                    var wasReady = data.state === "ready";
                    data = res.details;
                    render(data);
                    if (data.notify_ready && data.state === "ready" && !wasReady) alertReady();
                }
            })
            .catch(function () { /* next round tries again */ })
            .then(schedule);
    }

    function schedule() {
        clearTimeout(timer);
        if (data.live && finished.indexOf(data.state) === -1 && !document.hidden) {
            timer = setTimeout(refresh, 10000);
        }
    }

    document.addEventListener("visibilitychange", function () {
        if (data.live && !document.hidden && finished.indexOf(data.state) === -1) refresh();
    });

    // real time: the kitchen / cashier changed this order (the same Pusher service as the table page); the channel is named
    // from this order's secret token. A "ready" notice is left to alertReady(), which plays the sound when the state turns.
    // (the Pusher script is loaded after this one, so it starts on the window load)
    window.addEventListener("load", function () {
      if (typeof realtime_enabled !== "undefined" && realtime_enabled && typeof Pusher !== "undefined") {
        try {
            var rs = JSON.parse(realtime_settings);
            var orderToken = location.pathname.split("/").pop();
            new Pusher(rs.key, { cluster: rs.cluster }).subscribe("universal-" + orderToken).bind(rs.event, function (e) {
                if (!e || e.notification_type !== "universal_order_update") return;
                if (!(e.meta_data && e.meta_data.state === "ready")) playNotify();
                refresh();
            });
        } catch (err) { /* polling keeps the page current */ }
      }
    });

    render(data);
    schedule();
})();
</script>
