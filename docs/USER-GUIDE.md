# Using the ILL System: a tour with screenshots

This guide follows one interlibrary loan from start to finish, then covers the screens that staff and administrators use
to manage requests, statistics and libraries.

All screenshots were made with test data for a made-up consortium, the **Town Library Council**. It has two library
systems, **River Valley Library System** (public libraries, code `RVL`) and **Lakeside School Library System**
(schools, code `LSS`), plus colleges and special libraries that belong to the council directly (code `TLC`). The person
signed in is Alex Rivera at **Brookside Public Library** (LOC code `BRKPL`). The rules behind these screens are in
[examples/org-rules-example.json](examples/org-rules-example.json). They are explained step by step in
[ORG-RULES-WALKTHROUGH.md](ORG-RULES-WALKTHROUGH.md).

Page addresses below are the plugin's defaults (see **ILL → Routes**). Your site's menu may label them differently.

- [The life of a request](#the-life-of-a-request)
- [1. Requesting an item](#1-requesting-an-item)
- [2. Requests your library sent](#2-requests-your-library-sent)
- [3. Requests your library received](#3-requests-your-library-received)
- [4. Answering a request](#4-answering-a-request)
- [5. Managing all requests (administrators)](#5-managing-all-requests-administrators)
- [6. Statistics](#6-statistics)
- [7. Managing libraries](#7-managing-libraries)
- [Who can see what](#who-can-see-what)

---

## The life of a request

| Step | Who | Where | Status shown |
| --- | --- | --- | --- |
| Finds the item in the catalog search and clicks **Request** | Borrowing library | Search, then `/request` | — |
| Chooses a lending library and submits | Borrowing library | `/request` | No Answer |
| Gets an email, answers Yes (with due date and ship method) or No | Lending library | `/respond` or `/lender-history` | Filled, or Not Filled |
| Marks the item received when it arrives | Borrowing library | `/requesthistory` | Loan Item Received |
| Asks for a renewal (optional), which the lender approves or denies | Both | `/requesthistory`, `/lender-history` | Renewal pending |
| Sends it back and marks it returned | Borrowing library | `/requesthistory` | Loan Item Returned |
| Checks it back in | Lending library | `/lender-history` | Item Checkin by Lender |

If the lender doesn't answer, the scheduled jobs send a reminder after 3 working days and expire the request after 5
working days (status **Expired**). The borrower can **Cancel** a request until it is answered. When the borrower turned
on **Automatic fallback** and the lender says No or doesn't answer, the request moves on to the next library on their
list by itself.

---

## 1. Requesting an item

Staff search the catalog (the `[seal_search]` block or the search page), open a record and click **Request**. The
request page fills in the requester's details from their account and library record, and the item details from the
catalog. It then lists **every library that holds a copy and can lend it**, worked out from the catalog holdings and
the Org Rules.

![The request form: requester, request details, item, and the libraries that can lend it](screenshots/request-form.png)

What the form shows:

- **Requester Details** come from the person's account and their library's record (**Library Profile**). If an address
  is wrong, fix it there, not here.
- **Need by date**, **Patron name or barcode** and **Note** are optional and go to the lender. Follow local policy on
  patron privacy: the patron field is removed from old requests by the anonymizer job.
- **Is this a request for an article?** shows extra fields for the article title, volume, issue and pages.
- **A single copy / Multiple copies**: multiple copies sends the same request to several libraries at once, for
  classroom sets or book clubs.
- **Automatic fallback**: choose a main library, then up to two backups. If the main library says No or doesn't
  answer in time, the request goes to the next one by itself. (Turn it on under **ILL → Modules**. The longest chain,
  3 libraries by default, is set under **ILL → Database**.)
- Each library shows its **system**, whether the copy is **Available**, and the **call number**.
- **Not available for this request** lists libraries that hold the item but can't be asked right now, with the reason:
  here Elm Valley Free Library is suspended. Libraries that don't take part, have no ILL email, or whose copy is
  checked out are left out entirely.

### For administrators: why a library was or wasn't offered

Add `&ill_debug=1` to the request page's address (administrators only) to see every holding the catalog returned and
what happened to it:

![Administrator view: each holding, the library it matched, and why it was offered, greyed out or hidden](screenshots/request-holdings-check.png)

Read it left to right: the **catalog location** the search service reported, the **catalog system** Org Rules gives
it, the copy's own **holding location**, the **alias** used to find the library, the **library found** and the
**result** with its reason. In this example:

- River Valley copies match by the holding location (`Northfield PL` → Northfield Public Library).
- Lakeside's `Lakeview HS - Library` is cut at the `-` and matched by "starts with" (Lakeview High School Library).
- Riverbend State University matches by the catalog location name itself.
- The Stonebridge and Cedar Falls copies are checked out, so they're hidden.
- **Hilltop Academy** isn't in the Org Rules catalog list and no library has that alias, so it's hidden with *No alias
  match*. The fix would be an alias on the library record, or a row in **Catalog Type per Location**.

[ORG-RULES-WALKTHROUGH.md](ORG-RULES-WALKTHROUGH.md) explains each of these rules.

---

## 2. Requests your library sent

`/requesthistory`: everything your library has asked to borrow, newest first.

![Requests Sent: filters, bulk actions, and one row per request with its lender, due date and status](screenshots/requests-sent.png)

- **Limit Results**: filter by status (Filled, Not Filled, Pending, Expired, Cancelled, Received, Returned, Checked
  In), time frame and ILL number. Filled, Not Filled and Pending are ticked by default.
- **Action** buttons on each row change with the status: **Cancel** while waiting for an answer; **Mark Received**
  when it was filled; then **Request Renewal** and **Return Item**; **Print Slip** for a label.
- **Perform Bulk Action** does the same for every ticked row: Cancel, Receive, Renew or Return.
- Staff with more than one library (extra LOC codes on their account) get a **Library** menu to switch between them or
  show all.

---

## 3. Requests your library received

`/lender-history`: everything other libraries have asked your library to lend.

![Requests Received: requests to answer, with Yes/No buttons, due dates, ship methods and check-in](screenshots/requests-received.png)

- New requests show **Yes, Will Fill** and **No, Can't Fill**.
- Filled requests show **Edit Due Date** and **Print Slip**. **Check Item Back In** appears once the borrower has
  returned the item, or 14 days after it was filled.
- When the borrower asks for a renewal, **Approve Renewal** and **Deny Renewal** appear.
- **Print Pull Slips for Selected** prints a slip for each ticked request to pull the items from the shelf.
- The **Requesting Library** filter finds requests from one library by name.

---

## 4. Answering a request

The lender's email links straight to `/respond` with the answer already chosen. The **Yes, Will Fill** and **No,
Can't Fill** buttons open the same page.

![Respond to a request: yes or no, due date, ship method and a note to the borrower](screenshots/respond-to-request.png)

- **Yes**: set the **due date** and the **ship method** (the list comes from Org Rules → Couriers / Ship Methods).
- **No**: choose a reason from the list (In Use, Lost, Non-Circulating, Not on shelf, and so on). With automatic fallback on, the
  request then moves to the borrower's next library.
- The **note** goes to the borrower in the email that the answer sends.

---

## 5. Managing all requests (administrators)

`/allrequests` (ILL administrators) and `/allrequests-ls` (system staff, for their own system's libraries): every
request in the consortium.

![All Requests: search by date, system, title, ILL number, lender, borrower and status; resend or delete](screenshots/all-requests.png)

- Search by date range, **Library System**, title, ILL number, lender, borrower and status.
- **Resend** sends the request email to the lender again (for example, after their ILL email address was fixed).
  For ILLiad libraries it submits the request to ILLiad again.
- **Delete** removes a request, for test requests or duplicates. It can't be undone.
- **Export CSV** downloads the current search as a spreadsheet.
- Notes from the borrower, the lender and renewals are shown under each request.

---

## 6. Statistics

### Your library

`/libstats` (borrowing) and `/liblenderstat` (lending) show your own library's numbers for any date range:

![Borrowing statistics for one library: totals by outcome, then by item type and by lending system](screenshots/library-statistics.png)

You get totals by outcome (filled, not filled, pending, expired, cancelled), then a breakdown by item type and by the
system of the other library, each with its own outcomes.

### The whole consortium (administrators)

`/stats` (all systems) and `/stats-ls` (system staff, their own system). Each report has its own date range:
borrowing and lending by system, borrowing and lending by library, expired requests, the top 10 borrowers and lenders,
and automatic fallback usage.

![System statistics: borrowing by system, by lending system and item type](screenshots/system-statistics.png)

![Top 10 libraries filling requests](screenshots/top-lenders.png)

Canceled requests are left out of every report, so a library that cancels and re-sends isn't counted twice.

---

## 7. Managing libraries

### The library directory (administrators)

`/adminlib` (ILL administrators, all libraries) and `/adminlib-ls` (system staff, their own system's libraries):

![Manage Libraries: filters, the library list with alias, participant, suspended, system and LOC code](screenshots/manage-libraries.png)

- **Filters**: libraries missing an alias or an ILL email, participants only, suspended only, or by system, name,
  alias, LOC code or email.
- **Add Library** and **Edit** open the full record: name, alias, system, LOC and OCLC codes, ILL email(s), address,
  loan types, delivery methods, suspension, and ILLiad settings.
- **Mass Suspend/Activate** suspends or reactivates many libraries at once (for example over a holiday). The nightly
  suspend job ends each suspension on its end date.
- **Export CSV** downloads the list.

The **alias** is what the request page uses to find a library from a catalog holding. If a library's copies never show
up on the request page, check its alias first. The **Missing alias** filter finds libraries without one.

### The public directory

`/illdir`: every participating library, its system and LOC code. Anyone can open it. Phone numbers and ILL emails are
shown only to signed-in staff.

![Directory of participating libraries](screenshots/ill-directory.png)

### Your own library's profile

`/libprofile`: library staff keep their own library's details up to date.

![Library Profile: contact details, ILL status and suspension, loan types and delivery methods](screenshots/library-profile.png)

- **ILL Email**: where new requests and reminders go. Separate several addresses with semicolons.
- **Suspended / Suspend Until**: stop receiving requests for a while (for a move, inventory or a holiday). Your
  library is shown greyed out as *suspended* on the request page until the end date.
- **Loan Types**: answer **No** for anything your library won't lend. The request page then won't offer your library
  for those item types (see **Item Types a Library Loans** in Org Rules).
- **Delivery Methods**: how you can ship and receive items.

---

## Who can see what

| Role | Can use |
| --- | --- |
| Library staff | Request, Requests Sent / Received, Respond, Renew, their own statistics, their Library Profile, the directory |
| Library System Staff | All of the above, plus requests, libraries, accounts and statistics for **their own system** (`-ls` pages) |
| ILL Administrator | All requests, libraries and statistics; ILL settings, Org Rules, user accounts |
| Administrator | Everything, including Database settings, security and the database check |

### When the ILL database can't be reached

If the ILL pages show an error instead of requests, an administrator should open **ILL → Database**. After Save, the
screen says whether the plugin can reach the ILL database, and if not, why: MySQL's own message, a saved password that
can't be decrypted (enter it again and save), or a missing certificate file.

![Database settings, connection error](screenshots/database-connection-error.png)

The directory (`/illdir`) is public, but phone numbers and ILL emails are shown only to signed-in staff.
