# Essential Checklist

WordPress shortcode plugin with a **Babylist-style editorial** hospital bag checklist page and an audio player widget.

Inspired by [Babylist's hospital bag guide](https://www.babylist.com/hello-baby/what-to-pack-in-your-hospital-bag).

**Shortcodes:**

- `[essential_checklist]` — full checklist page with audio widget
- `[essential_checklist_audio]` — audio player widget only

## Settings

Go to **Settings → Essential Checklist** to set:

- **Audio file URL** — MP3 for the player (Media Library picker supported)
- **Logo image URL** — logo on the left of the player
- **Listen label** — text above the waveform

If URLs are left blank, the plugin falls back to `assets/essential.mp3` and `assets/logo.webp`.

## Files

| File | Purpose |
|------|---------|
| `assets/html/hospital-checklist-content.html` | Article HTML — **edit this** |
| `assets/css/essential-checklist.css` | All page styles (typography, TOC, sections, lists) |
| `assets/essential.mp3` | Default audio for the player widget |
| `assets/logo.webp` | Logo shown on the left of the audio widget |

## Usage

```text
[essential_checklist]
[essential_checklist_audio]
```

Optional width:

```text
[essential_checklist max_width="100%"]
[essential_checklist_audio max_width="800px"]
```

Default max width is `1200px` — sidebar nav uses **1/4** of the width; article content uses **3/4**.

The audio widget is injected above **How To Organize Your Hospital Bags** (via `<!-- ECL_AUDIO_WIDGET -->` in the HTML file).

### Shortcode options

| Attribute | `[essential_checklist]` | `[essential_checklist_audio]` |
|-----------|-------------------------|-------------------------------|
| `audio_url` | Settings, or `assets/essential.mp3` | Same |
| `logo_url` | Settings, or `assets/logo.webp` | Same |
| `listen_label` | Settings, or `Listen Now` | Same |
| `max_width` | `1200px` | `1200px` |
| `show_audio` | `yes` | — |

## Page layout

- Hero title + deck subtitle
- Intro paragraphs
- **In This Article** table of contents with jump links
- H2 sections / H3 subsections
- Clean checklist lists with product links

## Updating content

Edit `assets/html/hospital-checklist-content.html` directly. Use semantic classes:

- `ecl-article`, `ecl-section`, `ecl-checklist`
- `ecl-checklist--links` for lists with Amazon/product links

Styles live in `assets/css/essential-checklist.css`.
