# FreshMart Mini

A 24-file, cornerstone-style rewrite of the full `freshmart/` project.
Same pipeline (login &rarr; browse &rarr; cart &rarr; checkout &rarr; staff
accepts &amp; delivers), but flat files, plain procedural PHP, one query
per line, and a comment at the top of every file explaining which
pipeline step it is. See the parent conversation for the full list of
features this version intentionally drops (categories/search/GST
breakdown/vendors/tests/etc.) to stay small.

## Setup

```
mysql -u root -e "CREATE DATABASE freshmart_mini CHARACTER SET utf8mb4;"
mysql -u root freshmart_mini < schema.sql
./serve.sh        # http://localhost:8000/
```

If your MySQL root user needs a password, or a different
host/user, edit the four `$DB_*` lines at the top of `db.php`.

## Demo logins

Password for both is `pass123`.

| Role     | Name    | Phone        |
|----------|---------|--------------|
| Staff    | Atindra | 9000000001   |
| Customer | Avik    | 9100000001   |

## The pipeline, file by file

1. **register.php** &mdash; new customer signs up, then is sent to
   `addresses.php?first=1` to optionally add a delivery address.
2. **login.php** + **login_check.php** &mdash; log in (form, then verify).
3. **products.php** &mdash; browse the shop.
4. **cart.php** &mdash; add / change qty / remove lines.
5. **addresses.php** &mdash; add and list delivery addresses, pick a
   default. Refuses to save the same address twice on one account.
6. **checkout.php** &mdash; place the order: choose delivery (with a
   saved address) or pickup, cash-on-delivery or pay online, now or
   scheduled for a future date, and only while the store is open (per
   `admin_settings.php`'s hours). Stock is deducted safely inside a
   transaction; the order lands with status `placed`. Scheduling for
   a future date is opt-in &mdash; choosing "now" (the default) behaves
   exactly as if scheduling didn't exist.
7. **orders.php** + **order_view.php** &mdash; customer tracks their
   own orders, and can cancel one themselves while it's still
   `placed` (a "Cancel order" button on `order_view.php`) &mdash; once
   staff accept it, only staff can cancel it from here on.
8. **staff_orders.php** &mdash; staff's landing page: a low-stock
   table, then the orders waiting on a decision (with a "When" column
   showing "Now" or the scheduled date). Accepting a `placed` order
   moves it to `accepted`, then `delivered`. Cancelling returns the
   stock to every product in that order.
9. **admin_orders.php** &mdash; staff's read-only history of every
   order, same "When" column.
10. **admin_products.php** &mdash; staff adds products / edits
    price and stock.
11. **admin_settings.php** &mdash; staff edits the store's opening
    hours per day, which `checkout.php` checks before letting anyone
    place an order.
12. **admin_demand.php** &mdash; staff's read-only view of every
    scheduled order line, grouped by delivery date, so staff can see
    what's been promised before the day arrives. This is a plain
    visibility list &mdash; nothing limits how much gets scheduled
    against a given day; `checkout.php` never checks it.
13. **profile.php** &mdash; any logged-in user (customer or staff)
    can view their own account and change their password.

Shared plumbing: **db.php** (connection + 3 tiny prepared-statement
helpers), **functions.php** (session/auth/escaping helpers, no SQL),
**header.php** / **footer.php** (shared page chrome), **style.css**,
**schema.sql**, **serve.sh**, **logout.php**.

## Security notes

- Every single SQL query in every file uses a **prepared statement**
  (`mysqli_prepare` + `mysqli_stmt_bind_param`) &mdash; user input is
  always bound as a parameter, never concatenated into the SQL
  string, so SQL injection is not possible here.
- Passwords are hashed with `password_hash()` / checked with
  `password_verify()` &mdash; never stored or compared as plain text.
- All dynamic output is passed through `h()` (`htmlspecialchars`)
  before being echoed into HTML, to prevent XSS.
- Every order-changing page re-checks `status = ?` before moving an
  order to its next status, and a customer's own pages always filter
  `WHERE user_id = ?` &mdash; so neither can be bypassed by editing a
  URL or form field by hand.
