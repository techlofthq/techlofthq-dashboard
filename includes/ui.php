<?php
/**
 * Reusable UI component helpers
 */
require_once __DIR__ . '/icons.php';
require_once __DIR__ . '/helpers.php';

/**
 * Render a page header
 */
function ui_page_header(string $title, string $subtitle = '', array $actions = []): string {
    $html = '<div class="page-header"><div class="page-header-content">';
    $html .= '<h1>' . e($title) . '</h1>';
    if ($subtitle) {
        $html .= '<p>' . e($subtitle) . '</p>';
    }
    $html .= '</div>';
    
    if (!empty($actions)) {
        $html .= '<div class="page-header-actions">';
        foreach ($actions as $btn) {
            $html .= $btn;
        }
        $html .= '</div>';
    }
    
    $html .= '</div>';
    return $html;
}

/**
 * Render a stat card
 */
function ui_stat(string $label, string $value, string $icon = null, string $color = 'brand', string $delta = ''): string {
    $iconHtml = $icon ? '<div class="icon-box icon-box-' . e($color) . '">' . icon($icon) . '</div>' : '';
    $deltaHtml = $delta ? '<div class="stat-delta is-positive">' . e($delta) . '</div>' : '';
    
    return '
    <div class="stat">
      <div class="stat-header">
        ' . $iconHtml . '
        <div class="stat-content">
          <div class="stat-label">' . e($label) . '</div>
          <div class="stat-value">' . e($value) . '</div>
          ' . $deltaHtml . '
        </div>
      </div>
    </div>';
}

/**
 * Render a badge
 */
function ui_badge(string $text, string $color = 'neutral', bool $dot = false): string {
    return '<span class="badge badge-' . e($color) . ($dot ? ' badge-dot' : '') . '">' . e($text) . '</span>';
}

/**
 * Render an alert
 */
function ui_alert(string $message, string $type = 'info', string $title = ''): string {
    $iconMap = [
        'info' => 'info',
        'success' => 'check-circle',
        'warning' => 'alert-triangle',
        'danger' => 'alert-circle',
    ];
    $iconName = $iconMap[$type] ?? 'info';
    
    $html = '<div class="alert alert-' . e($type) . '">';
    $html .= '<div class="alert-icon">' . icon($iconName, 18) . '</div>';
    $html .= '<div class="alert-content">';
    if ($title) $html .= '<div class="alert-title">' . e($title) . '</div>';
    $html .= '<div>' . $message . '</div>'; // Note: unescaped for HTML links
    $html .= '</div></div>';
    
    return $html;
}

/**
 * Render an empty state
 */
function ui_empty(string $icon, string $title, string $message = '', string $actionHtml = ''): string {
    $html = '<div class="empty-state">';
    $html .= '<div class="empty-state-icon">' . icon($icon, 28) . '</div>';
    $html .= '<div class="empty-state-title">' . e($title) . '</div>';
    if ($message) $html .= '<div class="empty-state-message">' . e($message) . '</div>';
    if ($actionHtml) $html .= '<div>' . $actionHtml . '</div>';
    $html .= '</div>';
    return $html;
}

/**
 * Status badge for orders/payments/etc
 */
function ui_status_badge(string $status): string {
    $map = [
        'success'      => ['success', 'Success'],
        'active'       => ['success', 'Active'],
        'live'         => ['success', 'Live'],
        'completed'    => ['success', 'Completed'],
        'confirmed'    => ['success', 'Confirmed'],
        'ended'        => ['neutral', 'Ended'],
        'pending'      => ['warning', 'Pending'],
        'processing'   => ['warning', 'Processing'],
        'in_progress'  => ['info', 'In Progress'],
        'failed'       => ['danger', 'Failed'],
        'cancelled'    => ['danger', 'Cancelled'],
        'abandoned'    => ['danger', 'Abandoned'],
        'suspended'    => ['danger', 'Suspended'],
        'closed'       => ['neutral', 'Closed'],
        'open'         => ['brand', 'Open'],
        'beta'         => ['purple', 'BETA'],
        'coming_soon'  => ['warning', 'SOON'],
    ];
    [$color, $label] = $map[$status] ?? ['neutral', ucfirst($status)];
    return ui_badge($label, $color);
}