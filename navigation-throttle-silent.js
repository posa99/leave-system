/**
 * Navigation Throttling System - Silent Version
 * Prevents browser hanging from rapid navigation requests
 * Based on Chrome's IPC flooding protection
 * No console output for cleaner experience
 */

class NavigationThrottle {
    constructor() {
        this.lastNavigationTime = 0;
        this.navigationQueue = [];
        this.isProcessing = false;
        this.throttleDelay = 300; // 300ms between navigations
        this.maxQueueSize = 5;
        this.pendingRequests = new Map();
        
        this.init();
    }
    
    init() {
        // Add event listeners to all navigation links
        this.setupNavigationListeners();
        
        // Add visual feedback for throttled requests
        this.setupVisualFeedback();
        
        // Handle browser back/forward
        this.setupHistoryHandling();
        
        // Cleanup on page unload
        this.setupCleanup();
    }
    
    setupNavigationListeners() {
        // Throttle all navigation links
        const links = document.querySelectorAll('a[href]');
        links.forEach(link => {
            if (this.isNavigationLink(link)) {
                link.addEventListener('click', (e) => this.handleNavigationClick(e));
            }
        });
        
        // Throttle form submissions
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', (e) => this.handleFormSubmit(e));
        });
        
        // Throttle button clicks that trigger navigation
        const buttons = document.querySelectorAll('button[onclick*="location"]');
        buttons.forEach(button => {
            const originalOnclick = button.getAttribute('onclick');
            if (originalOnclick && originalOnclick.includes('location')) {
                button.removeAttribute('onclick');
                button.addEventListener('click', (e) => this.handleButtonClick(e, originalOnclick));
            }
        });
    }
    
    isNavigationLink(link) {
        const href = link.getAttribute('href');
        if (!href) return false;
        
        // Check if it's an internal navigation link
        const currentDomain = window.location.hostname;
        const linkDomain = new URL(href, window.location.origin).hostname;
        
        return currentDomain === linkDomain || href.startsWith('#') || href.startsWith('/');
    }
    
    handleNavigationClick(event) {
        event.preventDefault();
        
        const link = event.target.closest('a');
        const href = link.getAttribute('href');
        const timestamp = Date.now();
        
        // Create request identifier
        const requestId = `nav_${timestamp}_${Math.random().toString(36).substr(2, 9)}`;
        
        // Check if this request is already pending
        if (this.pendingRequests.has(href)) {
            this.showThrottleMessage('Navigation already in progress...');
            return;
        }
        
        // Add to pending requests
        this.pendingRequests.set(href, {
            requestId,
            timestamp,
            href,
            element: link
        });
        
        // Show loading state
        this.showLoadingState(link);
        
        // Queue the navigation
        this.queueNavigation({
            type: 'navigation',
            href,
            requestId,
            element: link,
            timestamp
        });
        
        // Process queue
        this.processQueue();
    }
    
    handleFormSubmit(event) {
        const form = event.target;
        const timestamp = Date.now();
        const requestId = `form_${timestamp}_${Math.random().toString(36).substr(2, 9)}`;
        
        // Check if form submission is already pending
        if (this.isProcessing) {
            event.preventDefault();
            this.showThrottleMessage('Form submission in progress, please wait...');
            return;
        }
        
        // Add to pending requests
        this.pendingRequests.set(form.action || window.location.href, {
            requestId,
            timestamp,
            type: 'form',
            element: form,
            event
        });
        
        // Show loading state
        this.showFormLoadingState(form);
        
        // Queue the form submission
        this.queueNavigation({
            type: 'form',
            form,
            requestId,
            timestamp
        });
        
        // Process queue
        this.processQueue();
    }
    
    handleButtonClick(event, originalOnclick) {
        const timestamp = Date.now();
        const requestId = `btn_${timestamp}_${Math.random().toString(36).substr(2, 9)}`;
        
        if (this.isProcessing) {
            event.preventDefault();
            this.showThrottleMessage('Action in progress, please wait...');
            return;
        }
        
        // Add to pending requests
        this.pendingRequests.set('button_click', {
            requestId,
            timestamp,
            type: 'button',
            originalOnclick,
            event
        });
        
        // Show loading state
        this.showButtonLoadingState(event.target);
        
        // Queue the action
        this.queueNavigation({
            type: 'button',
            originalOnclick,
            requestId,
            timestamp
        });
        
        // Process queue
        this.processQueue();
    }
    
    queueNavigation(request) {
        // Check queue size
        if (this.navigationQueue.length >= this.maxQueueSize) {
            this.showThrottleMessage('Too many requests. Please wait...');
            return false;
        }
        
        this.navigationQueue.push(request);
        return true;
    }
    
    async processQueue() {
        if (this.isProcessing || this.navigationQueue.length === 0) {
            return;
        }
        
        this.isProcessing = true;
        
        while (this.navigationQueue.length > 0) {
            const request = this.navigationQueue.shift();
            
            try {
                await this.executeRequest(request);
                
                // Remove from pending requests
                if (request.href) {
                    this.pendingRequests.delete(request.href);
                }
                
            } catch (error) {
                console.error('Navigation error:', error);
                this.showErrorMessage('Navigation failed: ' + error.message);
            }
            
            // Add delay between requests
            if (this.navigationQueue.length > 0) {
                await this.delay(this.throttleDelay);
            }
        }
        
        this.isProcessing = false;
        
        // Continue processing if more requests in queue
        if (this.navigationQueue.length > 0) {
            setTimeout(() => this.processQueue(), 100);
        }
    }
    
    async executeRequest(request) {
        switch (request.type) {
            case 'navigation':
                await this.executeNavigation(request);
                break;
            case 'form':
                await this.executeFormSubmission(request);
                break;
            case 'button':
                await this.executeButtonClick(request);
                break;
        }
    }
    
    executeNavigation(request) {
        return new Promise((resolve) => {
            // Update loading state
            this.updateLoadingState(request.element, 'Processing...');
            
            // Navigate after short delay
            setTimeout(() => {
                window.location.href = request.href;
                resolve();
            }, 100);
        });
    }
    
    executeFormSubmission(request) {
        return new Promise((resolve) => {
            // Update loading state
            this.updateFormLoadingState(request.form, 'Submitting...');
            
            // Submit form after short delay
            setTimeout(() => {
                request.event.preventDefault();
                request.form.submit();
                resolve();
            }, 100);
        });
    }
    
    executeButtonClick(request) {
        return new Promise((resolve) => {
            // Update loading state
            this.updateButtonLoadingState(request.event.target, 'Processing...');
            
            // Execute original onclick after short delay
            setTimeout(() => {
                try {
                    eval(request.originalOnclick);
                } catch (error) {
                    console.error('Button click error:', error);
                }
                resolve();
            }, 100);
        });
    }
    
    setupVisualFeedback() {
        // Create loading indicator styles
        const style = document.createElement('style');
        style.textContent = `
            .nav-loading {
                opacity: 0.6;
                pointer-events: none;
                position: relative;
            }
            
            .nav-loading::after {
                content: '⏳';
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
                animation: spin 1s linear infinite;
            }
            
            @keyframes spin {
                from { transform: translate(-50%, -50%) rotate(0deg); }
                to { transform: translate(-50%, -50%) rotate(360deg); }
            }
            
            .throttle-message {
                position: fixed;
                top: 20px;
                right: 20px;
                background: #ff9800;
                color: #000;
                padding: 10px 15px;
                border-radius: 5px;
                font-size: 14px;
                z-index: 10000;
                box-shadow: 0 4px 6px rgba(0,0,0,0.1);
                animation: slideIn 0.3s ease;
            }
            
            .throttle-message.error {
                background: #f44336;
                color: #fff;
            }
            
            @keyframes slideIn {
                from {
                    transform: translateX(100%);
                    opacity: 0;
                }
                to {
                    transform: translateX(0);
                    opacity: 1;
                }
            }
        `;
        document.head.appendChild(style);
        
        // Create message container
        if (!document.getElementById('throttle-messages')) {
            const container = document.createElement('div');
            container.id = 'throttle-messages';
            document.body.appendChild(container);
        }
    }
    
    showLoadingState(element) {
        if (element) {
            element.classList.add('nav-loading');
            element.style.cursor = 'wait';
        }
    }
    
    showFormLoadingState(form) {
        if (form) {
            form.classList.add('nav-loading');
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.disabled = true;
                submitBtn.textContent = 'Submitting...';
            }
        }
    }
    
    showButtonLoadingState(button) {
        if (button) {
            button.classList.add('nav-loading');
            button.disabled = true;
            const originalText = button.textContent;
            button.setAttribute('data-original-text', originalText);
            button.textContent = 'Processing...';
        }
    }
    
    updateLoadingState(element, text) {
        if (element) {
            if (element.tagName === 'A') {
                // For links, we can't easily change text without affecting functionality
                element.title = text;
            } else if (element.tagName === 'FORM') {
                const submitBtn = element.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.textContent = text;
                }
            } else if (element.tagName === 'BUTTON') {
                element.textContent = text;
            }
        }
    }
    
    updateFormLoadingState(form, text) {
        if (form) {
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.textContent = text;
            }
        }
    }
    
    updateButtonLoadingState(button, text) {
        if (button) {
            button.textContent = text;
        }
    }
    
    showThrottleMessage(message, isError = false) {
        const container = document.getElementById('throttle-messages');
        if (!container) return;
        
        const messageEl = document.createElement('div');
        messageEl.className = `throttle-message ${isError ? 'error' : ''}`;
        messageEl.textContent = message;
        
        container.appendChild(messageEl);
        
        // Auto-remove after 3 seconds
        setTimeout(() => {
            if (messageEl.parentNode) {
                messageEl.parentNode.removeChild(messageEl);
            }
        }, 3000);
    }
    
    showErrorMessage(message) {
        this.showThrottleMessage(message, true);
    }
    
    setupHistoryHandling() {
        // Handle browser back/forward
        window.addEventListener('popstate', (event) => {
            // Clear pending requests on history navigation
            this.pendingRequests.clear();
            this.navigationQueue = [];
            this.isProcessing = false;
        });
    }
    
    setupCleanup() {
        // Cleanup on page unload
        window.addEventListener('beforeunload', () => {
            this.pendingRequests.clear();
            this.navigationQueue = [];
            this.isProcessing = false;
        });
    }
    
    delay(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
    
    // Public methods
    reset() {
        this.pendingRequests.clear();
        this.navigationQueue = [];
        this.isProcessing = false;
        this.lastNavigationTime = 0;
        
        // Remove loading states
        document.querySelectorAll('.nav-loading').forEach(el => {
            el.classList.remove('nav-loading');
            el.style.cursor = '';
        });
        
        // Restore button states
        document.querySelectorAll('button[data-original-text]').forEach(btn => {
            btn.disabled = false;
            btn.textContent = btn.getAttribute('data-original-text');
        });
    }
    
    getStatus() {
        return {
            queueLength: this.navigationQueue.length,
            isProcessing: this.isProcessing,
            pendingRequests: this.pendingRequests.size,
            lastNavigationTime: this.lastNavigationTime
        };
    }
}

// Initialize throttle system
let navigationThrottle;

document.addEventListener('DOMContentLoaded', () => {
    navigationThrottle = new NavigationThrottle();
    
    // Make it globally accessible
    window.navigationThrottle = navigationThrottle;
});

// Export for use in other scripts
if (typeof module !== 'undefined' && module.exports) {
    module.exports = NavigationThrottle;
}
