# Table Talker Recipe Agent — MVP

A WordPress plugin that generates structured English recipe drafts using the Gemini Developer API.

## Current MVP scope

- Stores the Gemini API key in the site's WordPress options table (never in source control).
- Calls Gemini through WordPress HTTP API.
- Requests a constrained JSON recipe structure.
- Saves generated content as a private AI Recipe Draft item with status draft.
- Does **not** publish public posts, generate images, schedule recipes, or create WP Recipe Maker records yet.

The WP Recipe Maker integration is deliberately gated. The site's extracted configuration says WPRM recipe records are private. Before creating native recipe cards, verify the exact installed WPRM version and the recipe metadata/API contract on the live site. Do not assume that inserting a generic wprm_recipe post is sufficient.

## Requirements

- WordPress with PHP 7.4+.
- Administrator access for initial configuration.
- WP Recipe Maker Free installed for the later integration milestone (not required for the Gemini draft-only test).
- A Gemini API key from Google AI Studio.

## Install

1. Download this repository branch or package the recipe-agent directory as a ZIP containing table-talker-recipe-agent.php at the ZIP root.
2. In WordPress, open **Plugins → Add New → Upload Plugin** and upload the ZIP.
3. Activate **Table Talker Recipe Agent**.
4. Open **Recipe Agent → Settings**.
5. Paste the Gemini API key, keep the default model initially, and save.
6. Select **Test Gemini connection**.
7. Open **Recipe Agent**, enter a test recipe topic, and generate one draft.
8. Review the saved item under **AI Recipe Drafts**.

## Gemini free-tier note

The Gemini API free tier has model-specific quotas and may change. Google currently states that content submitted through the free tier may be used to improve its products. Do not send private, customer, or confidential information through this integration. Check the current [Gemini API pricing and data-use terms](https://ai.google.dev/gemini-api/docs/pricing) before production use.

The default model is gemini-2.5-flash; availability may differ by project, region, or account. If Google changes model availability, update the model field in plugin settings to a model enabled for the key.

## Security

- Never commit API keys, WordPress Application Passwords, or hosting credentials.
- Use a dedicated WordPress administrator only for setup; use a lower-privilege publishing account for the future automation.
- Keep the repository private because the extracted website export contains operational configuration.
- Use HTTPS and keep WordPress, the theme, and plugins updated.

## Next milestones

1. Confirm Gemini connectivity on the live Hostinger WordPress installation.
2. Inspect the installed WPRM version and verify its supported recipe-creation path and field format.
3. Convert one generated JSON draft into a native WPRM recipe card attached to a normal WordPress post.
4. Match the site's article structure and theme design; then add licensed food-image sourcing.
5. Add duplicate checks, a queue, logs, retries, and Hostinger cron scheduling.
6. Start with a small daily batch and only increase toward 10/day after manual quality checks.

## Important

This MVP is a draft generator, not yet the complete autonomous publisher. Do not enable automatic publication until native WPRM cards, images, SEO metadata, and the front-end appearance have been verified on a test post.
