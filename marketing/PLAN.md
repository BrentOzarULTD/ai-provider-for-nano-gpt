# ModelTrestle marketing plan

Budget: $0. Written 2026-12-26. Week 1 starts Monday 2026-12-28.

This file is the source of truth for the weekly scheduled marketing task. The task reads it, does the next unchecked items, and records what happened in `marketing/LOG.md`. Nothing in `marketing/` ships in the plugin ZIP or the WordPress.org deploy.

## Where we are starting from

Measured 2026-12-26:

| Measure | Value |
| --- | --- |
| WordPress.org listing | Live, version 2.0.3, first published today |
| Active installs | 0 (WordPress.org shows nothing below 10) |
| Downloads | 5 to 17 a day over the last 6 days |
| Ratings and reviews | 0 |
| Rank for the WordPress.org search "nano-gpt" | 11th of 115 |
| Results for the WordPress.org search "nanogpt" (one word) | 0, for anyone's plugin |
| GitHub | 0 stars, 0 forks, 14 views in two weeks, no topics, no homepage link |
| Listing artwork | None: no icon, banner or screenshots in the repo |

For scale, the sibling single-provider connectors on WordPress.org have 400 active installs (OpenRouter), 400 (DeepSeek) and 600 (Mistral). The first-party ones have 60,000 to 80,000. Nano-GPT is a smaller service than OpenRouter, so the realistic ceiling in year one is in the low hundreds of sites. The plan is sized for that: find the few hundred people who need this, rather than chase reach.

## Target audience

**1. Nano-GPT customers who run a WordPress site (primary).**
They already pay Nano-GPT, by subscription or pay-as-you-go balance. WordPress 7.0 shipped an AI Client with connectors for the large providers and nothing for Nano-GPT.

- Pain: to use the AI features in WordPress they must open a second account with another provider and pay twice, or go without.
- Pain: when a model is chosen in WordPress, they cannot tell if it is covered by their subscription or will draw down their balance.
- How the plugin solves it: one API key in Settings > Connectors; every text and image model in their Nano-GPT catalog appears in WordPress; each model is labelled Subscription-included or Paid; the balance is on the settings page.

**2. WordPress site owners and small agencies who want AI features without a contract with each model vendor (secondary).**
They have not heard of Nano-GPT. They want to try Claude, GPT and open models and keep costs predictable.

- Pain: a separate key, bill and spending limit for every provider, on every client site.
- Pain: no view of which plugin or theme is spending the money.
- How the plugin solves it: one key reaches many model families; the Activity tab records which plugin, theme or core feature made each call, with model, duration, tokens and errors; preferred text, vision and image models are set once.

**3. Developers building on the WordPress AI Client (tertiary, but they write the tutorials others find).**

- Pain: testing a feature against many models means wiring up many providers; debugging a failed generation means guessing.
- How the plugin solves it: Composer package with provider ID `nanogpt`; structured model metadata; request log with opt-in prompt and response capture; filters for source attribution.

Not the audience: people who want a chatbot widget or a content-writer plugin. This is plumbing. Copy that promises "AI for your site" will bring installs that leave one-star reviews.

## Positioning

One line: **Use your Nano-GPT account for WordPress AI. One key, every model, and you can see what each call cost you.**

Three proof points, in this order everywhere:

1. Subscription-included versus Paid labels on every model. No other Nano-GPT connector found on WordPress.org or GitHub claims this.
2. Activity log that names the plugin that made each call.
3. Live catalog: new Nano-GPT models appear without a plugin update.

Words people search with, to use verbatim in the listing and posts: "Nano-GPT", "NanoGPT", "nano gpt", "WordPress AI Client", "AI connector", "AI provider", "WordPress 7 AI", "OpenRouter alternative".

## Channels, ranked by expected return

1. **The WordPress.org listing itself.** Most installs of a connector come from the plugin search inside wp-admin. Artwork, the one-word "NanoGPT" spelling, screenshots, reviews and fast support answers all move rank.
2. **Nano-GPT's own channels.** Their docs, Discord and newsletter reach audience 1 exactly. One mention there is worth more than everything else in this list. Needs you: a short note to their team.
3. **The WordPress AI community.** The Make WordPress AI team, the `#core-ai` Slack channel, the php-ai-client repository's list of community providers, and Jonathan Bossenger, whose provider this forks.
4. **Search content that answers one question each.** Hosted in this repo's `docs/` so it costs nothing and you can cross-post it.
5. **Your own audience.** One honest post on your blog and social accounts about why you built it.
6. **WordPress news outlets.** The Repository, WP Tavern tips, Post Status. One pitch, timed to a release with real news in it.
7. **Reddit.** r/WordPress and r/ProWordPress only where someone asks a question this answers. No launch posts: both subreddits remove them.

## Who does what

Claude, in the scheduled task, can: change files in this repo by draft pull request, read WordPress.org and GitHub statistics, track search rank, watch competitors, and write drafts of every post, pitch and reply.

Claude cannot: post to Slack, Discord, Reddit, social networks or the WordPress.org forum, upload listing artwork without you merging it, or change the GitHub repository's description and topics. Those are marked **You** below. Each is written to take under ten minutes, with the text already drafted.

Two sites are blocked for cloud sessions today: `wordpress.org` (the support forum and reviews feed) and `nano-gpt.com` (the model catalog). Until they are allowed, the forum watch and the new-model posts below do not run.

## Twelve-week launch schedule

Each week the task opens one draft pull request holding that week's work and adds a row to `marketing/LOG.md`.

### Week 1, 2026-12-28: fix the listing

- [ ] Claude: rewrite the `readme.txt` short description and opening to lead with the one-line positioning; add the "NanoGPT" one-word spelling; replace the tags `artificial-intelligence` and `connector` with ones people search (`nanogpt`, `ai-provider`); add FAQ entries "Do I need an OpenAI or Anthropic account?" and "Which plugin is using my balance?".
- [ ] Claude: add `.wordpress-org/` with icon (256 and 128), banner (1544x500 and 772x250), and four screenshots taken from a local WordPress install: Connectors key, model catalog with labels, balance, Activity tab. Add matching `== Screenshots ==` captions.
- [ ] Claude: update `README.md` to install from WordPress.org first, with a link and version badge.
- [ ] **You:** set the GitHub description, homepage (the WordPress.org URL) and topics `wordpress`, `wordpress-plugin`, `nano-gpt`, `nanogpt`, `ai`, `php-ai-client`. Claude supplies the exact text.
- [ ] Claude: record the baseline in `marketing/metrics.csv`.

### Week 2, 2027-01-04: tell the people who already want it

- [ ] Claude: draft a 120-word note to the Nano-GPT team asking for a listing in their docs or integrations page, and a shorter version for their Discord.
- [ ] **You:** send both.
- [ ] Claude: draft a note to Jonathan Bossenger: thanks, what changed in the fork, and an offer to send the generally useful fixes upstream.
- [ ] **You:** send it.

### Week 3, 2027-01-11: first tutorial

- [ ] Claude: write `docs/use-nano-gpt-with-wordpress.md`, "How to use Nano-GPT with WordPress 7", with the screenshots from week 1. Link it from the README and the `readme.txt` FAQ.
- [ ] **You:** cross-post to your blog if you want it there. The file is the canonical copy either way.

### Week 4, 2027-01-18: WordPress AI community

- [ ] Claude: check the WordPress/php-ai-client and WordPress/ai repositories for a community provider list; if there is one, draft the pull request text to add ModelTrestle.
- [ ] Claude: draft a three-sentence `#core-ai` Slack message.
- [ ] **You:** open that pull request and post the message.
- [ ] Claude: first monthly review (see below).

### Week 5, 2027-01-25: ask for reviews, once

- [ ] Claude: pull request adding one dismissible line on Settings > Nano-GPT, shown only after 20 successful generations: "Working well? A review on WordPress.org helps other Nano-GPT users find this." No admin notices anywhere else.
- [ ] Claude: add a "Support" section to `readme.txt` promising a first answer within two working days.

### Week 6, 2027-02-01: second tutorial

- [ ] Claude: write `docs/which-plugin-is-spending-my-ai-credits.md`, on the Activity tab. This is the one aimed at audience 2, so it does not assume the reader knows Nano-GPT.

### Week 7, 2027-02-08: your own audience

- [ ] Claude: draft a first-person blog post, "Why I wrote a Nano-GPT connector for WordPress", plus LinkedIn, Bluesky and Mastodon versions. Based on the commit history and what you tell Claude about why you built it.
- [ ] **You:** edit it into your voice and publish.

### Week 8, 2027-02-15: developer tutorial

- [ ] Claude: write `docs/php-ai-client-nano-gpt-provider.md`, on Composer use, model metadata and the two activity filters.
- [ ] Claude: draft a submission to Packagist so `composer require` works without a VCS entry. **You:** submit it (needs your Packagist login).
- [ ] Claude: second monthly review.

### Week 9, 2027-02-22: news pitch

- [ ] Claude: draft one 150-word pitch for The Repository and WP Tavern, built on whatever is true by then: install count, a release, or the cost-visibility angle.
- [ ] **You:** send it. Skip this week if there is no real news; a weak pitch costs the next one.

### Week 10, 2027-03-01: comparison page

- [ ] Claude: write `docs/nano-gpt-vs-openrouter-for-wordpress.md`. Factual table only: billing model, model count, WordPress connector features. Link to Jonathan's OpenRouter provider as the right choice for OpenRouter users.

### Week 11, 2027-03-08: listing refresh

- [ ] Claude: retake screenshots if the interface changed; rewrite the `readme.txt` opening using the phrases real users used in reviews, issues and forum threads.
- [ ] Claude: bump "Tested up to" if a new WordPress version is out.

### Week 12, 2027-03-15: decide what continues

- [ ] Claude: third monthly review, with a recommendation to keep, cut or change each channel based on the numbers.
- [ ] **You:** choose. The standing schedule below then takes over.

## Standing schedule, every week from week 1

Done in every run, before that week's launch items:

1. **Metrics.** Append one row to `marketing/metrics.csv`: date, active installs, downloads in the last 7 days, rating count and average, WordPress.org search rank for "nano-gpt", "nano gpt", "nanogpt", "ai provider" and "ai connector", GitHub stars, forks, 14-day views and unique visitors.
2. **Competitor watch.** List any new WordPress.org plugin matching "nano-gpt", and any change in `jpribil/ai-provider-for-nanogpt`. Note it in the log only when something changed.
3. **Freshness.** If WordPress has released a version newer than "Tested up to", open a pull request that bumps it. A stale value puts a warning on the listing.
4. **Issues.** For each GitHub issue with no maintainer reply, write a draft answer in the log. Do not post it.
5. **Support forum and reviews** (once `wordpress.org` is allowed). For each unanswered thread or new review, write a draft reply in the log.
6. **New models** (once `nano-gpt.com` is allowed). When a widely known model family first appears in the catalog, draft a two-sentence post: "X is on Nano-GPT today, so it is already in your WordPress model list."

Then: the next unchecked item in the launch schedule, or after week 12, one piece from the backlog below per fortnight.

**First run of each month:** a review at the top of the log. Numbers against the previous month, what was shipped, what you did not get to, and one recommended change.

## Backlog after week 12

- Tutorial per popular use: alt text, excerpts, featured images, each with a named model that is subscription-included.
- Short screen recording of setup, for the WordPress.org listing and the README.
- Translate the `readme.txt` into the three languages with the most installs.
- A "Built with the WordPress AI Client" talk proposal for a WordCamp or local meetup.
- Answer one matching Reddit or forum question a month. Claude finds none of these itself; paste a link and it drafts the answer.

## Goals

| When | Active installs | Reviews | Rank for "nano-gpt" |
| --- | --- | --- | --- |
| End of week 4 | 10+ | 0 | Top 8 |
| End of week 12 | 50+ | 3 | Top 3 |
| Six months | 150+ | 8 | 1 |

If installs are under 20 at week 12 while Nano-GPT has mentioned the plugin, the audience is smaller than assumed. Drop to the standing schedule only and stop producing content.

## Rules for everything published

- Say what it is: a connector. Never imply it adds AI features on its own.
- "Subscription-included" is never shortened to "free".
- No fake urgency, no purchased or solicited-for-reward reviews, no posting the same text to several communities.
- Credit Jonathan Bossenger's original wherever the fork's history comes up.
- Every draft that goes out under your name is edited by you first.

## Scheduled task

One task, weekly, new session each run, Mondays 15:37 UTC, working in this repository.

Prompt:

> You are running the weekly marketing task for the ModelTrestle AI Connector for Nano-GPT WordPress plugin. Read `marketing/PLAN.md` and `marketing/LOG.md` in full. Do the "Standing schedule" steps, then the launch-schedule items for the current week that are marked Claude and unchecked, plus any earlier ones still unchecked. Follow "Rules for everything published". Put drafts for the maintainer in `marketing/drafts/` with the date in the file name. Tick the items you finished in `marketing/PLAN.md`, and add a dated entry to `marketing/LOG.md` listing what you did, the week's numbers, and a short "For you this week" list of the maintainer's items with the path of each draft. Commit everything to one new branch and open one draft pull request against `dev`. Do not post, comment or send anything outside this repository. If a step is blocked, say so in the log and continue with the rest.
