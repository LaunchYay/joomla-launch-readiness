<?php

/**
 * @package     Launch Readiness
 * @copyright   (C) 2026 LaunchYay <https://launchyay.com>
 * @license     GNU General Public License version 2 or later; see LICENSE
 */

namespace LaunchYay\Module\LaunchReadiness\Administrator\Helper;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Joomla\Database\DatabaseAwareInterface;
use Joomla\Database\DatabaseAwareTrait;
use Joomla\Registry\Registry;

// phpcs:disable PSR1.Files.SideEffects
\defined('_JEXEC') or die;
// phpcs:enable PSR1.Files.SideEffects

/**
 * Looks for what is easy to forget before a site goes live. It only reads, and only on this site.
 */
class ReadinessHelper implements DatabaseAwareInterface
{
    use DatabaseAwareTrait;

    /** Titles of the articles that Joomla's own sample data brings */
    private const SAMPLES = [
        'Welcome to your blog', 'About your home page', 'Your Modules', 'Your Template', 'Working on Your Site', 'Typography',
    ];

    /** @var array<int, array{state: string, what: string, why: string, items: array<int, array{name: string, link: string}>}> */
    private array $found = [];

    /**
     * @return array<int, array{state: string, what: string, why: string, items: array<int, array{name: string, link: string}>}>
     */
    public function check(Registry $params, CMSApplicationInterface $app): array
    {
        $this->found = [];
        $this->settings($app);

        $articles = $this->rows(
            'content',
            ['id', 'title', 'state', 'introtext', 'fulltext', 'metadesc', 'metadata', 'publish_up', 'publish_down'],
            'state IN (0, 1)'
        );
        $live = array_filter($articles, fn ($a) => $this->isLive($a));

        $this->words($live, $params);
        $this->samples($live);
        $this->links($live);
        $this->menu(array_column($live, null, 'id'));
        $this->hidden($articles, $live);

        $order = ['mend' => 0, 'look' => 1, 'ok' => 2];
        usort($this->found, fn ($a, $b) => $order[$a['state']] <=> $order[$b['state']]);

        return $this->found;
    }

    private function settings(CMSApplicationInterface $app): void
    {
        $config = Route::_('index.php?option=com_config', false);
        $one    = fn (string $key) => [['name' => Text::_('MOD_LAUNCHREADINESS_SETTINGS'), 'link' => $config . $key]];

        $this->say('OFFLINE', (bool) $app->get('offline'), 'mend', $one('#page-site'));
        $this->say('ROBOTS', stripos((string) $app->get('robots'), 'noindex') !== false, 'mend', $one('#page-site'));

        $file = @file_get_contents(JPATH_ROOT . '/robots.txt');
        $this->say('ROBOTSTXT', $file !== false && $this->shutsAll($file), 'mend');

        $loud = (bool) $app->get('debug') || \in_array($app->get('error_reporting'), ['maximum', 'development'], true);
        $this->say('DEBUG', $loud, 'mend', $one('#page-system'));

        $mail = (string) $app->get('mailfrom');
        $this->say('MAIL', !$app->get('mailonline', 1) || $mail === '' || (bool) preg_match('/@(example\.|localhost)/i', $mail), 'mend', $one('#page-server'));

        $address = (string) parse_url((string) $app->get('live_site'), PHP_URL_HOST);
        $this->say('ADDRESS', $address !== '' && strcasecmp($address, Uri::getInstance()->getHost()) !== 0, 'mend');

        $this->say('NAME', \in_array(strtolower(trim((string) $app->get('sitename'))), ['', 'joomla', 'joomla!', 'my site', 'test'], true), 'mend', $one('#page-site'));
        $this->say('DESCRIPTION', trim((string) $app->get('MetaDesc')) === '', 'look', $one('#page-site'));
        $this->say('HTTPS', (int) $app->get('force_ssl') !== 2, 'look', $one('#page-server'));
        $this->say('ADDRESSES', !$app->get('sef'), 'look', $one('#page-site'));
    }

    /** Words from a template or a note, in articles and in modules that visitors see */
    private function words(array $live, Registry $params): void
    {
        $words = array_filter(array_map('trim', preg_split('/\R/', (string) $params->get('words', "lorem ipsum\nyour text here\ntodo:"))));
        $items = [];
        $has   = function (string $text) use ($words): ?string {
            // code samples don't count
            $text = strip_tags(preg_replace('#<(pre|code)\b.*?</\1>#is', ' ', $text));

            foreach ($words as $word) {
                if (stripos($text, $word) !== false) {
                    return $word;
                }
            }

            return null;
        };

        foreach ($live as $a) {
            if ($word = $has($a->title . ' ' . $a->introtext . ' ' . $a->fulltext)) {
                $items[] = $this->article($a, $word);
            }
        }

        foreach ($this->rows('modules', ['id', 'title', 'content'], 'published = 1 AND client_id = 0') as $m) {
            if ($word = $has($m->title . ' ' . $m->content)) {
                $items[] = [
                    'name' => $m->title . ' (' . $word . ')',
                    'link' => Route::_('index.php?option=com_modules&task=module.edit&id=' . (int) $m->id, false),
                ];
            }
        }

        $this->say('WORDS', (bool) $items, 'mend', $items);
    }

    private function samples(array $live): void
    {
        $items = array_map(fn ($a) => $this->article($a), array_filter($live, fn ($a) => \in_array($a->title, self::SAMPLES, true)));
        $this->say('SAMPLES', (bool) $items, 'mend', $items);
    }

    /** Links in articles to an article that visitors can't open, or to a file in /images that isn't there */
    private function links(array $live): void
    {
        $open  = array_column($live, 'id', 'id');
        $items = [];

        foreach ($live as $a) {
            $html = $a->introtext . ' ' . $a->fulltext;
            preg_match_all('#\bhref\s*=\s*"[^"]*index\.php\?([^"]*option=com_content[^"]*)"#i', $html, $m);

            foreach ($m[1] as $query) {
                parse_str(html_entity_decode($query), $q);

                if (($q['view'] ?? '') === 'article' && !isset($open[(int) ($q['id'] ?? 0)])) {
                    $items[] = $this->article($a, Text::sprintf('MOD_LAUNCHREADINESS_TO_ARTICLE', (int) ($q['id'] ?? 0)));
                }
            }

            preg_match_all('~\b(?:src|href)\s*=\s*"/?(images/[^"#?]+)~i', $html, $m);

            foreach (array_unique($m[1]) as $file) {
                $file = rawurldecode(html_entity_decode($file));

                if (!str_contains($file, '..') && !is_file(JPATH_ROOT . '/' . $file)) {
                    $items[] = $this->article($a, $file);
                }
            }
        }

        $this->say('LINKS', (bool) $items, 'mend', $items);
    }

    /** Menu items that lead to an article nobody can open, and pages that keep search engines away */
    private function menu(array $live): void
    {
        $dead    = [];
        $noindex = [];

        foreach ($this->rows('menu', ['id', 'title', 'link', 'params'], "published = 1 AND client_id = 0 AND type = 'component'") as $m) {
            $item = ['name' => $m->title, 'link' => Route::_('index.php?option=com_menus&task=item.edit&id=' . (int) $m->id, false)];
            parse_str((string) parse_url($m->link, PHP_URL_QUERY), $q);

            if (($q['option'] ?? '') === 'com_content' && ($q['view'] ?? '') === 'article' && !isset($live[(int) ($q['id'] ?? 0)])) {
                $dead[] = $item;
            }

            if (stripos((string) (new Registry($m->params))->get('robots'), 'noindex') !== false) {
                $noindex[] = $item;
            }
        }

        foreach ($live as $a) {
            if (stripos((string) (new Registry($a->metadata))->get('robots'), 'noindex') !== false) {
                $noindex[] = $this->article($a);
            }
        }

        $this->say('MENU', (bool) $dead, 'mend', $dead);
        $this->say('NOINDEX', (bool) $noindex, 'look', $noindex);
    }

    private function hidden(array $articles, array $live): void
    {
        $hidden = array_map(fn ($a) => $this->article($a), array_diff_key($articles, $live));
        $this->say('HIDDEN', (bool) $hidden, 'look', $hidden);

        $bare = array_map(fn ($a) => $this->article($a), array_filter($live, fn ($a) => trim((string) $a->metadesc) === ''));
        $this->say('BARE', (bool) $bare, 'look', $bare);
    }

    private function say(string $what, bool $wrong, string $state, array $items = []): void
    {
        $key           = 'MOD_LAUNCHREADINESS_' . $what;
        $this->found[] = [
            'state' => $wrong ? $state : 'ok',
            'what'  => Text::_($key),
            'why'   => Text::_($key . ($wrong ? '_WRONG' : '_OK')),
            'items' => $wrong ? array_values($items) : [],
        ];
    }

    /** @return array{name: string, link: string} */
    private function article(object $a, string $more = ''): array
    {
        return [
            'name' => $a->title . ($more === '' ? '' : ' (' . $more . ')'),
            'link' => Route::_('index.php?option=com_content&task=article.edit&id=' . (int) $a->id, false),
        ];
    }

    private function isLive(object $a): bool
    {
        $now = Factory::getDate()->toSql();

        return (int) $a->state === 1 && (!$a->publish_up || $a->publish_up <= $now) && (!$a->publish_down || $a->publish_down > $now);
    }

    private function shutsAll(string $robots): bool
    {
        $all = false;

        foreach (preg_split('/\R/', $robots) as $line) {
            if (preg_match('/^\s*user-agent:\s*(\S+)/i', $line, $m)) {
                $all = $m[1] === '*';
            } elseif ($all && preg_match('#^\s*disallow:\s*/\s*$#i', $line)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, object> */
    private function rows(string $table, array $columns, string $where): array
    {
        $db    = $this->getDatabase();
        $query = $db->getQuery(true)->select($db->quoteName($columns))->from($db->quoteName('#__' . $table))->where($where)->order($db->quoteName('id'));

        return $db->setQuery($query)->loadObjectList() ?: [];
    }
}
