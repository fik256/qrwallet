<!-- QR Code Camera Scanner Component -->
<!-- Include html5-qrcode library -->
<script src="https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js"></script>

<style>
.qr-scanner-wrapper {
    position: relative;
    border-radius: var(--qr-radius-lg);
    overflow: hidden;
    background: var(--qr-black);
    margin-bottom: var(--qr-spacing-md);
}

#qr-reader {
    width: 100%;
    border: none !important;
}

#qr-reader video {
    border-radius: var(--qr-radius-md);
}

#qr-reader__scan_region {
    min-height: 250px;
}

#qr-reader__dashboard {
    padding: var(--qr-spacing-md) !important;
}

#qr-reader__dashboard_section_csr button {
    background: linear-gradient(135deg, var(--qr-primary), var(--qr-primary-dark)) !important;
    color: white !important;
    border: none !important;
    padding: 0.5rem 1.5rem !important;
    border-radius: var(--qr-radius-md) !important;
    font-weight: 600 !important;
    cursor: pointer !important;
}

#qr-reader__dashboard_section_swaplink {
    color: var(--qr-primary) !important;
    text-decoration: underline !important;
}

.scanner-result-box {
    padding: var(--qr-spacing-md);
    border-radius: var(--qr-radius-md);
    background: var(--qr-success-light);
    border: 2px solid var(--qr-success);
    color: var(--qr-success-dark);
    font-weight: 600;
    text-align: center;
    margin-top: var(--qr-spacing-md);
}
</style>

<script>
function initQRScanner(targetInputId, onSuccessCallback) {
    const scannerId = 'qr-reader';
    const scannerEl = document.getElementById(scannerId);
    if (!scannerEl) return;

    const html5QrCode = new Html5Qrcode(scannerId);
    let isScanning = false;

    const startBtn = document.getElementById('start-scanner-btn');
    const stopBtn = document.getElementById('stop-scanner-btn');

    function onScanSuccess(decodedText, decodedResult) {
        // Populate the input field
        const inputEl = document.getElementById(targetInputId);
        if (inputEl) {
            inputEl.value = decodedText;
        }

        // Stop scanning
        html5QrCode.stop().then(() => {
            isScanning = false;
            if (startBtn) startBtn.style.display = 'inline-block';
            if (stopBtn) stopBtn.style.display = 'none';
        });

        // Show result
        const resultBox = document.getElementById('scanner-result');
        if (resultBox) {
            resultBox.innerHTML = '<i class="icon-check-circle"></i> QR Code scanned: <code>' + decodedText.substring(0, 30) + '...</code>';
            resultBox.style.display = 'block';
        }

        // Callback
        if (typeof onSuccessCallback === 'function') {
            onSuccessCallback(decodedText);
        }
    }

    function onScanError(errorMessage) {
        // Ignore scan errors (continuous scanning)
    }

    if (startBtn) {
        startBtn.addEventListener('click', function() {
            const resultBox = document.getElementById('scanner-result');
            if (resultBox) resultBox.style.display = 'none';

            html5QrCode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: { width: 250, height: 250 } },
                onScanSuccess,
                onScanError
            ).then(() => {
                isScanning = true;
                startBtn.style.display = 'none';
                if (stopBtn) stopBtn.style.display = 'inline-block';
            }).catch(err => {
                alert('Camera access failed: ' + err);
            });
        });
    }

    if (stopBtn) {
        stopBtn.addEventListener('click', function() {
            html5QrCode.stop().then(() => {
                isScanning = false;
                if (startBtn) startBtn.style.display = 'inline-block';
                stopBtn.style.display = 'none';
            });
        });
    }
}
</script>
