# Launch Readiness for Joomla

Shows on your dashboard what your site still needs before it goes live. It is for the evening before the launch, when a small thing is easily forgotten.

![The module on the dashboard](screenshots/dashboard.png)

## What it looks at

**Mend** hurts a launch:

- the site is offline
- Global Configuration or `robots.txt` keeps search engines away from the whole site
- debugging or full error reporting is on
- mail is off, or comes from an address like `example.com`
- the name of the site is empty or a stand-in, or `$live_site` names another address
- words left from a template, such as "lorem ipsum", in articles and modules (your own list if you like; code samples don't count)
- articles that came with Joomla's sample data
- links in articles to an article that visitors can't open, or to a file in `/images` that isn't there
- menu items that lead to an article nobody can open

**Look** needs your judgment:

- no meta description for the site, or for an article
- pages with `noindex`
- articles that aren't published, not yet or no longer
- HTTPS not forced, addresses full of numbers

Each finding links to the article, module, menu item or setting where you mend it.

## Install

1. Download `mod_launchreadiness.zip` from the [latest release](https://github.com/LaunchYay/joomla-launch-readiness/releases/latest).
2. In your administrator: *System > Install > Extensions*, and drop the file there.
3. *System > Manage > Administrator Modules*, open **Launch Readiness**, choose the position `cpanel`, set it to Published and save.

It needs Joomla 5 or 6. Updates come through Joomla's own updater.

## Good to know

- Only people who may change the Global Configuration see it, because it names settings of the whole site.
- It changes nothing, stores nothing and sends nothing. It reads your own database and files while the dashboard is open, and does nothing on the pages that visitors see.
- Done launching? Unpublish the module, or keep it to catch a broken link later.

Made by [LaunchYay](https://launchyay.com), a launch platform where founders launch their products together every Tuesday. The check is for a launch anywhere. GPL, version 2 or later.

Joomla! is a trademark of Open Source Matters, Inc. This extension is not affiliated with or endorsed by it.
