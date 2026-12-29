<?php
/**
 * Role-Based Access Control (RBAC) Helper
 * Roles: admin, manager, sales, inventory (inventory_manager)
 */

if (!function_exists('getNormalizedRole')) {
    function getNormalizedRole(): string {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $raw = strtolower(trim((string)($_SESSION['user']['role'] ?? '')));
        if ($raw === 'inventory_manager') {
            return 'inventory';
        }
        return $raw;
    }
}

if (!function_exists('isAdminRole')) {
    function isAdminRole(): bool {
        return getNormalizedRole() === 'admin';
    }
}

if (!function_exists('isManagerRole')) {
    function isManagerRole(): bool {
        return getNormalizedRole() === 'manager';
    }
}

if (!function_exists('isSalesRole')) {
    function isSalesRole(): bool {
        return getNormalizedRole() === 'sales';
    }
}

if (!function_exists('isInventoryRole')) {
    function isInventoryRole(): bool {
        return getNormalizedRole() === 'inventory';
    }
}

if (!function_exists('requireRoles')) {
    /**
     * Enforce role access on pages or JSON API endpoints.
     *
     * @param array $allowedRoles e.g. ['admin', 'manager']
     * @param bool  $isJsonApi    true to return 403 JSON instead of HTML/exit
     */
    function requireRoles(array $allowedRoles, bool $isJsonApi = false): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (!isset($_SESSION['user']) || !isset($_SESSION['user']['role'])) {
            if ($isJsonApi) {
                http_response_code(401);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => 'Authentication required.']);
                exit;
            }
            $docRoot = rtrim(str_replace('\\', '/', $_SERVER['DOCUMENT_ROOT'] ?? ''), '/');
            $loginUrl = (basename($docRoot) === 'public' || file_exists($docRoot . '/login.php')) ? '/login.php' : '/public/login.php';
            header("Location: $loginUrl");
            exit;
        }

        $role = getNormalizedRole();
        $normalizedAllowed = array_map(static function ($r) {
            $r = strtolower(trim((string)$r));
            return $r === 'inventory_manager' ? 'inventory' : $r;
        }, $allowedRoles);

        if (!in_array($role, $normalizedAllowed, true)) {
            if ($isJsonApi) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'message' => 'Access denied: your role (' . htmlspecialchars($role) . ') does not have permission for this action.'
                ]);
                exit;
            }
            http_response_code(403);
            echo '<!DOCTYPE html><html><head><title>Access Denied</title>'
               . '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">'
               . '</head><body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">'
               . '<div class="card shadow-sm p-4 text-center" style="max-width:460px;border-radius:14px;">'
               . '<div class="mb-2" style="font-size:40px;">&#128274;</div>'
               . '<h4 class="fw-bold text-danger">Access Denied</h4>'
               . '<p class="text-muted mb-3">You do not have permission to access this page.</p>'
               . '<a href="javascript:history.back()" class="btn btn-primary">Go Back</a>'
               . '</div></body></html>';
            exit;
        }
    }
}

if (!function_exists('canDirectModify')) {
    /**
     * Only Admin can directly edit/delete master records or approve requests.
     */
    function canDirectModify(): bool {
        return isAdminRole();
    }
}
