# Org Rules walkthrough: setting up a consortium from scratch

**ILL → Org Rules** tells the request page how to turn a catalog search result into a list of libraries that can be
asked. Every consortium's catalogs are different, so a new site starts with these lists empty. This walkthrough sets
them up for a made-up consortium, step by step, and shows how to check the result.

[ORG-RULES.md](ORG-RULES.md) is the reference for every list and column. This page is the worked example. The
finished rules are in [examples/org-rules-example.json](examples/org-rules-example.json), ready to import (see
[Importing the example](#importing-the-example)).

- [The example consortium](#the-example-consortium)
- [How a holding becomes a library](#how-a-holding-becomes-a-library)
- [Before you start: three things to collect](#before-you-start-three-things-to-collect)
- [Step 1: Library systems and couriers](#step-1-library-systems-and-couriers)
- [Step 2: Which catalog system each location uses](#step-2-which-catalog-system-each-location-uses)
- [Step 3: How the library alias is chosen](#step-3-how-the-library-alias-is-chosen)
- [Step 4: Alias matching rules](#step-4-alias-matching-rules)
- [Step 5: Item types and exempt libraries](#step-5-item-types-and-exempt-libraries)
- [Step 6: Special cases and extra holdings lookups](#step-6-special-cases-and-extra-holdings-lookups)
- [Step 7: Test with a real record](#step-7-test-with-a-real-record)
- [Importing the example](#importing-the-example)
- [Common problems](#common-problems)

---

## The example consortium

The **Town Library Council** has two library systems and some direct members:

| Code | Name | Libraries | Catalog |
| --- | --- | --- | --- |
| `RVL` | River Valley Library System | 4 public libraries | One shared **Polaris** catalog. Each copy's location is the library's short name, e.g. `Northfield PL`. |
| `LSS` | Lakeside School Library System | 2 school libraries | One shared **OPALS** catalog. Copy locations look like `Lakeview HS - Library`. |
| `TLC` | Town Library Council members | 2 colleges, a hospital library, a historical society | Each has its own catalog: two **Alma**, one **Koha**. |

Every library has a record in **Manage Libraries** with a name, a system code, a LOC code and an **alias**: the text
the request page uses to recognise the library in catalog results.

| Library | System | Alias |
| --- | --- | --- |
| Brookside Public Library | RVL | `Brookside PL` |
| Northfield Public Library | RVL | `Northfield PL` |
| Lakeview High School Library | LSS | `Lakeview HS` |
| Riverbend State University Library | TLC | `Riverbend State University` |
| Harbor Point Hospital Medical Library | TLC | `Harbor Point Hospital` |

---

## How a holding becomes a library

The catalog search returns, for each record, a list of **catalog locations** (one per catalog searched), each with its
**holdings** (copies). For every copy, the request page does this:

1. **Which catalog system is this?** It looks up the catalog location's name in *Catalog Type per Location*
   (Step 2). `River Valley Library System` → `Polaris`.
2. **What text identifies the library?** *How the Library Alias Is Chosen* (Step 3) says whether to use the catalog
   location's name or the copy's own location. Polaris → the copy's location, `Northfield PL`.
3. **Which library is that?** It looks for a library whose **alias** equals that text, unless an *Alias Matching
   Rule* (Step 4) says to match by "starts with" or "contains", or to cut the text first.
4. **Can that library be asked?** The library must be a participant, have an ILL email and not be suspended. The copy
   must be available. The library must loan this item type (Step 5), unless it's exempt.
5. The library is **offered**, **greyed out** (shown with the reason) or **hidden**.

Each step below sets up one of these lookups.

---

## Before you start: three things to collect

1. **Your systems' codes and names.** The codes are what's stored in the `system` column of each library record.
2. **The catalog location names, exactly as the search service reports them.** The easiest way to see them: set up
   Step 1, then open any request with `&ill_debug=1` added to the address (Step 7). The **Catalog location**
   column lists every name. Copy them from there, because spelling and spaces must match.
3. **Each library's alias**, and what the copies' own locations look like in each catalog. The debug table shows those
   too, in the **Holding location** column.

---

## Step 1: Library systems and couriers

**Library Systems**: one row per system code. The name is shown in menus, the directory, the request page and
statistics.

**Couriers / Ship Methods**: the choices a lender sees when saying Yes. The code is saved on the request; the name is
shown.

![Org Rules: Library Systems and Couriers / Ship Methods](screenshots/org-rules-systems.png)

As text (*Edit as text*, one row per line, cells separated by `|`):

```
RVL|River Valley Library System
LSS|Lakeside School Library System
TLC|Town Library Council members
```

```
usps|US Mail
courier|Council Courier
ups|UPS
fedex|FedEx
other|Other
```

Tips:

- A code on a library record that isn't in this list still works, but the code is shown instead of a name.
- Don't change a courier's code once requests use it: old requests would show the bare code.

---

## Step 2: Which catalog system each location uses

**Catalog Type per Location** maps each catalog location name to a catalog system. The system decides, in Step 3, how
copies are matched to libraries.

```
River Valley Library System|Polaris
Lakeside School Library System|OPALS
Riverbend State University|Alma
Cedar Falls Community College|Alma
Harbor Point Hospital|Koha
```

- The name must match the search service's name exactly (upper and lower case don't matter).
- A location that isn't listed gets no catalog system. Its copies are then matched by their own location, like a
  Polaris or OPALS catalog. In the test in Step 7, "Hilltop Academy" isn't listed and no library matches it.
- The catalog system is a label you choose. Two catalogs on the same software that behave differently can get
  different labels (for example `Innovative` and `InnovativeShared`), each with its own row in Step 3.

---

## Step 3: How the library alias is chosen

**How the Library Alias Is Chosen** says, for each catalog system, which text identifies the library:

| Use | Meaning | Use it for |
| --- | --- | --- |
| **The catalog location name** (`name`) | The whole catalog is one library. Every copy belongs to the library whose alias is the catalog's name. | A college's own catalog (Alma here) |
| **The holding's own location** (`local`, the default) | A shared catalog: each copy's location names its library. | Shared system catalogs (Polaris, OPALS, Koha here) |
| **The holding location, trimmed at its last "-"** (`uhls`) | A shared catalog whose locations add a branch or collection after a `-`. | One specific older catalog setup; prefer Split in Step 4 |

```
Alma|name
Polaris|local
OPALS|local
Koha|local
```

So for a Riverbend State University copy (Alma) the alias is `Riverbend State University`, whatever the copy's shelf
location says. For a River Valley copy (Polaris) it's the copy's location, such as `Northfield PL`.

---

## Step 4: Alias matching rules

By default the alias text must **equal** a library's alias. **Alias Matching Rules** loosen that for one catalog
location at a time. Our two catalogs need it:

![Org Rules: Catalog Type per Location, How the Library Alias Is Chosen and Alias Matching Rules](screenshots/org-rules-matching.png)

```
River Valley Library System|contains|no|RVL
Lakeside School Library System|prefix|yes|LSS
```

**Rule 1, River Valley Library System: Contains, only system RVL.** Some River Valley copies give only part of the
library's name as their location, like `Northfield` or `Westwood`, while the aliases are `Northfield PL` and
`Westwood PL`. With *Contains*, a library matches when its alias contains the copy's location text, so `Northfield`
finds `Northfield PL`. Because *contains* is loose, **Only these
systems = RVL** makes sure a River Valley copy can only ever match a River Valley library, never a college whose
alias happens to contain the same words.

**Rule 2, Lakeside School Library System: Starts with, Split = Yes, only system LSS.** OPALS reports locations like
`Lakeview HS - Library` and `Stonebridge MS - Media Center`.
- **Split** cuts the text at the first `:`, `-` or `/` and keeps the part before it: `Lakeview HS`. A location
  without any of those characters matches nothing, so stray copies don't match by accident.
- **Starts with** then matches a library whose alias begins with `Lakeview HS`.

| Name match | The library's alias must… |
| --- | --- |
| Exactly (`exact`, the default) | equal the text |
| Starts with (`prefix`) | begin with the text |
| Contains (`contains`) | contain the text |

Good to know:

- **Only these systems** is used with *Starts with* and *Contains*. An *Exactly* match is already precise, so the
  system list is ignored there.
- Leave *Only these systems* empty (or `*`) to let any library match.
- If two libraries could match, the first one found is used. Make aliases distinctive enough that this can't happen.

---

## Step 5: Item types and exempt libraries

The catalog gives every record an item type (`book`, `video-dvd`, `journal`…). **Item Types a Library Loans** links
each one to a loan setting on the library record (the *Loan Types* on the Library Profile):

```
book|book_loan
book (large print)|book_loan
journal|ejournal_request
book (electronic)|ebook_request
recording|av_loan
video|av_loan
video-dvd|av_loan
audio|av_loan
music-score|theses_loan
map|theses_loan
other|any
```

- A library whose setting is **No** for that type is shown greyed out: *Library not loaning this material type*.
- `any` means every library can be asked for that type.
- To keep one system from ever being asked for a type, add `deny:` and the codes, e.g. `other|any|deny:LSS` (no
  "other" requests to school libraries).
- **While this list is empty, item types aren't checked at all.** Once it has rows, a type that isn't listed is
  refused. Look at the debug table's *item type* to find types you've missed. A request with no item type is
  always allowed.

**Libraries Exempt from Item-Type Checks**: libraries offered for every item type, whatever their loan settings say.
In the example, the university will consider anything:

```
Riverbend State University Library
```

Use the library's name exactly as in Manage Libraries.

---

## Step 6: Special cases and extra holdings lookups

Most sites need neither. The example uses only the second one.

**Special Cases** (leave empty unless you need them):

- `require|Example University|Downtown Campus`: for a catalog location whose name contains "Example University", only
  copies whose own location contains "Downtown Campus" count as available. Use it when one catalog covers a large
  institution but only one part of it does ILL.
- `allow-type|Innovative|Special Collection`: copies at that exact location in that catalog system skip the item-type
  check.

**Extra Holdings Lookups**: some catalogs (often Koha) list copies only in the MARC record. This says which MARC field
holds each copy and which subfields hold its location, call number and availability:

```
type:Koha|d952|sb|so|s7
```

This means: for every catalog whose system is Koha, read each field 952 as one copy, with location in subfield b, call
number in o and availability in 7. Change it only with a sample MARC record in front of you. See
[ORG-RULES.md](ORG-RULES.md#extra-holdings-lookups) for per-catalog exceptions and call numbers outside the copy field.

---

## Step 7: Test with a real record

1. Sign in as an administrator, search the catalog for a title several libraries own, and click **Request**.
2. Add `&ill_debug=1` to the end of the address and reload.
3. Under the library list, **Administrator view: how each holding was handled** lists every copy:

![The administrator view on the request page: each holding, the alias used, the library found and the result](screenshots/request-holdings-check.png)

Reading the example row by row:

| Row | What happened | Rule that did it |
| --- | --- | --- |
| River Valley, `Northfield PL` | Offered: Northfield Public Library (RVL) | Polaris → holding location (Step 3), contains + RVL (Step 4) |
| River Valley, `Elm Valley FL` | Greyed out: the library is suspended | Library record (suspension), not a rule |
| Lakeside, `Lakeview HS - Library` | Offered: Lakeview High School Library | Split at `-`, then starts with (Step 4) |
| Lakeside, `Stonebridge MS - Media Center` | Hidden: the copy is checked out | Availability from the catalog |
| Riverbend State University | Offered: matched by the catalog's own name | Alma → catalog location name (Step 3) |
| Cedar Falls Community College | Hidden: checked out | Availability from the catalog |
| Hilltop Academy | Hidden: *No alias match* | Not in Step 2, and no library has that alias |

To fix the last row, give the library the alias `Hilltop Academy Library` (its copies' location). Or list `Hilltop Academy`
in Step 2 with a catalog system that uses the catalog location name, and give the library the alias `Hilltop Academy`.

The page offers the libraries that passed every check:

![The request page's library list for the same record](screenshots/request-form.png)

Change a rule, save, reload the request page and look again. Every change is recorded under **Change history** at the
bottom of Org Rules, so you can see who changed what, and when.

---

## Importing the example

At the bottom of Org Rules, **Move these rules to another site** shows all your rules as one block of text (JSON), and
has a box to import such a block. Use it to copy rules from a test site to the live site, or to start from the
example:

1. Open [examples/org-rules-example.json](examples/org-rules-example.json) and copy all of it.
2. Paste it into the import box, tick the confirmation and import.

The block looks like this:

```json
{
  "format": "seal-org-rules",
  "version": 1,
  "lists": {
    "systems": "RVL|River Valley Library System\nLSS|Lakeside School Library System",
    "alias": "River Valley Library System|contains|no|RVL"
  }
}
```

- `lists` holds one entry per list, the same text as *Edit as text*, with `\n` between rows. The list names are
  `systems`, `couriers`, `catalogs`, `behaviour`, `alias`, `itemtypes`, `exempt`, `special`, `extra`, `crons` and
  `closures`.
- **Only the lists in the file are replaced.** Leave a list out of `lists` to keep what the site already has. For
  example, import only `systems` and `catalogs` to update those and keep the site's own item types and couriers.
- An empty string (`"special": ""`) empties that list.
- Each imported list is recorded in Change history.

---

## Common problems

| You see | Check |
| --- | --- |
| A catalog's copies never show up, not even in the debug table | The catalog only lists copies in MARC: add an **Extra Holdings Lookup** (Step 6). |
| *No alias match* for copies you expect to match | Compare the **Alias used** column with the library's alias in Manage Libraries. Spelling, spaces and punctuation must agree, unless a matching rule (Step 4) loosens it. |
| A copy matched the **wrong** library | A *Contains* or *Starts with* rule is too loose: add **Only these systems**, or make the alias more specific. |
| Every library is greyed out with *not loaning this material type* | The item type isn't in **Item Types a Library Loans** (Step 5), so it's refused. Add a row for it. |
| One library is always greyed out for a type | Its Loan Types setting is No (Library Profile), or a `deny:` covers its system. |
| A college's copies match no library | Its catalog system uses the holding's location, but the college's alias is the catalog name: set that system to **The catalog location name** (Step 3). |

More messages and their meaning: [ORG-RULES.md → What the messages mean](ORG-RULES.md#what-the-messages-mean).
