---
name: Lumina SaaS
colors:
  surface: '#faf8ff'
  surface-dim: '#d2d9f4'
  surface-bright: '#faf8ff'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f2f3ff'
  surface-container: '#eaedff'
  surface-container-high: '#e2e7ff'
  surface-container-highest: '#dae2fd'
  on-surface: '#131b2e'
  on-surface-variant: '#464554'
  inverse-surface: '#283044'
  inverse-on-surface: '#eef0ff'
  outline: '#767586'
  outline-variant: '#c7c4d7'
  surface-tint: '#494bd6'
  primary: '#4648d4'
  on-primary: '#ffffff'
  primary-container: '#6063ee'
  on-primary-container: '#fffbff'
  inverse-primary: '#c0c1ff'
  secondary: '#8127cf'
  on-secondary: '#ffffff'
  secondary-container: '#9c48ea'
  on-secondary-container: '#fffbff'
  tertiary: '#006577'
  on-tertiary: '#ffffff'
  tertiary-container: '#008096'
  on-tertiary-container: '#f9fdff'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#e1e0ff'
  primary-fixed-dim: '#c0c1ff'
  on-primary-fixed: '#07006c'
  on-primary-fixed-variant: '#2f2ebe'
  secondary-fixed: '#f0dbff'
  secondary-fixed-dim: '#ddb7ff'
  on-secondary-fixed: '#2c0051'
  on-secondary-fixed-variant: '#6900b3'
  tertiary-fixed: '#acedff'
  tertiary-fixed-dim: '#4cd7f6'
  on-tertiary-fixed: '#001f26'
  on-tertiary-fixed-variant: '#004e5c'
  background: '#faf8ff'
  on-background: '#131b2e'
  surface-variant: '#dae2fd'
typography:
  display-lg:
    fontFamily: Inter
    fontSize: 48px
    fontWeight: '700'
    lineHeight: 56px
    letterSpacing: -0.02em
  display-lg-mobile:
    fontFamily: Inter
    fontSize: 36px
    fontWeight: '700'
    lineHeight: 44px
    letterSpacing: -0.02em
  headline-md:
    fontFamily: Inter
    fontSize: 24px
    fontWeight: '600'
    lineHeight: 32px
    letterSpacing: -0.01em
  body-lg:
    fontFamily: Inter
    fontSize: 18px
    fontWeight: '400'
    lineHeight: 28px
  body-md:
    fontFamily: Inter
    fontSize: 16px
    fontWeight: '400'
    lineHeight: 24px
  body-sm:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  label-caps:
    fontFamily: JetBrains Mono
    fontSize: 12px
    fontWeight: '500'
    lineHeight: 16px
    letterSpacing: 0.05em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  base: 4px
  xs: 4px
  sm: 8px
  md: 16px
  lg: 24px
  xl: 40px
  container-max: 1280px
  gutter: 24px
---

## Brand & Style
The design system is engineered for a high-performance booking and scheduling platform, blending the precision of developer-centric tools like Linear with the approachability of Calendly. The brand personality is **sophisticated, efficient, and forward-thinking**.

The visual style is **Modern Corporate Minimalism** with **Light Glassmorphism**. It utilizes generous whitespace to reduce cognitive load during complex scheduling tasks. The interface should feel like a premium workspace, using subtle depth through semi-transparent layers and soft, energetic gradients that suggest movement and automation. The emotional response should be one of complete reliability and "high-tech" ease.

## Colors
The palette is anchored by **Electric Blue** (Primary) for core actions and **Purple** (Secondary) for secondary flows and brand accents. **Cyan** (Tertiary) is reserved for high-tech highlights, data visualizations, and "success" states.

- **Primary (Electric Blue):** Used for main CTAs, active states, and focus indicators.
- **Secondary (Purple):** Used for linear gradients and accenting scheduling intervals.
- **Tertiary (Cyan):** Used for status indicators and subtle glow effects in dark-themed sections.
- **Neutral (Dark Gray/Navy):** Primarily used for typography, heavy borders in dark mode, and deep backgrounds.

In light mode, surfaces use a mix of pure white and a very light cool gray to define hierarchy. In dark mode sections, use a deep slate (#0F172A) rather than pure black to maintain a premium feel.

## Typography
This design system utilizes **Inter** for its systematic, neutral, and highly readable qualities across all UI elements. It mirrors the aesthetic of modern productivity tools.

To inject a "high-tech" feel for metadata (like time-stamps, status labels, or ID numbers), **JetBrains Mono** is used sparingly for labels. Headlines should utilize tight letter-spacing and semi-bold/bold weights to create a strong visual anchor. Body copy maintains standard tracking for maximum legibility during long-form scheduling tasks.

## Layout & Spacing
The system follows a **12-column fluid grid** for dashboard views and a **centered fixed-width grid** (1200px) for marketing and landing pages. 

- **Desktop:** 24px gutters, 40px side margins.
- **Tablet:** 16px gutters, 24px side margins.
- **Mobile:** 16px gutters, 16px side margins. 

Spacing follows a 4px geometric scale. Vertical rhythm is driven by the `md` (16px) and `lg` (24px) units to ensure a clean, airy feel that prevents the scheduling interface from feeling cluttered.

## Elevation & Depth
Depth is created using **Tonal Layers** and **Light Glassmorphism**. 

- **Level 0 (Base):** Primary background color.
- **Level 1 (Cards):** White background with a 1px border (#E2E8F0) and a very soft, diffused shadow (0px 4px 12px rgba(0,0,0,0.03)).
- **Level 2 (Floating Modals/Popovers):** Semi-transparent white (opacity 80%) with a `backdrop-filter: blur(12px)`. Borders are slightly more pronounced.
- **Interactive Depth:** On hover, cards should lift slightly using a transition to a more pronounced shadow (0px 12px 24px rgba(0,0,0,0.06)).

Avoid heavy black shadows; instead, use shadows tinted with the primary blue or neutral slate to maintain a clean, "backlit" look.

## Shapes
The shape language is **Rounded**, reflecting a modern and approachable tool. 
- **Standard UI (Inputs, Buttons, Cards):** 8px (`0.5rem`) corner radius.
- **Large Containers (Sections, Hero Cards):** 16px (`1rem`) corner radius.
- **Badges/Chips:** Full pill-shape (`999px`) to distinguish them from interactive buttons.

This moderate rounding strikes a balance between the precision of a professional tool and the friendliness of a consumer app.

## Components

### Buttons & Inputs
- **Primary Button:** Solid Electric Blue with a subtle top-to-bottom gradient. Text is white.
- **Secondary Button:** Ghost style with a 1px slate border.
- **Input Fields:** 8px radius, white background, 1px light gray border. On focus, the border changes to Primary Blue with a soft 3px blue outer glow.

### Interactive Calendars
- **Day Cells:** Clean typography, no borders. Current day highlighted with a soft Primary Blue circle. 
- **Time Slots:** Use a "Hover Reveal" state where the slot highlights in a very faint Cyan or Blue.

### Status Badges
All badges use the `label-caps` typography and pill-shaped corners:
- **Confirmed:** Subtle Cyan background, Dark Cyan text.
- **Pending:** Subtle Yellow/Amber background, Dark Amber text.
- **Canceled:** Subtle Rose background, Dark Rose text.
- **Finished:** Subtle Light Gray background, Slate text.

### Navigation
- **Sidebar:** Minimalist, using icons and labels with 12px spacing. Active state uses a vertical "pill" indicator on the left and a subtle blue background tint for the entire row.

### Floating Mockups
For marketing sections, use "Glass" containers for scheduling UI snippets, layered with `z-index` to create physical depth, featuring subtle 2-second floating animations.