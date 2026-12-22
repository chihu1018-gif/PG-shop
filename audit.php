<?php
// ============================================
// Audit log
// ============================================

function audit_log(string $action, ?string $targetType = null, ?int $targetId = null, $details = null): void {
    $u = current_user();
    try {
        $stmt = db()->prepare('
            INSERT INTO audit_logs (user_id, role, action, target_type, target_id, details, ip_address)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $u['id'] ?? null,
            $u['role'] ?? null,
            $action,
            $targetType,
            $targetId,
            is_array($details) ? json_encode($details, JSON_UNESCAPED_UNICODE) : $details,
            client_ip(),
        ]);
    } catch (Throwable $e) {
        // อย่าให้ audit ล้มทำให้ flow พัง
        error_log('[audit] ' . $e->getMessage());
    }
}
