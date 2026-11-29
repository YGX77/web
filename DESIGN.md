---
name: Jad International Institute
description: Navy-and-gold Arabic learning platform; formal, calm and right-to-left.
colors:
  midnight-navy: "#06132b"
  ink-navy: "#091a37"
  surface-navy: "#0b1e3f"
  card-navy: "#0c2145"
  raised-navy: "#112b57"
  hairline: "#1a3563"
  hairline-strong: "#2a4a80"
  parchment-white: "#f3f5fa"
  mist: "#c6cfe0"
  slate-muted: "#8796b3"
  seal-gold: "#c9a25a"
  burnished-gold: "#b08a45"
  pale-gilt: "#e3c68a"
  gold-ink: "#1d1404"
  success: "#4ade80"
  warning: "#fbbf24"
  danger: "#f87171"
  info: "#60a5fa"
typography:
  display:
    fontFamily: "IBM Plex Sans Arabic, Plus Jakarta Sans, system-ui, Segoe UI, Tahoma, sans-serif"
    fontSize: "clamp(2.3rem, 5.4vw, 4.2rem)"
    fontWeight: 800
    lineHeight: 1.12
    letterSpacing: "-0.01em"
  headline:
    fontFamily: "IBM Plex Sans Arabic, Plus Jakarta Sans, system-ui, Segoe UI, Tahoma, sans-serif"
    fontSize: "clamp(1.6rem, 3vw, 2.2rem)"
    fontWeight: 700
    lineHeight: 1.3
  title:
    fontFamily: "IBM Plex Sans Arabic, Plus Jakarta Sans, system-ui, Segoe UI, Tahoma, sans-serif"
    fontSize: "clamp(1.25rem, 2.2vw, 1.6rem)"
    fontWeight: 700
    lineHeight: 1.3
  body:
    fontFamily: "IBM Plex Sans Arabic, Plus Jakarta Sans, system-ui, Segoe UI, Tahoma, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
    lineHeight: 1.7
  label:
    fontFamily: "IBM Plex Sans Arabic, Plus Jakarta Sans, system-ui, Segoe UI, Tahoma, sans-serif"
    fontSize: "0.8rem"
    fontWeight: 600
    letterSpacing: "0.04em"
  motto:
    fontFamily: "Playfair Display, Georgia, serif"
    fontSize: "0.72rem"
    fontWeight: 700
    letterSpacing: "0.22em"
rounded:
  sm: "10px"
  md: "14px"
  pill: "999px"
spacing:
  xs: "8px"
  sm: "12px"
  md: "16px"
  lg: "20px"
  xl: "32px"
  section: "48px"
components:
  button-primary:
    backgroundColor: "{colors.seal-gold}"
    textColor: "{colors.gold-ink}"
    rounded: "{rounded.sm}"
    padding: "10px 20px"
  button-primary-hover:
    backgroundColor: "{colors.pale-gilt}"
    textColor: "{colors.gold-ink}"
  button-outline:
    backgroundColor: "transparent"
    textColor: "{colors.parchment-white}"
    rounded: "{rounded.sm}"
    padding: "10px 20px"
  button-outline-hover:
    backgroundColor: "{colors.raised-navy}"
  card:
    backgroundColor: "{colors.card-navy}"
    rounded: "{rounded.md}"
    padding: "16px 18px"
  input:
    backgroundColor: "{colors.ink-navy}"
    textColor: "{colors.parchment-white}"
    rounded: "{rounded.sm}"
    padding: "10px 14px"
  tag:
    backgroundColor: "rgba(201, 162, 90, .14)"
    textColor: "{colors.pale-gilt}"
    rounded: "{rounded.pill}"
    padding: "1px 10px"
  nav-link-active:
    textColor: "{colors.parchment-white}"
  sidebar-link-active:
    backgroundColor: "rgba(201, 162, 90, .14)"
    textColor: "{colors.pale-gilt}"
    rounded: "8px"
---

# Design System: Jad International Institute

## Overview

**Creative North Star: "The Gilded Lecture Hall"**

A formal academy after dark. The whole platform (public site, learner area and admin panel) sits in deep navy rooms, and gold, taken straight from the institute's logo, marks only what matters: the main action, the active place, the institute's own name. The mood is prestigious and calm. Authority comes from restraint and order, not from volume.

Arabic is the native language of the system. Layout runs right to left, logical properties (`inset-inline`, `margin-inline`) carry direction, and the Arabic sans does the heavy lifting. A small Latin serif appears only as a ceremonial signature, for the English motto and institute subtitle, like the engraved line under a crest.

Density is moderate: generous section breathing room (48px) on public pages, tighter cards, tables and forms in the learner and admin areas, which share every token with the public site.

**Key Characteristics:**
- One dark theme everywhere (`color-scheme: dark`); there is no light mode.
- Navy tonal steps build structure; thin navy hairlines separate surfaces.
- Gold is scarce and purposeful: primary buttons, active navigation, eyebrows, the brand line.
- Flat at rest; surfaces lift only in response to hover.
- Right-to-left first, with direction-aware details (arrow glyphs flip for LTR).

## Colors

A deep navy field with a single warm gold voice and functional status colors.

### Primary
- **Seal Gold** (#c9a25a): the institute's gold, like the seal on a certificate. Primary buttons, active nav underline, links, eyebrows, focus rings, checkbox accents, progress fill, the brand motto.
- **Burnished Gold** (#b08a45): the darker end of the gold, used as the start of the progress-bar gradient.
- **Pale Gilt** (#e3c68a): hover state for primary buttons and links; text on gold-tinted chips and active sidebar items.
- **Gold Ink** (#1d1404): near-black brown for text sitting on gold.

### Neutral
- **Midnight Navy** (#06132b): page background, and the translucent sticky header.
- **Ink Navy** (#091a37): admin sidebar and form-field fill; one step above the page.
- **Surface Navy** (#0b1e3f): broad surface bands.
- **Card Navy** (#0c2145): cards, stats, tables, lesson panels.
- **Raised Navy** (#112b57): hover fills, inline code, progress track, neutral status pills.
- **Hairline** (#1a3563): default borders and dividers.
- **Hairline Strong** (#2a4a80): outline-button borders and hovered card borders.
- **Parchment White** (#f3f5fa): headings and primary text.
- **Mist** (#c6cfe0): secondary text, navigation links, lead paragraphs.
- **Slate Muted** (#8796b3): meta text, placeholders, help text.

### Status
Success (#4ade80), Warning (#fbbf24), Danger (#f87171) and Info (#60a5fa) appear as text on a 12% tint of the same hue, in status pills and alerts. Warning also colors rating stars.

### Named Rules
**The Seal Rule.** Gold marks one thing per view: the primary action, the active location or the brand. If two gold buttons compete on one screen, one of them should become an outline button.

**The Navy Ladder Rule.** Structure comes from stepping up the navy ladder (Midnight → Ink → Card → Raised) and from hairline borders, never from new hues.

## Typography

**Display Font:** IBM Plex Sans Arabic (with Plus Jakarta Sans, system-ui, Segoe UI, Tahoma)
**Body Font:** IBM Plex Sans Arabic (same stack)
**Ceremonial Font:** Playfair Display (with Georgia, serif), for Latin brand lines only

**Character:** a clear, modern Arabic sans carries every word people read; a classic high-contrast serif appears only in tiny, widely tracked uppercase Latin, like an engraved inscription.

### Hierarchy
- **Display** (800, clamp(2.3rem, 5.4vw, 4.2rem), 1.12): the home hero headline only.
- **Headline** (700, clamp(1.6rem, 3vw, 2.2rem), 1.3): page titles (h1).
- **Title** (700, clamp(1.25rem, 2.2vw, 1.6rem), 1.3): section titles (h2); h3 at 1.08rem, course-card titles at 1rem.
- **Body** (400, 1rem, 1.7): reading text; the tall line height suits Arabic letterforms. Lead paragraphs at 1.12rem in Mist, capped near 520px.
- **Label** (600, 0.8rem, 0.04em): eyebrows above section titles, in Seal Gold. Tags and pills use 600 at 0.75rem.
- **Motto** (Playfair 700, 0.62–0.72rem, 0.16–0.22em, uppercase): "KNOWLEDGE · PRACTICE · IMPACT" and the institute's Latin subtitle.

Note: Google Fonts loads IBM Plex Sans Arabic only at 400–700, so the 800 hero weight currently renders as 700.

### Named Rules
**The Inscription Rule.** Playfair Display is for short Latin brand lines only: never for Arabic, never for headings, never for body copy.

## Layout

- **Container:** centered, `min(1200px, 100% - 32px)`.
- **Rhythm:** section blocks 48px apart; page padding 32px top and 64px bottom; grid gaps 20px; inline groups 12px; stacked items 12px.
- **Grids:** auto-fill card grids (minimum column 250–255px), two-up grids with a 320px minimum, and stat tiles with a 180px minimum, all reflowing without breakpoints.
- **Home hero:** two columns (1.05fr text, 1fr illustration), collapsing on smaller screens.
- **Admin:** a 260px sticky sidebar plus a fluid main area with 24px/28px padding.
- **Header:** sticky, 68px tall, translucent Midnight Navy with a 12px backdrop blur.
- **Breakpoints:** 1024px, 900px (navigation collapses to a toggle) and 560px (compact brand, hidden subtitle). A print stylesheet strips chrome for certificates and receipts.

## Elevation & Depth

The system is flat until touched. Surfaces at rest are separated by navy tone steps and 1px hairlines; shadows appear only as a response to interaction or for genuinely floating elements.

### Shadow Vocabulary
- **Lift** (`box-shadow: 0 10px 30px rgba(0, 0, 0, .35)`): hovered course cards, together with a 3px rise.
- **Gold glow** (`box-shadow: 0 6px 20px rgba(201, 162, 90, .35)`): hovered primary buttons.
- **Focus halo** (`box-shadow: 0 0 0 3px rgba(201, 162, 90, .14)`): focused inputs, with the border turning Seal Gold.
- **Float** (`box-shadow: 0 6px 18px rgba(0, 0, 0, .35)`): the fixed WhatsApp button only.

### Named Rules
**The Flat-By-Default Rule.** Nothing casts a shadow at rest. A shadow is a reply to the pointer, the keyboard focus, or an element that truly floats above the page.

## Shapes

Gently rounded, never sharp and never bubbly. Cards, panels, tables and stats use 14px corners; buttons, inputs and alerts use 10px; sidebar links 8px; tags, badges, status pills and progress bars are full pills (999px). Borders are always 1px hairlines. Course thumbnails are cropped to a wide 16:8 frame inside the card's rounded clip.

## Components

Refined and restrained: quiet, precise controls, with gold reserved for the single main action.

### Buttons
- **Shape:** gently rounded (10px).
- **Primary:** Seal Gold fill with Gold Ink text, 600 weight at 0.93rem, 10px × 20px padding; large 13px × 26px; small 5px × 12px.
- **Hover / Focus:** fill brightens to Pale Gilt and gains the gold glow; 0.15s transitions on background, transform and shadow.
- **Outline / Ghost:** transparent with Parchment text and a Hairline Strong border; hover fills Raised Navy with no shadow.
- **Danger:** Danger red with dark red ink, lighter red on hover.

### Chips
- **Tag:** pill, 14% gold tint with Pale Gilt text, 0.75rem semibold.
- **Status pill:** pill on a 12% tint of its status hue (success, warning, danger), or Raised Navy with Mist text when neutral.
- **Badge:** small gold pill with Gold Ink numerals for counts.

### Cards / Containers
- **Corner Style:** 14px.
- **Background:** Card Navy.
- **Shadow Strategy:** none at rest; course cards take Lift and rise 3px on hover, and their border steps up to Hairline Strong.
- **Border:** 1px Hairline.
- **Internal Padding:** 16px × 18px.

### Inputs / Fields
- **Style:** Ink Navy fill, 1px Hairline border, 10px corners, 10px × 14px padding, 0.93rem text; placeholders in Slate Muted.
- **Focus:** the border turns Seal Gold, with a 3px soft gold halo; no browser outline.
- **Checkbox / radio:** native controls tinted with Seal Gold.
- **File input:** the selector button is a small Raised Navy chip.

### Navigation
- **Public header:** Mist links at 0.93rem; hover goes to Parchment; the active link is Parchment with a 2px Seal Gold underline sitting on the header's bottom edge. Collapses to a toggle below 900px.
- **Admin sidebar:** Ink Navy column; links are 8px-rounded rows; hover fills Raised Navy; the active row gets a gold tint with Pale Gilt semibold text.

### Course Card (signature)
A wide 16:8 thumbnail on top, then title, star rating (warning-yellow stars), and a meta row pinned to the bottom with the price pushed to the inline end. Lifts on hover.

### Progress Bar (signature)
A 7px pill track in Raised Navy, filled with a Burnished-to-Seal gold gradient: the learner's journey drawn in the institute's gold.

## Do's and Don'ts

### Do:
- **Do** keep every surface on the navy ladder: Midnight (#06132b) → Ink (#091a37) → Card (#0c2145) → Raised (#112b57).
- **Do** reserve Seal Gold (#c9a25a) for the primary action, the active location and brand marks.
- **Do** use logical properties (`margin-inline`, `inset-inline-start`) so every layout works right to left first.
- **Do** show status as text on a 12% tint of its hue, inside a pill.
- **Do** add shadow only on hover or focus (Lift, Gold glow, Focus halo).

### Don't:
- **Don't** introduce a light theme or new accent hues; the system is one dark navy theme with one gold voice.
- **Don't** set Arabic text, headings or body copy in Playfair Display.
- **Don't** give cards a shadow at rest.
- **Don't** use sharp corners or radii outside 8px, 10px, 14px and full pills.
- **Don't** hard-code left/right positioning that breaks when the direction is right to left.
