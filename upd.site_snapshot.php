<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

class Site_snapshot_upd
{
    public $version = '1.0.0';

    public function install()
    {
        ee()->load->dbforge();

        ee()->db->insert('modules', array(
            'module_name'        => 'Site_snapshot',
            'module_version'     => $this->version,
            'has_cp_backend'     => 'y',
            'has_publish_fields' => 'n',
        ));

        $this->createSnapshotsTable();

        return true;
    }

    public function uninstall()
    {
        ee()->load->dbforge();

        ee()->db->where('module_name', 'Site_snapshot')->delete('modules');

        if (ee()->db->table_exists('site_snapshot_snapshots')) {
            ee()->dbforge->drop_table('site_snapshot_snapshots');
        }

        return true;
    }

    public function update($current = '')
    {
        // update() is only invoked by EE when $current !== $this->version,
        // so no need to re-check equality here. Guard each migration step
        // by version instead, so future releases can add steps safely.
        ee()->load->dbforge();

        if (version_compare($current, '1.0.0', '<')) {
            $this->createSnapshotsTable();
        }

        // Example pattern for future schema changes:
        // if (version_compare($current, '1.1.0', '<')) {
        //     $this->addSomeColumn();
        // }

        return true;
    }

    private function createSnapshotsTable()
    {
        if (ee()->db->table_exists('site_snapshot_snapshots')) {
            return;
        }

        ee()->dbforge->add_field(array(
            'snapshot_id' => array(
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ),
            'title' => array(
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'default'    => '',
            ),
            'snapshot_hash' => array(
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'default'    => '',
            ),
            'created_at' => array(
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ),
            'created_by' => array(
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ),
            'snapshot_json' => array(
                'type' => 'MEDIUMTEXT',
                'null' => true,
            ),
        ));

        ee()->dbforge->add_key('snapshot_id', true);
        ee()->dbforge->add_key('created_at');
        ee()->dbforge->create_table('site_snapshot_snapshots', true);
    }
}
