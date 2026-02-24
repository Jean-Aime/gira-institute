# GIRA Website Analytics Setup

## Installation Steps:

1. **Setup Database Table**
   Visit: http://localhost/gira-institute/setup-analytics.php
   This creates the analytics tracking table.

2. **View Analytics Dashboard**
   Login to admin panel and visit:
   http://localhost/gira-institute/admin/site-analytics.php

## What Gets Tracked:

✅ **Page Views** - Every page visit is tracked automatically
✅ **Unique Visitors** - Counted by session
✅ **Search Queries** - When users search on your site
✅ **Clicks** - Important button/link clicks
✅ **IP Addresses** - Visitor locations
✅ **User Agent** - Browser/device info
✅ **Referrer** - Where visitors came from

## How to Track Custom Events:

### Track Search (JavaScript):
```javascript
trackSearch('keyword here');
```

### Track Click (JavaScript):
```javascript
trackClick('/page-url', 'Page Title');
```

### Track in PHP:
```php
require_once 'includes/analytics.php';
trackEvent($conn, 'page_view', ['page_title' => 'My Page']);
trackEvent($conn, 'search', ['search_query' => 'keyword']);
trackEvent($conn, 'click', ['page_url' => '/url', 'page_title' => 'Title']);
```

## Analytics Dashboard Shows:

- Total unique visitors (last 30 days)
- Total page views
- Search queries count
- Click tracking
- Daily visitor chart
- Top 10 most visited pages
- Top 10 search queries
- Recent activity log

## Security Note:
Delete setup-analytics.php after running it!
