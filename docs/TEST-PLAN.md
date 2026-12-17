# Integration and acceptance test plan

The following test cases are **not executed against MySQL** in the build environment. Execute locally with XAMPP and document observed results, screenshots and fixes. Fixture and helper evidence is separate.

| ID | Test | Expected result |
|---|---|---|
| T01 | Import schema in phpMyAdmin | 7 tables, 8 products, 24 colours, 108 variants |
| T02 | Open home/shop | Correct 4 fresh arrivals and 8 products |
| T03 | Search unknown name | Empty result notice and reset link |
| T04 | Filter category, gender, size, colour, max price | Only matching active in-stock variants where size/colour filtered |
| T05 | Open blazer; select Sand then Rose | Correct label, image and inventory switch |
| T06 | Open UK/LK guide for blazer, shirt, trousers, tote | Corresponding guide and sample-data note |
| T07 | Set a variant to stock 0 via admin | Variant disabled in browser; tampered request rejected server-side |
| T08 | Add same variant twice | Quantity combined within stock limit |
| T09 | Add different colour of same item | Separate bag lines |
| T10 | Update quantity, remove last item | Totals update, empty bag feedback |
| T11 | Register, repeat same email | Account saved; duplicate rejected |
| T12 | Wrong password five times | Generic error, temporary rate limit |
| T13 | Edit profile and change password | Saved and new password works |
| T14 | Customer opens admin URL | Access denied |
| T15 | Checkout unauthenticated | Sign-in required, cart retained |
| T16 | COD checkout | Order + items persist, stock decreases, pending payment |
| T17 | Local card success | Demo status, no card data and no funds collected |
| T18 | Local card failure | Failed status and stock restored exactly once |
| T19 | Cancel pending order twice | Only first cancellation restores stock |
| T20 | Change posted price (if inserted manually) | Server uses stored price, ignores client price |
| T21 | Two sessions purchase final unit | One completes, other receives stock-change notice |
| T22 | Try other customer's order ID | Not found |
| T23 | Submit guest support ticket | Reference displayed and message saved |
| T24 | Admin replies, guest checks matching ref/email | Reply displayed; wrong email rejected |
| T25 | Signed-in customer checks ticket list | Only own tickets |
| T26 | Add product and two colour photos | Product visible; swatches display distinct uploaded photos |
| T27 | Upload PHP file as image | Rejected |
| T28 | Hide product | Removed from public catalogue, old orders preserved |
| T29 | Update fulfilment COD to Delivered | Payment marked paid only by admin |
| T30 | Sandbox checkout with valid config | Hosted PayHere sandbox accepts request; test card only |
| T31 | Valid sandbox callback | Verified paid status; duplicate callback no stock change |
| T32 | Forged callback / wrong amount | Rejected, payment unchanged |
| T33 | Sandbox failure or cancellation callback | Cancelled/failed and stock restored |
| T34 | Late verified success after cancellation | Review status; no automatic fulfilment |
| T35 | Mobile navigation and filters at 390px | Expand/collapse; no horizontal page overflow |
| T36 | Keyboard-only form navigation | Visible focus, reachable controls, dialog closes with Escape |
| T37 | Remove internet access / upload local photo | Local fallback or actual uploaded image displays |
| T38 | Browser DevTools / Lighthouse | Record measured accessibility, performance and network results; identify improvements |

## Executed checks
See HELPER-RESULTS.txt (15 checks), preview/RESULTS.txt (30 fixture layout checks and 4 interaction groups). PHP syntax and JS syntax passed. A mobile account grid overflow was detected and fixed; retest passed. The screenshots are isolated fixture renderings using local images and do not prove database or gateway functionality.
