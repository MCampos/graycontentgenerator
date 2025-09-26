# GrayAutoContent

Generate long-form, SEO-friendly WordPress posts using Google Gemini and attach a relevant Pexels image. Fetch trending topics from Google Trends or provide a custom topic, then publish as Draft/Publish with categories and tags. Includes an admin Settings page and a GitHub Actions workflow to build release ZIPs on tags.

## Features
- **AI article generation (Gemini)**: Structured JSON output converted to semantic HTML.
- **Section expansion**: Adds depth and detail to each section.
- **Image search (Pexels)**: Finds a relevant image and sets it as the featured image with attribution.
- **Trending topics**: Pulls daily US trending topics from Google Trends.
- **Admin UI**: Settings for API keys, default post status, author, and category; manual generation form.
- **Secure & WP-native**: Uses the WordPress HTTP API, sanitization, nonces, and capability checks.
- **CI/CD**: GitHub Actions workflow packages the plugin folder into a ZIP on tags.

## Requirements
- **WordPress**: 6.0+
- **PHP**: 7.4+
- **API Keys**:
  - Google Gemini (Generative Language API)
  - Pexels (optional, recommended for featured images)

## Repository layout
```
graycontentgenerator/
├─ auto-content-generator/            # The actual WordPress plugin folder (install this)
│  ├─ auto-content-generator.php      # Plugin bootstrap
│  ├─ includes/
│  │  ├─ class-acg.php               # Core orchestrator
│  │  ├─ class-acg-admin.php         # Admin UI & settings
│  │  ├─ class-acg-generator.php     # Gemini + Pexels integrations
│  │  ├─ class-acg-trends.php        # Google Trends fetcher
│  │  └─ class-acg-poster.php        # Post + media creation
│  ├─ languages/
│  ├─ readme.txt                     # WordPress plugin readme
│  └─ LICENSE                        # GPL-2.0-or-later
├─ .github/workflows/release.yml      # Builds release ZIP on tag (v*)
├─ archive/                           # Archived original script (not part of plugin)
└─ README.md                          # This file
```

Note: The plugin name is "GrayAutoContent"; the plugin folder (slug) remains `auto-content-generator` for packaging.

## Installation
You have two options:

1) From a GitHub Release ZIP
- Download the `auto-content-generator-<tag>.zip` asset from the Releases page.
- In WordPress, go to Plugins → Add New → Upload Plugin and upload the ZIP.
- Activate the plugin.

2) Manual copy
- Copy the `auto-content-generator/` directory into your WordPress `wp-content/plugins/` directory.
- Activate the plugin from the Plugins page.

## Configuration
- In WordPress admin, go to `GrayAutoContent`.
- Enter your API keys and defaults, then click **Save Settings**:
  - **Gemini API Key**: Required. Create/get a key at https://aistudio.google.com/app/apikey
  - **Pexels API Key**: Optional. Get a key at https://www.pexels.com/api/
  - **Default Post Status**: Draft, Publish, or Pending.
  - **Default Author ID**: Numeric user ID.
  - **Default Category**: Preselected in the generator form.

## Usage
1) Open the admin page: `GrayAutoContent` in the WordPress dashboard.
2) Configure settings (first time only) and save.
3) Generate an article:
   - Pick a category from the dropdown.
   - Optionally enter a topic. If left blank, the plugin fetches US daily trending topics and lets Gemini choose.
   - Click **Generate Article**.
4) What happens next:
   - Gemini creates a structured article (JSON) which is converted to HTML.
   - Sections are expanded for depth.
   - If a Pexels key is set, a relevant image is fetched and set as featured, with attribution appended.
   - A WordPress post is created with your defaults and the AI’s categories/tags.

## Build & Release (CI)
A GitHub Actions workflow (`.github/workflows/release.yml`) builds a ZIP of the plugin folder on tags that start with `v`.

- Tag and push to trigger a release:
```powershell
# From the repository root
git add .
git commit -m "feat: initial release"
git tag v1.0.0
git push -u origin main
git push origin v1.0.0
```
- The workflow creates a GitHub Release and uploads `auto-content-generator-v1.0.0.zip` as an asset.

## Troubleshooting
- **Failed to generate article**: Verify your Gemini API key is valid and not rate-limited.
- **No image attached**: Add a Pexels API key or try a different topic.
- **Host blocks remote requests**: Ensure `wp_remote_get()` / `wp_remote_post()` are allowed by your host/firewall.
- **Check logs**: Look for messages prefixed with `ACG` in your PHP error log.

## Security notes
- Do not hardcode or commit API keys to the repository.
- The plugin uses nonces and capability checks for admin actions.
- Article HTML is sanitized via `wp_kses_post`.

## License
GPL-2.0-or-later. See `auto-content-generator/LICENSE`.

## Contributing
Issues and PRs are welcome. Please avoid including any secrets in commits or issue text.
