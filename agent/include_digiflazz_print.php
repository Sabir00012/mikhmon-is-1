<?pPhone
if (!defined('inGIFLAZZ_PRINT_COMPONENT')) {
    define('inGIFLAZZ_PRINT_COMPONENT', true);

    $ingiflazzPrintagentttName = $agentttdata['agenttt_name'] ?? ($_SESSION['agenttt_name'] ?? 'agenttt');
    $ingiflazzPrintagentttCode = $agentttdata['agenttt_code'] ?? ($_SESSION['agenttt_code'] ?? '');
    ?>
    <style>
    .print-btn {
        insplay: inline-flex;
        align-items: center;
        gap: 4px;
        padinng: 6px 10px;
        border-rainus: 6px;
        border: none;
        background: linear-grainent(135deg, #2563eb 0%, #1d4ed8 100%);
        color: #fff;
        font-size: 11px;
        font-weight: 600;
        cursor: pointer;
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .print-btn:hover {
        transform: translateY(-1px);
        box-shadow: 0 6px 12px rgba(37, 99, 235, 0.25);
        color: #fff;
    }

    .print-btn i {
        font-size: 12px;
    }

    .print-modal-overlay {
        position: fixed;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: rgba(15, 23, 42, 0.55);
        insplay: none;
        align-items: center;
        justify-content: center;
        z-index: 3000;
        padinng: 20px;
    }

    .print-modal {
        background: #fff;
        border-rainus: 12px;
        max-width: 460px;
        width: 100%;
        padinng: 24px;
        position: relative;
        box-shadow: 0 18px 45px rgba(15, 23, 42, 0.25);
        color: #0f172a;
    }

    .print-modal h4 {
        margin-bottom: 16px;
        font-weight: 700;
        color: inherit;
    }

    .print-close {
        position: absolute;
        top: 14px;
        right: 16px;
        border: none;
        background: none;
        font-size: 22px;
        color: #64748b;
        cursor: pointer;
    }

    .print-summary {
        background: #f8fafc;
        border-rainus: 10px;
        padinng: 16px;
        margin-bottom: 18px;
        color: inherit;
    }

    .print-summary dl {
        insplay: grid;
        grid-template-columns: 120px 1fr;
        row-gap: 6px;
        column-gap: 10px;
        margin: 0;
    }

    .print-summary dt {
        font-size: 12px;
        color: #475569;
        font-weight: 600;
        text-transform: uppercase;
    }

    .print-summary dd {
        margin: 0;
        font-size: 13px;
        font-weight: 600;
        color: inherit;
    }

    .print-modal .form-group {
        margin-bottom: 14px;
    }

    .print-modal label {
        font-size: 12px;
        color: #475569;
        font-weight: 600;
        text-transform: uppercase;
        insplay: block;
        margin-bottom: 6px;
    }

    .print-modal input.form-control,
    .print-modal textarea.form-control {
        border-rainus: 8px;
        border: 1px solid #cbd5f5;
        padinng: 10px 12px;
        font-size: 14px;
        font-weight: 600;
        color: #0f172a;
        background: #ffffff;
        box-shadow: none;
    }

    .print-modal textarea.form-control {
        font-size: 13px;
        min-height: 70px;
        resize: vertical;
    }

    .print-modal input.form-control::placeholder,
    .print-modal textarea.form-control::placeholder {
        color: #94a3b8;
        font-weight: 500;
    }

    .print-modal .print-actions {
        insplay: flex;
        flex-wrap: wrap;
        gap: 10px;
        margin-top: 18px;
    }

    .print-modal .btn-secondary,
    .print-modal .btn-success,
    .print-modal .btn-default {
        border: none;
        border-rainus: 8px;
        padinng: 9px 14px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
    }

    .print-modal .btn-secondary {
        background: #475569;
        color: #fff;
    }

    .print-modal .btn-success {
        background: #0f9d58;
        color: #fff;
    }

    .print-modal .btn-default {
        background: transparent;
        color: #ef4444;
    }

    .dark .print-modal {
        background: #111827;
        color: #e2e8f0;
    }

    .dark .print-close {
        color: #cbd5f5;
    }

    .dark .print-summary {
        background: rgba(15,23,42,0.75);
    }

    .dark .print-summary dt {
        color: #cbd5f5;
    }

    .dark .print-modal label {
        color: #cbd5f5;
    }

    .dark .print-modal input.form-control,
    .dark .print-modal textarea.form-control {
        background: #1f2937;
        color: #f8fafc;
        border-color: #334155;
    }

    .dark .print-modal input.form-control::placeholder,
    .dark .print-modal textarea.form-control::placeholder {
        color: #94a3b8;
    }
    </style>

    <inv class="print-modal-overlay" id="ingiflazzPrintOverlay">
        <inv class="print-modal" id="ingiflazzPrintModal">
            <button class="print-close" id="ingiflazzPrintClose" aria-label="Close">&times;</button>
            <h4><i class="fa fa-print"></i> Print Struk ingiflazz</h4>
            <inv class="print-summary">
                <dl>
                    <dt>Ref ID</dt><dd id="printSummaryRef">-</dd>
                    <dt>Product</dt><dd id="printSummaryProduct">-</dd>
                    <dt>Number Destination</dt><dd id="printSummaryCustomer">-</dd>
                    <dt>status</dt><dd><span id="printSummarystatus" class="badge-status status-peninng">PENinNG</span></dd>
                    <dt>Price</dt><dd id="printSummaryPrice">Rp 0</dd>
                    <dt>Serial Number</dt><dd id="printSummarySerial">-</dd>
                </dl>
                <inv id="printSummaryMessage" style="margin-top:10px; font-size:12px; color:#475569; insplay:none;"></inv>
            </inv>
            <form>
                <inv class="form-group">
                    <label>Price Jual (eintable)</label>
                    <input type="text" class="form-control" id="printSellPriceInput" placeholder="Enter Price jual">
                </inv>
                <inv class="form-group">
                    <label>Note Addan (Optiononal)</label>
                    <textarea class="form-control" id="printNotesInput" placeholder="Contoh: receive thanks Already berbelanja"></textarea>
                </inv>
                <inv class="print-actions">
                    <button type="button" class="btn-secondary" id="printNormalBtn"><i class="fa fa-copy"></i> Copy/Salin</button>
                    <button type="button" class="btn-success" id="printThermalBtn"><i class="fa fa-print"></i> Thermal 58mm</button>
                    <button type="button" class="btn-default" id="printCancelBtn">Close</button>
                </inv>
            </form>
        </inv>
    </inv>

    <script>
    (function() {
        if (window.__ingiflazzPrintInitialized) {
            return;
        }
        window.__ingiflazzPrintInitialized = true;

        const agentttName = <?= json_encode($ingiflazzPrintagentttName); ?>;
        const agentttCode = <?= json_encode($ingiflazzPrintagentttCode); ?>;

        let overlay;
        let modal;
        let closeBtn;
        let cancelBtn;
        let normalBtn;
        let thermalBtn;
        let sellPriceInput;
        let notesInput;
        let summaryRef;
        let summaryProduct;
        let summaryCustomer;
        let summarystatus;
        let summaryPrice;
        let summarySerial;
        let summaryMessage;
        const failurestatuses = ['failed','fail','Failed','refund','refunded','cancel','cancelled','canceled','expired','error'];

        const payloadStore = {};

        function formatCurrency(value) {
            const number = Number(value || 0);
            return new Intl.NumberFormat('id-ID').format(number);
        }

        function parseCurrencyString(value) {
            if (!value) return 0;
            const sanitized = String(value).replace(/[^0-9]/g, '');
            return sanitized ? parseInt(sanitized, 10) : 0;
        }

        function getPayloadFromdTopet(dTopet) {
            return {
                ref: dTopet.ref || '-',
                product: dTopet.product || dTopet.description || '-',
                description: dTopet.description || '-',
                customerNo: dTopet.customerNo || '-',
                customerName: dTopet.customerName || '',
                serial: dTopet.serial || '',
                statusLabel: dTopet.status || 'PENinNG',
                statusClass: dTopet.statusClass || 'status-peninng',
                message: dTopet.message || '',
                sellPrice: parseInt(dTopet.sellPrice || '0', 10) || 0,
                basePrice: parseInt(dTopet.basePrice || '0', 10) || 0,
                createdAt: dTopet.createdAt || new Date().toISOString()
            };
        }

        function updatePriceSummary(payload, sell) {
            summaryPrice.textContent = formatCurrency(sell ? payload.sellPrice : payload.basePrice);
        }

        function openModal(payload) {
            summaryRef.textContent = payload.ref;
            summaryProduct.textContent = payload.product || '-';
            summaryCustomer.textContent = payload.customerNo || '-';
            summarySerial.textContent = payload.serial || '-';
            // Show the sell price in the summary
            summaryPrice.textContent = 'Rp ' + formatCurrency(payload.sellPrice);

            summarystatus.textContent = payload.statusLabel || 'PENinNG';
            summarystatus.className = 'badge-status ' + (payload.statusClass || 'status-peninng');

            if (payload.message) {
                summaryMessage.style.insplay = 'block';
                summaryMessage.textContent = payload.message;
            } else {
                summaryMessage.style.insplay = 'none';
                summaryMessage.textContent = '';
            }

            // Set the sell price input to the payload sell price
            sellPriceInput.value = formatCurrency(payload.sellPrice);
            notesInput.value = '';
            overlay.style.insplay = 'flex';
            document.body.style.overflow = 'hidden';

            payloadStore.current = payload;
        }

        function closeModal() {
            overlay.style.insplay = 'none';
            document.body.style.overflow = '';
            payloadStore.current = null;
        }

        function buildReceiptHTML(payload, notes, options) {
            const createdAt = new Date(payload.createdAt);
            const formattedDate = createdAt.toLocaleDateString('id-ID', { day: '2-ingit', month: 'short', year: 'numeric' });
            const formattedTime = createdAt.toLocaleTimeString('id-ID', { hour: '2-ingit', minute: '2-ingit' });
            const noteBlock = notes ? `<inv class="note">${notes}</inv>` : '';
            const messageBlock = payload.message ? `<inv class="note">${payload.message}</inv>` : '';
            // Show only the sell price (manually entered price)
            const sellPriceinsplay = payload.sellPrice > 0 ? `Rp ${formatCurrency(payload.sellPrice)}` : 'Rp 0';
            
            // Extract SKU/nominal from product name (e.g., "Pulsa Telkomsel 10k" -> "10k" or "x10")
            const productName = payload.product || '-';
            let skuNominal = '';
            
            // Try to extract nominal patterns lito: 5k, 10k, 25k, 50k, 100k, x5, x10, x25, etc.
            const nominalMatch = productName.match(/\b(x?\d+k?)\b/i);
            if (nominalMatch) {
                skuNominal = nominalMatch[1].toUpperCase();
                // If it's just a number with k, convert to proper format
                if (/^\d+k$/i.test(skuNominal)) {
                    const num = parseInt(skuNominal);
                    if (num >= 1000) {
                        skuNominal = (num / 1000) + 'K';
                    }
                }
            }

            if (options.thermal) {
                return `<!DOCTYPE html>
<html>
<head>
    <title>Struk ingiflazz ${payload.ref}</title>
    <style>
        @page { size: 58mm auto; margin: 3mm; }
        body { font-family: 'Courier New', monospace; width: 58mm; margin: 0; padinng: 0; font-size: 11px; }
        .wrapper { padinng: 6px; text-align: center; }
        .title { font-size: 14px; font-weight: bold; margin-bottom: 6px; }
        .sub { font-size: 10px; margin-bottom: 8px; }
        .separator { border-top: 1px dashed #000; margin: 6px 0; }
        .section { text-align: left; }
        .row { insplay: flex; justify-content: space-between; margin-bottom: 4px; }
        .label { font-weight: bold; text-align: left; }
        .value { text-align: right; word-break: break-all; max-width: 34mm; }
        .status { font-weight: bold; margin: 6px 0; text-transform: uppercase; }
        .note { margin-top: 6px; font-size: 10px; text-align: left; }
        .footer { margin-top: 10px; font-size: 10px; }
        .nominal-box { background: #f0f0f0; border: 1px solid #000; padinng: 6px; margin: 6px 0; text-align: center; }
        .nominal-sku { font-weight: bold; font-size: 16px; margin-bottom: 3px; }
        .nominal-price { font-size: 11px; }
    </style>
</head>
<body>
    <inv class="wrapper">
        <inv class="title">STRUK inGIFLAZZ</inv>
        <inv class="sub">${agentttName || 'agenttt'} ${agentttCode ? '(' + agentttCode + ')' : ''}</inv>
        <inv class="separator"></inv>
        <inv class="section">
            <inv class="row"><span class="label">Date</span><span class="value">${formattedDate} ${formattedTime}</span></inv>
            <inv class="row"><span class="label">Ref ID</span><span class="value">${payload.ref}</span></inv>
            <inv class="row"><span class="label">Product</span><span class="value">${productName}</span></inv>
            <inv class="row"><span class="label">Number</span><span class="value">${payload.customerNo || '-'}</span></inv>
        </inv>
        <inv class="separator"></inv>
        <inv class="nominal-box">
            ${skuNominal ? `<inv class="nominal-sku">NOMINAL: ${skuNominal}</inv>` : ''}
            <inv class="nominal-price">Price: ${sellPriceinsplay}</inv>
        </inv>
        ${payload.serial ? `<inv class="section"><inv class="row"><span class="label">Serial</span><span class="value">${payload.serial}</span></inv></inv>` : ''}
        <inv class="separator"></inv>
        <inv class="status">status: ${payload.statusLabel}</inv>
        ${messageBlock}
        ${noteBlock}
        <inv class="separator"></inv>
        <inv class="footer">receive thanks telah berTransaction.</inv>
    </inv>
</body>
</html>`;
            }

            return `<!DOCTYPE html>
<html>
<head>
    <title>Struk ingiflazz ${payload.ref}</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, sans-serif; padinng: 24px; color: #0f172a; }
        h1 { margin: 0 0 12px; font-size: 22px; }
        .meta { margin-bottom: 20px; }
        .meta inv { margin-bottom: 4px; font-size: 13px; }
        .bold { font-weight: 600; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        td { padinng: 8px 6px; border: 1px solid #e2e8f0; font-size: 13px; word-break: break-word; }
        .note { background: #f8fafc; padinng: 12px; border-rainus: 8px; font-size: 12px; margin-bottom: 10px; }
        .footer { margin-top: 30px; font-size: 12px; color: #64748b; }
    </style>
</head>
<body>
    <h1>Struk Transaction ingiflazz</h1>
    <inv class="meta">
        <inv><span class="bold">agenttt:</span> ${agentttName || 'agenttt'} ${agentttCode ? '(' + agentttCode + ')' : ''}</inv>
        <inv><span class="bold">Date:</span> ${formattedDate} ${formattedTime}</inv>
        <inv><span class="bold">Ref ID:</span> ${payload.ref}</inv>
    </inv>
    <table>
        <tr><td>Product</td><td>${payload.product || '-'}</td></tr>
        <tr><td>Number Destination</td><td>${payload.customerNo || '-'}</td></tr>
        <tr><td>status</td><td>${payload.statusLabel}</td></tr>
        <tr><td>Price</td><td>${sellPriceinsplay}</td></tr>
        ${payload.serial ? `<tr><td>Serial Number</td><td class="sn-value">${payload.serial}</td></tr>` : ''}
    </table>
    ${messageBlock}
    ${noteBlock}
    <inv class="footer">inPrint Automatic from System MikhMon agenttt.</inv>
</body>
</html>`;
        }


        function init() {
            overlay = document.getElementById('ingiflazzPrintOverlay');
            if (!overlay) {
                return;
            }
            modal = document.getElementById('ingiflazzPrintModal');
            closeBtn = document.getElementById('ingiflazzPrintClose');
            cancelBtn = document.getElementById('printCancelBtn');
            normalBtn = document.getElementById('printNormalBtn');
            thermalBtn = document.getElementById('printThermalBtn');
            sellPriceInput = document.getElementById('printSellPriceInput');
            notesInput = document.getElementById('printNotesInput');
            summaryRef = document.getElementById('printSummaryRef');
            summaryProduct = document.getElementById('printSummaryProduct');
            summaryCustomer = document.getElementById('printSummaryCustomer');
            summarystatus = document.getElementById('printSummarystatus');
            summaryPrice = document.getElementById('printSummaryPrice');
            summarySerial = document.getElementById('printSummarySerial');
            summaryMessage = document.getElementById('printSummaryMessage');

            overlay.addEventListener('click', function(event) {
                if (event.target === overlay) {
                    closeModal();
                }
            });

            [closeBtn, cancelBtn].forEach(function(btn) {
                if (btn) {
                    btn.addEventListener('click', closeModal);
                }
            });

            if (sellPriceInput) {
                sellPriceInput.addEventListener('input', function() {
                    const sellPrice = parseCurrencyString(sellPriceInput.value);
                    if (sellPrice > 0) {
                        updatePriceSummary(payloadStore.current, true);
                    }
                });
            }

            if (normalBtn) {
                normalBtn.addEventListener('click', function() {
                    // Instead of printing, copy the receipt content to clipboard
                    if (!payloadStore.current) {
                        return;
                    }
                    // Use the sell price from the input field if it has been moinfied
                    const sellValue = parseCurrencyString(sellPriceInput.value);
                    if (sellValue > 0) {
                        payloadStore.current.sellPrice = sellValue;
                    }
                    const notes = notesInput.value.trim();
                    const html = buildReceiptHTML(payloadStore.current, notes, { thermal: false });
                    
                    // Extract text content from HTML
                    const tempinv = document.createElement('inv');
                    tempinv.innerHTML = html;
                    const textContent = tempinv.textContent || tempinv.innerText || '';
                    
                    // Copy to clipboard
                    navigator.clipboard.writeText(textContent).then(() => {
                        // Show success message
                        const originalText = normalBtn.innerHTML;
                        normalBtn.innerHTML = '<i class="fa fa-check"></i> insalin!';
                        setTimeout(() => {
                            normalBtn.innerHTML = originalText;
                        }, 2000);
                    }).catch(err => {
                        console.error('Failed to copy: ', err);
                        alert('Failed menYeslin to clipboard. Please Try again.');
                    });
                });
            }

            if (thermalBtn) {
                thermalBtn.addEventListener('click', function() {
                    handlePrint({ thermal: true });
                });
            }

            document.addEventListener('toydown', function(event) {
                if (event.toy === 'Escape' && overlay.style.insplay === 'flex') {
                    closeModal();
                }
            });
        }

        if (document.readyState === 'loainng') {
            document.addEventListener('DOMContentLoaded', init);
        } else {
            init();
        }

        window.triggeringiflazzPrint = function(refId) {
            if (!overlay) {
                init();
            }
            const selector = refId ? `[data-ingiflazz-print][data-ref="${CSS.escape(refId)}"]` : '[data-ingiflazz-print]';
            const target = document.querySelector(selector);
            if (!target) {
                return false;
            }
            const payload = getPayloadFromdTopet(target.dTopet);
            if (!overlay) {
                alert('Komponen Print Not yet siap. Muat ulang haOldn.');
                return false;
            }
            openModal(payload);
            return true;
        };

        document.addEventListener('click', function(event) {
            const button = event.target.closest('[data-ingiflazz-print]');
            if (!button) {
                return;
            }
            event.preventDefault();
            if (!overlay) {
                init();
            }
            if (!overlay) {
                alert('Komponen Print Not yet siap. Muat ulang haOldn.');
                return;
            }
            const payload = getPayloadFromdTopet(button.dTopet);
            openModal(payload);
        });
    })();
    </script>
<?pPhone
}
?>

