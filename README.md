# GrayAutoContent

![WordPress](https://img.shields.io/badge/WordPress-6.0%2B-21759B?logo=wordpress&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)
![Version](https://img.shields.io/badge/version-1.0.6-blue)
![License](https://img.shields.io/badge/license-GPL--2.0--or--later-green)

A WordPress plugin that writes long-form, SEO-oriented blog posts with Google Gemini and gives each one a relevant featured image from Pexels. Give it a topic, or let it pick one from Google's US daily trending searches, and it creates a post with your default status, author, category and the tags the model suggests.

## Features

- **AI article generation.** Gemini returns a structured JSON outline (title, sections, tags, categories) that the plugin turns into semantic HTML.
- **Section expansion.** A second pass asks the model to deepen each section with examples and detail.
- **Trending topics.** With no topic given, the plugin fetches Google Trends' US daily trends and lets the model choose one.
- **Featured images.** Searches Pexels for a matching photo, sideloads it as the featured image and appends photographer attribution.
- **Admin page.** API keys and defaults, plus an on-demand generator form.
- **WordPress-native.** Uses the WordPress HTTP API, nonces, capability checks, and `wp_kses_post` on all generated HTML.
- **CI releases.** Tagging `v*` builds the plugin ZIP and attaches it to a GitHub Release.

## How it works

```
Generate Article (admin form)
   │
   ├─ topic given? ── no ──▶ ACG_Trends: Google Trends daily trends (US)
   │
   ├─ ACG_Generator ──▶ Gemini: structured article JSON
   │                 └─▶ Gemini: expand each section
   │                 └─▶ Pexels: search for a featured image
   │
   ├─ ACG ───────────▶ JSON → HTML, sanitised with wp_kses_post
   │
   └─ ACG_Poster ────▶ wp_insert_post + categories, tags, featured image, attribution
```

## Requirements

- WordPress 6.0+ (tested up to 6.6)
- PHP 7.4+
- A [Google Gemini API key](https://aistudio.google.com/app/apikey) (required)
- A [Pexels API key](https://www.pexels.com/api/) (optional, for featured images)

## Installation

**From a release.** Download `auto-content-generator-<tag>.zip` from [Releases](../../releases), then upload it under **Plugins → Add New → Upload Plugin** and activate it.

**Manually.** Copy `auto-content-generator/` into `wp-content/plugins/` and activate it.

> The plugin's display name is **GrayAutoContent**; its folder and slug stay `auto-content-generator` for packaging.

## Configuration

Open **GrayAutoContent** in the admin menu, fill in these settings and click **Save Settings**:

| Setting | Notes |
| --- | --- |
| Gemini API key | Required |
| Pexels API key | Optional; without it posts have no featured image |
| Default post status | Draft, Publish or Pending |
| Default author ID | Numeric WordPress user ID |
| Default category | Preselected in the generator form |

## Usage

1. Open **GrayAutoContent**.
2. Pick a category and, optionally, type a topic.
3. Click **Generate Article**. The post is created with your defaults; review it under **Posts** if you chose Draft.

## Repository layout

```
graycontentgenerator/
├─ auto-content-generator/          # the installable plugin
│  ├─ auto-content-generator.php    # bootstrap and constants
│  ├─ includes/
│  │  ├─ class-acg.php              # orchestrator: generate → expand → render → post
│  │  ├─ class-acg-admin.php        # settings page and generator form
│  │  ├─ class-acg-generator.php    # Gemini and Pexels clients
│  │  ├─ class-acg-trends.php       # Google Trends fetcher
│  │  └─ class-acg-poster.php       # post and media creation
│  ├─ languages/
│  ├─ readme.txt                    # WordPress.org-style readme
│  └─ LICENSE
├─ archive/                         # the original single-file script (not part of the plugin)
└─ .github/workflows/release.yml    # tag → ZIP → GitHub Release
```

## Releasing

```bash
git tag v1.0.7
git push origin v1.0.7
```

The workflow zips `auto-content-generator/` as `auto-content-generator-v1.0.7.zip` and publishes a release. It can also be started by hand from the Actions tab with a tag name.

## Troubleshooting

| Symptom | Check |
| --- | --- |
| "Failed to generate article" | Gemini key valid and not rate limited; the configured Gemini model still available |
| No featured image | Add a Pexels key, or try a different topic |
| Trending topics never load | Your host must allow outbound requests from `wp_remote_get()`; Google may also change or block the Trends endpoint |
| Anything else | Look for lines starting with `ACG` in the PHP error log |

## Security

Never commit API keys; they belong in the plugin settings. Admin actions are protected by nonces and the `manage_options` capability, and all generated HTML passes through `wp_kses_post`.

## License

GPL-2.0-or-later — see [`auto-content-generator/LICENSE`](auto-content-generator/LICENSE). Author: Matt Campos.
