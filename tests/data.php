<?php
// tests/data.php : a small site with known mistakes, for tests/look.py
define('_JEXEC', 1);
require '/var/www/html/configuration.php';
$c = new JConfig(); $p = $c->dbprefix; $db = new mysqli($c->host, $c->user, $c->password, $c->db);
$run = function (string $sql) use ($db) { $db->query($sql) or die($db->error . "\n$sql\n"); return $db->insert_id; };
$article = function (string $title, string $text, int $state, string $about) use ($db, $p, $run) {
    [$title, $text, $about] = array_map([$db, 'real_escape_string'], [$title, $text, $about]);
    $alias = strtolower(str_replace(' ', '-', $title));
    return $run("INSERT INTO {$p}content (title, alias, introtext, `fulltext`, state, catid, created, modified, images, urls, attribs, metadesc, metadata, language, access)
        VALUES ('$title', '$alias', '$text', '', $state, 2, NOW(), NOW(), '{}', '{}', '{}', '$about', '{}', '*', 1)");
};
$offer = $article('Opening offer', '<p>Half price in the first week.</p>', 0, 'Our offer');
$article('Our prices', '<p>Lorem ipsum dolor sit amet.</p>', 1, '');
$article('Welcome', '<p><a href="index.php?option=com_content&amp;view=article&amp;id=' . $offer . '">The offer</a> <img src="images/shop-front.jpg" alt=""> <img src="images/joomla_black.png" alt=""></p>', 1, 'Who we are');
$article('How we work', '<p>We use <code>lorem ipsum</code> in our examples.</p>', 1, 'Our way of working');
$run("INSERT INTO {$p}menu (menutype, title, alias, note, path, link, type, published, parent_id, level, component_id, img, params, language, access, lft, rgt, client_id)
    SELECT 'mainmenu', 'Offer', 'offer', '', 'offer', 'index.php?option=com_content&view=article&id=$offer', 'component', 1, 1, 1, extension_id, '', '{\"robots\":\"noindex, follow\"}', '*', 1, 900, 901, 0 FROM {$p}extensions WHERE element = 'com_content'");
$run("UPDATE {$p}modules SET published = 1, position = 'cpanel', ordering = -9, access = 3 WHERE module = 'mod_launchreadiness'");
$run("INSERT IGNORE INTO {$p}modules_menu (moduleid, menuid) SELECT id, 0 FROM {$p}modules WHERE module = 'mod_launchreadiness'");
echo "offer is $offer\n";
