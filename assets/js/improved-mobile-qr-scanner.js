/**
 * Fixed QR Code Scanner for Student Attendance
 * Improved with better error handling and DOM manipulation
 */

// Global variables for scanner state management
let html5QrCode = null;
let isScanning = false;
let scannerInitialized = false;
let isProcessingQR = false;

// DOM elements cache
let qrReader;
let permissionRequest;
let cameraControls;
let resultContainer;
let errorContainer;
let errorMessage;

/**
 * Initialize elements when DOM is ready
 */
document.addEventListener('DOMContentLoaded', function () {
    console.log("QR Scanner script loaded");

    // Get DOM elements
    qrReader = document.getElementById('qr-reader');
    permissionRequest = document.getElementById('permission-request');
    cameraControls = document.getElementById('camera-controls');
    resultContainer = document.getElementById('result-container');
    errorContainer = document.getElementById('error-container');
    errorMessage = document.querySelector('.error-message');

    // Set up event listeners
    const requestPermissionBtn = document.getElementById('request-permission-btn');
    if (requestPermissionBtn) {
        requestPermissionBtn.addEventListener('click', function () {
            console.log("Permission button clicked");
            initializeCamera();
        });
    }

    const retryButton = document.getElementById('retry-button');
    if (retryButton) {
        retryButton.addEventListener('click', function () {
            console.log("Retry button clicked");
            hideElement(errorContainer);
            showElement(permissionRequest);
        });
    }

    const switchCameraBtn = document.getElementById('switch-camera');
    if (switchCameraBtn) {
        switchCameraBtn.addEventListener('click', switchCamera);
    }

    // Initial UI setup
    hideElement(resultContainer);
    hideElement(errorContainer);
    hideElement(qrReader);
    hideElement(cameraControls);
    showElement(permissionRequest);
});

/**
 * Initialize camera
 */
function initializeCamera() {
    console.log("Initializing camera");

    // Hide permission request and show QR reader
    hideElement(permissionRequest);
    showElement(qrReader);

    // Show loading indicator
    qrReader.innerHTML = "<div class='text-center my-4'><div class='spinner-border text-primary' role='status'></div><p class='mt-3'>Starting camera...</p></div>";

    // Check if browser supports getUserMedia
    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
        console.error("getUserMedia not supported");
        showError("Your browser doesn't support camera access. Please try using a different browser.");
        return;
    }

    // Request camera permission
    navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
        .then(function (stream) {
            console.log("Camera permission granted");

            // Release the test stream right away
            stream.getTracks().forEach(track => track.stop());

            // Start QR scanner
            startQrScanner();

            // Check if multiple cameras are available
            return navigator.mediaDevices.enumerateDevices();
        })
        .then(function (devices) {
            const cameras = devices.filter(device => device.kind === 'videoinput');
            console.log(`Found ${cameras.length} camera(s)`);

            if (cameras.length > 1) {
                showElement(cameraControls);
            }
        })
        .catch(function (err) {
            console.error("Camera permission error:", err);

            if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                showError("Camera access was denied. Please allow camera access in your browser settings and try again.");
            } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                showError("No camera found on your device. Please try using the code entry method instead.");
            } else {
                showError("Camera error: " + (err.message || "Unknown error"));
            }
        });
}

/**
 * Start QR scanner
 */
function startQrScanner() {
    console.log("Starting QR scanner");

    try {
        // Clean up previous instance if exists
        if (html5QrCode) {
            if (html5QrCode.isScanning) {
                try {
                    html5QrCode.stop().then(() => {
                        initializeNewScanner();
                    }).catch(err => {
                        console.error("Error stopping previous scanner:", err);
                        initializeNewScanner();
                    });
                    return;
                } catch (e) {
                    console.error("Error stopping scanner:", e);
                }
            }
        }

        initializeNewScanner();

    } catch (err) {
        console.error("Exception in startQrScanner:", err);
        showError("Error initializing scanner: " + (err.message || "Unknown error"));
    }
}

/**
 * Initialize a new scanner instance
 */
function initializeNewScanner() {
    // First clear the QR reader element
    while (qrReader.firstChild) {
        qrReader.removeChild(qrReader.firstChild);
    }

    // Create new Html5Qrcode instance
    html5QrCode = new Html5Qrcode("qr-reader");

    const config = {
        fps: 10,
        qrbox: { width: 250, height: 250 },
        aspectRatio: 1.0
    };

    // Try to use back camera first
    html5QrCode.start(
        { facingMode: "environment" },
        config,
        onScanSuccess,
        onScanFailure
    )
        .then(() => {
            console.log("QR Scanner started with back camera");
            isScanning = true;
            scannerInitialized = true;

            // Add scanning animation line
            setTimeout(() => {
                const scanRegion = document.getElementById('qr-reader__scan_region');
                if (scanRegion && !document.getElementById('scan-line-animation')) {
                    const scanLine = document.createElement('div');
                    scanLine.id = 'scan-line-animation';
                    scanRegion.appendChild(scanLine);
                }
            }, 1000);
        })
        .catch(err => {
            console.error("Failed to start with back camera:", err);

            // Try with front camera as fallback
            html5QrCode.start(
                { facingMode: "user" },
                config,
                onScanSuccess,
                onScanFailure
            )
                .then(() => {
                    console.log("QR Scanner started with front camera");
                    isScanning = true;
                    scannerInitialized = true;
                })
                .catch(err2 => {
                    console.error("Failed to start with front camera too:", err2);
                    showError("Unable to access camera. Please check your permissions or try another device.");
                });
        });
}

/**
 * Handle QR code scan success
 */
function onScanSuccess(decodedText, decodedResult) {
    // Prevent multiple processing
    if (isProcessingQR) return;
    isProcessingQR = true;

    console.log("QR Code detected:", decodedText.substring(0, 30) + "...");

    // Pause scanner
    if (html5QrCode && html5QrCode.isScanning) {
        try {
            html5QrCode.pause();
        } catch (e) {
            console.error("Error pausing scanner:", e);
        }
    }

    // Show scanning overlay if not already present
    if (!document.getElementById('scan-overlay')) {
        const overlay = document.createElement('div');
        overlay.id = 'scan-overlay';
        overlay.className = 'position-absolute top-0 start-0 w-100 h-100 d-flex justify-content-center align-items-center';
        overlay.style.backgroundColor = 'rgba(0,0,0,0.3)';
        overlay.style.borderRadius = '12px';
        overlay.innerHTML = '<div class="spinner-border text-light" role="status"></div>';

        if (qrReader && qrReader.firstChild) {
            qrReader.appendChild(overlay);
        }
    }

    // Submit QR code
    submitQrCode(decodedText);
}

/**
 * Handle QR code scan failure
 * This is for frame processing errors, not critical failures
 */
function onScanFailure(error) {
    // Ignore most failures as they're just frames without QR codes
    if (error && error !== "No QR code found") {
        console.debug("Scan frame error:", error);
    }
}

/**
 * Updated submitQrCode function with better error handling
 * Extract this function to replace the existing one in improved-mobile-qr-scanner.js
 */
function submitQrCode(qrData) {
    console.log("Submitting QR code data");

    // Use fetch API to submit
    fetch(BASE_URL + "student/attendance/submit_qr", {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: 'qr_data=' + encodeURIComponent(qrData)
    })
        .then(response => {
            console.log("Server responded with status:", response.status);

            // For any type of response, try to get the content first
            return response.text().then(text => {
                if (!response.ok) {
                    console.error("Server returned", response.status, text.substring(0, 100));

                    try {
                        // Try to parse as JSON
                        const data = JSON.parse(text);
                        throw new Error(data.message || `Server error: ${response.status}`);
                    } catch (e) {
                        if (e instanceof SyntaxError) {
                            // Not valid JSON, it's probably an HTML error page
                            throw new Error(`Server error: ${response.status}. Please try again.`);
                        } else {
                            throw e;
                        }
                    }
                }

                // If response was OK, try to parse as JSON
                try {
                    return JSON.parse(text);
                } catch (e) {
                    throw new Error("Invalid response format from server");
                }
            });
        })
        .then(data => {
            console.log("Response data:", data);

            if (data.status === "success") {
                showSuccess(data);
            } else if (data.status === "warning") {
                showWarning(data.message);
            } else {
                showError(data.message || "An unknown error occurred");
            }
        })
        .catch(error => {
            console.error("Error submitting QR code:", error);
            showError(error.message || "Failed to connect to the server. Please try again.");
        })
        .finally(() => {
            isProcessingQR = false;
        });
}

/**
 * Switch between available cameras
 */
function switchCamera() {
    console.log("Switching camera");

    // Stop the current scanner
    if (html5QrCode && html5QrCode.isScanning) {
        try {
            html5QrCode.stop().then(() => {
                // Start a new scanner with different camera
                setTimeout(() => {
                    startQrScanner();
                }, 1000);
            }).catch(err => {
                console.error("Error stopping scanner for camera switch:", err);
                showError("Failed to switch camera. Please try again.");
            });
        } catch (err) {
            console.error("Exception when stopping scanner:", err);
            showError("Failed to switch camera. Please refresh the page and try again.");
        }
    }
}

/**
 * Show success message
 */
function showSuccess(data) {
    stopScanner();

    hideElement(qrReader);
    hideElement(permissionRequest);
    hideElement(cameraControls);
    hideElement(errorContainer);

    if (resultContainer) {
        const resultDetails = resultContainer.querySelector('.result-details');
        if (resultDetails) {
            resultDetails.innerHTML =
                `Course: <strong>${data.session.course}</strong><br>` +
                `Session: <strong>${data.session.name}</strong><br>` +
                `Date: <strong>${data.session.date}</strong><br>` +
                `Time: <strong>${data.session.time}</strong>`;
        }
        showElement(resultContainer);
    }
}

/**
 * Show warning message
 */
function showWarning(message) {
    stopScanner();

    hideElement(qrReader);
    hideElement(permissionRequest);
    hideElement(cameraControls);

    if (errorContainer) {
        const alertBox = errorContainer.querySelector('.alert');
        if (alertBox) {
            alertBox.classList.remove('alert-danger');
            alertBox.classList.add('alert-warning');
        }

        const icon = errorContainer.querySelector('.icon-circle i');
        if (icon) {
            icon.className = 'fas fa-exclamation-triangle';
        }

        if (errorMessage) {
            errorMessage.textContent = message;
        }

        showElement(errorContainer);
    }
}

/**
 * Show error message
 */
function showError(message) {
    stopScanner();

    hideElement(qrReader);
    hideElement(permissionRequest);
    hideElement(cameraControls);

    if (errorContainer) {
        const alertBox = errorContainer.querySelector('.alert');
        if (alertBox) {
            alertBox.classList.remove('alert-warning');
            alertBox.classList.add('alert-danger');
        }

        const icon = errorContainer.querySelector('.icon-circle i');
        if (icon) {
            icon.className = 'fas fa-exclamation-circle';
        }

        if (errorMessage) {
            errorMessage.textContent = message;
        }

        showElement(errorContainer);
    }
}

/**
 * Stop the QR scanner safely
 */
function stopScanner() {
    if (html5QrCode) {
        try {
            if (html5QrCode.isScanning) {
                html5QrCode.stop().catch(err => {
                    console.error("Error stopping scanner:", err);
                });
            }
        } catch (err) {
            console.error("Exception when stopping scanner:", err);
        }
        isScanning = false;
    }
}

/**
 * Helper to show an element
 */
function showElement(element) {
    if (element) element.classList.remove('d-none');
}

/**
 * Helper to hide an element
 */
function hideElement(element) {
    if (element) element.classList.add('d-none');
}

// Clean up on page unload
window.addEventListener('beforeunload', function () {
    stopScanner();
});

// Handle page visibility changes
document.addEventListener('visibilitychange', function () {
    if (document.hidden && html5QrCode && html5QrCode.isScanning) {
        try {
            html5QrCode.pause();
        } catch (err) {
            console.error("Failed to pause scanner:", err);
        }
    } else if (!document.hidden && html5QrCode && scannerInitialized && !isScanning) {
        try {
            html5QrCode.resume();
        } catch (err) {
            console.error("Failed to resume scanner:", err);
        }
    }
});