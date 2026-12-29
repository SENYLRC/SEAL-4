# Public Requests: the "Request a Book" form

Public Requests lets library patrons ask for a book **without logging in**. The patron fills in a short form and picks
the library where they will collect the book. The plugin emails the request to that library, whose staff take it from there.

It is separate from the staff request form. A public request **does not create an interlibrary loan**: it gets no ILL
number, is not checked against the catalog, and does not appear in Borrowing Requests, Lending Requests or the statistics.
If the library needs to borrow the book, staff place the ILL request themselves.

The screenshots use test data for a made-up consortium, the Town Library Council.

- [Setting it up](#setting-it-up)
- [The Public Requests screen](#the-public-requests-screen)
- [Which libraries are offered](#which-libraries-are-offered)
- [What the patron sees](#what-the-patron-sees)
- [What the library receives](#what-the-library-receives)
- [Privacy](#privacy)
- [Spam protection](#spam-protection)
- [Troubleshooting](#troubleshooting)

---

## Setting it up

You need to be a WordPress administrator.

1. **Choose the library systems.** Go to **ILL → Public Requests**, check each system that takes part, and click
   **Save Public Requests**. No system is checked at first.
2. **Turn on the module.** Go to **ILL → Modules**, check **Public Book Requests**, and save. It is off by default.
3. **Put the form on a page.** Create or edit a WordPress page and add this shortcode:

   ```
   [ill_book_request]
   ```

4. **Test it.** Under **ILL → Contacts & Email**, set Email test mode to send all email to your test address. Submit a
   request on the page, check the email, then turn test mode off when you are ready for patrons to use the form.

You can do steps 1 and 2 in either order. The choices on the Public Requests screen are kept when the module is off.

## The Public Requests screen

![The Public Requests settings screen, with one of three library systems checked](screenshots/public-requests-settings.png)

The notice at the top says whether the module is on or off. Below it is one row for each library system:

| Column | What it means |
| --- | --- |
| **Offer** | Check the box to include this system's libraries in the form's **Pick up at** list. |
| **Library system** | The system's name and code, from **ILL → Org Rules → Library Systems**. |
| **Libraries offered** | How many of its libraries the form would offer. Select the count to see their names. |

- **"(1 suspended)"** after a count means that library is left out for now. It is grayed out in the list of names, with
  the date its suspension ends if one is set.
- **"(not in Org Rules)"** means the code was found on a library record, or in an earlier saved choice, but is not in the
  Library Systems list. Add it there to give it a proper name.
- **"None (no participating library with an ILL email)"** means checking the system would add nothing to the form.
- A note under the table counts any participating libraries that have **no system code**. They can't be offered until they have one.

The counts describe each system whether or not it is checked. Only checked systems appear on the form.
Changes to this screen are recorded in **ILL → Change History**.

## Which libraries are offered

A library appears in the **Pick up at** list only when all of these are true:

| Requirement | Where to change it |
| --- | --- |
| Its library system is checked | ILL → Public Requests |
| It is an ILL participant | Library Directory (`/adminlib`) |
| It has an ILL email address | Library Directory |
| It is not suspended | Library Directory. It returns to the list when the suspension is lifted. |

The choice is made by system: you can't leave out a single library in a checked system from this screen.

The list is checked again when a request is sent. If a library was suspended while the patron was filling in the form,
they are asked to choose another one.

## What the patron sees

![The Request a Book form](screenshots/public-request-form.png)

| Field | Required | Rules |
| --- | --- | --- |
| Book title | Yes | Up to 255 characters |
| Email address, phone number | At least one | Must look like a valid email address or phone number |
| Library card number | Yes | 3 to 30 letters, numbers, spaces or hyphens |
| Pick up at | Yes | One of the libraries offered, grouped by system when more than one system is offered |
| Note to the library | No | Up to 256 characters |

The card number's format is checked, but **not whether the card is real or active**. Library staff need to do that.

If something is missing or wrong, the form lists the problems and keeps what the patron typed. After a successful request
the page says that the chosen library will contact them. The patron does **not** get a confirmation email.

## What the library receives

![The email sent to the pickup library](screenshots/public-request-email.png)

The email goes to the pickup library's ILL email address, or to all of them if it has several. If the patron gave an
email address, replying to the message writes to the patron. If they gave only a phone number, staff need to call.

Staff should check the library card, look for the book in their own collection, and place an ILL request if they need to
borrow it. Then they let the patron know.

## Privacy

The plugin does not save public requests in its database: the email is the only copy, so a lost email can't be recovered
or sent again. There is one exception. While **Email test mode** is on, the test log under **ILL → Contacts & Email** keeps
the time, the library's address and the subject line, which includes the book title. It holds the last 100 emails.

The email contains the patron's contact details and card number. Libraries should handle and delete it according to their
own privacy policy.

## Spam protection

The form has no CAPTCHA. Instead:

- **A hidden field** that people don't see. If it is filled in, the request is dropped, although the page still says it was sent.
- **A minimum time.** A form sent within 3 seconds of being shown is refused.
- **A limit of 5 requests an hour** from one internet address. Everyone on a library's public computers may share one
  address, so a busy library can reach this limit.

If your site is behind a proxy or CDN, set **Real-IP header** in the Login Protection settings under **ILL → Security**.
Otherwise many visitors can look like one address and share the same limit.

## Troubleshooting

| What you see | Likely cause |
| --- | --- |
| Nothing where the form should be | The Public Book Requests module is off. |
| "Book requests are not available right now" | No system is checked, the checked systems have no library to offer, or the ILL database can't be reached. Administrators who are logged in see the reason on the page. |
| A library is missing from the list | Check the four requirements [above](#which-libraries-are-offered). |
| "The ILL database could not be read" on the settings screen | Check the connection under ILL → Database. |
| "Your request could not be sent. Please check the form and send it again." | The form was sent too quickly, or its hidden time stamp was missing or changed. Sending it again normally works. |
| "Too many requests have been sent from your connection" | The limit of 5 an hour was reached. |
| "Your request could not be sent right now" | WordPress could not send the email, or the library's ILL email address is not valid. |
| The page says it was sent, but the library got nothing | Check Email test mode first, then the library's ILL email address and spam folder. |
