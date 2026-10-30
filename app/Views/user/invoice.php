<?php
$invoiceEscape = static fn($value): string => htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$invoiceMoney = static fn($value): string => number_format((float)$value, 2);
$invoiceDate = date('d M Y', strtotime((string)$booking['created_at']));
$bookingDate = date('d M Y', strtotime((string)$booking['booking_date']));
$bookingTime = date('g:i A', strtotime((string)$booking['start_time'])) . ' – ' . date('g:i A', strtotime((string)$booking['end_time']));
$customerEmail = trim((string)($booking['customer_email'] ?? ''));
$customerPhone = trim((string)($booking['customer_phone'] ?? ''));
$studioAddress = trim(implode(', ', array_filter([
    (string)($booking['address'] ?? ''),
    (string)($booking['city'] ?? ''),
    (string)($booking['state'] ?? ''),
    (string)($booking['pincode'] ?? '')
], static fn(string $part): bool => trim($part) !== '')));
$paymentStatus = ucfirst((string)($booking['payment_status'] ?? 'pending'));
?>
<style>
    body:has(.invoice-sheet) { margin:0;padding:0;background:#eef2f8; }
    .invoice-toolbar { width:min(210mm,calc(100% - 32px));margin:18px auto 14px; }
    .invoice-sheet { box-sizing:border-box;width:min(210mm,calc(100% - 32px));margin:0 auto 28px;padding:15mm 14mm;background:#fff;color:#111827;font:11px Arial,Helvetica,sans-serif;box-shadow:0 14px 40px #142a4a14; }
    .invoice-sheet * { box-sizing:border-box; }
    .invoice-header { display:flex;align-items:flex-start;justify-content:space-between;gap:20px;padding-bottom:15px;border-bottom:3px solid #1764eb; }
    .invoice-brand-mark { display:block;width:min(250px,55%);height:auto;max-height:68px;object-fit:contain;object-position:left center; }
    .invoice-brand-tagline { margin:6px 0 0;color:#475569;font-size:10px;letter-spacing:.25em; }
    .invoice-heading { flex:0 0 auto;text-align:right; }
    .invoice-heading h1 { margin:0;color:#101828;font-size:32px;font-weight:800;letter-spacing:.025em;line-height:1; }
    .invoice-heading p { margin:7px 0 0;color:#344054;font-size:13px; }
    .invoice-parties { display:grid;grid-template-columns:1fr 1fr;gap:22px;margin:22px 0 24px; }
    .invoice-billed { padding:4px 18px 4px 0;border-right:1px solid #cbd5e1; }
    .invoice-label { display:block;margin-bottom:6px;color:#475467;font-size:13px; }
    .invoice-billed h2 { margin:0 0 10px;color:#101828;font-size:22px;font-weight:750; }
    .invoice-contact { display:flex;align-items:center;gap:9px;margin:6px 0;color:#344054;font-size:12px;overflow-wrap:anywhere; }
    .invoice-contact i { width:16px;color:#1764eb;font-size:14px;text-align:center; }
    .invoice-facts { display:grid;align-content:center;gap:9px;padding:14px 17px;background:#f3f6fb; }
    .invoice-fact { display:grid;grid-template-columns:minmax(0,1fr) 10px minmax(0,1fr);gap:8px;align-items:center;font-size:12px; }
    .invoice-fact strong { text-align:right;font-size:12px; }
    .invoice-payment { display:inline-flex;justify-content:center;min-width:76px;padding:5px 12px;border-radius:8px;background:#dbeafe;color:#174ea6;font-weight:750; }
    .invoice-section-title { margin:0 0 12px;color:#101828;font-size:19px;font-weight:750; }
    .invoice-section-title:after { display:block;width:80px;height:4px;margin-top:8px;background:#1764eb;content:""; }
    .invoice-studio { margin-bottom:18px; }
    .invoice-studio h3 { margin:0 0 5px;color:#101828;font-size:18px;font-weight:750; }
    .invoice-studio p { display:flex;gap:7px;margin:0;color:#344054;font-size:12px;line-height:1.5; }
    .invoice-studio p i { color:#1764eb; }
    .invoice-table-wrap { width:100%;overflow-x:auto; }
    .invoice-table { width:100%;border-collapse:collapse;table-layout:fixed;margin:0 0 14px; }
    .invoice-table th { padding:9px 8px;background:#1459b5;color:#fff;font-size:11px;text-align:left; }
    .invoice-table td { padding:11px 8px;border:1px solid #cbd5e1;color:#101828;font-size:11px;vertical-align:middle; }
    .invoice-table th:first-child,.invoice-table td:first-child { text-align:center; }
    .invoice-table .invoice-right { text-align:right;white-space:nowrap; }
    .invoice-table .invoice-center { text-align:center; }
    .invoice-description strong { display:block;font-size:12px; }
    .invoice-description small { display:block;margin-top:3px;color:#475467;font-size:10px; }
    .invoice-totals { width:min(370px,100%);margin:12px 0 34px auto; }
    .invoice-total-row { display:flex;justify-content:space-between;gap:15px;padding:6px 8px;color:#1f2937;font-size:12px; }
    .invoice-total-row strong { white-space:nowrap; }
    .invoice-grand-total { margin-top:7px;padding:11px 13px;border-radius:8px;background:#e4f0ff;color:#123b83;font-size:18px;font-weight:800; }
    .invoice-thanks { margin-top:20px;padding-top:17px;border-top:3px solid #1764eb;text-align:center; }
    .invoice-thanks strong { display:block;color:#101828;font-size:18px; }
    .invoice-thanks p { margin:6px 0 0;color:#475467;font-size:13px; }
    @page { size:A4 portrait;margin:0; }
    @media print {
        html,body { width:210mm!important;height:auto!important;min-height:0!important;margin:0!important;padding:0!important;background:#fff!important; }
        body>*:not(style):not(.invoice-sheet) { display:none!important; }
        .invoice-toolbar { display:none!important; }
        .invoice-sheet { display:block!important;width:210mm!important;height:auto!important;min-height:0!important;margin:0!important;padding:12mm 14mm!important;border:0!important;box-shadow:none!important; }
        .invoice-table-wrap { overflow:visible!important; }
        .invoice-parties,.invoice-studio,.invoice-table-wrap,.invoice-totals,.invoice-thanks { break-inside:avoid; }
        * { -webkit-print-color-adjust:exact!important;print-color-adjust:exact!important; }
    }
    @media screen and (max-width:700px) {
        .invoice-toolbar { width:calc(100% - 24px); }
        .invoice-toolbar>a,.invoice-toolbar>button { min-height:38px; }
        .invoice-sheet { width:calc(100% - 24px);padding:18px 14px; }
        .invoice-header { gap:10px;padding-bottom:12px; }
        .invoice-brand-mark { width:54%;max-height:48px; }
        .invoice-brand-tagline { font-size:8px;letter-spacing:.15em; }
        .invoice-heading h1 { font-size:23px; }
        .invoice-heading p { font-size:10px; }
        .invoice-parties { grid-template-columns:1fr;gap:12px;margin:17px 0; }
        .invoice-billed { padding:0 0 12px;border-right:0;border-bottom:1px solid #cbd5e1; }
        .invoice-facts { gap:7px;padding:11px; }
        .invoice-fact { font-size:11px; }
        .invoice-fact strong { font-size:11px; }
        .invoice-studio h3 { font-size:16px; }
        .invoice-table { min-width:620px; }
        .invoice-totals { margin-bottom:25px; }
    }
</style>

<div class="invoice-toolbar no-print d-flex justify-content-between align-items-center">
    <?php $bookingRole = \App\Core\Auth::role(); $bookingListUrl = $bookingRole === 'owner' ? 'owner/bookings' : ($bookingRole === 'admin' ? 'admin/bookings' : 'user/bookings'); ?>
    <a href="<?= APP_URL ?>/<?= $bookingListUrl ?>" class="btn btn-outline-secondary btn-sm">&larr; Back to Bookings</a>
    <button type="button" onclick="window.print()" class="btn btn-primary btn-sm"><i class="bi bi-printer me-1"></i> Print Invoice</button>
</div>

<main class="invoice-sheet" aria-label="Booking invoice">
    <header class="invoice-header">
        <div>
            <img class="invoice-brand-mark" src="<?= APP_URL ?>/images/bookmystudio-logo.png?v=20261015-brand" alt="Book My Studio">
            <p class="invoice-brand-tagline">FIND <span>•</span> BOOK <span>•</span> CREATE</p>
        </div>
        <div class="invoice-heading"><h1>INVOICE</h1><p>#<?= $invoiceEscape($booking['booking_number']) ?></p></div>
    </header>

    <section class="invoice-parties" aria-label="Invoice and customer details">
        <div class="invoice-billed">
            <span class="invoice-label">Billed To</span>
            <h2><?= $invoiceEscape($booking['customer_name']) ?></h2>
            <?php if ($customerEmail !== ''): ?><p class="invoice-contact"><i class="bi bi-envelope"></i><?= $invoiceEscape($customerEmail) ?></p><?php endif; ?>
            <?php if ($customerPhone !== ''): ?><p class="invoice-contact"><i class="bi bi-telephone"></i><?= $invoiceEscape($customerPhone) ?></p><?php endif; ?>
        </div>
        <div class="invoice-facts">
            <div class="invoice-fact"><span>Invoice Date</span><span>:</span><strong><?= $invoiceEscape($invoiceDate) ?></strong></div>
            <div class="invoice-fact"><span>Booking Date</span><span>:</span><strong><?= $invoiceEscape($bookingDate) ?></strong></div>
            <div class="invoice-fact"><span>Payment Status</span><span>:</span><strong><span class="invoice-payment"><?= $invoiceEscape($paymentStatus) ?></span></strong></div>
        </div>
    </section>

    <section class="invoice-studio" aria-label="Studio details">
        <h2 class="invoice-section-title">Studio Details</h2>
        <h3><?= $invoiceEscape($booking['studio_name']) ?></h3>
        <?php if ($studioAddress !== ''): ?><p><i class="bi bi-geo-alt-fill"></i><?= $invoiceEscape($studioAddress) ?></p><?php endif; ?>
    </section>

    <div class="invoice-table-wrap">
        <table class="invoice-table">
            <colgroup><col style="width:6%"><col style="width:25%"><col style="width:27%"><col style="width:13%"><col style="width:14%"><col style="width:15%"></colgroup>
            <thead><tr><th>#</th><th>Description</th><th>Date &amp; Time</th><th class="invoice-center">Qty / Hours</th><th class="invoice-right">Rate (₹)</th><th class="invoice-right">Amount (₹)</th></tr></thead>
            <tbody>
                <tr>
                    <td>1</td>
                    <td class="invoice-description"><strong>Studio Booking</strong></td>
                    <td><?= $invoiceEscape($bookingDate) ?><br><small><?= $invoiceEscape($bookingTime) ?></small></td>
                    <td class="invoice-center"><?= $invoiceEscape(number_format((float)$booking['total_hours'], 2)) ?> hours</td>
                    <td class="invoice-right"><?= $invoiceMoney($booking['hourly_rate']) ?></td>
                    <td class="invoice-right"><?= $invoiceMoney($booking['base_price']) ?></td>
                </tr>
            </tbody>
        </table>
    </div>

    <section class="invoice-totals" aria-label="Invoice totals">
        <div class="invoice-total-row"><span>Subtotal</span><strong>₹ <?= $invoiceMoney($booking['base_price']) ?></strong></div>
        <?php if ((float)($booking['discount_amount'] ?? 0) > 0): ?><div class="invoice-total-row"><span>Discount</span><strong>− ₹ <?= $invoiceMoney($booking['discount_amount']) ?></strong></div><?php endif; ?>
        <div class="invoice-total-row invoice-grand-total"><span><?= strtolower((string)($booking['payment_status'] ?? '')) === 'paid' ? 'Total Paid' : 'Total' ?></span><strong>₹ <?= $invoiceMoney($booking['final_amount']) ?></strong></div>
    </section>

    <footer class="invoice-thanks">
        <strong>Thank you for choosing Book My Studio!</strong>
        <p>We can’t wait to see what you create.</p>
    </footer>
</main>
