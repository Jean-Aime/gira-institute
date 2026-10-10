// GIRA Analytics Tracker
function trackSearch(query) {
    if (!query) return;
    fetch('/gira-institute/track.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'event_type=search&query=' + encodeURIComponent(query)
    });
}

function trackClick(url, title) {
    fetch('/gira-institute/track.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'event_type=click&url=' + encodeURIComponent(url) + '&title=' + encodeURIComponent(title)
    });
}

// Auto-track search forms
document.addEventListener('DOMContentLoaded', function() {
    const searchForms = document.querySelectorAll('form[action*="search"], form[action*="courses"]');
    searchForms.forEach(form => {
        form.addEventListener('submit', function(e) {
            const searchInput = form.querySelector('input[type="search"], input[name="search"], input[name="q"]');
            if (searchInput && searchInput.value) {
                trackSearch(searchInput.value);
            }
        });
    });
});
