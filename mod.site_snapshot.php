<?php

if (! defined('BASEPATH')) {
    exit('No direct script access allowed');
}

/**
 * Site Snapshot front-end module placeholder.
 *
 * The add-on is CP-only in v1, but a module file keeps the package compatible
 * with the classic ExpressionEngine module structure used by EE5, EE6, and EE7.
 */
class Site_snapshot
{
    public $return_data = '';

    public function __construct()
    {
        $this->return_data = '';
    }
}
