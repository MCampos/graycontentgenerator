=== GrayAutoContent ===
Contributors: mattcampos
Tags: ai, content, generator, gemini, pexels, trends
Requires at least: 6.0
Tested up to: 6.6
Requires PHP: 7.4
Stable tag: 1.0.2
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Generate long-form, SEO-friendly articles using Google Gemini and attach a relevant Pexels image. Fetch trending topics, create posts, and manage settings from the admin.

== Description ==
Auto Content Generator transforms trending topics (Google Trends) or a custom topic into a long-form article by prompting Google's Gemini. It then searches Pexels for a relevant image and creates a WordPress post (draft/publish). The plugin includes a settings page for API keys and defaults.

- Uses Gemini (Google Generative Language API) to create structured article JSON.
- Expands sections for depth, adds references, and outputs semantic HTML.
- Finds a relevant image on Pexels and sets it as the featured image.
- Creates posts with categories and tags, respecting your default status and author.

== Installation ==
1. Upload the `auto-content-generator` folder to `/wp-content/plugins/`.
2. Activate the plugin through the 'Plugins' menu in WordPress.
3. Go to 'Auto Content Generator' in the admin menu.
4. Enter your API keys and defaults, then save settings.
5. Use the 'Generate Article' form to create content on demand.

== Usage ==
1. Open the admin page
     - Go to `Auto Content Generator` in your WordPress admin sidebar.

2. Configure settings (first time only)
     - Gemini API Key: Required. Create/get a key: https://aistudio.google.com/app/apikey
     - Pexels API Key: Optional, but recommended for featured images. Get a key: https://www.pexels.com/api/
     - Default Post Status: Choose Draft, Publish, or Pending.
     - Default Author ID: Numeric user ID to assign to generated posts.
     - Default Category: Category to preselect in the generator form.
     Click “Save Settings”.

3. Generate an article
     - Select a category from the dropdown (this will be applied to the resulting post in addition to any categories predicted by the AI).
     - Optionally enter a topic. If left empty, the plugin will fetch US daily trending topics from Google Trends and let Gemini choose the best one.
     - Click “Generate Article”.

4. What happens next
     - Gemini generates a long-form, sectioned article (JSON) which the plugin converts into HTML.
     - Sections are expanded for depth and detail.
     - If a Pexels API key is set, the plugin searches for a relevant image and sets it as the featured image. Attribution text is appended below the content.
     - The plugin creates a WordPress post using your defaults (status, author) and assigns categories/tags from the AI output, plus your selected category.
     - A success or error notice appears at the top of the admin page after redirection.

5. Notes & tips
     - Gemini API key is required; if not set, generation will fail.
     - Pexels API key is optional; without it, no featured image is attached.
     - Generation can take some time (up to ~90 seconds) depending on content length and API latency.
     - Review AI-generated links and claims before publishing.
     - HTML is sanitized via WordPress `wp_kses_post`.

6. Troubleshooting
     - “Failed to generate article”: Ensure your Gemini API key is valid and not rate-limited.
     - No image attached: Add a Pexels API key and try again (or the search may not have found a match for the chosen topic).
     - Host blocks remote requests: Confirm `wp_remote_get()`/`wp_remote_post()` are allowed by your host/firewall.
     - Check logs: Look for messages prefixed with “ACG” in your PHP error log.

== Frequently Asked Questions ==
= Do I need API keys? =
Yes. Provide a Gemini API key and an optional Pexels API key in the plugin settings.

= Can I auto-publish? =
Yes. Choose 'Publish' as the default post status.

= How are categories and tags assigned? =
Gemini returns categories and keywords; the plugin maps these to WordPress categories and tags. You can also force a category via the selection.

== Changelog ==
= 1.0.0 =
- Initial release with admin settings, on-demand generation, and GitHub Actions build.
