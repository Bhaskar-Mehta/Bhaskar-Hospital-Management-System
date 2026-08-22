<?php
// ============================================================
// Shared helper functions
// ============================================================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function clean($value) {
    return htmlspecialchars(trim($value ?? ''), ENT_QUOTES, 'UTF-8');
}

function set_flash($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash() {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function render_flash() {
    $flash = get_flash();
    if ($flash) {
        $type = $flash['type'] === 'error' ? 'danger' : $flash['type'];
        echo '<div class="alert alert-' . clean($type) . ' alert-dismissible fade show" role="alert">'
            . clean($flash['message'])
            . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    }
}

// ---------------- Auth guards ----------------
function require_patient() {
    if (empty($_SESSION['patient_id'])) {
        redirect('/login.php');
    }
}
function require_doctor() {
    if (empty($_SESSION['doctor_id'])) {
        redirect('/login.php');
    }
}
function require_admin() {
    if (empty($_SESSION['admin_id'])) {
        redirect('/login.php');
    }
}

// ---------------- Pagination ----------------
// Returns an array with everything a page needs to build a query + pager UI.
function paginate($totalRows, $perPage = 10) {
    $perPage = max(1, (int) $perPage);
    $totalPages = max(1, (int) ceil($totalRows / $perPage));
    $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
    if ($page < 1) $page = 1;
    if ($page > $totalPages) $page = $totalPages;
    $offset = ($page - 1) * $perPage;

    return [
        'page'        => $page,
        'perPage'     => $perPage,
        'totalRows'   => (int) $totalRows,
        'totalPages'  => $totalPages,
        'offset'      => $offset,
    ];
}

// Renders Bootstrap pagination controls. $baseUrl should already contain any
// other query-string filters (with a trailing & or ? as appropriate).
function render_pagination($pager, $baseUrl) {
    if ($pager['totalPages'] <= 1) return;
    $sep = (strpos($baseUrl, '?') === false) ? '?' : '&';
    echo '<nav aria-label="Page navigation"><ul class="pagination justify-content-center">';

    $prevDisabled = $pager['page'] <= 1 ? ' disabled' : '';
    echo '<li class="page-item' . $prevDisabled . '"><a class="page-link" href="' . $baseUrl . $sep . 'page=' . max(1, $pager['page'] - 1) . '">Previous</a></li>';

    for ($i = 1; $i <= $pager['totalPages']; $i++) {
        $active = $i === $pager['page'] ? ' active' : '';
        echo '<li class="page-item' . $active . '"><a class="page-link" href="' . $baseUrl . $sep . 'page=' . $i . '">' . $i . '</a></li>';
    }

    $nextDisabled = $pager['page'] >= $pager['totalPages'] ? ' disabled' : '';
    echo '<li class="page-item' . $nextDisabled . '"><a class="page-link" href="' . $baseUrl . $sep . 'page=' . min($pager['totalPages'], $pager['page'] + 1) . '">Next</a></li>';

    echo '</ul></nav>';
}

// ---------------- Misc ----------------
function generate_receipt_no($appointmentId) {
    // Unique, human-readable, tied 1:1 to the appointment so re-billing the
    // same appointment can never create a second receipt.
    return 'RCPT-' . str_pad($appointmentId, 5, '0', STR_PAD_LEFT) . '-' . date('Ymd');
}

function status_badge($status) {
    $map = [
        'pending'   => 'warning text-dark',
        'confirmed' => 'success',
        'completed' => 'primary',
        'cancelled' => 'danger',
        'paid'      => 'success',
        'refunded'  => 'secondary',
        'active'    => 'success',
        'blocked'   => 'danger',
    ];
    $class = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $class . '">' . ucfirst(clean($status)) . '</span>';
}

// Streams a result set as a downloadable CSV and exits.
function export_csv($filename, $headers, $rows) {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $row) {
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}
