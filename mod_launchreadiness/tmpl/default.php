<?php

/**
 * @package     Launch Readiness
 * @copyright   (C) 2026 LaunchYay <https://launchyay.com>
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** @var array $found */
/** @var \Joomla\Registry\Registry $params */

$looks = ['mend' => ['bg-danger', 'icon-times'], 'look' => ['bg-warning text-dark', 'icon-eye'], 'ok' => ['bg-success', 'icon-check']];
$mend  = \count(array_filter($found, fn ($f) => $f['state'] === 'mend'));
$safe  = fn ($text) => htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
?>
<div class="mod-launchreadiness p-3">
    <p class="fw-bold mb-2"><?php echo $mend ? Text::plural('MOD_LAUNCHREADINESS_N_TO_MEND', $mend) : Text::_('MOD_LAUNCHREADINESS_READY'); ?></p>
    <ul class="list-group list-group-flush">
        <?php foreach ($found as $f) : ?>
            <?php if ($f['state'] === 'ok' && !$params->get('show_ok', 1)) {
                continue;
            } ?>
            <li class="list-group-item px-0">
                <span class="badge <?php echo $looks[$f['state']][0]; ?>"><span class="<?php echo $looks[$f['state']][1]; ?>" aria-hidden="true"></span> <?php echo Text::_('MOD_LAUNCHREADINESS_' . strtoupper($f['state'])); ?></span>
                <strong><?php echo $f['what']; ?></strong>: <?php echo $f['why']; ?>
                <?php if ($f['items']) : ?>
                    <ul class="mb-0">
                        <?php foreach (\array_slice($f['items'], 0, 10) as $item) : ?>
                            <li><a href="<?php echo $safe($item['link']); ?>"><?php echo $safe($item['name']); ?></a></li>
                        <?php endforeach; ?>
                        <?php if (\count($f['items']) > 10) : ?>
                            <li><?php echo Text::sprintf('MOD_LAUNCHREADINESS_MORE', \count($f['items']) - 10); ?></li>
                        <?php endif; ?>
                    </ul>
                <?php endif; ?>
            </li>
        <?php endforeach; ?>
    </ul>
</div>
