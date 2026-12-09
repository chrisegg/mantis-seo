=== Mantis SEO ===
Contributors: chrisegg
Tags: seo, yoast alternative, llms.txt, schema, xml sitemap
Requires at least: 6.0
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.5
License: GPLv3 or later
License URI: https://www.gnu.org/licenses/gpl-3.0.html

A free, lightweight Yoast alternative: titles, meta, sitemaps, redirects, schema, llms.txt and MCP tools. Every feature free, no upsells.

== Description ==

**Mantis SEO is a free, lightweight SEO plugin for WordPress with no paid tier, no upsells and no ads in your dashboard.** It covers what most sites need from Yoast SEO or Rank Math: titles and meta descriptions, XML sitemaps, redirects, JSON-LD schema, social sharing tags, and AI search discovery (llms.txt and AI crawler rules). It can import your Yoast settings, meta and redirects in one step.

Mantis SEO is built and maintained by [WP Mantis](https://mantiseo.com), a WordPress support company that runs it on client sites. It is not related to the "WP Mantis" bug-tracker plugin.

= Who it is for =

* Site owners who want Yoast's essentials without upgrade prompts, notifications and a heavy admin.
* Agencies and freelancers who keep many client sites updated and want one settings screen and settings export/import.
* Anyone who wants their site found and quoted by ChatGPT, Claude, Perplexity and Google AI Overviews.

= What you get, all free =

* **Titles and meta:** global templates with variables, per-post overrides in a slide-out panel, canonical URLs, robots (noindex/nofollow), post type archive titles.
* **XML sitemaps:** `/sitemap_index.xml` with per-post-type sitemaps. Can be turned off.
* **Redirects:** 301, 302, 303, 307, 308, 410 and 451, with regex support, search, and an automatic redirect when a slug changes.
* **Structured data:** a linked JSON-LD graph with Organization, WebSite, WebPage, Article, BreadcrumbList, author Person, and FAQPage from question-and-answer pairs.
* **Social sharing:** Open Graph and X (Twitter) card tags, with a default image.
* **AI search (GEO):** a curated `/llms.txt` and optional `/llms-full.txt`, per-bot AI crawler rules in robots.txt (search bots and training bots set separately), and a brand facts page wizard.
* **AI assistant tools (MCP):** let Claude, ChatGPT or another AI agent list, read and write SEO titles and descriptions through the WordPress Abilities API. Off by default; each tool is opt-in.
* **Switch from Yoast:** imports Yoast global settings, post and term meta, and redirects.
* **Verification:** Google and Bing site verification tags.
* **Settings export and import** as JSON.

= What it does not do =

Mantis SEO does not grade readability, track keyword rankings, or run content analysis. If you want those, Yoast SEO (readability) or Rank Math (keyword tracking) are better fits.

== Installation ==

1. In your dashboard go to Plugins > Add New, search for "Mantis SEO", then Install and Activate.
2. Open **Mantis SEO** in the admin menu.
3. If Yoast SEO data is found, use **Tools > Migrate from Yoast**, then deactivate Yoast.
4. Review **Titles & Meta**, **Social**, **Schema**, **Sitemap** and **AI / GEO**. The defaults work for most sites.
5. Submit `/sitemap_index.xml` in Google Search Console and Bing Webmaster Tools.

== Frequently Asked Questions ==

= Is Mantis SEO really free? =

Yes. Every feature is free. There is no Pro version, no paid add-ons and no account to create. It is GPL-licensed.

= What is a good lightweight alternative to Yoast SEO? =

Mantis SEO gives you Yoast's core features (titles, meta, sitemaps, schema, social tags, breadcrumb schema) plus redirects and llms.txt, without upgrade prompts or dashboard notifications. It imports your Yoast data so you can switch in a few minutes.

= Will I lose rankings if I switch from Yoast? =

Not if your titles, descriptions, canonicals and redirects carry over. The Yoast migration imports them. After migrating, deactivate Yoast so the page does not output two sets of tags, and check a few pages with View Source.

= Can I run Mantis SEO and Yoast at the same time? =

Only while you migrate. Running two SEO plugins outputs duplicate meta tags and schema. Deactivate Yoast once the import is done.

= How do I add llms.txt to WordPress? =

Install Mantis SEO, go to **AI / GEO**, and turn on **Enable /llms.txt**. Choose the pages to list and write a one-line answer for each. If the URL returns 404, save **Settings > Permalinks** once.

= Should I block GPTBot and other AI crawlers? =

Search bots (OAI-SearchBot, Claude-SearchBot, PerplexityBot) are what get your pages cited in AI answers, so most sites should allow them. Training bots (GPTBot, ClaudeBot, Google-Extended) are separate. Mantis SEO lets you set each one.

= Can Claude or ChatGPT edit my WordPress SEO? =

Yes, on WordPress 6.9 or newer with an MCP adapter. Turn on **Advanced > Abilities & MCP** and enable the tools you want. An AI agent can then find posts missing descriptions and write titles and descriptions for you.

= Does it work with custom post types and WooCommerce products? =

Yes. Public custom post types get title templates, sitemaps and schema defaults.

== Changelog ==

= 1.0.5 =
* Schema: question-and-answer pairs output as FAQPage; Organization description, topics and contact; author Person node.
* llms.txt: one-line answers and updated dates per link, recent posts.
* Quotable answer field used as a fallback meta description.

= 1.0.4 =
* robots.txt custom rules, post type archive titles and noindex, regex redirect fixes.

Full history: https://github.com/chrisegg/mantis-seo/blob/main/CHANGELOG.md
