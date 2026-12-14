---
name: "Angel's Laundry – Langkaan 1"
description: "Laundry order tracking and sales for one shop, on the counter phone: every order hangs on a clothesline, pegged at its stage."
colors:
  sunlit-sky: "#eef7fd"
  white-sheet: "#ffffff"
  sheet-shade: "#f7fbfe"
  sky-tint: "#dff0fb"
  sky-tint-strong: "#cfe8f7"
  hairline: "#d8e6f1"
  quiet-rule: "#c9d7e2"
  ink: "#1b2a4a"
  ink-muted: "#536a80"
  logo-sky: "#40a5db"
  royal-line: "#1f4396"
  royal-pressed: "#17357a"
  navy: "#0f2a63"
  clothespin-orange: "#fd9b13"
  clothespin-pressed: "#f08c00"
  washer-gray: "#7e98a3"
  late: "#9a3412"
  late-tint: "#fde7d9"
  late-mark: "#c2410c"
  ready: "#166534"
  ready-tint: "#dcf5e3"
  ready-rule: "#b5e3c3"
  paid-tint: "#e7f6ec"
  owed: "#8a5300"
  owed-tint: "#fff1d6"
  owed-rule: "#e0b155"
  done: "#3d5560"
  done-tint: "#e9eff2"
  error: "#a4251b"
  error-tint: "#fdeceb"
  error-rule: "#f3c4bf"
  note-rule: "#bcdcf2"
typography:
  code:
    fontFamily: "Fredoka, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "3rem"
    fontWeight: 600
    lineHeight: 1
    fontFeature: "'tnum' 1"
  display:
    fontFamily: "Fredoka, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "1.875rem"
    fontWeight: 600
    lineHeight: 1.1
  headline:
    fontFamily: "Fredoka, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "1.75rem"
    fontWeight: 600
    lineHeight: 1.1
  title:
    fontFamily: "Fredoka, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "1.375rem"
    fontWeight: 600
    lineHeight: 1.1
  title-small:
    fontFamily: "Fredoka, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "1.125rem"
    fontWeight: 600
    lineHeight: 1.1
  count:
    fontFamily: "Fredoka, system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif"
    fontSize: "1.5rem"
    fontWeight: 600
    lineHeight: 1.1
    fontFeature: "'tnum' 1"
  money:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1.375rem"
    fontWeight: 600
    lineHeight: 1.2
    fontFeature: "'tnum' 1"
  body:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.9375rem"
    fontWeight: 400
    lineHeight: 1.45
  label:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.9375rem"
    fontWeight: 600
    lineHeight: 1.2
  input:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "1rem"
    fontWeight: 400
  meta:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.8125rem"
    fontWeight: 400
    lineHeight: 1.3
  caption:
    fontFamily: "system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif"
    fontSize: "0.75rem"
    fontWeight: 600
    lineHeight: 1.2
rounded:
  sm: "10px"
  field: "12px"
  md: "14px"
  lg: "16px"
  pill: "999px"
spacing:
  s1: "4px"
  s2: "8px"
  s3: "12px"
  s4: "16px"
  s5: "20px"
  s6: "24px"
  s8: "32px"
  s10: "40px"
  s12: "48px"
  gutter: "18px"
components:
  button-primary:
    backgroundColor: "{colors.clothespin-orange}"
    textColor: "{colors.navy}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "0 20px"
    height: "48px"
  button-primary-hover:
    backgroundColor: "{colors.clothespin-pressed}"
  button-secondary:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.royal-line}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "0 20px"
    height: "48px"
  button-secondary-hover:
    backgroundColor: "{colors.sky-tint}"
  button-danger:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.error}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "0 20px"
    height: "48px"
  button-danger-hover:
    backgroundColor: "{colors.error-tint}"
  button-quiet:
    backgroundColor: "transparent"
    textColor: "{colors.royal-line}"
    typography: "{typography.label}"
    rounded: "{rounded.md}"
    padding: "0 12px"
    height: "44px"
  button-quiet-hover:
    backgroundColor: "{colors.sky-tint}"
  input:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.ink}"
    typography: "{typography.input}"
    rounded: "{rounded.field}"
    padding: "0 16px"
    height: "48px"
  sheet:
    backgroundColor: "{colors.white-sheet}"
    rounded: "{rounded.lg}"
    padding: "16px"
  badge-in-progress:
    backgroundColor: "{colors.sky-tint}"
    textColor: "{colors.royal-line}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  badge-ready-for-pickup:
    backgroundColor: "{colors.ready-tint}"
    textColor: "{colors.ready}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  badge-paid:
    backgroundColor: "{colors.paid-tint}"
    textColor: "{colors.ready}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  badge-unpaid:
    backgroundColor: "{colors.owed-tint}"
    textColor: "{colors.owed}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  badge-not-set:
    backgroundColor: "{colors.owed-tint}"
    textColor: "{colors.owed}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  badge-active:
    backgroundColor: "{colors.ready-tint}"
    textColor: "{colors.ready}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  badge-locked:
    backgroundColor: "{colors.late-tint}"
    textColor: "{colors.late}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  badge-unclaimed:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.owed}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  badge-overdue:
    backgroundColor: "{colors.late-tint}"
    textColor: "{colors.late}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  badge-quiet:
    backgroundColor: "{colors.done-tint}"
    textColor: "{colors.done}"
    typography: "{typography.caption}"
    rounded: "{rounded.pill}"
    padding: "2px 9px"
  alert-note:
    backgroundColor: "{colors.sky-tint}"
    textColor: "{colors.navy}"
    rounded: "{rounded.field}"
    padding: "12px 16px"
  alert-error:
    backgroundColor: "{colors.error-tint}"
    textColor: "{colors.error}"
    rounded: "{rounded.field}"
    padding: "12px 16px"
  alert-success:
    backgroundColor: "{colors.ready-tint}"
    textColor: "{colors.ready}"
    rounded: "{rounded.field}"
    padding: "12px 16px"
  count-tile:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.royal-line}"
    typography: "{typography.count}"
    rounded: "{rounded.md}"
    padding: "8px 12px"
  count-tile-money:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.ink}"
    typography: "{typography.money}"
    rounded: "{rounded.md}"
    padding: "12px"
  count-tile-net:
    backgroundColor: "{colors.sky-tint}"
    textColor: "{colors.ink}"
    typography: "{typography.money}"
    rounded: "{rounded.md}"
    padding: "12px"
  chip:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.royal-line}"
    typography: "{typography.meta}"
    rounded: "{rounded.pill}"
    padding: "0 16px"
    height: "44px"
  chip-pressed:
    backgroundColor: "{colors.sky-tint}"
    textColor: "{colors.navy}"
  pickup-note:
    backgroundColor: "{colors.ready-tint}"
    textColor: "{colors.ready}"
    typography: "{typography.meta}"
    rounded: "{rounded.field}"
    padding: "8px 12px"
  chart-bar:
    backgroundColor: "{colors.logo-sky}"
    rounded: "4px"
    width: "24px"
  tabbar:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.ink-muted}"
    typography: "{typography.caption}"
    height: "68px"
  tab-current:
    textColor: "{colors.royal-line}"
  stepper:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.royal-line}"
    typography: "{typography.input}"
    rounded: "{rounded.field}"
    height: "48px"
  fold-out:
    backgroundColor: "{colors.sky-tint}"
    textColor: "{colors.navy}"
    rounded: "{rounded.field}"
    padding: "16px"
  receipt:
    backgroundColor: "{colors.white-sheet}"
    textColor: "{colors.ink}"
    rounded: "{rounded.lg}"
    padding: "24px 20px"
  receipt-code:
    textColor: "{colors.royal-line}"
    typography: "{typography.code}"
---

# Design System: Angel's Laundry – Langkaan 1

## Overview

**Creative North Star: "Sampayan, the backyard clothesline"**

Every Filipino home hangs its wash on a line in the sun, and everyone knows how to read one at a glance: what is still wet, what is ready to bring in, what is gone. This system borrows that reading. Each order hangs on a short clothesline, pegged at its stage (In Progress, Ready for Pickup, Claimed), and the peg's place along the line is the time used against the promised ready time. The world is a sunlit sky, white sheets and a plastic clothespin; its colors come straight from the shop's logo.

The surfaces are working screens first. The primary user is a staff member at the counter holding one shared phone between loads, under daylight and fluorescent light, so the page is light, the controls are thumb-sized and the hierarchy is decided by scale: big rounded titles and numbers against small, plain labels. The owner reads the same record on a laptop with a sidebar; customers check their laundry on their own phones. Brand lives in precise details (the rounded display face, the orange peg, the soft blue shadow), never in decoration. The one exception is the shop's own front, which greets customers at the top of the sign-in page on a phone (our choice, 2026-12-10).

It refuses the category default: a gray point-of-sale table of rows with colored pills, and the dashboard of identical KPI cards.

**Key Characteristics:**
- A sunlit-sky ground under white sheets with a soft blue shadow.
- Royal blue carries structure (titles, codes, links, the line); clothespin orange marks one thing per screen.
- Fredoka 600 for titles, codes and counts; the phone's own font for everything a person reads to act.
- Status and payment are always words in tinted badges.
- Thumb-sized controls (48 px main, 44 px minimum) and a fixed tab bar for staff.
- State changes snap in short steps; nothing floats or bounces.

## Colors

A restrained, light palette: tinted blues for ground and structure, one warm accent, and a small set of state tints that always sit behind words.

### Primary
- **Royal Line** (royal-line): page titles, headings, order codes, links, the clothesline itself and every focus ring. Links deepen to **Royal Pressed** (royal-pressed) on hover.
- **Navy** (navy): text on orange and on the note tint, where it reads at 6:1 or better.

### Secondary
- **Clothespin Orange** (clothespin-orange): the one main action on a screen (filled button), the peg on the line and the marker under the current tab. **Clothespin Pressed** (clothespin-pressed) is its hover.

### Tertiary
- **Logo Sky** (logo-sky) is the logo's own sky blue. It never appears as text. Solid, it fills only the bars of the owner's weekly chart, a mark whose numbers are always written beside it; otherwise it lives only as **Sky Tint** (sky-tint: current nav item, In Progress badge, note alerts, secondary-button hover, an open price-list line with its Edit panel, the panel a ticked option opens on Order Entry, and the first e-receipt's account line and account block) and **Sky Tint Strong** (sky-tint-strong: text selection), with **Note Rule** (note-rule) as the note alert's border.

### Neutral
- **Sunlit Sky** (sunlit-sky): the page ground everywhere, and the browser's theme color.
- **White Sheet** (white-sheet): cards, sign-in forms, tables, the tab bar, the owner sidebar, fields.
- **Sheet Shade** (sheet-shade): table heads, row hover and disabled fields.
- **Ink** (ink): body text. **Ink Muted** (ink-muted): hints, meta, the clock, inactive tabs; 4.5:1 or better on both the sky and white.
- **Hairline** (hairline) for dividers and tile borders; **Quiet Rule** (quiet-rule) for the rules nobody needs to find: the e-receipt's dashed rules, the chart's baseline, the line's Claimed post and scrollbars; **Washer Gray** (washer-gray) for field borders (3:1 on white, so a box's edge shows in daylight), the line's start post and quiet nav icons; a field's border turns **Ink Muted** on hover.

### States
Each state is a text color on its own tint: **Late** on Late Tint (Overdue, Running late, how late an overdue order is ("5 h late"), an order ready past 30 days ("36 days"), and Locked until… on a staff account after five wrong passwords; **Late Mark** for a late count), **Ready** on Ready Tint (Ready for Pickup, Active on a staff account, and success messages with a **Ready Rule** border; Paid uses Paid Tint; Ready text alone marks a returning customer on Order Entry and a payment that adds up exactly), **Owed** on Owed Tint (Unpaid, and Not set for an item with no price yet; Unclaimed is Owed text on white with an Owed Rule ring), **Done** on Done Tint (Claimed, Cancelled, Voided, Refunded, Corrected, Entered late, Deactivated, and Not set on a deactivated item), **Error** on Error Tint with an Error Rule border.

### Named Rules
**The One Peg Rule.** Clothespin orange marks one thing per screen: the main action. The peg on the line and the current tab's marker are the only other places it appears. A second orange button means one of them is not the main action.

**The Words First Rule.** A status or payment is always written in a badge. Color only helps the eye; it never carries the meaning alone.

**The Quiet Sky Rule.** The logo's sky blue is never text. It appears as the two sky tints, and solid only as the weekly chart's bars, with the chart's numbers in a table beside them.

## Typography

**Display Font:** Fredoka 600, self-hosted as two small woff2 subsets (latin and latin-ext), with the system UI font as fallback.
**Body Font:** the phone's own UI font (system-ui, -apple-system, Segoe UI, Roboto, Helvetica Neue, Arial).

**Character:** Fredoka's rounded letters echo the logo and give titles, codes and counts a friendly, readable weight across the counter; the system face does all the working text and stays fast on mobile data.

### Hierarchy
- **Code** (Fredoka 600, 3rem, 1, tabular): the order code on the e-receipt, read across the counter and copied onto the basket slip.
- **Display** (Fredoka 600, 1.875rem, 1.1): the sign-in pages' headings ("Check my laundry", "Sign in"); order codes on order cards.
- **Headline** (Fredoka 600, 1.75rem, 1.1): page titles, in the staff top bar or in the page head for the owner and customers.
- **Title** (Fredoka 600, 1.375rem, 1.1): section and empty-state headings.
- **Title small** (Fredoka 600, 1.125rem, 1.1): the shop's name in the bars, card titles.
- **Count** (Fredoka 600, 1.5rem, 1.1, tabular): numbers in count tiles.
- **Money** (system 600, 1.375rem, 1.2, tabular): the amount in a money tile on the reports and the dashboard, and the total on Order Entry.
- **Body** (system 400, 0.9375rem, 1.45): running text; empty-state copy is kept near 32ch.
- **Label** (system 600, 0.9375rem): field labels and buttons.
- **Input** (system 400, 1rem): text inside fields, so phones don't zoom in on focus.
- **Meta** (system 400, 0.8125rem, 1.3): hints, the clock, table heads (600).
- **Caption** (system 600, 0.75rem): badges, tab labels (400 until current), count-tile labels and the line's stop labels (400).

### Named Rules
**The Two Voices Rule.** Fredoka speaks only for titles, order codes and counts. Labels, buttons, money and body text are always the system face.

**The Two Weights Rule.** Only 400 and 600. Hierarchy comes from size, not from more weights.

**The Honest Numbers Rule.** Money and counts use tabular figures (the money class, tables, count tiles, the clock) so columns and changing numbers never jitter.

## Layout

Phone first, designed at 390 x 844. Pages sit in one centered column with 18px side gutters: 40rem wide for staff and customer pages, 26rem for the two sign-in pages. On a phone, or a tablet held upright, the customer sign-in page starts under the shop's front (Sign-in Photo); a laptop gets the plain page. At 64rem and wider the owner gets a 16rem white sidebar beside a content column up to 72rem (52rem on the owner's list-and-form pages, the price list, the staff account and the order history, so a price sits near its name). The column sits centered in the space beside the sidebar, so leftover width on a wide screen splits evenly on both sides instead of piling up on the right; below 64rem the sidebar folds into a Menu in the top bar.

The staff top bar sits on the sky (no bar color): the logo badge (40px) or a back arrow, the page title, the clock (date over time) and a Sign out button with its word under the icon, 8px apart, so a title like "Self-service" stays on one line on a 390px phone beside the widest clock ("Mon, May 28"). The staff tab bar is fixed to the bottom, 68px plus the phone's safe area, and the page reserves that space. Navigation lists only pages that exist.

Order Entry runs top to bottom in the order the talk at the counter goes: Customer, Services, Extras, the total, Ready time and payment, then Save order. Each group is a white sheet under its title, 24px apart. The e-receipt is one white sheet as wide as the page's column, like every other sheet, so on a laptop it lines up under the page's title (since 2026-12-10; it was at most 28rem wide and centered, and stood off the title's edge).

The staff home runs top to bottom: the search, New order beside Self-service sale, what is still owed, then four tabs with their counts (In Progress, Ready for Pickup, Overdue and Unclaimed; since 2026-12-10) and under them the open tab's orders, one order card per order, 12px apart. The page opens on In Progress. A search shows what it found in the list's place, under "Search results" with Show all, and opens no tab; Show all and emptying the box go back to In Progress. Order details stack the head sheet, what to do next, then the record (Status, Items and changes, Payments), 24px apart.

The order history (the staff's History tab, the owner's Order history) runs: the search and the day, two tabs with their counts 12px under it (Orders and Self-service sales; since 2026-12-10), then the open tab's list, 30 history cards to a page, 12px apart, and the pages under them. The page opens on Orders.

The customer's home runs: the greeting and their account, then Active orders and Order history, 32px apart. The staff Customers page runs: the search, the customer's sheet 16px under it, then their orders not yet claimed.

The daily and weekly reports run: the day (or week) between its arrows, with the picker for another; six tiles; then the tables that back them, 32px apart, each scrolling sideways in its own frame on a phone so the page never widens. On a phone the day and its arrows sit centered over the picker; on the owner's laptop they sit at the left and the picker at the right end of the same row, and the six tiles share one row. The owner's dashboard runs: Today, This week and the last corrections, 32px apart, each headed by its title with a quiet link to its report at the right end. On the laptop the weekly chart and its numbers table share a row, 3 to 2 and one height, and the corrections run full width under them, so no column is left with empty space below it.

Spacing runs in 4px steps (4, 8, 12, 16, 20, 24, 32, 40, 48), tight inside groups and generous between them; a field is label, control and hint 6px apart, fields stack 16px apart.

### Named Rules
**The Thumb Rule.** Every control is at least 44px tall; main actions and fields are 48px.

## Elevation & Depth

Depth is sunlight on sheets. White sheets (cards, sign-in forms, tables) cast one soft shadow, offset downward and tinted royal blue, so they read as lifted off the sky. The open owner menu lifts further. Count tiles and fields stay flat on hairlines. The logo badge carries its own small drop shadow that follows its round shape.

### Shadow Vocabulary
- **Sheet** (`box-shadow: 0 1px 0 rgb(31 67 150 / 0.06), 0 8px 18px -12px rgb(31 67 150 / 0.45)`): every white sheet at rest.
- **Lift** (`box-shadow: 0 0 0 1px #d8e6f1, 0 2px 0 rgb(31 67 150 / 0.05), 0 14px 32px -14px rgb(31 67 150 / 0.5)`): the open menu panel.
- **Badge** (`filter: drop-shadow(0 2px 5px rgb(31 67 150 / 0.22))`, larger on the sign-in pages): the logo.

### Named Rules
**The Sunlit Sheet Rule.** Only white sheets and the logo badge cast a shadow, always soft and offset downward. Rings drawn with box-shadow (the secondary button's border, a field's focus halo) are edges, not depth. Nothing gets a hard offset shadow or a decorative glow, and tiles that sit flat stay flat.

## Shapes

Soft and round, like plastic pegs and folded sheets: 14px corners on buttons and count tiles, 12px on fields, alerts and nav items, 16px on sheets, tables and the menu panel, 10px on the back link and the skip link, full pills for badges, the current tab's marker, the search box and the peg, and circles for the search button and the shop's contact icons. Borders are hairlines (1px) or field borders (1.5px washer gray); emphasis comes from a full border or a tint, never a stripe down one side. The clothesline is the one curve: a rope sagging between two round posts.

## Components

### Buttons
- **Shape:** gently rounded (14px), 48px tall, label in the system face at 600.
- **Primary:** clothespin orange with navy text; one per screen.
- **Secondary:** white with royal text and a 1.5px royal inset border; sky tint on hover.
- **Danger:** white with error text and border; error tint on hover.
- **Quiet:** no fill, royal text, 44px; sky tint on hover. Used in bars and menus.
- **Hover / Focus / Active:** colors change in 90ms; a press drops the button 1px and lets go a step later. Focus is a 3px royal ring 2px outside the button.
- **Busy and disabled:** once a form is sent (data-once), its submit button is disabled but stays readable, with a small turning ring beside the label; other disabled buttons fade to 55%.
- **Placement:** a form's one button sits at the right end, under its last box; where Save changes and Deactivate share a panel, Save leads at the left and Deactivate sits apart at the right. A long staff form on the phone (Order Entry) ends with its one button full width, like the sign-in pages.

### Badges
- **Style:** a pill of caption text on its state tint (see Colors, States). Built with badge('Label'); the class follows the words.
- **Price list:** Not set marks an item with no price yet; Deactivated marks an item that no longer shows in Order Entry. On a deactivated item's line everything goes quiet: Not set turns Done gray and its button ink muted, so a retired item never reads as work to do.
- **Staff account:** Active, Deactivated, or Locked until 3:40 PM after five wrong passwords; the lock always says when it ends.
- **Payment:** Paid, Unpaid or Refunded, the same words on every page and e-receipt, as the SRS says. A ready order's pickup note says what is left to pay.

### Cards / Containers
- **Corner Style:** 16px.
- **Background:** white sheet on the sky.
- **Shadow Strategy:** the Sheet shadow (Elevation & Depth).
- **Internal Padding:** 16px; sign-in forms 20px by 16px.
- **Never** a card inside a card.
- **Tables:** a white sheet with hairlines, Sheet Shade heads in Meta at 600. A table wider than a phone scrolls sideways in its own frame, never widening the page, and a soft royal shadow (12px) at the frame's edge says more of it lies that way; it fades once that end is reached, so a table that fits shows none. Put the columns a person checks first at the left: on the reports, the money before the OR. On a report the first column (the order or the day) stays in view while the rest scrolls, with a hairline at its right edge on a phone; its link fills the cell, at least 44px tall, and only the code is underlined, the time under it (beside it on the laptop) plain.

### Inputs / Fields
- **Style:** white, 1.5px washer-gray border, 12px corners, 48px tall, 16px text; the label (600) sits above, the hint (meta, ink muted) below.
- **Hover:** border turns ink muted.
- **Focus:** border turns royal with a royal edge and a soft royal halo; the caret is royal.
- **Error / Disabled:** an invalid field gets an error border; disabled fields go sheet shade with muted text.
- **Checks:** a checkbox with its words sits in a 44px row; checkboxes and radios are royal.
- **Date and time:** the picker button inside the box is the calendar line icon in royal, with a sky tint on hover, in place of the browser's black one (Chrome, Edge and Safari; Firefox draws its own).
- **With its own button** (a staff password reset): the button sits beside the box on wider screens and under the hint on a phone, so a message always sits right under its box.
- **Messages:** a refused form keeps what was typed, marks the box and shows its message in an error alert right under it.

### Search
- **Style:** one white pill, 48px tall, with a 1.5px washer-gray border; the words start 20px in, and a 44px round search button in royal sits at its right end (sky tint on hover). The pill takes the field's hover border and focus halo; a refused search turns its border error red.
- **Behavior:** it reads a name, a contact number or an order code (since 2026-12-10), on the phone's letter keyboard; a code may still be typed as digits ("082" is 08-02). The placeholder is the short "Name, number or code", so it fits a 320px phone; the hidden label says it in full. A refused search shows its message in an error alert right under the pill and keeps what was typed. Emptying the box after a search goes back to the list, as Show all does (since 2026-12-10; on Orders, to its In Progress tab): after a pause of 0.4 seconds, so another name can be typed straight away, and with the box focused again. Order history keeps its tab and its day. Before a search, emptying the box does nothing.
- **Order history:** the same pill, then "Dropped off on" ("Sold on" on the Self-service sales tab) with a date box and a Show button: the label sits above on a phone and beside the box on wider screens, and either button sends both, with the open tab. A day keeps the open tab; a name, number or code finds orders only, so it opens none. On the owner's laptop the pill and the day share one row, each message under its own box.

### Alerts
- **Style:** a full 1px border and a tint, 12px corners, with a leading line icon in the text color: note (sky tint, navy), error (error tint), success (ready tint). The flash after a saved action is a success alert; the owner's dashboard shows a note while an active item has no price.
- **Sign-in pages:** a refusal is an error alert between the heading and the form ("Wrong account number or PIN.", never which of the two; "Too many wrong tries. Try again after 9:15 AM." after five), and signing out lands on the same page with "You're signed out." as a success alert. The account number stays typed; the PIN or password never does.

### Dialog
- **Style:** a white sheet with 16px corners and the Lift shadow, up to 22rem wide, centered over the page dimmed with navy at 45%. A Title heading in Fredoka royal, one line of body text in ink, then the answers stacked full width: the safe one first as Secondary, the one that loses work under it as Danger. It opens without motion.
- **Use:** only to stop an action that would lose work. Today that is leaving Order Entry or the self-service sale with something entered. The day the ready time starts on is the page's own pick, not an entry, so a form left untouched never asks (since 2026-12-10): "Leave this order?" (or "Leave this sale?"), "It isn't saved yet. If you leave, what you entered is lost.", then Keep editing and Leave without saving. Keep editing has the focus, and Escape keeps editing too. Closing or reloading the tab gets the browser's own question instead, which iPhones skip. The one other use is a step that can't be undone: Mark Unclaimed asks "Mark 30-01 Unclaimed?", "It can't be changed back. The order can still be released.", then Not now and Mark Unclaimed. Not now has the focus; it and Escape leave the order as it was and put the focus back on the button.

### Navigation
- **Staff tab bar:** white, top hairline, icon over a 12px label; inactive tabs ink muted, the current tab royal at 600 with an 18 by 4px orange pill marker under it.
- **Owner sidebar:** white panel with the logo, the shop's name and "Langkaan 1 · Owner"; nav items are 44px rows with 20px icons; the current item is sky tint with royal text at 600. The user and Sign out sit at the foot.
- **Owner phone menu:** a Menu button in the top bar opens the same links in a lifted white panel; it closes on Escape or a tap outside.
- **Order tabs (Orders, the owner's Not yet claimed):** the count tiles over the list are its tabs, one per group, each its own link; see Count Tile.
- **Back:** staff pages swap the logo for a back arrow; other layouts show a "Back" link above the page head. An order's details go back to the Orders tab staff last opened (In Progress in a new session); the Orders item and the logo always open In Progress. Details opened from Order history go back to it as it was shown, its tab, day and page, with History lit, also after its e-receipt or a correction ("Back to Order history"; since 2026-12-10); the owner's other details go back to the dashboard.
- **Customer top bar:** the logo badge and "My laundry" at the left, Sign out at the right; under it the page head greets the customer by name ("Hi, Lito Cruz"). A customer stays signed in for 30 days from their last visit, so the landing page sends them straight here.

### Count Tile
- **Style:** a flat white tile with a hairline border and 14px corners: a Fredoka count over a caption label; a late count turns late mark.
- **The order tabs (staff home, the owner's Not yet claimed):** since 2026-12-10, the four tiles are the list's tabs, four across, 8px apart (4px apart and 4px inside on a 320px phone, so "Unclaimed" stays inside its tile), in this order: In Progress, Ready for Pickup, Overdue (its count late mark only above 0) and Unclaimed. Each is a link to its own tab (`staff/?show=overdue`; In Progress is the page itself), even with 0 orders, ringed in the note rule on hover. The open tab is outlined in royal (the border and a 1px ring, so nothing moves), its label royal at 600, with the tab bar's 18 by 4px orange marker 6px under it; screen readers hear it as the current page. Overdue counts orders In Progress counts too. Labels wrap to two or three lines. Over the tabs, in ink muted: "Still owed ₱5,740.00 on 15 orders" (or "Nothing still owed.").
- **The history tabs (Order history, staff and owner):** since 2026-12-10, two of the same tiles, two across, Orders and Self-service sales, each a link to its tab (`orders/?show=self-service`; Orders is the page itself) that keeps the day picked, the open one marked as above. With a day picked they count that day.
- **Money tiles (the reports and the dashboard):** 8px apart and 12px inside, each label on its own line: 13px on a phone, where the tiles are small, and caption size (12px) from 40rem. An amount is Money (the system face at 600, in ink), since money is never Fredoka; a count stays Fredoka royal, with its breakdown under its label, a line each ("4 full service", "0 self-service"; "worth ₱1,000.00"). Cash and GCash are drawer figures: each is what is left after its own refunds, and on a day with refunds its label has "₱1,635.00 in" and "₱220.00 refunded" under it, a line each. Net collected, the day's answer, is always there and is the one tile on Sky Tint, across a phone's row. On the reports the tiles run two across on a phone, three then two from 40rem, and five in one row on the owner's laptop.

### Empty State
- **Style:** centered, a Title heading, body text in ink muted near 32ch in balanced lines, and the next action when there is one. It says what goes here and what happens next, in the shop's words. Where a refusal has somewhere better to send staff (Edit's and Correct's "nothing to do" pages), that page's button sits in orange over "Back to the order", both full width in an 18rem column, as in the leave dialog.

### Stepper
- **Style:** − / count / + in one 48px box with a field's border and 12px corners. The two buttons are 44px wide with royal line icons and a sky tint on hover. The count is 16px tabular figures: muted at 0, ink at 600 once counted.
- **Behavior:** − turns off at 0 and + at 99, and the count can also be typed. The whole box takes the field's focus ring. An item with no price yet reads "Price not set" and its stepper is off; an item priced ₱0 reads "Included".

### Counted Line (Order Entry)
- **Style:** the item's name over its price, with the stepper beside both and hairlines between lines. Once counted, the name turns royal and the line's amount follows the price after a dot ("₱200.00 each · ₱400.00"); the stepper holds the right edge.
- **Inclusions:** a service then says what it includes, from the shop's rate board ("38 mins wash · 40 mins dry · fold · max 8 kg"): a third line in muted small text that runs under the stepper too, so it fits on one row on a 390px phone. On a narrower screen it wraps only after a dot, each part whole. New order's Services heading carries the board's note, "Full service includes detergent, fabcon and plastic.", in muted small text 4px under it. The order total sits under the sheets in tabular figures, and once something is counted it rides on the button too: "Save order · ₱400.00" ("Save sale · ₱185.00"). While the lines are counted it is held in view on the sky just above the tab bar, edge to edge on a phone, with a hairline on its top edge where the lines slide under it; once the page scrolls past, it settles in its place. A box the page scrolls to stays clear of it and of the tab bar.
- **Deductions:** an extra priced below ₱0 takes money off a load: Own detergent and Own fabcon, for a customer who brings their own. Its price reads "less ₱15.00 a load" and, once counted, its amount follows after a true minus ("less ₱15.00 a load · −₱30.00"). Its + stops at the order's loads, the sum of its service lines, and taking a load off brings it down with them. On the receipt the line reads "less ₱15.00 each" with "−₱30.00" in the Amount column; on the owner's price list the price reads "−₱15.00", and the edit box takes a typed minus.

### Lookup Line (Order Entry)
- **Style:** the line under the contact number. It starts as the hint "11 digits, starting with 09.". At the 11th digit it reads "Checking the number…", then gives the answer at body size and 600, with a leading line icon:
  - in Ready green with a check: "Returning customer: Ana Reyes · account ABCD-EFGH", with "2 orders not yet claimed." under it in ink;
  - in royal with a plus: "New customer — enter their name.";
  - in Error with a cross: the problem.
- **Behavior:** the name box shows only for a new customer, or when the number couldn't be checked. New order opened from a search that found nothing starts with that number typed in, so the line answers at once.
- **Basket code (Release):** the same line under the code box. It starts as the hint "Like 2907 or 29-07.", turns Ready green with a check ("Matches order 29-07.") as soon as the code is this order's, and once staff leave the box with another code, Error with a cross naming both: "You typed 08-12, but this order is 09-02. Check the code on the basket slip." (it can't know whether that is a typo or another order's basket). The form can't be sent until it matches.

### Ready-time Field (New order, order details)
- **Style:** "Promised ready time" at 600, then the day as two radio pills, Today and Tomorrow, 8px apart: 44px white pills with a 1.5px note-rule border and royal text at 600 (13px), each keeping its radio dot, sky tint on hover. The chosen one takes the sky tint, a royal border and navy text; on a fold-out panel's tint it lifts to white instead. Under them a select of the times in shop hours: "No time" (on the order's details "Pick a time"), then every half hour from 7:00 AM to 6:30 PM, then 6:50 PM, 10 minutes before closing. The hint, and any refusal, under the select.
- **Behavior:** it starts on Today with No time, and on Tomorrow from 6:50 PM on. On the order's details ("Change the ready time") "Current promise: Dec 11, 2026, 6:50 PM" sits above it, and it starts on that promise when the list can show it. There Save ready time needs a time, and Clear, a quiet button after it shown while there is a promise, removes the promise (since 2026-12-10: a Save with only the day picked used to clear a promise overdue since an earlier day, unseen). The server takes only Today or Tomorrow and a time on the list, refusing anything else with "Pick the ready time from the list.", and still refuses a time before drop-off. Plain form controls: nothing needs JavaScript.

### Fold-out Panel
- **Style:** a ticked option ("Paid now", "Taken on paper during an outage") opens its boxes right under it, on the sky tint inside the same sheet, with 12px corners and 16px padding. Unticked, the boxes hide and aren't sent.
- **Paid now:** New order's payment opens here, the Payment Section below on the tint.

### Payment Section (New order, the self-service sale, Record payment, Release, Correct or void)
- **Style:** the OR number box, then "Paid by" at 600 over three radio pills, Cash, GCash and Cash + GCash: the Ready-time Field's pills, 8px apart, each keeping its radio dot. None is picked at first, so a GCash payment can't go through as cash by mistake. On a 390px phone Cash + GCash wraps under the other two; from a tablet up the three share one row.
- **Behavior (since 2026-12-10):** Cash or GCash is the whole amount due, paid that way: nothing is typed, and the server fills the amount in from the amount due. Cash + GCash opens the two amount boxes side by side, with the payment check under them: "Cash + GCash: ₱x of ₱y" in navy, turning Ready green when the two match; the form can't be sent until they do. The GCash reference box ("The Ref No. on the GCash receipt.") shows for GCash and Cash + GCash, and is needed there. A form sent with no pick comes back with "Choose Cash, GCash or Cash + GCash." under the pills, the first one focused.
- **Refunds:** a refund has no OR number and reads "Refunded by"; a correction's difference reads "Paid by" or "Refunded by" as it goes. The void starts on how the sale was paid: Cash, GCash, or Cash + GCash with the two amounts filled in.

### Sign-in Photo (customer sign-in page)
- **Style (since 2026-12-10):** on a phone, or a tablet held upright (narrower than 64rem and taller than wide), the shop's own front runs edge to edge across the top, 30vw + 164px tall: the sign whole, then a long, eased fade into the sunlit sky, with a light sky veil over its lower part so it never ends on a line. The logo, 140px here, rides over the fade; the heading, the form and the contact icons follow on the sky as on the plain page. The heading stands alone, without a line under it.
- **Where:** the customer sign-in page only. Laptops, phones held sideways, the staff and owner sign-in and the rules page keep the plain sky: the photo is taller than it is wide, and there it would push the form down.
- **The photo:** the shop's own, cleaned: the neighbour's sign, the lamp behind the balcony railing and the person inside are left out, and it keeps no location data. WebP, 800px wide for 1x screens and 1200px for sharper ones (`assets/img/shop-front-*.webp`); a laptop never downloads it.

### Shop Block
- **Style:** only the shop's three contact icons, centred (since 2026-12-10): no name – branch, as the logo at the top of the page names the shop, and no address, hours or rules link, which a customer reads on their e-receipt.
- **Contact links (since 2026-12-09; icons only since 2026-12-10):** the phone (a `tel:` link a phone offers to call), the Gmail (a `mailto:` link) and the Facebook page (opens in a new tab), as a centred row of three 44px circles on Sky Tint, 12px apart, each holding its royal 20px icon: a handset and an envelope drawn as line icons, and the Facebook "f" filled. Hover deepens the circle to Sky Tint Strong; keyboard focus rings it in royal. No words show: each link names its action to a screen reader and as a tooltip on hover ("Call 0956 192 2900", "Email angelslaundry.dasma@gmail.com", "Facebook: Angel's Laundry - Langkaan 1 (opens in a new tab)").
- **Where:** at the foot of the customer sign-in page and the rules page. My laundry has no foot (since 2026-12-10): its customer reads the contacts and the rules on their e-receipt, whose header carries the same three icons under the address. The counter's e-receipt leaves them out. The logo stays cleaned, without them.

### Board (rules page)
- **Style:** the sign-in page's head (the logo, "Laundry rules & reminders" at the landing's heading size) with a muted lead under it, then each of the shop's boards on a white sheet with 16px corners and the soft royal shadow: its name at Section heading, then its lines numbered as on the wall, the numbers royal at 600, 12px apart, wrapped pretty. A reminder's title is bold before its sentence.
- **Behavior:** `rules.php#reminders` opens at the reminders, with 16px of sky above the sheet. The Shop Block closes the page. At the top a back link leads into the app (since 2026-12-10): "My laundry" for a signed-in customer, and "Check my laundry", to the sign-in page, for anyone else, such as someone a customer sent the link to.
- **Text:** the boards' lines from config/shop.php, the same lines the e-receipt lists. The board's rule on disposal after 30 days is never shown.

### E-receipt
- **Style:** one white sheet read like the paper slip, as wide as the page's column.
  - The logo (56px), the shop's name in Fredoka royal, the branch, the address, the Shop Block's three contact icons (the customer's copy) and "Open 7:00 AM – 7:00 PM".
  - "E-receipt · Not an official receipt." between two dashed rules.
  - "Order" in muted Fredoka beside the code at Code size.
  - The customer's name and masked number (0917 ••• ••••). On their first order a Sky Tint pill under it: "Your account WASH-2345 · PIN: the last 4 digits of your number".
  - Dropped off, Ready by, Status and Payment as label and value rows, with word badges and the OR number; under the payment, how it was paid in muted small text ("Cash ₱400.00", "GCash ₱400.00 · ref 9594364583469"; a refund starts "Refund:").
  - The lines as a quiet table: each item over its unit price, then the quantity and the amount, with the total under a 1.5px ink rule. A service's inclusions from the rate board get a row of their own under it, across the table in muted small text, with the item's hairline under them.
  - On the customer's first order, the account block on the sky tint: the account number in Fredoka 28px, the PIN, where to check their laundry, and the privacy notice.
  - The conditions, on both copies (SRS p.6), numbered, in small muted text: the five rules on a full-service order; rule 2 and reminders 4 to 6 on a self-service sale. On the customer's copy, under them "All laundry rules and reminders" (to the rules page) and, on a self-service sale, "Self-service guidelines on our Facebook page" (a new tab), each a 44px link at 600.
- **Two copies (since 2026-12-10):** the customer's copy is their own e-receipt, opened from My laundry. The counter's copy, of an order or a self-service sale, leaves out the contact icons and the links, keeping the address, the hours and the conditions (since 2026-12-13, as the SRS asks). A self-service sale has no customer's copy (no account), so its guidelines link shows nowhere now; the rules page still lists every reminder.
- **At the counter:** the back arrow goes to the order's details. The flash above the sheet tells staff to write the code on the basket slip. "Back to orders" and "New order" sit under the sheet as two secondary buttons, with "Order details" (a quiet button) centered under them.

### Order Card (staff home)
- **Style:** a white sheet, in a list 12px apart. At the left the order code in Display royal, the customer's name at 600 and the items in muted meta; at the right the status badge (with Overdue beside it), the payment badge and the total at 600 in tabular figures. Under them the order's clothesline, then two captions, label over value: Dropped off at the left; at the right Ready by (or Not set; an overdue order's time with a late badge saying how late: "40 min late", "5 h late", "2 days late"), Ready with how long ("today", "3 days", a late badge past 30 days), or Unclaimed since.
- **Behavior:** the whole card opens the order's details. Hover rings it with the note rule; keyboard focus rings the whole card in royal.
- **The list (staff home):** the open tab's orders only (since 2026-12-10). In Progress holds every order still in progress, the soonest promised first, so the overdue ones lead, the longest overdue at the top, and those with no ready time come last; Ready for Pickup runs waiting longest first; Overdue holds the late ones alone, longest overdue first; Unclaimed runs unclaimed longest first. A muted line over the cards says how they run ("Overdue first, then soonest promised", or "Soonest promised first" while none is late); the tab's name is the list's heading for screen readers only, since the open tab shows it. A tab with nothing in it shows the empty state, "Nothing overdue" over "An order still in progress after its ready time shows here." and the like for each tab. A search shows one flat list of results instead; one that finds nothing offers "Search order history" and, for a number, "New order for 0917 999 0000", as secondary buttons.
- **The owner's list (Not yet claimed):** the owed line, then the same tabs and list, read-only, in the narrow column of Order history, with Back to the dashboard. The dashboard's Not yet claimed tiles open it at In Progress, and its Overdue tile at the Overdue tab.

### Order Details
- **Head sheet:** "Order" in muted Fredoka beside the code at Code size (a sale: "Self-service #6" at Headline); the badges (status, Overdue, payment, Entered late; or Cancelled; or Voided with Refunded); the customer's name at 600 with the full contact number; the facts as label and value rows (Dropped off, Taken on paper, Ready by, Ready since, Unclaimed since, Claimed, Total); and the line with its three stops. While the order is in progress, "Set the ready time" (or "Change the ready time"), a quiet button, folds out the ready-time box on the sky tint, with Save ready time and, while there is a promise, Clear at its right end.
- **What to do next (staff only):** the next step as the screen's one primary button (Mark Ready for Pickup while in progress; Release once ready or unclaimed), Back to In Progress (when it applies) as a full-width secondary button, then the pages that apply, two across, a lone one taking the whole row, and Mark Unclaimed last, with "Unclaimed can't be changed back. The order can still be released." under it: it can't be undone, so it sits away from the main step and asks first (Dialog). The owner reads the same record with no actions.
- **The record:** one sheet each for Status, Items and changes, and Payments, oldest first with hairlines between: a status badge, or what was done (Created, Edited, Cancelled, Corrected, Voided), with its time and "by staff" ("entered …" when it was entered later); a revision's reason and its items table with the total; a payment's amount, OR and Entered late badge, its cash and GCash parts with the GCash reference.
- **Top bar:** "Details", because "Order details" wraps beside the widest clock on a 390px phone.

### Record Payment
- **Layout:** the order's sheet (the customer's name and number over the lines table and its total), then the Payment sheet: the OR number, the amounts with the quick fill, the payment check, the GCash reference, and "Taken on paper during an outage", which folds out the time it was paid, between drop-off and now; its hint names the drop-off time ("After drop-off (Dec 8, 2026, 11:30 PM), as written on the paper receipt."), and so does the refusal. Its own minute counts, since staff type whole minutes. One block primary button, "Record payment", ends the form.
- **Nothing to pay:** a paid, cancelled or voided order shows an empty state that says why ("This order is already paid.") with "Back to the order".
- **Top bar:** "Payment", with the back arrow to the order's details.

### Release
- **Layout:** the order's sheet (the status, Overdue and payment badges, the customer's name and number, the lines table and its total); Claimant, "How did the claimant show it's theirs?" with the four choices as radios, one a row (a choice that wraps keeps its radio on its first line and its hyphenated words whole); Basket, "Type the code on the basket slip" with the basket-code line; Payment, only for an unpaid order, with the quick fill; then "Released on paper during an outage" on a sheet of its own, which folds out the time it went out, from the last status change (or the payment, when that came later) to now; its hint names that time, and so does the refusal. Its own minute counts, since staff type whole minutes. One block primary button, "Release order", ends the form. A released order goes back to the staff home with "Order 29-07 released."
- **Nothing to release:** a claimed, cancelled or voided order shows an empty state that says why ("This order was already claimed.") with "Back to the order".
- **Top bar:** "Release", with the back arrow to the order's details.

### Edit or Cancel
- **Layout:** the order's sheet (the status, Overdue and payment badges, the customer's name and number); Services and Extras as counted lines, prefilled with the order's counts, under the note "A line already on the order keeps the price it was charged."; the total; "Reason for the change" (optional); and "Save changes", the primary button. A line the order has that the list no longer offers (an old Ariel line) keeps its row and its price.
- **Cancel this order:** its own form, 40px below Save changes because it can't be undone: a sheet with "Reason for cancelling" (required) and the danger button "Cancel order 08-01", full width.
- **Leaving:** only a changed count, or something typed, counts as unsaved, so opening the page and going back never asks. With a change, leaving asks "Leave this order?" with "Your changes aren't saved yet. If you leave, they're lost." Sending the cancel form never asks: it drops the changes on purpose.
- **Nothing to edit:** a paid, claimed, cancelled or voided order shows an empty state that says why ("This order is paid. Use Correct or void instead.") and "Only an unpaid order that isn't claimed yet can be edited or cancelled.". A paid order, claimed or not, gets "Correct or void" as the primary button over "Back to the order"; a cancelled or voided one gets only "Back to the order".
- **Top bar:** "Edit", with the back arrow to the order's details.

### Correct or Void
- **Layout:** the sale's sheet (the status and payment badges, the customer's name and number on an order, and "Paid ₱415.00 · Cash ₱300.00 · GCash ₱115.00" in muted text with the amount at 600); Services and Extras as counted lines, prefilled with the sale's counts, under "A line already on the order keeps the price it was charged."; "New total"; then "The difference", a sheet that opens on a live line and the money boxes; the required "Reason for the correction"; and "Save correction", the primary button. A self-service sale reads "Self-service #4" and "sale" throughout.
- **The difference line:** muted "No money changes hands." while the total matches what was paid; ink at 600 for "The customer pays ₱200.00 more." or "Refund ₱200.00 to the customer." The money boxes stay hidden (and aren't sent) until there is a difference: an added payment asks for its OR number, a refund doesn't, and both have the quick fill and the payment check against the difference.
- **Void the order:** its own form, 40px below Save correction: the note "The customer gets back everything they paid, ₱415.00.", the refund boxes starting from how it was paid, the GCash reference while GCash is above 0, the required "Reason for voiding", and the danger button "Void order 08-02" ("Void this sale").
- **Nothing to correct:** an unpaid order says "Only a paid order can be corrected." and "An unpaid order is edited or cancelled instead.", with "Edit or cancel" as the primary button over "Back to the order"; a cancelled or voided one says why and "There is nothing left to correct or void.", with only "Back to the order".
- **Top bar:** "Correct", with the back arrow to the details.

### Order History
- **Tabs (since 2026-12-10):** Orders, the claimed, cancelled and voided orders, and Self-service sales, every sale, corrected and voided ones too: the history tabs under Count Tile. The page opens on Orders; each tab lists only its own, the most recently closed first.
- **The list:** the tab's name for screen readers only, over "302 in all · newest first" in muted meta. A search turns it into "Search results" with Show all and "1 result · code 09-03 · dropped off Dec 9, 2026 · newest first", each part kept whole. A day stays in the open tab ("3 results · sold Dec 9, 2026 · newest first" on the sales tab), and Show all clears it, staying on the tab. A name, number or code finds orders only, so it opens no tab; its Show all goes back to the tab the search started from.
- **History card:** the order card without its line, because nothing on it moves any more. At the left the code (a sale: "Self-service #5" at Title), the customer's name at 600 ("(deleted customer)" muted, "—" for a sale) and the items in muted meta; at the right how it ended (Claimed with Paid; Cancelled; Voided with Refunded; Corrected beside them when it was) and the total. Under them its times in a row, label over value, as they happened: Dropped off (Sold for a sale), Claimed, Cancelled or Voided. The whole card opens the details.
- **Pages:** Newer at the left and Older at the right as secondary buttons, "Page 2 of 3" in muted meta between them; each keeps the tab and the search.
- **Empty:** "No history yet", with no tabs, says orders show here once they're claimed, cancelled or voided, and sales as soon as they're made. A tab with nothing in it says "No closed orders yet" or "No self-service sales yet" over what goes there. A search that found nothing says "Nothing found for 0917 123 4567, dropped off Dec 8, 2026" ("sold Nov 1, 2026" on the sales tab); for staff who searched a number or a code, "Search orders not yet claimed" runs the same search on the staff home.
- **Top bar:** "Order history" for staff and the owner alike.

### Customer Home
- **Head:** "Hi, Maria Santos" as the page head (the full name as staff typed it), and right under it "Account SSYK-F7EB · 0917 ••• ••••" in muted text with the account number in ink at 600.
- **Active order card:** a white sheet per order not yet claimed, the newest drop-off first: "Order" in muted Fredoka beside the code at Display; the status badge with "since Dec 9, 4:03 AM" in muted meta; the order's line with its three stops, so the customer sees where their laundry hangs; what it holds in muted meta; then label and value rows: Ready by on every active order (the time; "Not set yet" muted while in progress, "Not set" once ready or unclaimed; a Running late badge when overdue) and Total at 600 with Paid or Unpaid; once it is ready or unclaimed, a note on Ready Tint in Ready green at 600: "Pick up 7:00 AM – 7:00 PM. ₱440.00 to pay at pickup. Show your e-receipt at the counter." (the amount only while it's unpaid); "View e-receipt", a secondary button at the right end.
- **Order history:** one sheet of claimed and voided orders, the most recently closed first, hairlines between: the code at 600 with Claimed (or Voided and Refunded) and the total at the right; under them "Claimed Dec 9, 4:26 AM" in muted meta and "View e-receipt" at the right, a small link with a 48px tap area around it. Cancelled orders never show.
- **Empty:** with nothing active, the bare line, "Nothing on the line" and "Laundry you drop off hangs here until you pick it up.", close under its heading; with no history, a sheet says "Orders you've picked up show here."
- **No foot (since 2026-12-10):** the page ends with the order history; the shop's contacts and rules are on the e-receipt.
- **E-receipt:** the customer's copy of the sheet, with the contact icons, the conditions and their links, without the account section, under the page head "E-receipt" with Back, and "Back to my laundry" under it. Someone else's order, a self-service sale or their own cancelled order says "Order not found.", the same as an order that doesn't exist.

### Customers (staff)
- **Search:** the pill reads a contact number only. Before a search, "Find a customer" says what the page is for; an unknown number says "No account has that number yet." and "An account is made with the first full-service order."
- **The customer's sheet:** the name at Title; Contact number and Account number as label and value rows, the account number in royal Fredoka at Title, to read out across the counter; the note "The account number is for a customer who forgot theirs. Their PIN is the last 4 digits of the contact number."; and "Change contact number", a quiet button that folds out the new number with its hint, the tick box "The customer is here in person and showed their e-receipt or official receipt" (its words wrap beside the box, at 400) and "Change number" at the right end.
- **Under it:** "Not yet claimed", the customer's open orders as order cards, oldest drop-off first, or a sheet saying there are none.
- **Changed:** the flash says "Contact number changed. The customer's PIN is now the last 4 digits of the new number." and the page shows the customer under the new number; the change ends every session they had.

### Daily Report
- **Head:** the day at Title ("Wed, Dec 9, 2026") between quiet 44px previous-day and next-day arrows; the next arrow is left out on today, since a day to come has no takings. Under the day, "Week of Dec 7 – 13, 2026", a quiet button with the calendar icon, opens its week. "Show another day" is a date field with Show; a day to come says "Pick a day up to today."
- **Tiles:** Cash, GCash, Net collected, Orders received and Value of orders received, as money tiles; under them, in the owed line, "Still owed on all orders not yet claimed, as of Dec 9, 1:56 PM: ₱835.00".
- **Tables:** Payments and refunds first, since closing up starts with the money (Order or sale with its time under the code, then Cash, GCash, GCash ref and OR, so the money shows on a phone before the table scrolls; a refund reads Refund in the OR column and its amounts after a minus; an Entered late badge sits after the time), Orders received (the order, its payment badges, then its total at the right edge, where Still unpaid keeps its money too; "Cancelled orders are listed but not counted." when one was), Still unpaid from this day (the customer's name, "(deleted customer)" muted, and what is still owed, as of now) and Entered late (the order or sale with what was entered late under it, then Happened: the time, with "Entered Dec 9, 4:05 PM" under it). An order's code links to its details and never breaks.
- **Corrections, voids and cancellations:** never a table, so the reason shows in full on a phone: the dashboard's list (Owner Dashboard), in the order they happened, with each time alone ("5:16 AM").
- **Empty:** each section says so in a sheet: "No payments or refunds this day.", "Every order from this day is paid, as of Dec 9, 1:56 PM.", "Nothing was entered late this day." A muted "—" fills an empty cell.
- **Top bar:** "Daily report" for staff (their Reports tab) and the owner.

### Weekly Report
- **Head:** the week at Title ("Dec 7 – 13, 2026"; across a month or a year both dates in full, with a no-break space before the dash so a wrapped heading breaks after it) between the previous-week and next-week arrows, the next shown only once that week has begun; "Show the week of" opens the week holding the day picked.
- **Tiles:** the daily report's five, for the week.
- **Day by day:** a table, Monday to Sunday: the day, which opens its daily report, then Net, Cash and GCash (drawer figures, as on the tiles), Full service, Self-service and Order value. Zeros are muted; days still to come are muted dashes with no link. The week's totals sit in a Sheet Shade band at its foot, "Week so far" until the Sunday is past, then "Week"; "Cancelled orders are not counted." follows when the week had one.
- **Then:** the list of corrections, voids and cancellations as on the daily report, each time with its day ("Dec 8, 2:15 PM"); Entered late as one sentence that links the days holding them, "3 entries were made late this week. The daily report for Mon, Nov 30 lists them, with when each happened and when it was entered."; last, Payments and refunds, folded behind a secondary button, "Show 120 payments and 2 refunds" (Hide once open), since a week's run fills a phone many times over.
- **Top bar:** "Weekly" for staff, so it stays on one line beside the clock at 390px; the owner's page head reads "Weekly report".

### Owner Dashboard
- **Today:** Cash, GCash and Net collected as the money tiles, then Orders received with "worth ₱1,000.00" under it; "Daily report" beside the heading.
- **Not yet claimed:** the count of orders, Overdue (late mark above 0) and Still owed with "on 15 orders" under it; each opens the owner's list (Overdue at its tab), and "See the orders" sits beside the heading while there are any. On a phone each group runs two across, Net and Still owed across both; from 40rem Today is four across and Not yet claimed three; on the laptop the two groups share one row, Today the wider, their tiles the same height.
- **This week:** the weekly chart in a white sheet captioned "Net collected each day, Dec 7 – 13, 2026", and its numbers in a small table (Day, Net collected; days to come muted dashes; "Week so far" in the foot band), whose rows are short because nothing in it is a link: the weekly report has the day links.
- **Corrections, voids and cancellations:** the last five, newest first, in the list the reports share: one white sheet with hairlines. On a phone, the order's code (a link) and its change badge with the money it moved at the right; the reason in full under them ("No reason given" muted); then when and by whom in muted meta. On the laptop each is one line: order and change, reason, when and who, money. Under the sheet: "The last five, newest first. Each day's report lists all of that day's." Empty: "No corrections, voids or cancellations yet."
- **Above it:** the price list's no-price alert, while any item has no price.

### Weekly Chart
- **Style:** one series, a column per day, Monday to Sunday: 24px bars in the logo's sky blue with 4px rounded tops, square on the baseline; Hairline gridlines on steps of 1, 2, 2.5 or 5 × 10ⁿ whole pesos, labelled at the left in muted ink ("₱1,500", "₱12.5K" from ₱10,000); the Quiet Rule baseline; day names under the bars, today's in ink at 600. A day that paid back more than it took in hangs below the baseline, its step labelled with a minus; a week of nothing draws only the baseline.
- **Labels:** only the best day's amount sits on its bar ("₱740.00", ink at 600); the pointer over any past day's column, or a tap on it, shows that day's the same way, and its bar turns a lighter sky (75% over the white sheet, one solid fill, so the bar and its square foot never show a seam). A tapped day stays shown until another day is tapped or the same one again; on a phone the tap is the only way, since the pointer's look is kept for screens that have one. Days still to come show none, and a tap there does nothing.
- **Reading it:** one image named by its summary, "Net collected each day, Mon, Dec 7 to Sun, Dec 13: ₱1,460.00 in all; the most on Tue, Dec 8, ₱740.00." Every number is in the table beside it, which is how a keyboard or screen reader reads the week. In forced colors the bars and text take the system's text color.
- **Size:** 274px tall and as wide as its sheet. Positions across are percentages and heights pixels (no viewBox), so its text keeps its true size from 390 to 1920.

### The Clothesline (signature)
- **Style:** a royal rope (1.6px) sagging across the width between two round posts, washer gray at In Progress and quiet rule at Claimed, and a small washer-gray middle post (5px) on the rope at the bottom of the sag, where Ready for Pickup starts, so a peg short of it reads as not ready yet; stop names in captions underneath: In Progress and Claimed under the empty list, and Ready for Pickup centered between them on order details and the customer's order card. There the stage the order is at is marked in ink at 600, since a peg can hang over another stop's name (an overdue order's, at 45%, over Ready for Pickup), and an unclaimed order's last stop reads Unclaimed, where its peg hangs.
- **The peg:** an 8 by 20px clothespin-orange pill with a washer-gray spring band, hung on the rope with its jaw a little below its middle.
- **Where it hangs:** at the order's stage, and inside a stage by time. In Progress runs from 5% to 45% of the line with the time used against the promised ready time (it stays at 5% with no promised time and stops at 45% once overdue); Ready for Pickup starts at 50%, over the middle post, and moves on 5% of the line for each full day it waits, reaching 85% on day 7 and staying there (since 2026-12-10: over 30 days a day moved it about 1%, too little to tell 4 days from 5), while the days keep counting in words and a Late badge flags a wait past 30 days; Unclaimed hangs at 90% and Claimed at 96%, by the end post. Cancelled and voided orders and self-service sales get no line.
- **Motion:** after a status change or a new ready time, the peg waits lifted where it hung, shows lifted at its new place for 90ms, then drops onto the rope; reduced motion makes it instant.
- **Use:** under each order card and in the order details' head sheet. With nothing on it, the bare line is the empty order list: "Nothing on the line" (and a search that found nothing).

### Named Rules
**The Working Line Rule.** The clothesline appears only where it measures something: an order's stage, or the empty list. It is never a divider, a header ornament or decoration on a page without orders.

## Do's and Don'ts

### Do:
- **Do** put a signed-in page's title in the frame: page_header() prints it (in the staff top bar beside the logo and the clock), so pages never print their own h1.
- **Do** keep every control at least 44px tall and main actions and fields at 48px.
- **Do** write status and payment as words in badges, and money with tabular figures in the system face.
- **Do** make empty states teach: what goes here, and what happens next ("Nothing on the line").
- **Do** keep pages light for the counter phone's mobile data: one stylesheet, one web font (Fredoka 600), WebP logos, small scripts, and one WebP photo, on the customer sign-in page and only on phones.
- **Do** theme the browser's own parts: sky selection, royal caret and focus ring, thin quiet-rule scrollbars.

### Don't:
- **Don't** put the shop's contact number or Facebook page name back on the logo; use the cleaned files in assets/img. They show only as the Shop Block's links and in the header of the customer's e-receipt.
- **Don't** link the staff and owner sign-in from the customer page, or the customer page from the sign-in page; staff and the owner open login.php from a bookmark, and its logo is not a link.
- **Don't** use clothespin orange for anything but the one main action, the peg and the current tab.
- **Don't** show the board's rule on disposal after 30 days, or say the rules and reminders are on the Facebook page; only the self-service guidelines are.
- **Don't** set labels, buttons, money or body text in Fredoka.
- **Don't** use the clothesline as decoration.
- **Don't** put a kicker or eyebrow label above a heading, a colored stripe down one side of a card or alert, or a hard offset shadow anywhere.
- **Don't** ship a dark theme: the counter phone is used in daylight and fluorescent light.
