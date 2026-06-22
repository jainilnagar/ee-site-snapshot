<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Site_snapshot_builder
{
    private $warnings = array();

    public function build()
    {
        $now = $this->now();

        $snapshot = array(
            'meta' => array(
                'schema_version'      => '1.0',
                'addon_name'          => 'Site Snapshot',
                'addon_version'       => '1.0.0',
                'generated_at'        => $now,
                'generated_at_human'  => $this->formatTime($now),
                'generated_by_member' => $this->memberId(),
            ),
            'environment'      => $this->environment(),
            'safe_config'      => $this->safeConfig(),
            'sites'            => $this->simpleRows('sites', array('site_id', 'site_label', 'site_name', 'site_description', 'site_system_preferences', 'site_url', 'site_index'), 'site_id'),
            'channels'         => $this->simpleRows('channels', array('channel_id', 'site_id', 'channel_name', 'channel_title', 'field_group', 'cat_group', 'status_group', 'deft_status', 'channel_url', 'comment_url', 'search_excerpt'), 'channel_id'),
            'field_groups'     => $this->simpleRows('field_groups', array('group_id', 'site_id', 'group_name'), 'group_id'),
            'channel_fields'   => $this->channelFields(),
            'status_groups'    => $this->simpleRows('status_groups', array('group_id', 'site_id', 'group_name'), 'group_id'),
            'statuses'         => $this->simpleRows('statuses', array('status_id', 'site_id', 'group_id', 'status', 'status_order', 'highlight'), 'status_order'),
            'category_groups'  => $this->simpleRows('category_groups', array('group_id', 'site_id', 'group_name', 'sort_order', 'cat_field_html_formatting', 'can_edit_categories'), 'group_id'),
            'categories'       => $this->categories(),
            'upload_dirs'      => $this->simpleRows('upload_prefs', array('id', 'site_id', 'name', 'server_path', 'url', 'allowed_types', 'max_size', 'max_height', 'max_width', 'properties'), 'id'),
            'templates'        => $this->templates(),
            'template_groups'  => $this->simpleRows('template_groups', array('group_id', 'site_id', 'group_name', 'is_site_default'), 'group_id'),
            'global_variables' => $this->globalVariables(),
            'snippets'         => $this->snippets(),
            'addons'           => $this->addons(),
            'members'          => $this->members(),
            'database_counts'  => $this->databaseCounts(),
        );

        $snapshot['summary'] = $this->summary($snapshot);
        $snapshot['warnings'] = $this->warnings;

        return $snapshot;
    }

    private function environment()
    {
        return array(
            'expressionengine_version' => $this->eeVersion(),
            'php_version'              => PHP_VERSION,
            'php_sapi'                 => PHP_SAPI,
            'server_software'          => isset($_SERVER['SERVER_SOFTWARE']) ? $_SERVER['SERVER_SOFTWARE'] : '',
            'database_platform'        => $this->dbPlatform(),
            'database_version'         => $this->dbVersion(),
            'site_id'                  => $this->configItem('site_id'),
            'site_name'                => $this->configItem('site_name'),
            'base_url'                 => $this->configItem('base_url'),
            'cp_url'                   => $this->configItem('cp_url'),
        );
    }

    private function safeConfig()
    {
        // NOTE: base_url and cp_url reveal infrastructure layout (domain,
        // CP path). They are intentionally included because they're
        // routinely needed for migrations/handovers, but this is why
        // snapshot downloads are restricted to Super Admins / addon-admin
        // roles in mcp.site_snapshot.php — treat exported snapshots as
        // confidential documents, not public-shareable files.
        $keys = array(
            'is_system_on',
            'debug',
            'show_profiler',
            'multiple_sites_enabled',
            'site_404',
            'force_query_string',
            'remove_session_id',
            'cookie_secure',
            'cookie_httponly',
            'cookie_samesite',
            'enable_online_user_tracking',
            'enable_hit_tracking',
            'enable_entry_view_tracking',
            'image_resize_protocol',
            'thumbnail_prefix',
            'word_separator',
            'charset',
            'timezone',
            'date_format',
            'time_format',
        );

        $config = array();

        foreach ($keys as $key) {
            $value = $this->configItem($key);
            if ($value !== null && $value !== false && $value !== '') {
                $config[$key] = $value;
            }
        }

        return $config;
    }

    private function addons()
    {
        return array(
            'modules'    => $this->simpleRows('modules', array('module_id', 'module_name', 'module_version', 'has_cp_backend', 'has_publish_fields'), 'module_name'),
            'extensions' => $this->simpleRows('extensions', array('extension_id', 'class', 'method', 'hook', 'settings', 'priority', 'version', 'enabled'), 'class'),
            'fieldtypes' => $this->simpleRows('fieldtypes', array('fieldtype_id', 'name', 'version', 'settings'), 'name'),
        );
    }

    private function channelFields()
    {
        $rows = $this->simpleRows('channel_fields', array(
            'field_id',
            'site_id',
            'group_id',
            'field_name',
            'field_label',
            'field_type',
            'field_required',
            'field_search',
            'field_is_hidden',
            'field_order',
            'field_settings',
            'legacy_field_data',
        ), 'field_order');

        foreach ($rows as $index => $row) {
            if (isset($row['field_settings']) && $row['field_settings'] !== '') {
                $rows[$index]['field_settings_hash'] = sha1((string) $row['field_settings']);
                $rows[$index]['field_settings_size'] = strlen((string) $row['field_settings']);
                unset($rows[$index]['field_settings']);
            }
        }

        return $rows;
    }

    private function categories()
    {
        return $this->simpleRows('categories', array('cat_id', 'site_id', 'group_id', 'parent_id', 'cat_name', 'cat_url_title', 'cat_order'), 'cat_order');
    }

    private function templates()
    {
        if (! $this->tableExists('templates')) {
            $this->warnings[] = 'Table not found: templates';
            return array();
        }

        $fields = $this->availableFields('templates', array(
            'template_id',
            'site_id',
            'group_id',
            'template_name',
            'template_type',
            'template_data',
            'edit_date',
            'last_author_id',
            'save_template_file',
            'template_notes',
            'cache',
            'refresh',
            'no_auth_bounce',
        ));

        if (empty($fields)) {
            return array();
        }

        ee()->db->select(implode(',', $fields));
        ee()->db->from('templates');

        if (in_array('group_id', $fields, true)) {
            ee()->db->order_by('group_id', 'ASC');
        }
        if (in_array('template_name', $fields, true)) {
            ee()->db->order_by('template_name', 'ASC');
        }

        $rows = ee()->db->get()->result_array();

        foreach ($rows as $index => $row) {
            if (isset($row['template_data'])) {
                $data = (string) $row['template_data'];
                $rows[$index]['template_data_hash'] = sha1($data);
                $rows[$index]['template_byte_size'] = strlen($data);
                $rows[$index]['template_line_count'] = $data === '' ? 0 : substr_count($data, "\n") + 1;
                unset($rows[$index]['template_data']);
            }

            if (isset($row['template_notes']) && $row['template_notes'] !== '') {
                $notes = (string) $row['template_notes'];
                $rows[$index]['template_notes_hash'] = sha1($notes);
                $rows[$index]['template_notes_size'] = strlen($notes);
                unset($rows[$index]['template_notes']);
            }
        }

        return $rows;
    }

    private function globalVariables()
    {
        if (! $this->tableExists('global_variables')) {
            return array();
        }

        $fields = $this->availableFields('global_variables', array('variable_id', 'site_id', 'variable_name', 'variable_data'));
        ee()->db->select(implode(',', $fields));
        ee()->db->from('global_variables');
        if (in_array('variable_name', $fields, true)) {
            ee()->db->order_by('variable_name', 'ASC');
        }
        $rows = ee()->db->get()->result_array();

        foreach ($rows as $index => $row) {
            if (isset($row['variable_data'])) {
                $data = (string) $row['variable_data'];
                $rows[$index]['variable_data_hash'] = sha1($data);
                $rows[$index]['variable_data_size'] = strlen($data);
                unset($rows[$index]['variable_data']);
            }
        }

        return $rows;
    }

    private function snippets()
    {
        if (! $this->tableExists('snippets')) {
            return array();
        }

        $fields = $this->availableFields('snippets', array('snippet_id', 'site_id', 'snippet_name', 'snippet_contents'));
        ee()->db->select(implode(',', $fields));
        ee()->db->from('snippets');
        if (in_array('snippet_name', $fields, true)) {
            ee()->db->order_by('snippet_name', 'ASC');
        }
        $rows = ee()->db->get()->result_array();

        foreach ($rows as $index => $row) {
            if (isset($row['snippet_contents'])) {
                $data = (string) $row['snippet_contents'];
                $rows[$index]['snippet_contents_hash'] = sha1($data);
                $rows[$index]['snippet_contents_size'] = strlen($data);
                unset($rows[$index]['snippet_contents']);
            }
        }

        return $rows;
    }

    private function members()
    {
        return array(
            'member_groups' => $this->simpleRows('member_groups', array('group_id', 'site_id', 'group_title', 'can_access_cp', 'can_admin_channels', 'can_admin_members', 'can_admin_addons', 'can_admin_design', 'can_admin_mbr_groups'), 'group_id'),
            'roles'         => $this->simpleRows('roles', array('role_id', 'name', 'shortname', 'description', 'is_locked'), 'role_id'),
        );
    }

    private function databaseCounts()
    {
        $tables = array(
            'channel_titles',
            'channel_data',
            'members',
            'templates',
            'template_groups',
            'channels',
            'channel_fields',
            'categories',
            'category_groups',
            'upload_prefs',
            'modules',
            'extensions',
            'fieldtypes',
            'site_snapshot_snapshots',
        );

        $counts = array();

        foreach ($tables as $table) {
            if ($this->tableExists($table)) {
                $counts[$table] = (int) ee()->db->count_all($table);
            }
        }

        return $counts;
    }

    private function simpleRows($table, $preferredFields, $orderBy = null)
    {
        if (! $this->tableExists($table)) {
            return array();
        }

        $fields = $this->availableFields($table, $preferredFields);

        if (empty($fields)) {
            return array();
        }

        ee()->db->select(implode(',', $fields));
        ee()->db->from($table);

        if ($orderBy && in_array($orderBy, $fields, true)) {
            ee()->db->order_by($orderBy, 'ASC');
        }

        return ee()->db->get()->result_array();
    }

    private function availableFields($table, $preferredFields)
    {
        $available = ee()->db->list_fields($table);
        $fields = array();

        foreach ($preferredFields as $field) {
            if (in_array($field, $available, true)) {
                $fields[] = $field;
            }
        }

        return $fields;
    }

    private function tableExists($table)
    {
        return ee()->db->table_exists($table);
    }

    private function summary($snapshot)
    {
        $summary = array();

        $summary['sites'] = $this->safeCount($snapshot, 'sites');
        $summary['channels'] = $this->safeCount($snapshot, 'channels');
        $summary['channel_fields'] = $this->safeCount($snapshot, 'channel_fields');
        $summary['templates'] = $this->safeCount($snapshot, 'templates');
        $summary['template_groups'] = $this->safeCount($snapshot, 'template_groups');
        $summary['category_groups'] = $this->safeCount($snapshot, 'category_groups');
        $summary['categories'] = $this->safeCount($snapshot, 'categories');
        $summary['upload_dirs'] = $this->safeCount($snapshot, 'upload_dirs');
        $summary['modules'] = isset($snapshot['addons']['modules']) ? count($snapshot['addons']['modules']) : 0;
        $summary['extensions'] = isset($snapshot['addons']['extensions']) ? count($snapshot['addons']['extensions']) : 0;
        $summary['fieldtypes'] = isset($snapshot['addons']['fieldtypes']) ? count($snapshot['addons']['fieldtypes']) : 0;

        return $summary;
    }

    private function safeCount($array, $key)
    {
        return isset($array[$key]) && is_array($array[$key]) ? count($array[$key]) : 0;
    }

    private function eeVersion()
    {
        if (defined('APP_VER')) {
            return APP_VER;
        }

        if (defined('VERSION')) {
            return VERSION;
        }

        return '';
    }

    private function dbPlatform()
    {
        if (is_object(ee()->db) && method_exists(ee()->db, 'platform')) {
            return ee()->db->platform();
        }

        return '';
    }

    private function dbVersion()
    {
        if (is_object(ee()->db) && method_exists(ee()->db, 'version')) {
            return ee()->db->version();
        }

        return '';
    }

    private function configItem($key)
    {
        if (! isset(ee()->config)) {
            return null;
        }

        $value = ee()->config->item($key);

        if (is_array($value) || is_object($value)) {
            return '[complex value]';
        }

        return $value;
    }

    private function now()
    {
        if (isset(ee()->localize) && isset(ee()->localize->now) && ee()->localize->now) {
            return (int) ee()->localize->now;
        }

        return time();
    }

    private function formatTime($timestamp)
    {
        if (isset(ee()->localize) && method_exists(ee()->localize, 'human_time')) {
            return ee()->localize->human_time($timestamp);
        }

        return date('Y-m-d H:i:s', $timestamp);
    }

    private function memberId()
    {
        if (isset(ee()->session) && method_exists(ee()->session, 'userdata')) {
            return (int) ee()->session->userdata('member_id');
        }

        return 0;
    }
}
