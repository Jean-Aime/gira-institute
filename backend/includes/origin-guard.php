<?php
/**
 * Same-origin guard for state-changing requests.
 *
 * The guard itself (`gira_origin_is_trusted()` / `reject_untrusted_origin()`)
 * now lives in config/cors.php, which also runs the check automatically for
 * every POST/PUT/PATCH/DELETE request that calls cors(). This file remains as
 * a compatibility include so existing call sites keep working unchanged:
 *
 *     require_once __DIR__ . '/../../includes/origin-guard.php';
 *     reject_untrusted_origin();
 *
 * A request is trusted when:
 *
 *   1. it carries no Origin header at all — a non-browser client, or a request
 *      that never left this host; or
 *   2. its Origin is one of the configured CORS origins (GIRA_ALLOWED_ORIGINS,
 *      i.e. the Vite dev server in local development); or
 *   3. its Origin is this host — same origin as the request itself.
 *
 * Anything else gets a 403 before the handler touches the database.
 */

require_once __DIR__ . '/../config/cors.php';
