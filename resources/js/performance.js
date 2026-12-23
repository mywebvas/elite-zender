/**
 * Performance Monitoring
 *
 * Tracks Core Web Vitals and sends to backend:
 * - Largest Contentful Paint (LCP)
 * - First Input Delay (FID)
 * - Cumulative Layout Shift (CLS)
 * - First Contentful Paint (FCP)
 * - Time to First Byte (TTFB)
 */

class PerformanceCollector {
    constructor() {
        this.metrics = {};
        this.init();
    }

    init() {
        // Collect Largest Contentful Paint (LCP)
        this.observeLCP();

        // Collect First Input Delay (FID)
        this.observeFID();

        // Collect Cumulative Layout Shift (CLS)
        this.observeCLS();

        // Collect First Contentful Paint (FCP)
        this.observeFCP();

        // Collect Time to First Byte (TTFB)
        this.observeTTFB();

        // Send metrics on page unload
        window.addEventListener('beforeunload', () => this.sendMetrics());
    }

    /**
     * Observe Largest Contentful Paint (LCP)
     */
    observeLCP() {
        if ('PerformanceObserver' in window) {
            const observer = new PerformanceObserver((list) => {
                const entries = list.getEntries();
                const lastEntry = entries[entries.length - 1];
                this.metrics.lcp = lastEntry.startTime;
            });
            observer.observe({ entryTypes: ['largest-contentful-paint'] });
        }
    }

    /**
     * Observe First Input Delay (FID)
     */
    observeFID() {
        if ('PerformanceObserver' in window) {
            const observer = new PerformanceObserver((list) => {
                const entries = list.getEntries();
                entries.forEach((entry) => {
                    this.metrics.fid = entry.processingStart - entry.startTime;
                });
            });
            observer.observe({ entryTypes: ['first-input'] });
        }
    }

    /**
     * Observe Cumulative Layout Shift (CLS)
     */
    observeCLS() {
        if ('PerformanceObserver' in window) {
            let clsValue = 0;
            const observer = new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) {
                    if (!entry.hadRecentInput) {
                        clsValue += entry.value;
                    }
                }
                this.metrics.cls = clsValue;
            });
            observer.observe({ entryTypes: ['layout-shift'] });
        }
    }

    /**
     * Observe First Contentful Paint (FCP)
     */
    observeFCP() {
        if ('PerformanceObserver' in window) {
            const observer = new PerformanceObserver((list) => {
                const entries = list.getEntries();
                entries.forEach((entry) => {
                    if (entry.name === 'first-contentful-paint') {
                        this.metrics.fcp = entry.startTime;
                    }
                });
            });
            observer.observe({ entryTypes: ['paint'] });
        }
    }

    /**
     * Observe Time to First Byte (TTFB)
     */
    observeTTFB() {
        if ('PerformanceObserver' in window) {
            const observer = new PerformanceObserver((list) => {
                const entries = list.getEntries();
                entries.forEach((entry) => {
                    if (entry.entryType === 'navigation') {
                        this.metrics.ttfb = entry.responseStart;
                    }
                });
            });
            observer.observe({ entryTypes: ['navigation'] });
        }
    }

    /**
     * Send metrics to backend
     */
    sendMetrics() {
        if (Object.keys(this.metrics).length === 0) {
            return;
        }

        // Use beacon API for reliable sending on unload
        if ('sendBeacon' in navigator) {
            const data = JSON.stringify(this.metrics);
            navigator.sendBeacon('/performance/metrics', data);
        } else {
            // Fallback to fetch
            fetch('/performance/metrics', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content,
                },
                body: JSON.stringify(this.metrics),
                keepalive: true,
            }).catch(console.error);
        }
    }

    /**
     * Get collected metrics
     */
    getMetrics() {
        return this.metrics;
    }
}

// Auto-initialize
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        window.performanceCollector = new PerformanceCollector();
    });
} else {
    window.performanceCollector = new PerformanceCollector();
}

// Export for manual use
window.PerformanceCollector = PerformanceCollector;