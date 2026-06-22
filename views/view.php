<?php if (! defined('BASEPATH')) { exit('No direct script access allowed'); } ?>

<div class="site-snapshot-wrap">
    <p style="text-align: end;"><a href="<?= $back_url ?>" class="btn">← Back to Snapshots</a></p>

    <div class="box mb">
        <h1><?= htmlspecialchars($row['title'], ENT_QUOTES, 'UTF-8') ?></h1>
        <p style="margin-bottom: 20px;">
            Created: <strong><?= htmlspecialchars($row['created_at_human'], ENT_QUOTES, 'UTF-8') ?></strong><br>
            Hash: <code><?= htmlspecialchars($row['snapshot_hash'], ENT_QUOTES, 'UTF-8') ?></code><br>
            Size: <?= htmlspecialchars($row['json_size_human'], ENT_QUOTES, 'UTF-8') ?>
        </p>

        <p>
            <a class="btn action" href="<?= $download_url ?>&amp;format=json">Download JSON</a>
            <a class="btn" href="<?= $download_url ?>&amp;format=markdown">Download Markdown</a>
            <a class="btn" href="<?= $download_url ?>&amp;format=html">Download HTML</a>
        </p>
    </div>

    <?php $summary = isset($snapshot['summary']) && is_array($snapshot['summary']) ? $snapshot['summary'] : array(); ?>
    <div class="box mb">
        <h2>Summary</h2>
        <?php if (empty($summary)) : ?>
            <p>No summary data available.</p>
        <?php else : ?>
            <div class="tbl-wrap">
                <table class="tbl-fixed">
                    <tbody>
                        <?php foreach ($summary as $key => $value) : ?>
                            <tr>
                                <th><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key)), ENT_QUOTES, 'UTF-8') ?></th>
                                <td><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>

    <?php $environment = isset($snapshot['environment']) && is_array($snapshot['environment']) ? $snapshot['environment'] : array(); ?>
    <div class="box mb">
        <h2>Environment</h2>
        <?php if (empty($environment)) : ?>
            <p>No environment data available.</p>
        <?php else : ?>
            <div class="tbl-wrap">
                <table class="tbl-fixed">
                    <tbody>
                        <?php foreach ($environment as $key => $value) : ?>
                            <tr>
                                <th><?= htmlspecialchars(ucwords(str_replace('_', ' ', $key)), ENT_QUOTES, 'UTF-8') ?></th>
                                <td><?= htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endforeach ?>
                    </tbody>
                </table>
            </div>
        <?php endif ?>
    </div>

    <?php $warnings = isset($snapshot['warnings']) && is_array($snapshot['warnings']) ? $snapshot['warnings'] : array(); ?>
    <?php if (! empty($warnings)) : ?>
        <div class="box mb">
            <h2>Warnings</h2>
            <ul>
                <?php foreach ($warnings as $warning) : ?>
                    <li><?= htmlspecialchars((string) $warning, ENT_QUOTES, 'UTF-8') ?></li>
                <?php endforeach ?>
            </ul>
        </div>
    <?php endif ?>

    <div class="box">
        <h2>Raw JSON Preview</h2>
        <p>This preview is for quick inspection. Use the download buttons for the full export.</p>
        <pre class="site-snapshot-json"><?= htmlspecialchars(substr(json_encode($snapshot, JSON_PRETTY_PRINT), 0, 25000), ENT_QUOTES, 'UTF-8') ?><?= strlen(json_encode($snapshot)) > 25000 ? "\n… preview truncated …" : '' ?></pre>
    </div>
</div>

<style>
.site-snapshot-wrap .box { margin-bottom: 20px; }
.site-snapshot-json { max-height: 500px; overflow: auto; padding: 16px; background: #f7f8fa; border: 1px solid #dfe5ec; }
</style>
