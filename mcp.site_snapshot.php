<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Site_snapshot_mcp
{
    private $base_url;

    public function __construct()
    {
        ee()->load->helper('form');
        ee()->load->helper('text');
        ee()->lang->loadfile('site_snapshot');
        $this->base_url = ee('CP/URL')->make('addons/settings/site_snapshot');

        $this->requirePermission();
    }

    /**
     * Site Snapshot exports structural config, add-on lists, and template
     * metadata for an entire site. Module access is already gated by EE
     * core (members need their role granted access to this module under
     * Members > Roles > Add-ons), but we add an explicit, defense-in-depth
     * check here using EE7's Permission Service: Super Admins always pass;
     * everyone else must hold can_admin_addons.
     */
    private function requirePermission()
    {
        if (! ee()->session->userdata('member_id')) {
            show_error(lang('unauthorized_access'), 403);
        }

        if (! ee('Permission')->hasAny('can_admin_addons')) {
            show_error(lang('unauthorized_access'), 403);
        }
    }

    public function index()
    {
        $this->setBreadcrumb();

        $snapshots = $this->getSnapshots(25);

        $vars = array(
            'snapshots'    => $snapshots,
            'generate_url' => (string) ee('CP/URL')->make('addons/settings/site_snapshot/generate'),
            'view_url'     => (string) ee('CP/URL')->make('addons/settings/site_snapshot/view'),
            'download_url' => (string) ee('CP/URL')->make('addons/settings/site_snapshot/download'),
            'delete_url'   => (string) ee('CP/URL')->make('addons/settings/site_snapshot/delete'),
        );

        return ee('View')->make('site_snapshot:index')->render($vars);
    }

    public function generate()
    {
        if (strtoupper((string) ee()->input->server('REQUEST_METHOD')) !== 'POST') {
            $this->redirect($this->base_url);
        }

        require_once PATH_THIRD . 'site_snapshot/libraries/Site_snapshot_builder.php';

        $builder = new Site_snapshot_builder();
        $snapshot = $builder->build();
        $json = $this->jsonEncode($snapshot);

        $title = trim((string) ee()->input->post('title', true));
        if ($title === '') {
            $title = 'Snapshot - ' . date('Y-m-d H:i:s', $snapshot['meta']['generated_at']);
        }

        ee()->db->insert('site_snapshot_snapshots', array(
            'title'         => $title,
            'snapshot_hash' => sha1($json),
            'created_at'    => (int) $snapshot['meta']['generated_at'],
            'created_by'    => (int) $snapshot['meta']['generated_by_member'],
            'snapshot_json' => $json,
        ));

        $id = ee()->db->insert_id();

        $this->pruneOldSnapshots();

        $this->redirect(ee('CP/URL')->make('addons/settings/site_snapshot/view') . '&id=' . (int) $id);
    }

    /**
     * Keep the snapshot table from growing unbounded. Retains the most
     * recent SITE_SNAPSHOT_MAX_RETAINED rows (default 50); older rows
     * are deleted automatically each time a new snapshot is generated.
     */
    private function pruneOldSnapshots()
    {
        $max = defined('SITE_SNAPSHOT_MAX_RETAINED') ? (int) SITE_SNAPSHOT_MAX_RETAINED : 50;

        if ($max < 1) {
            return;
        }

        $total = (int) ee()->db->count_all('site_snapshot_snapshots');

        if ($total <= $max) {
            return;
        }

        $excess = $total - $max;

        $old_ids = ee()->db
            ->select('snapshot_id')
            ->from('site_snapshot_snapshots')
            ->order_by('created_at', 'ASC')
            ->limit($excess)
            ->get()
            ->result_array();

        if (! empty($old_ids)) {
            $ids = array_column($old_ids, 'snapshot_id');
            ee()->db->where_in('snapshot_id', $ids)->delete('site_snapshot_snapshots');
        }
    }

    public function view()
    {
        $this->setBreadcrumb('View Snapshot');

        $id = (int) ee()->input->get('id');
        $row = $this->getSnapshot($id);

        if (! $row) {
            return $this->notFound();
        }

        $snapshot = json_decode($row['snapshot_json'], true);
        if (! is_array($snapshot)) {
            $snapshot = array();
        }

        $vars = array(
            'row'          => $this->prepareSnapshotRow($row),
            'snapshot'     => $snapshot,
            'back_url'     => (string) $this->base_url,
            'download_url' => (string) ee('CP/URL')->make('addons/settings/site_snapshot/download') . '&id=' . $id,
            'delete_url'   => (string) ee('CP/URL')->make('addons/settings/site_snapshot/delete'),
        );

        return ee('View')->make('site_snapshot:view')->render($vars);
    }

    public function download()
    {
        $id = (int) ee()->input->get('id');
        $format = strtolower((string) ee()->input->get('format'));

        if (! in_array($format, array('json', 'markdown', 'html'), true)) {
            $format = 'json';
        }

        $row = $this->getSnapshot($id);
        if (! $row) {
            show_error('Snapshot not found', 404);
            return;
        }

        $snapshot = json_decode($row['snapshot_json'], true);
        if (! is_array($snapshot)) {
            $snapshot = array();
        }

        $base = $this->filenameBase($row);

        if ($format === 'markdown') {
            $content = $this->snapshotToMarkdown($snapshot, $row);
            $type = 'text/markdown; charset=utf-8';
            $filename = $base . '.md';
        } elseif ($format === 'html') {
            $content = $this->snapshotToHtml($snapshot, $row);
            $type = 'text/html; charset=utf-8';
            $filename = $base . '.html';
        } else {
            $content = $this->jsonEncode($snapshot);
            $type = 'application/json; charset=utf-8';
            $filename = $base . '.json';
        }

        $this->sendDownload($content, $filename, $type);
    }

    public function delete()
    {
        if (strtoupper((string) ee()->input->server('REQUEST_METHOD')) !== 'POST') {
            $this->redirect($this->base_url);
        }

        $id = (int) ee()->input->post('id');

        if ($id > 0) {
            ee()->db->where('snapshot_id', $id)->delete('site_snapshot_snapshots');
        }

        $this->redirect($this->base_url);
    }

    private function getSnapshots($limit)
    {
        if (! ee()->db->table_exists('site_snapshot_snapshots')) {
            return array();
        }

        $rows = ee()->db
            ->select('snapshot_id,title,snapshot_hash,created_at,created_by,snapshot_json')
            ->from('site_snapshot_snapshots')
            ->order_by('created_at', 'DESC')
            ->limit((int) $limit)
            ->get()
            ->result_array();

        foreach ($rows as $index => $row) {
            $rows[$index] = $this->prepareSnapshotRow($row);
        }

        return $rows;
    }

    private function getSnapshot($id)
    {
        if ($id < 1 || ! ee()->db->table_exists('site_snapshot_snapshots')) {
            return null;
        }

        $query = ee()->db
            ->where('snapshot_id', $id)
            ->limit(1)
            ->get('site_snapshot_snapshots');

        if ($query->num_rows() === 0) {
            return null;
        }

        return $query->row_array();
    }

    private function prepareSnapshotRow($row)
    {
        $snapshot = json_decode($row['snapshot_json'], true);
        $summary = is_array($snapshot) && isset($snapshot['summary']) && is_array($snapshot['summary']) ? $snapshot['summary'] : array();
        $environment = is_array($snapshot) && isset($snapshot['environment']) && is_array($snapshot['environment']) ? $snapshot['environment'] : array();

        $row['created_at_human'] = $this->formatTime((int) $row['created_at']);
        $row['json_size'] = strlen((string) $row['snapshot_json']);
        $row['json_size_human'] = $this->humanBytes($row['json_size']);
        $row['summary'] = $summary;
        $row['ee_version'] = isset($environment['expressionengine_version']) ? $environment['expressionengine_version'] : '';
        $row['php_version'] = isset($environment['php_version']) ? $environment['php_version'] : '';

        return $row;
    }

    private function snapshotToMarkdown($snapshot, $row)
    {
        $title = isset($row['title']) ? $row['title'] : 'Site Snapshot';
        $lines = array();

        $lines[] = '# ' . $title;
        $lines[] = '';
        $lines[] = '- Generated: ' . $this->valueFrom($snapshot, array('meta', 'generated_at_human'));
        $lines[] = '- ExpressionEngine: ' . $this->valueFrom($snapshot, array('environment', 'expressionengine_version'));
        $lines[] = '- PHP: ' . $this->valueFrom($snapshot, array('environment', 'php_version'));
        $lines[] = '- Database: ' . trim($this->valueFrom($snapshot, array('environment', 'database_platform')) . ' ' . $this->valueFrom($snapshot, array('environment', 'database_version')));
        $lines[] = '';

        $lines[] = '## Summary';
        $lines[] = '';
        $summary = isset($snapshot['summary']) && is_array($snapshot['summary']) ? $snapshot['summary'] : array();
        foreach ($summary as $key => $value) {
            $lines[] = '- ' . $key . ': ' . $value;
        }
        $lines[] = '';

        $sections = array('sites', 'channels', 'channel_fields', 'templates', 'template_groups', 'category_groups', 'upload_dirs');
        foreach ($sections as $section) {
            $lines[] = '## ' . ucwords(str_replace('_', ' ', $section));
            $lines[] = '';
            $rows = isset($snapshot[$section]) && is_array($snapshot[$section]) ? $snapshot[$section] : array();
            if (empty($rows)) {
                $lines[] = '_No rows captured._';
                $lines[] = '';
                continue;
            }
            foreach ($rows as $item) {
                $label = $this->rowLabel($item);
                $lines[] = '- ' . $label;
            }
            $lines[] = '';
        }

        $lines[] = '## Full JSON';
        $lines[] = '';
        $lines[] = '```json';
        $lines[] = $this->jsonEncode($snapshot);
        $lines[] = '```';
        $lines[] = '';

        return implode("\n", $lines);
    }

    private function snapshotToHtml($snapshot, $row)
    {
        $title = isset($row['title']) ? $row['title'] : 'Site Snapshot';
        $html = array();
        $html[] = '<!doctype html><html><head><meta charset="utf-8"><title>' . $this->e($title) . '</title>';
        $html[] = '<style>body{font-family:Arial,sans-serif;line-height:1.45;margin:32px;color:#222}table{border-collapse:collapse;width:100%;margin:16px 0 32px}th,td{border:1px solid #ddd;padding:8px;vertical-align:top}th{background:#f5f5f5;text-align:left}code,pre{background:#f7f7f7}pre{padding:16px;overflow:auto}.meta{color:#666}</style>';
        $html[] = '</head><body>';
        $html[] = '<h1>' . $this->e($title) . '</h1>';
        $html[] = '<p class="meta">Generated: ' . $this->e($this->valueFrom($snapshot, array('meta', 'generated_at_human'))) . '</p>';
        $html[] = '<h2>Summary</h2>';
        $html[] = $this->arrayTable(isset($snapshot['summary']) ? $snapshot['summary'] : array());
        $html[] = '<h2>Environment</h2>';
        $html[] = $this->arrayTable(isset($snapshot['environment']) ? $snapshot['environment'] : array());
        $html[] = '<h2>Full JSON</h2>';
        $html[] = '<pre>' . $this->e($this->jsonEncode($snapshot)) . '</pre>';
        $html[] = '</body></html>';

        return implode("\n", $html);
    }

    private function arrayTable($array)
    {
        if (! is_array($array) || empty($array)) {
            return '<p>No data captured.</p>';
        }

        $html = '<table><tbody>';
        foreach ($array as $key => $value) {
            if (is_array($value) || is_object($value)) {
                $value = $this->jsonEncode($value);
            }
            $html .= '<tr><th>' . $this->e($key) . '</th><td>' . $this->e((string) $value) . '</td></tr>';
        }
        $html .= '</tbody></table>';

        return $html;
    }

    private function rowLabel($row)
    {
        if (! is_array($row)) {
            return (string) $row;
        }

        $candidates = array('channel_title', 'field_label', 'template_name', 'group_name', 'name', 'site_label', 'module_name', 'status', 'cat_name', 'variable_name', 'snippet_name');
        foreach ($candidates as $key) {
            if (isset($row[$key]) && $row[$key] !== '') {
                return $row[$key];
            }
        }

        return $this->jsonEncode($row);
    }

    private function valueFrom($array, $path)
    {
        $value = $array;
        foreach ($path as $segment) {
            if (! is_array($value) || ! isset($value[$segment])) {
                return '';
            }
            $value = $value[$segment];
        }

        if (is_array($value) || is_object($value)) {
            return $this->jsonEncode($value);
        }

        return (string) $value;
    }

    private function filenameBase($row)
    {
        $date = date('Y-m-d-His', (int) $row['created_at']);
        $title = isset($row['title']) ? strtolower($row['title']) : 'site-snapshot';
        $title = preg_replace('/[^a-z0-9]+/i', '-', $title);
        $title = trim($title, '-');

        if ($title === '') {
            $title = 'site-snapshot';
        }

        return 'site-snapshot-' . $date . '-' . $title;
    }

    private function sendDownload($content, $filename, $type)
    {
        while (ob_get_level() > 0) {
            @ob_end_clean();
        }

        header('Content-Type: ' . $type);
        header('Content-Length: ' . strlen($content));
        header('Content-Disposition: attachment; filename="' . str_replace('"', '', $filename) . '"');
        header('Cache-Control: private, max-age=0, must-revalidate');

        echo $content;
        exit;
    }

    private function getCsrfField()
    {
        if (defined('CSRF_TOKEN')) {
            return '<input type="hidden" name="csrf_token" value="' . $this->e(CSRF_TOKEN) . '">';
        }

        return '';
    }

    private function jsonEncode($data)
    {
        $options = 0;
        if (defined('JSON_PRETTY_PRINT')) {
            $options |= JSON_PRETTY_PRINT;
        }
        if (defined('JSON_UNESCAPED_SLASHES')) {
            $options |= JSON_UNESCAPED_SLASHES;
        }

        $json = json_encode($data, $options);

        if ($json === false) {
            $json = json_encode(array('error' => 'Unable to encode snapshot data.'));
        }

        return $json;
    }

    private function formatTime($timestamp)
    {
        if (isset(ee()->localize) && method_exists(ee()->localize, 'human_time')) {
            return ee()->localize->human_time($timestamp);
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

    private function humanBytes($bytes)
    {
        $bytes = (int) $bytes;
        if ($bytes >= 1048576) {
            return round($bytes / 1048576, 2) . ' MB';
        }
        if ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
    }

    private function setBreadcrumb($title = '')
    {
        if (isset(ee()->view)) {
            ee()->view->cp_page_title = $title ? $title : 'Site Snapshot';
        }

        if (class_exists('CP') || function_exists('ee')) {
            // Breadcrumb APIs differ slightly across EE versions; the page title is enough for fallback.
        }
    }

    private function redirect($url)
    {
        ee()->functions->redirect((string) $url);
        exit;
    }

    private function notFound()
    {
        return '<div class="box"><h1>Snapshot not found</h1><p>The requested snapshot could not be found.</p><p><a class="btn" href="' . $this->e((string) $this->base_url) . '">Back to Site Snapshot</a></p></div>';
    }

    private function e($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
