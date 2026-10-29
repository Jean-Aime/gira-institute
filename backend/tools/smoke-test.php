<?php
/**
 * Authenticated smoke test for every migrated JSON endpoint.
 *
 *   php backend/tools/smoke-test.php --seed --base=http://127.0.0.1:8099
 *   php backend/tools/smoke-test.php --clean
 *
 * Signs in as an admin, a manager and a student (see $accounts), then calls
 * every endpoint under backend/api/{admin,manager,student} with that role's
 * session and checks the answer:
 *
 *   PASS  2xx with parseable JSON and no PHP error text
 *   WARN  4xx that is validation or "needs a parameter" — the endpoint ran
 *   FAIL  5xx, unparseable body, "Fatal error"/"Uncaught", or 401/403 for a
 *         role that should be allowed
 *
 * Mutations are exercised too: the CSRF guard must refuse a token-less POST.
 *
 * --seed  creates the three accounts (smoke.*@gira.test), --clean removes them.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only.');
}

require_once __DIR__ . '/../../config/database.php';

$options = getopt('', ['base::', 'seed', 'clean', 'verbose', 'deep', 'api-prefix::']);
$base = rtrim((string)($options['base'] ?? 'http://127.0.0.1:8099'), '/');
$verbose = isset($options['verbose']);
$password = 'SmokeTest!2026';

$accounts = [
    'admin'   => ['email' => 'smoke.admin@gira.test',   'role' => 'admin'],
    'manager' => ['email' => 'smoke.manager@gira.test', 'role' => 'manager'],
    'student' => ['email' => 'smoke.student@gira.test', 'role' => 'student'],
];

/* ------------------------------------------------------------------- seeding */

if (isset($options['seed']) || isset($options['clean'])) {
    $db = (new Database())->getConnection();
    $hash = password_hash($password, PASSWORD_DEFAULT);

    foreach ($accounts as $spec) {
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$spec['email']]);
        $id = (int)$stmt->fetchColumn();

        if (isset($options['clean'])) {
            if ($id) {
                foreach ([
                    'DELETE FROM enrollments WHERE user_id = ?',
                    'DELETE FROM notifications WHERE user_id = ?',
                    'DELETE FROM login_attempts WHERE email = ?',
                ] as $sql) {
                    try {
                        $db->prepare($sql)->execute(str_contains($sql, 'email') ? [$spec['email']] : [$id]);
                    } catch (Throwable $e) {
                        // Optional table; nothing to clean.
                    }
                }
                $db->prepare('DELETE FROM users WHERE id = ?')->execute([$id]);
            }
            echo "clean: removed {$spec['email']}\n";
            continue;
        }

        if ($id) {
            $db->prepare('UPDATE users SET password = ?, role = ?, is_approved = 1, is_active = 1 WHERE id = ?')
               ->execute([$hash, $spec['role'], $id]);
        } else {
            $db->prepare('INSERT INTO users (username, email, password, role, full_name, user_type, is_approved, is_active) VALUES (?,?,?,?,?,?,1,1)')
               ->execute([$spec['role'] . '_smoke', $spec['email'], $hash, $spec['role'], 'Smoke ' . ucfirst($spec['role']), $spec['role']]);
        }
        echo "seed: {$spec['email']} ({$spec['role']})\n";
    }

    if (!isset($options['seed'])) {
        exit(0);
    }
    echo "\n";
}

/* -------------------------------------------------------------------- client */

/**
 * One request. Cookies persist per role in a temp jar.
 *
 * @return array{status:int, body:string, json:mixed}
 */
function call(string $base, string $path, string $jar, ?string $token = null, string $method = 'GET', $payload = null): array
{
    $ch = curl_init($base . $path);
    $headers = ['Accept: application/json'];
    if ($token !== null) {
        $headers[] = 'X-CSRF-Token: ' . $token;
    }

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_COOKIEJAR => $jar,
        CURLOPT_COOKIEFILE => $jar,
        CURLOPT_HTTPHEADER => $headers,
        CURLOPT_CUSTOMREQUEST => $method,
    ]);

    if ($payload !== null) {
        $headers[] = 'Content-Type: application/json';
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload));
    }

    $body = (string)curl_exec($ch);
    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    return ['status' => $status, 'body' => $body, 'json' => json_decode($body, true)];
}

/** Sign a role in and return [jar, token]. */
function sign_in(string $base, string $api, array $account, string $password): array
{
    $jar = tempnam(sys_get_temp_dir(), 'gira_smoke_');
    $pre = call($base, $api . '/auth/csrf.php', $jar);
    $token = $pre['json']['token'] ?? '';

    if ($token === '') {
        fwrite(STDERR, "Could not obtain a CSRF token for {$account['email']}: HTTP {$pre['status']}\n");
        exit(2);
    }

    $login = call($base, $api . '/auth/login.php', $jar, $token, 'POST', [
        'email' => $account['email'],
        'password' => $password,
    ]);

    if (($login['json']['success'] ?? false) !== true) {
        fwrite(STDERR, "Sign-in failed for {$account['email']}: HTTP {$login['status']} " . substr($login['body'], 0, 200) . "\n");
        exit(2);
    }

    return [$jar, (string)($login['json']['csrf_token'] ?? $token)];
}

/* --------------------------------------------------------------------- run */

// Two deployment shapes are supported: the Vite/dev mount where the API sits
// at /backend/api, and the Apache alias where backend/ *is* the app root and
// the API sits at /api. Detect instead of guessing.
$apiPrefix = $options['api-prefix'] ?? '';
if ($apiPrefix === '') {
    $probeJar = tempnam(sys_get_temp_dir(), 'gira_probe_');
    $probe = call($base, '/backend/api/auth/csrf.php', $probeJar);
    $apiPrefix = $probe['status'] === 200 ? '/backend' : '';
    @unlink($probeJar);
}
$api = $apiPrefix . '/api';
printf("base=%s api=%s\n\n", $base, $api);

$sessions = [];
foreach ($accounts as $role => $account) {
    $sessions[$role] = sign_in($base, $api, $account, $password);
    echo "signed in: $role\n";
}
echo "\n";

$passed = 0;
$warned = 0;
$failed = 0;
$failures = [];

foreach ($accounts as $role => $account) {
    [$jar, $token] = $sessions[$role];

    $endpoints = glob(__DIR__ . '/../api/' . $role . '/*.php') ?: [];
    sort($endpoints);

    echo "== $role ==\n";
    foreach ($endpoints as $file) {
        $name = basename($file);
        $path = $api . '/' . $role . '/' . $name;
        $response = call($base, $path, $jar, null, 'GET');

        $body = $response['body'];
        $phpError = (bool)preg_match('/(Fatal error|Uncaught|Parse error|Warning:|Notice:)/', $body);
        $jsonOk = $response['json'] !== null;

        if ($response['status'] >= 500 || $phpError || (!$jsonOk && $response['status'] === 200)) {
            $failed++;
            $reason = $phpError
                ? trim(preg_replace('/\s+/', ' ', substr(strip_tags($body), 0, 160)))
                : "HTTP {$response['status']}" . ($jsonOk ? '' : ' (unparseable body)');
            printf("  FAIL  %-26s %s\n", $name, $reason);
            $failures[] = "$role/$name: $reason";
            continue;
        }

        if ($response['status'] === 401 || $response['status'] === 403) {
            $failed++;
            printf("  FAIL  %-26s HTTP %d for its own role\n", $name, $response['status']);
            $failures[] = "$role/$name: HTTP {$response['status']} for its own role";
            continue;
        }

        if ($response['status'] >= 400) {
            $warned++;
            printf("  WARN  %-26s HTTP %d (validation/parameters)\n", $name, $response['status']);
            continue;
        }

        $passed++;
        printf("  PASS  %-26s HTTP %d%s\n", $name, $response['status'], $verbose && $jsonOk ? ' ' . substr(json_encode($response['json']), 0, 60) : '');
    }
}

/* ------------------------------------------------------------ deep fixtures */

if (isset($options['deep'])) {
    echo "\n== deep (temporary fixture) ==\n";
    $db = (new Database())->getConnection();
    $cleanup = [];
    $deepPass = 0;
    $deepFail = 0;

    $check = function (string $label, string $path, string $role, ?string $method = null, $payload = null) use (&$deepPass, &$deepFail, &$failures, $base, $sessions, $api): void {
        [$jar, $token] = $sessions[$role];
        $res = call($base, $path, $jar, $method === null ? null : $token, $method ?? 'GET', $payload);
        if ($res['status'] === 200 && is_array($res['json'])) {
            $deepPass++;
            printf("  PASS  %-38s HTTP 200\n", $label);
            return;
        }
        $deepFail++;
        $reason = 'HTTP ' . $res['status'] . ' ' . trim(preg_replace('/\s+/', ' ', substr(strip_tags($res['body']), 0, 120)));
        printf("  FAIL  %-38s %s\n", $label, $reason);
        $failures[] = "deep/$label: $reason";
    };

    try {
        $stmt = $db->prepare('SELECT id FROM users WHERE email = ?');
        $stmt->execute([$accounts['student']['email']]);
        $studentId = (int)$stmt->fetchColumn();

        // Course that will hold the content fixtures (player and quiz need it).
        $courseId = (int)$db->query('SELECT id FROM courses WHERE is_active = 1 ORDER BY id LIMIT 1')->fetchColumn();
        if (!$courseId) {
            $courseId = (int)$db->query('SELECT id FROM courses ORDER BY id LIMIT 1')->fetchColumn();
        }

        // A different course the student is not enrolled in, for the checkout test.
        $stmt = $db->prepare('SELECT id FROM courses WHERE is_active = 1 AND id <> ? AND id NOT IN (SELECT course_id FROM enrollments WHERE user_id = ?) ORDER BY id LIMIT 1');
        $stmt->execute([$courseId, $studentId]);
        $enrollCourseId = (int)$stmt->fetchColumn();

        $fixture = function (string $sql, array $params, string $table) use ($db, &$cleanup): int {
            $db->prepare($sql)->execute($params);
            $id = (int)$db->lastInsertId();
            $cleanup[] = [$table, $id];
            return $id;
        };

        $nextChapter = (int)$db->query("SELECT COALESCE(MAX(chapter_number),0)+1 FROM course_chapters WHERE course_id = $courseId")->fetchColumn();
        $chapterId = $fixture('INSERT INTO course_chapters (course_id, chapter_number, title) VALUES (?,?,?)', [$courseId, $nextChapter, 'Smoke chapter'], 'course_chapters');
        $lessonId = $fixture('INSERT INTO course_lessons (chapter_id, title) VALUES (?,?)', [$chapterId, 'Smoke lesson'], 'course_lessons');
        $quizId = $fixture('INSERT INTO quizzes (lesson_id, title) VALUES (?,?)', [$lessonId, 'Smoke quiz'], 'quizzes');
        $questionId = $fixture('INSERT INTO quiz_questions (quiz_id, question_text) VALUES (?,?)', [$quizId, 'Smoke question?'], 'quiz_questions');
        $fixture('INSERT INTO quiz_answers (question_id, answer_text, is_correct) VALUES (?,?,1)', [$questionId, 'Smoke answer'], 'quiz_answers');

        $orderId = $fixture(
            'INSERT INTO orders (user_id, course_id, amount, payment_method, payment_status, status, invoice_number) VALUES (?,?,?,\'mobile_money\',\'paid\',\'completed\',?)',
            [$studentId, $courseId, 1000, 'SMOKE-' . time()],
            'orders'
        );

        $requestId = $fixture(
            "INSERT INTO service_requests (user_id, request_type, title, status) VALUES (?, 'service', 'Smoke request', 'pending')",
            [$studentId],
            'service_requests'
        );

        // The player and the quiz endpoint both require an active enrolment.
        $enrollmentId = $fixture(
            "INSERT INTO enrollments (user_id, course_id, status) VALUES (?, ?, 'active')",
            [$studentId, $courseId],
            'enrollments'
        );

        echo "  fixture: course=$courseId chapter=$chapterId lesson=$lessonId quiz=$quizId order=$orderId request=$requestId enrollment=$enrollmentId\n";

        $check('admin chapter content', "$api/admin/course-content.php?type=chapter&course_id=$courseId&id=$chapterId", 'admin');
        $check('admin course content tree', "$api/admin/course-content.php?course_id=$courseId", 'admin');
        $check('admin quizzes by lesson', "$api/admin/quizzes.php?lesson_id=$lessonId", 'admin');
        $check('student course player', "$api/student/course-player.php?course_id=$courseId", 'student');
        $check('student quiz', "$api/student/quiz.php?quiz_id=$quizId", 'student');
        $check('student invoice (course)', "$api/student/invoice.php?id=$orderId&type=course", 'student');
        $check('student service pay', "$api/student/service-pay.php?id=$requestId", 'student');

        // The manual-checkout enrolment: proves the pending enum member exists.
        if (!$enrollCourseId) {
            echo "  SKIP  student enrol (pending)           no second course available\n";
        } else {
        $enroll = call($base, $api . '/courses/enroll.php', $sessions['student'][0], $sessions['student'][1], 'POST', [
            'course_id' => $enrollCourseId,
            'payment_method' => 'mobile_money',
        ]);
        $enrolled = $db->prepare('SELECT id, status FROM enrollments WHERE user_id = ? AND course_id = ?');
        $enrolled->execute([$studentId, $enrollCourseId]);
        $row = $enrolled->fetch(PDO::FETCH_ASSOC);
        if ($enroll['status'] === 200 && $row && $row['status'] === 'pending') {
            $deepPass++;
            echo "  PASS  " . str_pad('student enrol (pending)', 38) . " HTTP 200 status=pending\n";
            $cleanup[] = ['enrollments', (int)$row['id']];
            if (!empty($enroll['json']['order_number'])) {
                $cleanup[] = ['orders:invoice', (string)$enroll['json']['order_number']];
            }
        } else {
            $deepFail++;
            $reason = 'HTTP ' . $enroll['status'] . ' ' . substr($enroll['body'], 0, 120);
            printf("  FAIL  %-38s %s\n", 'student enrol (pending)', $reason);
            $failures[] = "deep/student enrol: $reason";
        }
        }
    } catch (Throwable $e) {
        $deepFail++;
        echo "  FAIL  fixture setup: " . $e->getMessage() . "\n";
        $failures[] = 'deep/fixture: ' . $e->getMessage();
    } finally {
        foreach (array_reverse($cleanup) as [$table, $id]) {
            try {
                if ($table === 'orders:invoice') {
                    $db->prepare('DELETE FROM orders WHERE invoice_number = ?')->execute([$id]);
                    continue;
                }
                $db->prepare('DELETE FROM ' . $table . ' WHERE id = ?')->execute([$id]);
            } catch (Throwable $e) {
                echo "  cleanup failed for $table#$id: " . $e->getMessage() . "\n";
            }
        }
        $passed += $deepPass;
        $failed += $deepFail;
    }
}

/* CSRF guard on a mutation, for each role. */
echo "\n== csrf guard ==\n";
$guarded = ['admin' => 'categories.php', 'manager' => 'chat.php', 'student' => 'notifications.php'];
foreach ($guarded as $role => $endpoint) {
    [$jar, $token] = $sessions[$role];
    $path = $api . '/' . $role . '/' . $endpoint;

    $noToken = call($base, $path, $jar, null, 'POST', ['action' => 'smoke']);
    if ($noToken['status'] === 403 && (($noToken['json']['code'] ?? '') === 'csrf_token_invalid')) {
        $passed++;
        printf("  PASS  %-18s POST without a token refused\n", $endpoint);
    } else {
        $failed++;
        printf("  FAIL  %-18s POST without a token returned %d\n", $endpoint, $noToken['status']);
        $failures[] = "$role/$endpoint: token-less POST returned {$noToken['status']}";
    }
}

echo "\n----\npassed=$passed warned=$warned failed=$failed\n";
if ($failures) {
    echo "\nfailures:\n";
    foreach ($failures as $failure) {
        echo "  - $failure\n";
    }
}

exit($failed === 0 ? 0 : 1);
