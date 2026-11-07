---
name: Clinical Adherence Intelligence
colors:
  surface: '#f7fafe'
  surface-dim: '#d7dade'
  surface-bright: '#f7fafe'
  surface-container-lowest: '#ffffff'
  surface-container-low: '#f1f4f8'
  surface-container: '#ebeef2'
  surface-container-high: '#e5e8ec'
  surface-container-highest: '#e0e3e7'
  on-surface: '#181c1f'
  on-surface-variant: '#43474d'
  inverse-surface: '#2d3134'
  inverse-on-surface: '#eef1f5'
  outline: '#74777e'
  outline-variant: '#c4c6ce'
  surface-tint: '#4a607d'
  primary: '#000f22'
  on-primary: '#ffffff'
  primary-container: '#0d253f'
  on-primary-container: '#778dac'
  inverse-primary: '#b2c8e9'
  secondary: '#266d00'
  on-secondary: '#ffffff'
  secondary-container: '#85fa51'
  on-secondary-container: '#287100'
  tertiary: '#1c0a00'
  on-tertiary: '#ffffff'
  tertiary-container: '#3b1c00'
  on-tertiary-container: '#d27200'
  error: '#ba1a1a'
  on-error: '#ffffff'
  error-container: '#ffdad6'
  on-error-container: '#93000a'
  primary-fixed: '#d3e4ff'
  primary-fixed-dim: '#b2c8e9'
  on-primary-fixed: '#031c36'
  on-primary-fixed-variant: '#334864'
  secondary-fixed: '#88fd54'
  secondary-fixed-dim: '#6de039'
  on-secondary-fixed: '#062100'
  on-secondary-fixed-variant: '#1a5200'
  tertiary-fixed: '#ffdcc3'
  tertiary-fixed-dim: '#ffb77d'
  on-tertiary-fixed: '#2f1500'
  on-tertiary-fixed-variant: '#6e3900'
  background: '#f7fafe'
  on-background: '#181c1f'
  surface-variant: '#e0e3e7'
typography:
  display-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 32px
    fontWeight: '700'
    lineHeight: 40px
    letterSpacing: -0.02em
  headline-lg:
    fontFamily: Plus Jakarta Sans
    fontSize: 24px
    fontWeight: '700'
    lineHeight: 32px
    letterSpacing: -0.015em
  headline-md:
    fontFamily: Plus Jakarta Sans
    fontSize: 20px
    fontWeight: '600'
    lineHeight: 28px
    letterSpacing: -0.01em
  headline-sm:
    fontFamily: Plus Jakarta Sans
    fontSize: 16px
    fontWeight: '600'
    lineHeight: 24px
  body-lg:
    fontFamily: Inter
    fontSize: 15px
    fontWeight: '400'
    lineHeight: 22px
  body-md:
    fontFamily: Inter
    fontSize: 14px
    fontWeight: '400'
    lineHeight: 20px
  body-sm:
    fontFamily: Inter
    fontSize: 12px
    fontWeight: '400'
    lineHeight: 18px
  label-md:
    fontFamily: Inter
    fontSize: 13px
    fontWeight: '600'
    lineHeight: 16px
    letterSpacing: 0.01em
  label-sm:
    fontFamily: Inter
    fontSize: 11px
    fontWeight: '600'
    lineHeight: 14px
    letterSpacing: 0.04em
  metric-stat:
    fontFamily: Plus Jakarta Sans
    fontSize: 40px
    fontWeight: '700'
    lineHeight: 44px
    letterSpacing: -0.03em
rounded:
  sm: 0.25rem
  DEFAULT: 0.5rem
  md: 0.75rem
  lg: 1rem
  xl: 1.5rem
  full: 9999px
spacing:
  gutter: 1.5rem
  margin: 2rem
  space-xs: 0.25rem
  space-sm: 0.5rem
  space-md: 1rem
  space-lg: 1.5rem
  space-xl: 2rem
---

## Brand & Style
The design system establishes a clinical-grade medical environment engineered for healthcare providers, clinical pharmacists, and trial monitors who require rapid triage and zero cognitive friction. The aesthetic embodies modern corporate clinical minimalism: authoritative, structured, and profoundly calm.

Visual weight relies on a deliberate balance between a deep, grounding primary navy shell and an expansive, soft slate-tinted canvas. High-priority clinical signals are prioritized over ambient decoration: every color burst carries strict triage semantic meaning. The interface must inspire precision, institutional trust, and relentless clarity across high-pressure hospital rounds and outpatient monitoring workflows.

## Colors
The color architecture divides into shell infrastructure, canvas background tiers, and a strict adherence triage hierarchy.

### Shell & Neutrals
- **Sidebar & Primary Shell:** `#0D253F` establishes authoritative anchoring.
- **Canvas Base:** `#F4F7FB` provides a soothing, low-glare surface that reduces eye fatigue across 12-hour shifts.
- **Surface Elevation Cards:** `#FFFFFF` creates crisp content isolation.
- **Muted Borders & Dividers:** `#E5EBF2` offers low-contrast structural boundaries without visual noise.
- **Typography Neutrals:** `#1F2937` (Primary Text), `#6B7280` (Muted/Secondary Labels), and `#9CA3AF` (De-emphasized Metadata).

### Clinical Triage Palette
The triaging rules are non-negotiable across every progress metric, badge, and alert:
- **Optimal Adherence (>= 80%):** `#52C41A` (Primary Green) with `#F6FFED` tint background and `#B7EB8F` border for status badges.
- **Moderate Adherence (50% - 79%):** `#FA8C16` (Warning Orange) paired with `#FFF7E6` surface and `#FFD591` border.
- **Critical Risk Adherence (< 50%):** `#F5222D` (Clinical Alert Red) paired with `#FFF1F0` surface and `#FFA39E` border.

## Typography
Typography marries the contemporary, legible structure of Plus Jakarta Sans for wayfinding headings with the analytical clarity of Inter for dense clinical tabular figures.

- **Tabular Figures:** Always apply `font-feature-settings: 'tnum' on, 'cv02' on` to numeric clinical readings, percentages, and dosing schedules to prevent column jitter when metrics update live.
- **De-identification Formatting:** Patient codes (e.g., `PAC-TGN-001`) use uppercase semi-bold styling with strict monospaced numeric properties to ensure rapid scanning during triage.
- **Hierarchy Protocol:** Clinical headers set context immediately; sub-metrics and patient micro-notes remain visually subordinate via reduced opacity (`#6B7280`) without dropping below 12px for accessibility conformance.

## Layout & Spacing
The layout relies on a fixed 260px navigational sidebar anchored to the left, driving an expansive fluid master-detail canvas.

- **Grid Mechanics:** The main viewport utilizes a 12-column responsive fluid grid with `1.5rem` (24px) gutters and a global canvas margin of `2rem` (32px).
- **Density Profiles:** Tables and clinical monitoring lists maintain a compact vertical row rhythm (48px–56px height) to maximize critical patient capacity above the fold. Detail cards utilize comfortable internal paddings (`1.5rem` / 24px) to separate multi-phase intervention logs and adherence bar charts.
- **Breakpoints:**
  - **Desktop (>= 1280px):** Permanent full navigation rail, dual-column diagnostic layout (65% data table/chart, 35% triage side panel).
  - **Tablet (768px - 1279px):** Collapsed 72px icon-only sidebar, stacked diagnostic metrics, horizontal scroll preserved for adherence tables.
  - **Mobile (< 768px):** Off-canvas drawer navigation, single-column triage cards replacing wide tabular views.

## Elevation & Depth
Depth is created through structured tonal layering paired with faint ambient shadows, avoiding heavy drops to preserve clinical cleanliness.

- **Layer 0 (Canvas Base):** `#F4F7FB` serves as the non-reflective ambient plane.
- **Layer 1 (Clinical Cards & Data Containers):** Pure `#FFFFFF` surfaces with a 1px border of `#E5EBF2` and an ultra-diffuse ambient shadow: `0 1px 3px rgba(13, 37, 63, 0.04), 0 4px 12px rgba(13, 37, 63, 0.03)`.
- **Layer 2 (Interactive Floating Flyouts & Dropdowns):** `#FFFFFF` paired with `0 10px 24px -4px rgba(13, 37, 63, 0.08), 0 2px 6px -1px rgba(13, 37, 63, 0.04)`.
- **Layer 3 (Modal Alerts & Emergency Overlays):** `#FFFFFF` bordered in `#D0DBE5` with `0 20px 32px -8px rgba(13, 37, 63, 0.16)`.
- **Navigation Shell:** Elevation in the `#0D253F` sidebar is achieved purely through tonal opacity fills (`rgba(255, 255, 255, 0.08)` for active tabs) rather than elevation shadows.

## Shapes
The system utilizes roundedness scale `2` (0.5rem base radii). This introduces a modern, human-centric aesthetic without sacrificing clinical order.

- **Cards & Data Tables:** Container corners are rounded to `0.75rem` (12px), creating distinct, friendly visual modules on top of the slate background.
- **Form Controls & Search Bars:** Text inputs, selector chips, and search bars use `0.5rem` (8px).
- **Status Pills & Triage Badges:** Triaging tags and adherence percentage pills use a fully rounded capsule geometry (`9999px`) to immediately differentiate categorical tags from clickable cards or inputs.

## Components

### Buttons
- **Primary Action (New Patient / Log Event):** Solid green `#52C41A` with white `#FFFFFF` text and subtle hover transition (`#49AF16`).
- **Sidebar Action (Add Quick Note):** Translucent or green-accented buttons embedded within the dark `#0D253F` rail.
- **Secondary Action:** White background, 1px `#D0DBE5` border, `#0D253F` text, hover state at `#F4F7FB`.
- **Icon Utility Actions:** Minimalist circular or 8px-rounded squares with low-contrast borders (`#E5EBF2`) and subtle hover tints.

### Chips & Triage Badges
- **Capsule Structure:** Height 24px, horizontal padding 10px, font weight semi-bold 12px.
- **Adherence Triaging Badges:**
  - **Good (>=80%):** `#F6FFED` background, `#52C41A` text, leading 6px circular dot indicator in `#52C41A`.
  - **Mejorable / Moderate (50-79%):** `#FFF7E6` background, `#FA8C16` text, dot in `#FA8C16`.
  - **Crítica / Risk (<50%):** `#FFF1F0` background, `#F5222D` text, dot in `#F5222D`.

### Adherence Progress Indicators
- **Linear Progress Bar:** 6px track height with a `#EDF2F7` neutral track. Active fill dynamically inherits strict triage color according to current adherence tier.
- **Micro Trend Indicators:** Arrow glyphs indicating trend direction paired with matching color tokens (`↗ Mejora` in `#52C41A`, `↘ Empeora` in `#F5222D`, `— Estable` in `#6B7280`).

### Clinical Data Tables
- **Header:** Height 44px, background transparent or tinted `#F8FAFD`, text uppercase 11px semi-bold `#6B7280`.
- **Rows:** 56px height, divided by `#F0F4F8` borders, hover background `#FAFCFE`.
- **Patient Identifier Cell:** High-contrast patient code (`PAC-TGN-XXX`) over muted pathology subtext (e.g., `DIABETES`).

### Detail Cards & Timeline Blocks
- **Metric Cards:** White background, subtle border, primary stat typography (`40px Plus Jakarta Sans`), accompanied by comparative triage subtext.
- **Intervention Timeline:** Chronological step markers connected by a 2px `#E5EBF2` vertical trace with clinical note snippets and automated event timestamps.