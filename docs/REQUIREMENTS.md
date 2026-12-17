# Implementation traceability

Source: supplied Velvet Vogue 28-tab medium-fidelity Draw.io file and ESOFT Unit 13 Web Design and Development assignment, vocational scenario on page 7 and Activity 2 on pages 8–9.

| Wireframe | Implementation |
|---|---|
| D01 / M01 Home | Editorial hero, fresh arrivals, four products and footer; original headings and hierarchy retained |
| D02 / M02 / M03 Shop | Eight seed products, search, category, gender, size, colour and max-price filters; mobile collapsible filters |
| D03 / M04 Product | Product photo, colour-specific preview and inventory, quantity, product details, sizing & care, UK/LK modal |
| D04 / M05 Bag | Item, quantity, removal and server-calculated total |
| D05 / M06 Sign in | Authenticated customer or admin sign in, error feedback |
| D06 / M07 Create account | Customer registration, password rules and duplicate email checks |
| D07 / M10 Account | Profile edit, password update, history, support tickets |
| D08 / M08 Checkout | Contact/delivery fields, COD, local card test or hosted PayHere sandbox, order summary |
| D09 / M09 Confirmation | Reference, payment and fulfilment status, card payment step if required |
| D10 / M11 Support | Inquiry topics, ticket lookup, reply, FAQs and configured contact links |
| D11 / M12 Admin | Catalogue totals, visibility and edit; order and ticket management added |
| D12 / M13 Add product | Product details, size chart type, colour photo upload and stock management |
| D13 Feedback | Empty search/bag, login errors, inquiry success notices |
| M14 Navigation | Responsive expanded mobile navigation |
| S01 Components | Ink #282827, paper #FAF9F6, stone #E8E5DD, rose #DFC0B5; Noto Serif/Georgia and Inter/Arial fallback fonts; consistent buttons, controls and cards |

Functional acceptance criteria: all eight products available after seed import, filtered results match inputs, each colour renders its own image/preview and size-specific stock, out-of-stock variants cannot be ordered, customer registration/login/ownership works, cart totals and order item prices are computed on the server, COD and test card flows record explicit statuses, valid hosted callbacks alone mark sandbox payments paid, tickets save and admin replies can be retrieved, admin-only access controls protect catalogue updates.

Non-functional design: mobile layouts at 390px and desktop layouts at 1440px, semantic HTML, visible keyboard focus, form labels, alt text, native accessible dialog, prepared statements, password hashes, CSRF tokens, session role checks, server-side validation, stock transactions, restricted uploads, no payment card data. Production accessibility/security/performance audits remain required.

Design deviations: use real-product references online with local colour illustrations as fallback; added payment/delivery fields and support replies beyond original unpaid demo, UK/LK modal, admin colour-level inventory, configurable phone/email/WhatsApp. Delivery rate and example sizing chosen for demo, not from brief. Product photo sources and limitations are in IMAGE-REFERENCES.md.
