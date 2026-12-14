# Product

## Platform

web

## Users

- **Staff (primary).** The branch's one staff member, at the counter of Angel's Laundry – Langkaan 1, using the counter phone over mobile data while the customer waits. Their jobs:
  - record full-service orders and self-service sales;
  - move orders from In Progress to Ready for Pickup (or Unclaimed);
  - record cash, GCash or split payments with the paper OR number;
  - release orders after checking the basket code;
  - find a customer's account;
  - read the daily and weekly reports.
- **Owner.** Away from the counter, on a laptop or phone. They watch today's and this week's sales and collections, check corrections, voids and cancellations with their reasons, keep the price list, and manage the staff account.
- **Customers.** On their own phones. They check whether their laundry is ready, its promised time, total and payment status, and open their e-receipt. They sign in with the 8-character account number from their first e-receipt and a PIN, which is the last four digits of their contact number.

Confirmed on 2026-12-08.

## Product Purpose

The shop runs on paper today. Its order form carries the OR number, the basket slip carries the order code, and sales are tallied by hand. This web app does four things for one branch:
- records every order and payment;
- tracks each order's status;
- shows customers their own orders;
- gives the owner daily and weekly sales.

**Success means:**
- order entry at the counter is fast;
- no order is lost or saved twice;
- customers can check their laundry's status themselves;
- the owner trusts the daily and weekly figures.

## Positioning

It fits one small branch's real counter routine rather than a generic point-of-sale system:
- paper OR numbers;
- order codes written on basket slips (`DD-NN`: day of drop-off, then a number);
- cash, GCash or split payments;
- orders taken on paper during a power or internet outage and entered later with their real time;
- a single staff member.

It mirrors the shop's own paper order form, posted rules and posted rates.

## Operating Context

- **Counter phone:** portrait (about 390×844), on mobile data, often used one-handed while talking to the customer. Pages must be light, and every tap target large.
- **Paper still matters:** the printed OR number (e.g. `0033`) goes into every payment, and the order code goes onto the basket slip.
- **Payments:** cash, GCash (recorded by hand with its reference number) or a split of both.
- **Outages:** orders are written on paper and entered late with their real time. Late entries are flagged.
- **Hours and time:** 7:00 AM – 7:00 PM, Manila time.
- **Owner's devices:** a laptop (1366×768) or a phone.
- **Hosting:** XAMPP on localhost at `http://localhost/angel-laundry/`.

## Capabilities and Constraints

**Modules:** the SRS's eight:
- Login and Staff Accounts
- Customer Accounts
- Order Entry
- Order Status Update
- Order Release and History
- Payment Recording
- Sales Reports
- Price List

**Stack:** plain PHP 8.2 with MariaDB 10.4 on XAMPP. Pages are HTML rendered on the server, with one CSS file and small vanilla JavaScript files. There are no packages, frameworks or CDN files, and at most one self-hosted web font.

**Data:** the SRS ERD's 10 tables, unchanged.

**Terms:**
- *full-service order*: a drop-off, with an order code;
- *self-service sale*: washer and dryer use, with no code;
- *OR number*, *GCash reference*, *e-receipt*, *account number*, *PIN*, *promised ready time*;
- statuses: In Progress, Ready for Pickup, Unclaimed, Claimed;
- payment: Paid, Unpaid, Refunded;
- also Cancelled, Voided, Overdue, Entered late.

**Contact numbers:** customer pages and e-receipts show them as `0917 ••• ••••`, because the last four digits are the PIN. Staff and owner screens show them in full.

**Language:** English throughout (confirmed 2026-12-08).

**Prices** (the posted rate board, and the rest from the shop's staff on 2026-12-09):
- Regular Full Service ₱200, Premium Full Service ₱220; a comforter ₱200 with Regular, ₱220 with Premium;
- Regular Wash ₱60, Premium Wash ₱70, Add Spin ₱20;
- Regular Dry ₱85, Heavy Dry ₱95, Add Dry ₱20;
- self-service extras: Fold ₱30, Ariel ₱15, Downy ₱10, Bleach ₱10 (full service already includes folding, detergent and fabcon);
- a customer who brings their own detergent or fabcon to a full-service order gets ₱15 or ₱10 off a load.

**Out of scope:** online hosting, SMS or Messenger notices, printing, GCash integration, more than one branch, customer self-signup, and an offline mode.

## Brand Commitments

- **Name:** Angel's Laundry – Langkaan 1.
- **Logo:** the shop's round badge: a washing machine, the winged script "Angel's", an orange "LAUNDRY", "LANGKAAN 1" and "WASH · DRY · FOLD".
  - It is used with the contact number and Facebook page name removed: `assets/img/logo-512.webp` / `.png`, `logo-160`, `icon-180` and `favicon-32`, made by `tools/logo/clean_logo.py`.
  - The original artwork prints the contact number, so it is never committed.
- The shop's phone, Gmail and Facebook page show as links in the shop block on the customer pages and in the e-receipt's header (since 2026-12-09), as icons only (since 2026-12-10). The logo stays cleaned, without them.
- Every e-receipt says "Not an official receipt." and lists the shop's posted rules, chosen by kind of sale, with a link to all of them at `rules.php` (`config/shop.php`; since 2026-12-09). The board's rule on disposal after 30 days is never shown.

## Evidence on Hand

- **Sources:** the SRS (a PDF outside the repo). From the paper order form: the address and the hours. From the shop's posted boards: the rules and reminders. The posted rates.
- **Demo data:** fictional people with made-up 09 numbers, at the shop's real prices.

## Product Principles

1. **The counter comes first.** Every staff action works fast on a phone, one-handed, over mobile data.
2. **The record can be trusted.** Nothing paid is ever deleted. Every change keeps who, when and why. Totals are always recomputed on the server.
3. **Plain words over codes.** Statuses and money are spelled out, and every error says what to do next.
4. **Customers see only their own orders,** and never their full contact number.

## Accessibility & Inclusion

- Tap targets are at least 44 px.
- Status is never shown by color alone.
- Text meets WCAG AA contrast.
- Every screen works from 360 px wide.
- Motion respects reduced-motion settings.
