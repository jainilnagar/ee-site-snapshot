<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

return array(
    'author'         => 'Jainil Nagar',
    'author_url'     => 'https://github.com/jainilnagar',
    'name'           => 'Site Snapshot',
    'description'    => 'Generate read-only technical snapshots of an ExpressionEngine site for upgrades, migrations, audits, and handovers.',
    'version'        => '1.0.0',
    'namespace'      => 'JainilNagar\SiteSnapshot',
    'settings_exist' => true,
    'docs_url'       => '',
    'requires'       => array(
        'php' => '8.0',
        'ee'  => '7.0.0',
    ),
);
