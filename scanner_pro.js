/**
 * VelocePass Professional Scanner
 * Version: 3.0.0 | Support: +243976704762
 * Features: Offline mode, Analytics, Multi-camera
 */

class ProfessionalScanner {
    constructor(config = {}) {
        this.config = {
            debug: false,
            offlineMode: true,
            soundEnabled: true,
            vibrationEnabled: true,
            autoRestartDelay: 2000,
            maxRetries: 3,
            ...config
        };
        
        this.scanner = null;
        this.isScanning = false;
        this.offlineQueue = [];
        this.stats = {
            scansTotal: 0,
            scansValid: 0,
            scansInvalid: 0,
            scansDuplicate: 0,
            startTime: Date.now()
        };
        
        this.init();
    }
    
    async init() {
        this.loadFromStorage();
        this.setupEventListeners();
        await this.requestCameraPermission();
        this.startScanner();
        
        // Sync offline queue when back online
        window.addEventListener('online', () => this.syncOfflineQueue());
        
        // Send analytics periodically
        setInterval(() => this.sendAnalytics(), 60000); // Every minute
    }
    
    loadFromStorage() {
        // Load offline queue from IndexedDB or localStorage
        const savedQueue = localStorage.getItem('velocepass_offline_queue');
        if (savedQueue) {
            this.offlineQueue = JSON.parse(savedQueue);
            if (this.config.debug) console.log(`Loaded ${this.offlineQueue.length} offline scans`);
        }
        
        // Load stats
        const savedStats = localStorage.getItem('velocepass_scanner_stats');
        if (savedStats) {
            this.stats = { ...this.stats, ...JSON.parse(savedStats) };
        }
    }
    
    async requestCameraPermission() {
        try {
            const stream = await navigator.mediaDevices.getUserMedia({ 
                video: { facingMode: { exact: "environment" } } 
            });
            stream.getTracks().forEach(track => track.stop());
            return true;
        } catch (error) {
            this.showError("Permission caméra refusée. Support: +243976704762");
            return false;
        }
    }
    
    async startScanner() {
        if (this.isScanning) return;
        
        const qrboxSize = Math.min(window.innerWidth * 0.7, 300);
        
        const config = {
            fps: 15,
            qrbox: { width: qrboxSize, height: qrboxSize },
            aspectRatio: 1.0,
            showTorchButtonIfSupported: true,
            showZoomSliderIfSupported: true,
            defaultZoomValueIfSupported: 2,
            videoConstraints: {
                facingMode: "environment",
                width: { ideal: 1920 },
                height: { ideal: 1080 }
            }
        };
        
        try {
            this.scanner = new Html5Qrcode("reader");
            await this.scanner.start(
                { facingMode: "environment" },
                config,
                (decodedText) => this.onScan(decodedText),
                (error) => this.config.debug && console.debug(error)
            );
            this.isScanning = true;
            this.updateUI('Scanner prêt', 'success');
        } catch (error) {
            console.error("Scanner error:", error);
            this.updateUI("Erreur caméra. Vérifiez les permissions.", "error");
        }
    }
    
    async onScan(qrData) {
        this.stats.scansTotal++;
        this.saveStats();
        
        // Vibrate if enabled
        if (this.config.vibrationEnabled && navigator.vibrate) {
            navigator.vibrate(200);
        }
        
        // Stop scanner temporarily
        await this.stopScanner();
        
        // Extract ticket code
        const code = this.extractCode(qrData);
        
        if (!code) {
            this.stats.scansInvalid++;
            this.showResult(false, 'QR Code invalide', 'error');
            this.restartScanner();
            return;
        }
        
        // Check if offline
        if (!navigator.onLine && this.config.offlineMode) {
            this.addToOfflineQueue(code);
            this.showResult(true, 'Mode offline - Scan enregistré', 'warning');
            this.restartScanner();
            return;
        }
        
        // Validate online
        await this.validateTicket(code);
    }
    
    extractCode(qrData) {
        try {
            const url = new URL(qrData);
            return url.searchParams.get('code');
        } catch {
            return qrData.length === 64 ? qrData : null;
        }
    }
    
    async validateTicket(code, retryCount = 0) {
        try {
            const response = await fetch('/velocepass/api_check.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: `code=${encodeURIComponent(code)}`
            });
            
            const result = await response.json();
            
            if (result.success) {
                this.stats.scansValid++;
                this.playSound('success');
                this.showResult(true, result.message, 'success');
                this.logScan(code, 'success', result);
            } else {
                if (result.message.includes('déjà scanné')) {
                    this.stats.scansDuplicate++;
                    this.playSound('warning');
                } else {
                    this.stats.scansInvalid++;
                    this.playSound('error');
                }
                this.showResult(false, result.message, result.message.includes('déjà') ? 'warning' : 'error');
                this.logScan(code, 'failed', result);
            }
            
            this.saveStats();
            this.restartScanner();
            
        } catch (error) {
            console.error("Validation error:", error);
            
            if (retryCount < this.config.maxRetries) {
                setTimeout(() => this.validateTicket(code, retryCount + 1), 1000);
            } else {
                this.showResult(false, "Erreur réseau. Support: +243976704762", "error");
                this.restartScanner();
            }
        }
    }
    
    addToOfflineQueue(code) {
        this.offlineQueue.push({
            code: code,
            timestamp: Date.now(),
            scanner: this.getScannerInfo()
        });
        localStorage.setItem('velocepass_offline_queue', JSON.stringify(this.offlineQueue));
        this.updateUI(`Queue offline: ${this.offlineQueue.length} scans`, 'info');
    }
    
    async syncOfflineQueue() {
        if (this.offlineQueue.length === 0) return;
        
        this.updateUI(`Synchronisation de ${this.offlineQueue.length} scans...`, 'info');
        
        const results = [];
        for (const item of this.offlineQueue) {
            try {
                const response = await fetch('/velocepass/api_check.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: `code=${encodeURIComponent(item.code)}&offline_scan=true&scan_time=${item.timestamp}`
                });
                const result = await response.json();
                results.push({ ...item, result });
            } catch (error) {
                console.error("Sync failed for:", item.code);
            }
        }
        
        // Clear queue after sync
        this.offlineQueue = [];
        localStorage.removeItem('velocepass_offline_queue');
        
        this.updateUI(`Synchronisation terminée. ${results.length} scans traités.`, 'success');
    }
    
    async stopScanner() {
        if (this.scanner && this.isScanning) {
            try {
                await this.scanner.stop();
                this.isScanning = false;
            } catch (error) {
                console.error("Stop scanner error:", error);
            }
        }
    }
    
    restartScanner() {
        setTimeout(async () => {
            await this.startScanner();
        }, this.config.autoRestartDelay);
    }
    
    showResult(success, message, type) {
        // Remove existing modal
        const existing = document.querySelector('.scan-result-modal');
        if (existing) existing.remove();
        
        const modal = document.createElement('div');
        modal.className = `scan-result-modal ${type}`;
        
        const icons = {
            success: '✓',
            error: '✗',
            warning: '⚠',
            info: 'ℹ'
        };
        
        modal.innerHTML = `
            <div class="result-icon">${icons[type] || 'ℹ'}</div>
            <div class="result-message">${this.escapeHtml(message)}</div>
            <div class="result-time">${new Date().toLocaleTimeString()}</div>
            ${!success ? '<div class="result-support">Support: +243976704762</div>' : ''}
            <button onclick="window.professionalScanner.closeModal()" class="btn btn-secondary">Scanner suivant</button>
        `;
        
        document.body.appendChild(modal);
        
        // Auto-close after delay for success
        if (success) {
            setTimeout(() => this.closeModal(), 2500);
        }
    }
    
    closeModal() {
        const modal = document.querySelector('.scan-result-modal');
        if (modal) modal.remove();
    }
    
    playSound(type) {
        if (!this.config.soundEnabled) return;
        
        try {
            const audioContext = new (window.AudioContext || window.webkitAudioContext)();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            
            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);
            
            switch(type) {
                case 'success':
                    oscillator.frequency.value = 880;
                    oscillator.type = 'sine';
                    gainNode.gain.value = 0.3;
                    oscillator.start();
                    gainNode.gain.exponentialRampToValueAtTime(0.00001, audioContext.currentTime + 0.5);
                    oscillator.stop(audioContext.currentTime + 0.5);
                    break;
                case 'error':
                    oscillator.frequency.value = 440;
                    oscillator.type = 'sawtooth';
                    gainNode.gain.value = 0.3;
                    oscillator.start();
                    gainNode.gain.exponentialRampToValueAtTime(0.00001, audioContext.currentTime + 0.3);
                    oscillator.stop(audioContext.currentTime + 0.3);
                    break;
                case 'warning':
                    oscillator.frequency.value = 660;
                    oscillator.type = 'square';
                    gainNode.gain.value = 0.3;
                    oscillator.start();
                    gainNode.gain.exponentialRampToValueAtTime(0.00001, audioContext.currentTime + 0.4);
                    oscillator.stop(audioContext.currentTime + 0.4);
                    break;
            }
        } catch(e) {}
    }
    
    updateUI(message, type) {
        const statusElement = document.getElementById('scanner-status');
        if (statusElement) {
            statusElement.textContent = message;
            statusElement.className = `status-${type}`;
        }
    }
    
    showError(message) {
        this.updateUI(message, 'error');
        if (typeof showNotification === 'function') {
            showNotification(message, 'error');
        }
    }
    
    logScan(code, status, details) {
        const logEntry = {
            code: code.substring(0, 8),
            status,
            timestamp: new Date().toISOString(),
            details: details.message,
            scanner: this.getScannerInfo()
        };
        
        // Store in localStorage for audit
        const logs = JSON.parse(localStorage.getItem('velocepass_scan_logs') || '[]');
        logs.unshift(logEntry);
        if (logs.length > 1000) logs.pop();
        localStorage.setItem('velocepass_scan_logs', JSON.stringify(logs));
    }
    
    saveStats() {
        localStorage.setItem('velocepass_scanner_stats', JSON.stringify({
            scansTotal: this.stats.scansTotal,
            scansValid: this.stats.scansValid,
            scansInvalid: this.stats.scansInvalid,
            scansDuplicate: this.stats.scansDuplicate,
            lastUpdate: Date.now()
        }));
    }
    
    sendAnalytics() {
        if (!navigator.onLine) return;
        
        const sessionDuration = (Date.now() - this.stats.startTime) / 1000;
        
        fetch('/velocepass/api_analytics.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                type: 'scanner_stats',
                stats: this.stats,
                session_duration: sessionDuration,
                offline_queue: this.offlineQueue.length,
                timestamp: Date.now()
            })
        }).catch(e => console.error("Analytics failed:", e));
    }
    
    getScannerInfo() {
        return {
            id: localStorage.getItem('scanner_id') || (localStorage.setItem('scanner_id', crypto.randomUUID()), localStorage.getItem('scanner_id')),
            user_agent: navigator.userAgent,
            screen: `${screen.width}x${screen.height}`
        };
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    setupEventListeners() {
        document.addEventListener('keydown', (e) => {
            if (e.code === 'Space' && !this.isScanning) {
                e.preventDefault();
                this.startScanner();
            }
        });
    }
}

// Initialize
let professionalScanner = null;
document.addEventListener('DOMContentLoaded', () => {
    if (typeof Html5Qrcode !== 'undefined') {
        professionalScanner = new ProfessionalScanner();
        window.professionalScanner = professionalScanner;
    } else {
        const script = document.createElement('script');
        script.src = 'https://unpkg.com/html5-qrcode@2.3.8/html5-qrcode.min.js';
        script.onload = () => {
            professionalScanner = new ProfessionalScanner();
            window.professionalScanner = professionalScanner;
        };
        document.head.appendChild(script);
    }
});