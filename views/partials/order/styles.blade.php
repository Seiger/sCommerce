<style>
/* Use the manager's shared Roboto, spacing and surface tokens, scoped to the order tab. */
#resourcesPane .orderTab:has(.scom-order) { background:var(--sc-color-background-page); padding:var(--sc-layout-gutter); }
.scom-order {
    --sc-color-border-default:#d1d1d1;
    --sc-color-border-subtle:#e5e7eb;
    --sc-shadow-surface:none;
    --sc-surface-padding:calc(var(--sc-space-4) - 1px);
    --gap:var(--sc-layout-gap);
    --line:var(--sc-color-border-default);
    --muted:var(--sc-color-text-secondary);
    --ink:var(--sc-color-text-strong);
    --blue:var(--sc-color-action-link);
    --subtle:var(--sc-color-border-subtle);
    font:400 var(--sc-font-size-body)/1.45 var(--sc-font-family-base);
    color:var(--sc-color-text-default);
    text-align:left;
    min-width:0;
}
.scom-order *, .scom-order *:before, .scom-order *:after { box-sizing:border-box; }
.scom-order [hidden] { display:none!important; }
.scom-order :is(h2,h3,h4,p,label,form,fieldset) { margin:0; padding:0; border:0; }
.scom-order :is(h2,h3,h4) { font:700 var(--sc-font-size-title)/1.32 var(--sc-font-family-base); color:var(--ink); text-transform:none; }
.scom-order h2 { font-size:16px; line-height:21px; margin-bottom:4px; }
.scom-order h4 { margin-bottom:6px; font-size:inherit; color:var(--blue); }
.scom-order :is(b,strong) { color:var(--ink); font-weight:700; }
.scom-order svg { width:18px; height:18px; flex:none; vertical-align:middle; stroke-width:1.7; }
.scom-order :is(button,a,input,select,textarea,summary):focus-visible { outline:2px solid var(--blue); outline-offset:2px; }
.scom-order :is(.so-btn,.so-link,:where(.so-qty) button) { font:inherit; display:inline-flex; align-items:center; justify-content:center; gap:7px; margin:0; background:none; border:0; padding:0; text-decoration:none; cursor:pointer; color:inherit; }
.scom-order .so-btn { border:1px solid var(--line); padding:0 12px; min-height:32px; background:#fff; color:var(--muted); white-space:nowrap; border-radius:var(--sc-radius-control); flex:none; }
.scom-order .so-btn:hover, .scom-order .so-qty button:hover { color:var(--blue); border-color:var(--blue); background:#f3f8ff; }
.scom-order .so-btn.so-primary { background:var(--blue); border-color:var(--blue); color:#fff; }
.scom-order .so-btn.so-primary:hover { background:var(--sc-color-action-link-hover); }
.scom-order .so-btn.so-square { width:40px; padding:0; border-radius:0; }
.scom-order .so-btn.so-square:not(:hover) { border-color:var(--subtle); color:var(--sc-color-text-default); }
.scom-order button:disabled { cursor:default; }
.scom-order .so-primary:disabled { opacity:.45; }
.scom-order .so-link:not(:disabled):hover { color:var(--blue); }
.scom-order :is(.so-muted,.so-heading-contact,.so-event time,.so-event > span) { color:var(--muted); }
.scom-order :is(.so-inline,.so-bar,.so-row,.scom-order-head,.so-tag,.so-line) { display:flex; align-items:center; gap:var(--sc-space-2); min-width:0; }
.scom-order .so-bar { justify-content:space-between; margin-bottom:6px; min-height:32px; }
.scom-order .so-bar h3 { min-width:0; align-self:center; }
.scom-order .so-bar .so-btn { gap:6px; padding-inline:var(--sc-space-2); }
.scom-order .so-bar .so-btn svg, .scom-order .so-row > :first-child > svg { width:20px; height:20px; stroke-width:2; }
.scom-order :is(.so-row,.so-event,.so-line) { overflow-wrap:anywhere; }
.scom-order :is(:where(#form),.so-left,.so-right,.so-primary-cards,.so-layout,.so-financial-cards) { display:grid; min-width:0; align-items:start; gap:var(--gap); grid-template-columns:minmax(0,1fr); }
.scom-order .so-layout { grid-template-columns:calc((100% - 2 * var(--gap)) / 3) minmax(0,1fr); }
.scom-order .so-financial-cards { grid-template-columns:repeat(2,minmax(0,1fr)); }
.scom-order .scom-order-head { padding:var(--sc-surface-padding); }
.scom-order-head .so-title { flex:1; min-width:0; margin-inline-start:var(--sc-space-1); }
.scom-order-head .so-title > .so-inline { flex-wrap:wrap; column-gap:var(--sc-space-3); }
.scom-order .scom-order-head .so-btn { gap:var(--sc-space-2); }
.scom-order .scom-order-head .so-btn:not(.so-square) { border-radius:4px; }
.scom-order .scom-order-head .so-btn svg { width:16px; height:16px; stroke-width:2; }
.scom-order-head .so-title strong { font-size:var(--sc-font-size-title); overflow-wrap:anywhere; }
.scom-order .so-heading-contact { display:flex; flex-wrap:wrap; gap:0 4px; line-height:1.5; margin-top:4px; overflow-wrap:anywhere; }
.scom-order .so-heading-contact span:not(:empty):before { content:"· "; }
.scom-order .so-tag, .scom-order .so-test { border:1px solid #b0d6fc; color:#1476dd; background:#eef7ff; padding:1px 7px; font-size:var(--sc-font-size-small); border-radius:3px; min-height:24px; gap:4px; overflow-wrap:anywhere; }
.scom-order .so-tag svg { width:15px; height:15px; }
.scom-order .so-domain { background:var(--domain-color); border-color:var(--domain-color); color:var(--domain-text); }
.scom-order .so-test { color:#704714; background:#fff1c4; border-color:#f2c857; }
.scom-order .so-mobile { display:none; }
.scom-order :is(.scom-order-head,.so-dialog) .so-btn { min-height:40px; font-size:var(--sc-font-size-body); }
.scom-order .so-row { justify-content:space-between; padding:5px 0; min-height:32px; }
.scom-order .so-row > :first-child { display:flex; gap:var(--sc-space-3); align-items:center; min-width:0; }
.scom-order .so-row > :last-child { max-width:61%; min-width:0; text-align:right; }
.scom-order .so-row > :first-child svg, .scom-order .so-event time svg { color:var(--muted); }
.scom-order .so-amount { color:var(--sc-color-text-default); font-size:var(--sc-font-size-display); font-variant-numeric:tabular-nums; line-height:1.2; }
.scom-order .so-summary h3 { line-height:1.5; margin-bottom:6px; }
.scom-order .so-status { position:relative; display:flex; align-items:center; }
.scom-order .so-status select { max-width:100%; }
.scom-order .so-status-trigger { min-width:0; border-radius:var(--sc-radius-control); }
.scom-order .so-status .scom-orders-status {
    display:inline-flex; align-items:center; gap:8px; padding:4px 8px; text-align:left;
    font-size:var(--sc-font-size-small); line-height:max(16px, 1.25em); white-space:normal; overflow-wrap:anywhere;
}
.scom-order .so-status-trigger .scom-orders-status::after {
    content:""; flex:none; width:7px; height:7px; margin:0 2px 3px;
    border:solid currentColor; border-width:0 2px 2px 0; transform:rotate(45deg);
}
.scom-order .so-status-trigger[aria-expanded="true"] .scom-orders-status::after { transform:rotate(225deg); margin-block:3px 0; }
.scom-order .so-status-list {
    position:absolute; z-index:20; right:0; top:calc(100% + 4px); padding:6px;
    width:max-content; max-width:calc(100vw - 48px);
    max-height:var(--status-space, 60vh); overflow-y:auto; overscroll-behavior:contain;
    background:var(--sc-color-background-surface); border:1px solid var(--line);
    border-radius:4px; box-shadow:0 8px 24px rgba(31,45,69,.16);
}
.scom-order .so-status-list.is-above { top:auto; bottom:calc(100% + 4px); }
.scom-order .so-status-list [role="option"] {
    display:grid; grid-template-columns:minmax(0, 1fr) 14px; column-gap:4px;
    align-items:center; justify-items:start;
    padding:4px 8px; border-radius:3px; cursor:pointer;
}
.scom-order .so-status-list [role="option"]:hover { background:var(--sc-color-background-page); }
.scom-order .so-status-list .is-active { background:#eef6ff; outline:1px solid var(--blue); outline-offset:-1px; }
.scom-order .so-status-list [aria-selected="true"]::after {
    content:""; justify-self:center; width:7px; height:12px; margin-bottom:3px;
    border:solid var(--blue); border-width:0 2px 2px 0; transform:rotate(45deg);
}
.scom-order .scom-orders-payment { gap:4px; white-space:normal; justify-content:flex-end; }
.scom-order .scom-orders-payment:before { flex:none; margin:0 2px 0 0; }
.scom-order .so-payment time { font-size:var(--sc-font-size-body); }
.scom-order .so-receipt > span:first-child { flex-wrap:wrap; row-gap:2px; }
.scom-order .so-receipt time { margin-right:var(--sc-space-4); }
.scom-order .so-payment [data-link-row] { color:var(--blue); }
.scom-order [data-link-row] a { color:inherit; }
.scom-order [data-link-row] svg { color:var(--muted); }
.scom-order .so-paid { color:var(--sc-color-status-positive); }
.scom-order .so-separated, .scom-order [data-recipient] { border-top:1px solid var(--line); margin-top:8px; padding-top:12px; }
.scom-order .so-payment .so-separated { padding-top:8px; }
.scom-order .so-payment .so-separated .so-row { min-height:28px; padding-block:3px; }
.scom-order [data-link-row] .so-inline { flex-shrink:0; }
.scom-order .so-meta { padding-block:4px; overflow-wrap:anywhere; }
.scom-order .so-meta code { color:inherit; font:inherit; background:none; padding:0; }
.scom-order .so-extra .so-row { min-height:26px; padding:3px 0; }
.scom-order .so-event { padding:12px 0; border-top:1px solid var(--subtle); display:grid; grid-template-columns:160px minmax(0,1fr); gap:16px; }
.scom-order .so-comments .so-bar { margin-bottom:12px; }
.scom-order .so-comments .so-event:first-of-type { border-top:0; }
.scom-order .so-event:last-child { padding-bottom:0; }
.scom-order .so-event time { display:flex; align-items:flex-start; gap:8px; }
.scom-order .so-message { padding-top:4px; overflow-wrap:anywhere; white-space:pre-line; }
.scom-order .so-message :is(p,pre,ul,ol) { margin:0; white-space:normal; }
.scom-order .so-message img { max-width:100%; }
.scom-order .so-history h3 { margin-bottom:12px; }
.scom-order .so-history .so-event { grid-template-columns:96px minmax(0,1fr) minmax(90px,20%); }
.scom-order .so-history .so-message { color:var(--muted); }
.scom-order .so-history .so-message a { color:var(--blue); white-space:nowrap; }
.scom-order .so-history .so-message a:hover { text-decoration:underline; }
.scom-order .so-history .so-event > span { text-align:right; }
.scom-order .so-operations { overflow:auto; }
.scom-order .so-operations summary { color:var(--ink); font-weight:700; cursor:pointer; }
.scom-order .so-operations:not(.so-inline-action) summary svg { margin:0 8px; }
.scom-order .so-operations .row { margin:12px 0 0; }
.scom-order .so-operations h3, .scom-order .so-operations .split { display:none; }
.scom-order .so-operations .col-12 { padding:0; }
.scom-order .so-operations [data-shipment-form] > * { max-width:100%; }
/* Keep the native disclosure and the existing transaction controls inside their card. */
.scom-order :is(.so-payment,.so-delivery) { position:relative; }
.scom-order .sc-card:has(> .so-inline-action) > .so-bar { padding-right:40px; align-items:flex-start; }
.scom-order .so-inline-action { overflow:visible; }
.scom-order .so-inline-action summary.so-btn {
    position:absolute; top:var(--sc-surface-padding); right:var(--sc-surface-padding);
    width:32px; height:32px; padding:0; list-style:none; color:var(--muted);
}
.scom-order .so-inline-action summary::-webkit-details-marker { display:none; }
.scom-order .so-inline-action:is([open],:hover) summary.so-btn { color:var(--blue); border-color:currentColor; background:#f3f8ff; }
.scom-order .so-inline-action .row { padding-top:12px; border-top:1px solid var(--line); overflow-wrap:anywhere; }
.scom-order .so-inline-action [data-shipment-form] > strong { flex-basis:100%; }
.scom-order .so-inline-action [data-payment-form], .scom-order .so-inline-action [data-shipment-form] {
    display:flex; min-width:0; width:100%; gap:8px; flex-wrap:wrap; white-space:normal!important;
}
.scom-order .so-inline-action :is(input,select) {
    flex:1 1 130px; min-width:0; max-width:100%; min-height:36px; padding:6px 8px; text-overflow:ellipsis;
    border:1px solid var(--line); border-radius:var(--sc-radius-control); color:var(--ink); font:inherit;
}
.scom-order .so-inline-action [data-shipment-form] [data-shipment-field] { flex-basis:calc(50% - .25rem); }
.scom-order .so-inline-action [data-shipment-form] [data-shipment-field="tracking_url"] { flex-basis:100%; }
.scom-order .so-inline-action [data-payment-form] [data-payment-amount] { flex-basis:88px; }
.scom-order .so-inline-action [data-payment-form] [data-payment-reason] { flex:2 1 200px; }
.scom-order .so-inline-action .btn { min-height:36px; margin-left:auto; font:inherit; border-radius:var(--sc-radius-control); white-space:normal; }
.scom-order .so-inline-action .btn-success { background:var(--blue); border-color:var(--blue); color:white; }
.scom-order .so-inline-action .btn-success:enabled:hover { background:var(--sc-color-action-link-hover); }
.scom-order #order-products-table { border-collapse:collapse; border:0; width:100%; margin:0; font:inherit; table-layout:fixed; }
.scom-order #order-products-table :is(th,td) { padding:10px 8px; text-align:left; border:0; border-bottom:1px solid var(--subtle); color:inherit; vertical-align:middle; background:none; overflow-wrap:anywhere; }
.scom-order #order-products-table th { font-weight:700; padding-block:6px; color:var(--ink); }
.scom-order #order-products-table :is(td,th):first-child { padding-left:0; }
.scom-order #order-products-table :is(.so-col-price,.so-col-sum,.so-col-discount) { text-align:right; }
.scom-order #order-products-table :is(.so-col-quantity,.so-col-delete) { text-align:center; }
.scom-order #order-products-table :is(td,th):where(.so-col-delete) { padding-inline:4px; }
.scom-order .so-col-price, .scom-order .so-col-quantity { width:112px; }
.scom-order .so-col-sum { width:128px; }
.scom-order .so-col-stock, .scom-order .so-col-discount { width:88px; }
.scom-order .so-col-delete { width:40px; }
.scom-order table:has(.product-amount) .so-col-quantity { width:144px; }
.scom-order .so-line img { object-fit:contain; border-radius:3px; flex:none; }
.scom-order .so-line > div { min-width:0; }
.scom-order .so-line a { color:var(--blue); font-weight:700; }
.scom-order .so-line > div > div { margin-top:3px; }
.scom-order .so-qty { display:inline-flex; align-items:stretch; height:32px; width:96px; border:1px solid var(--line); border-radius:3px; vertical-align:middle; max-width:100%; }
.scom-order .so-qty button { color:var(--blue); width:31px; flex:none; }
.scom-order .so-qty input { flex:1; min-width:0; width:0; height:100%; text-align:center; padding:0 2px; border:0; border-inline:1px solid var(--line); border-radius:0; font:inherit; appearance:textfield; background:white; color:inherit; }
.scom-order .so-qty input::-webkit-inner-spin-button, .scom-order .so-qty input::-webkit-outer-spin-button { -webkit-appearance:none; margin:0; }
.scom-order .product-exchange { width:68px; }
.scom-order .remove-product, .scom-order [data-remove-field] { color:var(--sc-color-status-negative); min-width:30px; min-height:32px; }
.scom-order .so-qty:has(.product-amount) { width:128px; }
.scom-order .so-qty:has(:disabled) { width:auto; border:0; }
.scom-order .so-qty input:disabled { width:6em; border:0; }
.scom-order .so-qty + small:not(:empty) { display:block; }
.scom-order .so-tail { padding-top:12px; display:flex; justify-content:space-between; gap:16px; }
.scom-order .so-documents .so-inline { flex-wrap:wrap; margin-top:12px; }
.scom-order .so-totals { width:320px; margin-left:auto; max-width:100%; flex:none; }
.scom-order .so-totals .so-row { min-height:24px; padding:2px 0; }
.scom-order .so-totals .so-grand { border-top:1px solid var(--line); padding:12px 0 0; margin-top:6px; }
.scom-order .so-empty { text-align:center; padding:20px 0; color:var(--muted); }
.scom-order .so-dialog { box-sizing:border-box; padding:0; background:#fff; color:inherit; border:0; width:464px; max-width:calc(100% - 16px); max-height:calc(100dvh - 24px); margin:auto; box-shadow:0 10px 60px #1c29374d; overflow:auto; font:inherit; }
.scom-order .so-dialog::backdrop { background:#10182866; }
.scom-order .so-dialog form { display:grid; gap:16px; padding:24px; grid-template-columns:minmax(0,1fr); font-size:14px; line-height:20px; }
.scom-order .so-dialog form > div:first-child { margin-bottom:8px; }
.scom-order .so-dialog h3 { font-size:14px; line-height:20px; }
.scom-order .so-dialog .so-muted, .scom-order .so-dialog .so-hint { font-size:13px; line-height:18px; }
.scom-order .so-dialog label, .scom-order .so-pair { display:grid; gap:8px; color:var(--muted); font-weight:600; font-size:12px; line-height:16px; min-width:0; }
.scom-order .so-dialog .so-separated { padding-top:16px; margin-top:0; }
.scom-order .so-dialog .so-pair .so-muted, .scom-order .so-dialog .so-hint { font-weight:400; }
.scom-order .so-pair { grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; }
.scom-order .so-full { grid-column:1/-1; }
.scom-order .so-parts { display:grid; gap:8px; }
.scom-order .so-dialog .so-toggle { display:flex; align-items:center; color:var(--ink); font:inherit; cursor:pointer; }
.scom-order .so-dialog h3 + .so-toggle { margin-top:12px; }
.scom-order .so-dialog .so-toggle input[type="checkbox"] {
    appearance:none; cursor:pointer; margin:0; padding:0; flex:none;
    min-width:20px; min-height:20px; width:20px; height:20px; background:#fff; border:1px solid var(--line); border-radius:3px;
}
.scom-order .so-dialog .so-toggle input[type="checkbox"]:checked { background:var(--blue); border-color:var(--blue); }
.scom-order .so-toggle input:checked::after {
    content:""; display:block; width:6px; height:11px; margin:2px 6px;
    border:solid white; border-width:0 2px 2px 0; transform:rotate(45deg);
}
.scom-order .so-input, .scom-order .so-dialog output {
    display:block; box-sizing:border-box; width:100%; min-width:0; min-height:40px; height:40px;
    border:1px solid var(--line); border-radius:var(--sc-radius-control); padding:9px 11px;
    background:#fff; color:var(--ink); font:400 14px/20px var(--sc-font-family-base);
}
.scom-order .so-dialog .so-choice { position:relative; }
.scom-order .so-dialog .so-choice .so-input { appearance:none; height:40px; padding-right:36px; text-overflow:ellipsis; }
/* The manager theme sets its own select arrow with !important. */
.scom-order .so-dialog .so-choice select.so-input { background-image:none!important; }
.scom-order .so-choice::after {
    content:""; position:absolute; right:17px; bottom:18px; width:7px; height:7px;
    border:solid var(--blue); border-width:0 1.5px 1.5px 0; transform:rotate(45deg); pointer-events:none; z-index:4;
}
.scom-order .so-dialog .so-input:read-only:not(select) { background:var(--sc-color-background-page); }
.scom-order .so-dialog .so-input[type="number"]::-webkit-inner-spin-button { opacity:1; }
.scom-order .so-dialog .so-input::placeholder { color:var(--muted); opacity:1; }
.scom-order .so-dialog output { border:0; padding-inline:0; }
.scom-order .so-note { position:relative; display:block; }
.scom-order .so-note textarea.so-input { max-width:100%; max-height:40vh; resize:none; overflow-y:auto; }
/* Textareas clip native placeholders without an ellipsis. Keep the hint separate from user input. */
.scom-order .so-note > span {
    position:absolute; inset:10px 12px auto; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;
    font:400 14px/20px var(--sc-font-family-base); color:var(--muted); pointer-events:none;
}
.scom-order .so-note textarea:not(:placeholder-shown) + span { display:none; }
.scom-order .so-input:focus { border-color:var(--blue); }
.scom-order .so-hint, .scom-order [data-note-preview] { background:var(--sc-color-background-page); padding:12px; color:var(--muted); }
.scom-order [data-note-preview] { display:flex; justify-content:space-between; gap:10px; align-items:flex-start; white-space:pre-wrap; overflow-wrap:anywhere; }
.scom-order .so-hint strong { display:block; margin-bottom:8px; font-size:12px; line-height:16px; }
.scom-order .so-hint { border-radius:var(--sc-radius-control); overflow-wrap:anywhere; }
.scom-order .so-warning { background:#fff0ac; box-shadow:inset 0 0 0 1px #f5db78; }
.scom-order [data-conflict] { display:contents; }
.scom-order .so-dialog footer { border-top:1px solid var(--line); padding-top:16px; margin-top:8px; }
.scom-order .so-dialog footer .so-inline { justify-content:flex-end; margin-top:16px; }
.scom-order .so-lookup { position:relative; }
.scom-order .so-results { display:block; max-height:260px; overflow:auto; background:#fff; }
.scom-order .so-lookup .so-results { position:absolute; top:100%; right:0; left:0; z-index:5; box-shadow:0 4px 14px #25344125; border:1px solid var(--line); max-height:190px; }
.scom-order .so-results button { padding:10px; display:flex; align-items:center; gap:10px; width:100%; text-align:left; cursor:pointer; font:inherit; color:var(--ink); white-space:pre-line; border:0; background:#fff; }
.scom-order .so-results button:hover, .scom-order .so-results button:focus { background:var(--sc-color-background-page); }
.scom-order .so-match-count { padding:4px 6px; line-height:16px; color:var(--muted); font-weight:700; }
.scom-order [data-matches] button { display:block; font-size:12px; line-height:16px; font-weight:400; color:var(--muted); overflow-wrap:anywhere; }
.scom-order [data-matches] button > span { display:block; }
.scom-order [data-matches] strong { font-size:14px; line-height:20px; }
.scom-order [data-matches] button:focus-visible { outline-offset:-2px; }
@media (forced-colors:active) {
    .scom-order .so-dialog .so-toggle input[type="checkbox"], .scom-order .so-dialog select.so-input { appearance:auto; }
    .scom-order .so-toggle input:checked::after, .scom-order .so-choice::after { display:none; }
}
.scom-order .so-results img { object-fit:contain; }
.scom-order .so-field { display:grid; grid-template-columns:1fr 1fr auto; gap:8px; margin-bottom:10px; }
.scom-order .so-feedback { position:fixed; bottom:20px; left:50%; transform:translateX(-50%); padding:12px 20px; background:var(--ink); color:#fff; z-index:1050; border-radius:3px; }
@media (min-width:768px) {
    .scom-order :is(.so-summary,.so-payment,.so-delivery,.so-customer) > .so-row { font-size:max(14px, var(--sc-font-size-body)); }
}
/* Use the dashboard's wide breakpoint, including 4K displays at 150% scaling. */
@media (min-width:2048px) {
    .scom-order {
        --sc-font-size-body:clamp(14px, .625vw, 18px);
        --sc-font-size-small:calc(var(--sc-font-size-body) - 1px);
        --sc-font-size-title:calc(var(--sc-font-size-body) + 4px);
        --sc-font-size-display:calc(var(--sc-font-size-body) + 10px);
        --sc-layout-gap:1.25em;
        --sc-surface-padding:1.25em;
    }
    .scom-order .so-row { min-height:2.25em; }
    .scom-order .so-bar .so-btn { min-height:2.25em; }
    .scom-order .so-event { grid-template-columns:12em minmax(0,1fr); }
    .scom-order .so-history .so-event { grid-template-columns:7em minmax(0,1fr) 20%; }
    .scom-order .so-col-price, .scom-order .so-col-quantity, .scom-order table:has(.product-amount) .so-col-quantity { width:10%; }
    .scom-order .so-col-stock, .scom-order .so-col-discount { width:8%; }
    .scom-order .so-col-sum { width:11%; }
    .scom-order .so-col-delete { width:4%; }
    .scom-order .so-totals { width:23em; }
}
@media (min-width:768px) and (max-width:1365.98px) {
    .scom-order .so-layout { grid-template-columns:repeat(2,minmax(0,1fr)); }
    .scom-order .so-layout > div { display:contents; }
    .scom-order .so-financial-cards { grid-template-columns:minmax(0,1fr); grid-column:2; grid-row:1; }
    .scom-order .so-comments, .scom-order .so-extra { grid-column:1/-1; }
    .scom-order .so-extra { order:1; }
}
@media (max-width:900px) {
    .scom-order .so-col-quantity { width:102px; }
    .scom-order .so-col-price, .scom-order .so-col-sum { width:94px; }
    .scom-order .so-col-stock, .scom-order .so-col-discount { width:72px; }
    .scom-order #order-products-table :is(th,td) { padding-inline:3px; }
    .scom-order .so-btn { padding-inline:8px; gap:4px; }
}
@media (max-width:767.98px) {
    .scom-order { --gap:var(--sc-space-1); }
    .scom-order .so-layout { grid-template-columns:minmax(0,1fr); }
    .scom-order :is(.so-primary-cards,.so-financial-cards,.so-left,.so-right,.so-title) { display:contents; }
    .scom-order .so-summary { order:1; }
    .scom-order .so-payment { order:2; }
    .scom-order .so-delivery { order:3; }
    .scom-order .so-customer { order:4; }
    .scom-order .so-comments { order:5; }
    .scom-order .so-extra { order:6; }
    .scom-order .so-wide { display:none; }
    .scom-order .so-mobile { display:inline-block; }
    .scom-order .scom-order-head { display:grid; grid-template-columns:auto minmax(0,1fr) auto auto; gap:8px; padding:12px 15px; }
    .scom-order .so-heading-contact { grid-column:1/-1; grid-row:2; }
    .scom-order .so-tag { border:0; background:none; padding:0; }
    .scom-order .scom-order-head .so-btn { min-height:32px; }
    .scom-order .scom-order-head :is(.so-square,.so-repeat) { width:32px; padding:0; }
    .scom-order-head .so-title > .so-inline { column-gap:var(--sc-space-2); }
    .scom-order .so-bar h3,.scom-order h3 { font-size:16px; }
    .scom-order .so-payment [data-link-row] { font-size:var(--sc-font-size-small); gap:4px; }
    .scom-order .so-payment [data-link-row] > * { gap:4px; }
    .scom-order .so-event { grid-template-columns:96px minmax(0,1fr); gap:12px; }
    .scom-order .so-event time { font-size:var(--sc-font-size-body); gap:6px; }
    .scom-order .so-history .so-event { grid-template-columns:auto minmax(0,1fr); gap:6px 10px; font-size:var(--sc-font-size-small); }
    .scom-order .so-history .so-event time { font-size:inherit; }
    .scom-order .so-history .so-event > span { text-align:left; }
    .scom-order .so-history .so-event > div { grid-column:1/-1; grid-row:2; }
    .scom-order #order-products-table, .scom-order #order-products-table tbody { display:block; }
    .scom-order #order-products-table thead { display:none; }
    .scom-order #order-products-table tr { padding-block:10px; display:grid; grid-template-columns:minmax(0,45%) minmax(0,1fr) 30px; gap:6px 10px; border-bottom:1px solid var(--line); align-items:center; }
    .scom-order #order-products-table tr td { padding:0; display:flex; width:auto; gap:4px; justify-content:space-between; align-items:center; border:0; min-width:0; font-size:var(--sc-font-size-small); }
    .scom-order td[data-label]:before { content:attr(data-label); font-weight:600; }
    .scom-order .so-item { grid-column:1/-1; margin-bottom:4px; }
    .scom-order .so-line { font-size:var(--sc-font-size-body); }
    .scom-order :is(.so-col-quantity,.so-col-discount) { grid-column:2/-1; }
    .scom-order .so-col-sum { grid-column:1/3; font-weight:700; }
    .scom-order .so-col-sum:last-child { grid-column:1/-1; }
    .scom-order .so-col-quantity > div { margin-left:auto; }
    .scom-order .so-col-quantity:has(.product-amount) { flex-wrap:wrap; }
    .scom-order .so-tail { flex-direction:column-reverse; }
    .scom-order .so-totals { width:100%; }
    .scom-order .so-dialog form { padding:16px; gap:14px; }
}
@media (max-width:400px) {
    .scom-order .so-inline-action [data-shipment-form] [data-shipment-field] { flex-basis:100%; }
    .scom-order .so-dialog .so-pair { grid-template-columns:minmax(0,1fr); }
    .scom-order .so-dialog footer .so-inline { flex-wrap:wrap; }
    .scom-order td[data-label] { flex-wrap:wrap; }
    .scom-order td[data-label] > span { margin-left:auto; }
}
</style>
