<?php if (! defined('BASEPATH')) { exit('No direct script access allowed'); } ?>

<div class="site-snapshot-wrap">
    <div class="box mb">
        <p style="margin-bottom: 10px;">Generate a read-only technical snapshot of this ExpressionEngine site for upgrades, migrations, audits, or handovers.</p>
        <p><strong>Privacy note:</strong> snapshots include structural configuration, upload directory paths/URLs, add-on lists, and template hashes/metrics. Template source, snippets, and global variable values are not stored directly.</p>

        <?= form_open($generate_url, array('class' => 'site-snapshot-form')) ?>
            <?php if (defined('CSRF_TOKEN')) : ?>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(CSRF_TOKEN, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif ?>

            <fieldset class="fieldset-required">
                <div class="field-instruct">
                    <label for="snapshot-title">Snapshot title</label>
                    <em>Optional. Useful when taking before/after upgrade snapshots.</em>
                </div>
                <div class="field-control">
                    <input type="text" name="title" id="snapshot-title" value="" placeholder="Before EE upgrade / Pre-launch audit" class="input">
                </div>
            </fieldset>

            <div class="form-btns form-btns-top">
                <button type="submit" class="btn action">Generate Snapshot</button>
            </div>
        <?= form_close() ?>
    </div>

    <div class="box">
        <h2>Saved Snapshots</h2>

        <?php if (empty($snapshots)) : ?>
            <p>No snapshots have been generated yet.</p>
        <?php else : ?>
            <div class="tbl-wrap">
                <table class="tbl-fixed">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Created</th>
                            <th>EE</th>
                            <th>PHP</th>
                            <th>Summary</th>
                            <th>Size</th>
                            <th>Downloads</th>
                            <th>Delete</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($snapshots as $snapshot) : ?>
                            <tr>
                                <td>
                                    <a href="<?= $view_url ?>&amp;id=<?= (int) $snapshot['snapshot_id'] ?>">
                                        <?= htmlspecialchars($snapshot['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                    <br><small><?= htmlspecialchars(substr($snapshot['snapshot_hash'], 0, 12), ENT_QUOTES, 'UTF-8') ?></small>
                                </td>
                                <td><?= htmlspecialchars($snapshot['created_at_human'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($snapshot['ee_version'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($snapshot['php_version'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if (! empty($snapshot['summary'])) : ?>
                                        <small>
                                            Channels: <?= (int) (isset($snapshot['summary']['channels']) ? $snapshot['summary']['channels'] : 0) ?>,
                                            Fields: <?= (int) (isset($snapshot['summary']['channel_fields']) ? $snapshot['summary']['channel_fields'] : 0) ?>,
                                            Templates: <?= (int) (isset($snapshot['summary']['templates']) ? $snapshot['summary']['templates'] : 0) ?>,
                                            Add-ons: <?= (int) (isset($snapshot['summary']['modules']) ? $snapshot['summary']['modules'] : 0) ?>
                                        </small>
                                    <?php else : ?>
                                        —
                                    <?php endif ?>
                                </td>
                                <td><?= htmlspecialchars($snapshot['json_size_human'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <a href="<?= $download_url ?>&amp;id=<?= (int) $snapshot['snapshot_id'] ?>&amp;format=json">JSON</a>
                                    &nbsp;|&nbsp;
                                    <a href="<?= $download_url ?>&amp;id=<?= (int) $snapshot['snapshot_id'] ?>&amp;format=markdown">Markdown</a>
                                    &nbsp;|&nbsp;
                                    <a href="<?= $download_url ?>&amp;id=<?= (int) $snapshot['snapshot_id'] ?>&amp;format=html">HTML</a>
                                </td>
                                <td>
                                    <?= form_open($delete_url, array('onsubmit' => "return confirm('Delete this snapshot?');")) ?>
                                        <?php if (defined('CSRF_TOKEN')) : ?>
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(CSRF_TOKEN, ENT_QUOTES, 'UTF-8') ?>">
                                        <?php endif ?>
                                        <input type="hidden" name="id" value="<?= (int) $snapshot['snapshot_id'] ?>">
                                        <button type="submit" class="btn caution">Delete</button>
                                    <?= form_close() ?>
                                </td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>
</div>

<style>
.site-snapshot-wrap .box { margin-bottom: 20px; }
.site-snapshot-wrap small { color: #697887; }
.site-snapshot-form fieldset { margin: 1rem 0; }
</style>
