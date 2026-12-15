# Kettenblatt Bike Workshop: wishlist and agreements

> Client: Jonas Weber (owner), Kettenblatt Bike Workshop, Leipzig. Fictional client for a practice project.
> Status: Phase 1 contract signed, design approved on **14 Dec 2026**. Build phase.
> This list contains only what Jonas asked for and what was agreed. Developer ideas are marked as such.

---

## 1. Key dates

| What | When |
|---|---|
| Design approved (in writing) | 14 Dec 2026 |
| Jonas sends real price list (Excel), address and phone | by Fri 18 Dec 2026 |
| Jonas buys and mounts the workshop tablet | between Christmas and New Year |
| **Working beta** on the tablet (empty app, real staff as testers) | **mid-January 2027** |
| **Rollout / Phase 1 delivery** | **28 February 2027** |
| Spring rush starts | March 2027 |

---

## 2. People and roles

| Person | Role in the shop | Access in the system |
|---|---|---|
| Jonas | Owner, repairs ~50% of the time, plans the day | **Owner**: everything, including the price list and approving custom prices |
| Anja | Jonas's wife, bookkeeping | **Admin**: reports/admin (no repairs) |
| Ali | Mechanic, Tue–Sat | **Mechanic**: tickets, statuses, extra work from the price list |
| Max | Mechanic, Tue–Fri | **Mechanic** |
| Lena | Apprentice (Azubi), Thu–Sat | **Apprentice**: status updates; can be assigned as mechanic |

- Opening hours: Tue–Fri 9:00–18:30 (lunch 13:00–14:00), Sat 10:00–14:00 (pickups and quick jobs only), Mon closed.

---

## 3. Phase 1: must-haves (signed, €7,500 excl. VAT)

### 3.1 Customers and bikes
- [ ] One customer can have **several bikes**.
- [ ] Bike fields: brand, model, type (city / trekking / road / MTB / cargo / e-bike), colour, wheel size, frame number (optional), **e-bike motor system + battery type**, free-text workshop notes.
- [ ] Customers enter only the basics (brand, type, colour). Staff complete the rest at drop-off.
- [ ] Repair history per bike. Find customers and bikes quickly.

### 3.2 Tickets
- [ ] Staff create tickets for **phone and walk-in customers** too. Everything goes into one system, with no paper calendar alongside it.
- [ ] Ticket number in the format `2026-0143`.
- [ ] Each ticket has a task description, a promised date/time (date picker), an assigned mechanic (Jonas, Ali, Max or Lena) and internal notes.
- [ ] Jonas (owner) can add workshop statuses himself.

### 3.3 Status model

| Status | Set by | Rules |
|---|---|---|
| Angenommen | Staff | Default for new tickets |
| In Arbeit | Staff | |
| Wartet auf Teile | **Staff (manual)** | The mechanic enters the **delivery time in days**. The promised date is cleared and is never "overdue". |
| Wartet auf Freigabe | **System only** | Set when extra work is sent; cleared when the customer approves or declines |
| Fertig | Staff | Triggers the "ready" message |
| Abgeholt | Staff | Removes the ticket from the board but keeps it in history |

- [ ] Status changes go through a **picker plus confirmation**. There is no tap-to-cycle.
- [ ] Any wrong status can be corrected.
- [ ] **Undo** ("Rückgängig") for about 10 seconds after a change. Undo also restores the date and delivery time.
- [ ] Leaving "Wartet auf Teile" **requires a new promised date**.

### 3.4 Workshop board (tablet)
- [ ] Readable from **2 metres**: text about 24px, task and promised time large.
- [ ] 5 columns (Angenommen → In Arbeit → Freigabe → Teile → Fertig) that **fit without horizontal scrolling**. Vertical scrolling within a column is fine.
  - *Changed on 14 Dec 2026, approved by Jonas:* Freigabe now comes before Teile, because the customer approves before parts are ordered. This is the usual order, **not a fixed route**: statuses can follow each other in any order.
- [ ] Column headers with counts and an **"X überfällig"** label.
- [ ] Cards show the ticket number, colour dot + brand + customer surname, task, promised time (or "Teile ca. [date]") and mechanic.
- [ ] **Overdue:** thick red border plus "Überfällig". Red is used only for real problems.
- [ ] "Fertig" cards are compact but **still show the ticket number**, because that's what's needed at pickup.
- [ ] Cards are sorted by urgency (overdue first, then promised time).
- [ ] Filter buttons per status. When filtering, cards are laid out left to right as a grid. *(Developer's idea, approved by Jonas.)*
- [ ] Status button with an icon, not a pencil.
- [ ] **Offline:** red banner "Keine Verbindung – Änderungen werden nicht gespeichert". Changes are disabled, and the time of the last update is shown.

### 3.5 Customer status page (mobile)
- [ ] Opened by a **personal link**, with no account or password. The link is valid until **30 days after pickup**, then a "Link abgelaufen" page.
- [ ] Addresses customers with **"Sie"**.
- [ ] **No mechanic name** shown.
- [ ] Prices shown with **"Summe (voraussichtlich)"**, incl. 19% VAT.
- [ ] Timeline shows the steps reached plus the main path ahead (In Arbeit → Fertig → Abgeholt, greyed). "Teile" and "Freigabe" appear **only when they actually happen**.
- [ ] While waiting for parts, it shows **the delivery time the mechanic entered**, not a fixed text. *(Open item from the sign-off.)*
- [ ] Shop phone number, opening hours and a "Route öffnen" button on the pickup page.
- [ ] **No promise of an invoice by email.** Invoices come from the shop's till.

### 3.6 Extra-work approval
- [ ] The mechanic picks items from the **price list**. **Custom items need Jonas's OK** before they go to the customer.
- [ ] The customer sees the reason, the items, the prices and the total, and approves or declines with **two taps** (choice, then confirmation).
- [ ] **Safety-critical declines:** the confirmation and result repeat the warning ("Ohne diese Reparatur ist Ihr Fahrrad nicht verkehrssicher").
- [ ] **Every decision is logged** (who, when, what, warning shown) and can't be changed afterwards. Jonas needs this for liability.

### 3.7 Price list
- [ ] The developer imports Jonas's **Excel price list**.
- [ ] Jonas can change prices, add services, edit descriptions and deactivate services himself.

### 3.8 Notifications
- [ ] **Email** for every customer.
- [ ] **SMS only for customers who choose it** (asked at the counter), and only for:
  1. an extra-work approval request (with the one-tap link)
  2. "ready for pickup"
  3. a delay when waiting for parts for more than 3 days (**Jonas can switch this on/off**)
- [ ] No SMS on every status change. Keep texts short (cost per segment).

### 3.9 Paper slip ("Auftragsbeleg")
- [ ] **Every customer gets a slip at drop-off.** It replaces the old paper tag.
- [ ] It shows the ticket number, customer, bike, agreed work and prices, opening hours, and a QR code + link to the status page.
- [ ] Printed on the shop's **normal A4 printer** (A5 slip; two per page is fine).
- [ ] **No legal or warranty text** until Jonas's accountant has checked it. *(Open item from the sign-off.)*

### 3.10 Delivery
- [ ] Deployment + testing.
- [ ] **1 hour of training** with the whole team at handover.
- [ ] Tablet setup (kiosk mode, screen always on, auto-start) by the developer, **free of charge** as a goodwill gesture.

---

## 4. Hardware and infrastructure

- **Tablet:** Lenovo Idea Tab Plus 12.1", **TB361FU (Wi-Fi), 128 GB**. Jonas buys it with a rugged case and a matte screen protector, and mounts it next to the workbench, away from water.
- Wi-Fi at the workbench may be weak. A repeater, if needed, is Jonas's purchase.
- **EU hosting** (preferably Germany). **Hosting, domain and Twilio accounts are in the shop's name.** The developer has access.
- Customer data belongs to the shop. A **data processing agreement (AVV)** is signed before real customers go in.
- Running costs: about €20–50/month for infrastructure plus about €15–20/month for SMS.

---

## 5. Beta test (mid-January)

- [ ] A **clean, empty** version of the app (no fake data).
- [ ] Ali's and Max's own bikes as test tickets.
- [ ] Jonas and Anja as test customers on their own phones (real SMS/email).
- [ ] Jonas's real price list and shop details loaded.

---

## 6. Contract terms (summary)

- Payment: 50% at the start (paid), 50% on delivery.
- 2-month evaluation period after delivery: fixes under 30 minutes are free, and defects are always free.
- Maintenance: €50/month (monitoring, security updates, bug fixes, **backup restores**, support). Monthly, with 3 months' notice.
- Response time: **same day during opening hours, including Saturday 10:00–14:00.**
- Extra work: €50/h, agreed in advance.
- Jonas has permanent right of use. The code is handed over after 2 years, if the developer becomes unreachable, or if a post-termination repair isn't done within 10 business days.

---

## 7. Communication rules (from Jonas)

- WhatsApp is fine for **short questions**.
- **Not on Saturdays.** Avoid 9:00–11:00 (drop-off peak). Best times: **13:00–14:00, after 18:30, or Mondays**.
- **Money, scope or legal matters go by email**, so Anja can read along.
- The shop is closed 24–26 Dec and 31 Dec–1 Jan.

---

## 8. Not in Phase 1 (separate quotes)

**Phase 2** (indicated at €3,500, March, decided after Phase 1 is accepted):
- Online booking of drop-off slots
- Capacity based on **mechanic hours**, not the number of bikes
- An automatic daily plan suggestion that Jonas can reorder by drag-and-drop. Planning rules:
  - Bikes waiting for parts or approval are skipped.
  - Promised dates come first.
  - Quick jobs (20 minutes or less) can be squeezed in.
  - Commuter bikes get a bump.
  - Otherwise oldest first.

**Later:**
- Monthly overview (income only: jobs, revenue, top repairs, average time in the shop)
- German + English
- 6-month service reminder
- QR stickers for bikes
- WhatsApp notifications

---

## 9. Open items

1. Remove the warranty text from the slip until it has been checked.
2. Show the mechanic's delivery time on the customer page.
3. Jonas to send the price list, address and phone (by Friday).
4. Jonas to check Wi-Fi coverage at the workbench.
5. Sign the AVV before real customers are entered.
