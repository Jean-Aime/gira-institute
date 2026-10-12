// GIRA Website Analytics Tracker
(function() {
    'use strict';
    
    // Generate or retrieve session ID
    function getSessionId() {
        let sessionId = sessionStorage.getItem('gira_session_id');
        if (!sessionId) {
            sessionId = 'sess_' + Date.now() + '_' + Math.random().toString(36).substr(2, 9);
            sessionStorage.setItem('gira_session_id', sessionId);
        }
        return sessionId;
    }
    
    // Send tracking data
    function track(eventType, data = {}) {
        const trackingData = {
            session_id: getSessionId(),
            event_type: eventType,
            page_url: window.location.pathname,
            ...data
        };
        
        // Send via beacon API (non-blocking)
        if (navigator.sendBeacon) {
            const formData = new FormData();
            for (let key in trackingData) {
                formData.append(key, trackingData[key]);
            }
            navigator.sendBeacon('/track-analytics.php', formData);
        } else {
            // Fallback to fetch
            fetch('/track-analytics.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(trackingData),
                keepalive: true
            }).catch(() => {}); // Silent fail
        }
    }
    
    // Track page view on load
    window.addEventListener('load', function() {
        track('page_view');
    });
    
    // Track clicks on important elements
    document.addEventListener('click', function(e) {
        const target = e.target.closest('a, button');
        if (target) {
            track('click', {
                element: target.tagName,
                text: target.textContent.trim().substring(0, 100)
            });
        }
    });
    
    // Track page visibility (when user leaves/returns)
    document.addEventListener('visibilitychange', function() {
        if (document.hidden) {
            track('page_hidden');
        } else {
            track('page_visible');
        }
    });
    
})();
