// Cookie Consent Banner - Persistent across all pages
class CookieConsent {
    constructor() {
        this.init();
    }

    init() {
        // Always check on every page load
        if (!this.hasUserMadeChoice()) {
            // Small delay to ensure page is fully loaded
            setTimeout(() => {
                this.showBanner();
            }, 500);
        }
    }

    hasUserMadeChoice() {
        const consent = localStorage.getItem('gira_cookie_consent');
        return consent === 'accepted' || consent === 'declined';
    }

    showBanner() {
        // Remove existing banner if any
        const existing = document.getElementById('cookie-consent-banner');
        if (existing) {
            existing.remove();
        }

        const banner = document.createElement('div');
        banner.id = 'cookie-consent-banner';
        banner.innerHTML = `
            <div class="cookie-content">
                <div class="cookie-text">
                    <h4>🍪 We use cookies</h4>
                    <p>We use cookies to enhance your browsing experience, serve personalized content, and analyze our traffic. By clicking "Accept All", you consent to our use of cookies.</p>
                </div>
                <div class="cookie-actions">
                    <button onclick="cookieConsent.acceptAll()" class="btn-accept">Accept All</button>
                    <button onclick="cookieConsent.decline()" class="btn-decline">Decline</button>
                    <a href="${window.basePath || '/new/'}privacy-policy.php" class="privacy-link">Privacy Policy</a>
                </div>
            </div>
        `;
        
        document.body.appendChild(banner);
        
        // Add styles
        this.addStyles();
        
        // No padding adjustment needed for bottom banner
    }

    acceptAll() {
        localStorage.setItem('gira_cookie_consent', 'accepted');
        localStorage.setItem('gira_cookie_timestamp', new Date().toISOString());
        this.hideBanner();
    }

    decline() {
        localStorage.setItem('gira_cookie_consent', 'declined');
        localStorage.setItem('gira_cookie_timestamp', new Date().toISOString());
        this.hideBanner();
    }

    hideBanner() {
        const banner = document.getElementById('cookie-consent-banner');
        if (banner) {
            banner.style.opacity = '0';
            banner.style.transform = 'translateY(100%)';
            setTimeout(() => {
                banner.remove();
            }, 300);
        }
    }

    addStyles() {
        if (document.getElementById('cookie-consent-styles')) return;
        
        const styles = document.createElement('style');
        styles.id = 'cookie-consent-styles';
        styles.textContent = `
            #cookie-consent-banner {
                position: fixed;
                bottom: 0;
                left: 0;
                right: 0;
                background: linear-gradient(135deg, #1e3a8a 0%, #3b82f6 100%);
                color: white;
                padding: 1rem;
                z-index: 99999;
                box-shadow: 0 -4px 20px rgba(0,0,0,0.15);
                border-top: 3px solid #60a5fa;
                animation: slideUp 0.3s ease-out;
                transition: all 0.3s ease;
            }
            
            @keyframes slideUp {
                from { 
                    transform: translateY(100%); 
                    opacity: 0;
                }
                to { 
                    transform: translateY(0); 
                    opacity: 1;
                }
            }
            
            .cookie-content {
                max-width: 1200px;
                margin: 0 auto;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 2rem;
            }
            
            .cookie-text h4 {
                margin: 0 0 0.5rem 0;
                font-size: 1.1rem;
                font-weight: 600;
            }
            
            .cookie-text p {
                margin: 0;
                font-size: 0.9rem;
                opacity: 0.95;
                line-height: 1.4;
            }
            
            .cookie-actions {
                display: flex;
                align-items: center;
                gap: 1rem;
                flex-shrink: 0;
            }
            
            .btn-accept, .btn-decline {
                padding: 0.75rem 1.5rem;
                border: none;
                border-radius: 8px;
                font-weight: 600;
                cursor: pointer;
                transition: all 0.2s ease;
                font-size: 0.9rem;
            }
            
            .btn-accept {
                background: #10b981;
                color: white;
            }
            
            .btn-accept:hover {
                background: #059669;
                transform: translateY(-1px);
            }
            
            .btn-decline {
                background: rgba(255,255,255,0.2);
                color: white;
                border: 1px solid rgba(255,255,255,0.3);
            }
            
            .btn-decline:hover {
                background: rgba(255,255,255,0.3);
            }
            
            .privacy-link {
                color: #93c5fd;
                text-decoration: none;
                font-size: 0.9rem;
                border-bottom: 1px solid transparent;
                transition: border-color 0.2s ease;
            }
            
            .privacy-link:hover {
                border-bottom-color: #93c5fd;
            }
            
            @media (max-width: 768px) {
                .cookie-content {
                    flex-direction: column;
                    text-align: center;
                    gap: 1rem;
                }
                
                .cookie-actions {
                    flex-wrap: wrap;
                    justify-content: center;
                }
                
                #cookie-consent-banner {
                    padding: 1.5rem 1rem;
                }
            }
        `;
        
        document.head.appendChild(styles);
    }
}

// Initialize cookie consent when DOM is loaded
let cookieConsent;
if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', function() {
        cookieConsent = new CookieConsent();
    });
} else {
    // DOM already loaded
    cookieConsent = new CookieConsent();
}