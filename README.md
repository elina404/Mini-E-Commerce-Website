# ShopEase — Mini E-Commerce Web App

PHP 8 + MySQL (PDO) + vanilla JS project fulfilling the assignment brief.

## 1. Requirements
- PHP 8.0+ with the `pdo_mysql` extension
- MySQL or MariaDB (e.g. via XAMPP / WAMP / MAMP, or a local `mysql` server)

## 2. Setup
1. **Create the database.** Import the schema (creates the `shop` database,
   all 6 tables, and seeds 16 sample products):
   ```
   mysql -u root -p < sql/schema.sql
   ```
   Or open phpMyAdmin → SQL tab → paste the contents of `sql/schema.sql` → Go.

2. **Set your DB credentials.** Edit `db.php` if your MySQL user/password
   differ from the defaults (`root` / empty password):
   ```php
   $DB_HOST = 'localhost';
   $DB_NAME = 'shop';
   $DB_USER = 'root';
   $DB_PASS = '';
   ```

3. **Run the app.** From the project root (the shop folder):
   ```
   php -S localhost:8000 -t .
   ```
   Then visit `http://localhost:8000/index.php`.
   (Or drop the whole `shop` folder into your XAMPP `htdocs` and visit
   `http://localhost/shop/index.php`.)

## 3. How it works / file map

| File | Purpose |
|---|---|
| `index.php` | Entry portal — Login & Sign Up tabs, auto-forwards logged-in users |
| `user/signup.php` | Validates + creates an unverified account, generates a 6-digit code |
| `user/confirm.php` | Verification screen (code shown on-screen simulates the "email"); resend has a 60s cooldown |
| `user/login.php` | Credential check, blocks unverified accounts, optional "Remember Me" cookie |
| `user/auth.php` | Main gateway: checks session → checks remember-me cookie → purges expired tokens → else shows Forbidden |
| `user/logout.php` | Destroys session + cookie (POST only) |
| `home.php` | Product grid, category filter, price sort, stock-aware Add to Cart |
| `about.php` | Company info page |
| `cart.php` | Session cart, remove items, transactional checkout (stock re-check → orders → order_items → stock decrement, all in one DB transaction) |
| `orders.php` | Past orders grouped by order, with a live JS delivery countdown |
| `includes/header.php` / `footer.php` | Shared layout + nav |
| `includes/require_login.php` | One-line guard included at the top of every protected page |
| `style.css` / `script.js` | Shared styling and the countdown-timer logic |
| `sql/schema.sql` | Full DB schema + seed data |

## 4. One spec note worth knowing about
The brief's bullet list for "Block Direct URL Browsing (POST only)" is repeated
under every Part A page, including `user/auth.php`. In practice `auth.php` is
only ever *reached* via a GET redirect (`header('Location: ...')`) from
`index.php`, `login.php`, and after a successful `confirm.php` verification —
so a strict POST-only guard there would break the very flow the page exists
for. I left that specific guard off of `auth.php` only, and documented why in
a comment at the top of that file. Every other page (`login.php`, `signup.php`,
`logout.php`) keeps the POST-only block exactly as specified. Worth a quick
mention to your instructor/TA if it matters for grading.

## 5. Testing the flow end-to-end
1. Sign up with a new email → you'll land on the verify screen with the code
   shown in a blue box (simulating the email).
2. Enter the code → redirected to login with a success message.
3. Log in (optionally check "Remember Me") → lands on the storefront.
4. Filter by category / sort by price, add a few items to your cart.
5. Go to Cart → Checkout → see the order confirmation and decremented stock.
6. Go to Orders → see your order grouped with a live countdown to a simulated
   5-day delivery date.
7. Logout → cookie and session are cleared; "Remember Me" will otherwise
   auto-login you next visit via `auth.php`.

## 6. Images
`assets/images/` currently contains simple generated placeholders (product
name on a colored square) so the site renders correctly out of the box. Swap
in real photos with the same filenames (`top1.jpg`, `shoe3.jpg`, `logo.png`,
`team.jpg`, etc.) whenever you're ready — no code changes needed.
