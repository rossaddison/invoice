<?php

declare(strict_types=1);

// Note this is the only file that gets adjusted during development.
// Use: Copied to the English folder located under src/Invoice/Language/English as app_lang.php
//      by function GeneratorController google_translate_lang during translating
//      If the google_translate_lang route is 'diff' and not 'app' the
//      the desired translation locale folder e.g 'de' is compared with
//      app_lang and any translation key-value pairs that the 'de' folder
//      does not have is output to the outputoverwrite folder.
$picc = 'Peppol Item Classification Code';
$referToConfigParamsArray = ' Refer to config params array.';
$dotDotSettings = '..Settings';
$dotDotGeneral = '..General';
return [
  'account.information' => 'Account Information',
  'active' => 'Active',
  'active.not' => 'Inactive',
  'add' => 'Add',
  'add.invoice' => 'Add Invoice',
  'add.client' => 'Add Client',
  'add.family' => 'Add Family',
  'add.files' => 'Add Files...',
  'add.invoice.tax' => 'Add Invoice Tax',
  'add.new.row' => 'Add new row',
  'add.note' => 'Add Note',
  'add.notes' => 'Add Notes',
  'add.payment.provider' => 'Add a Payment Provider',
  'add.product' => 'Add product',
  'add.quote' => 'Add Quote',
  'add.quote.tax' => 'Add Quote Tax',
  'add.task' => 'Add task',
  'add.unit' => 'Add Unit',
  'address' => 'Address',
  'administrator' => 'Administrator',
  'after.amount' => 'After Amount',
  'after.amount.space' => 'After Amount with'
    . ' nonbreaking space',
  'aging' => 'Invoice Aging',
  'aging.1.15' => '1 - 15 Days',
  'aging.16.30' => '16 - 30 Days',
  'aging.above.30' => 'Above 30 Days',
  'alert.no.client.assigned' => 'No client assigned'
    . ' to this project.',
  'alert.no.tasks.found' =>
    'No tasks found for this project.',
  'alert.task.delete' =>
    'Caution! You want to delete a task that was used'
    . ' to generate an invoice.',
  'all' => 'All',
  'allowance.or.charge' =>
    'Peppol Allowance or Charge'
    . '  for Invoice Overall A/C or Invoice Line Item A/C',
  'allowance.or.charge.add' =>
    'Add Parent Document Level Allowance'
    . ' or Charge (See options on Invoice View for Adding'
    . ' Inv Allowance or Charges)',
  'allowance.or.charge.allowance' =>
    'Allowance',
  'allowance.or.charge.allowance.vat' =>
    'VAT on allowance',
  'allowance.or.charge.allowance.tax' =>
    'Tax on allowance',
  'allowance.or.charge.amount' =>
    'Amount (variable: (mfn x base) / 100 or fixed)',
  'allowance.or.charge.amount.fixed.must.be.positive' =>
    'Fixed amount must be greater than 0.',
  'allowance.or.charge.base.amount' =>
    'Base Amount (Must exist if MFN > 1)',
  'allowance.or.charge.base.amount.required.when.mfn.set' =>
    'Base amount must be greater than 0 when multiplier factor is set.',
  'allowance.or.charge.charge' => 'Charge',
  'allowance.or.charge.charge.vat' => 'Vat on charge',
  'allowance.or.charge.charge.tax' => 'Tax on charge',
  'allowance.or.charge.edit.allowance' => 'Edit',
  'allowance.or.charge.edit.charge' => 'Edit',
  'allowance.or.charge.index' => 'Index of Allowance or'
    . ' Charges relative to line item',
  'allowance.or.charge.inv' => 'Invoice Allowance or Charge',
  'allowance.or.charge.quote' => 'Quote Allowance or Charge',
  'allowance.or.charge.inv.add' => 'Add Invoice Allowance or Charge',
  'allowance.or.charge.quote.add' => 'Add Quote Allowance or Charge',
  'allowance.or.charge.item' => 'Invoice Item Allowance or Charge',
  'allowance.or.charge.item.invoice' => 'Invoice Item Allowance or Charge',
  'allowance.or.charge.item.quote' => 'Quote Item Allowance or Charge',
  'allowance.or.charge.item.add' => 'Allowance/Charge'
    . ' Add',
  'allowance.or.charge.level' => 'Level (⬅ ️Overall,'
    . ' Line Item ➡)',
  'allowance.or.charge.multiplier.factor.numeric' =>
    'Multiplier Factor Numeric: greater than 1 =>'
    . ' used, 0 or 1 => not used',
  'allowance.or.charge.reason' => 'Reason',
  'allowance.or.charge.reason.code' => 'Reason Code',
  'allowance.or.charge.shipping.handling.packaging' =>
    'Shipping/Handling/Packaging',
  'allowance.or.charge.shipping.handling.packaging.vat' =>
    'VAT on Shipping/Handling/Packaging',
  'allowance.or.charge.shipping.handling.packaging.tax' =>
    'Tax on Shipping/Handling/Packaging',
  'already.paid' => 'This invoice was already paid.',
  'amount' => 'Amount',
  'amount.payment' => 'Payment Amount to be paid in full',
  'amount.inv.item' => 'Invoice Item Amount',
  'amount.quote.item' => 'Quote Item Amount',
  'amount.add' => 'Invoice Item Amount Add',
  'amount.due' => 'Amount Due',
  'amount.no' => 'There is no Invoice Amount',
  'amount.settings' => 'Amount Settings',
  'amounts' => 'Invoice Amounts',
  'any.family' => 'Any family',
  'app.cdn.not.node.module' => 'Use AppCdnAsset'
    . ' (Not AppNodeModulesAsset)',
  'apply.after.item.tax' => 'Apply After Item Tax',
  'apply.before.item.tax' => 'Apply Before Item Tax',
  'approve' => 'Approve',
  'approve.this.quote' => 'Approve This Quote',
  'approved' => 'Approved',
  'archive' => 'Archive the pdf at Uploads/Archive',
  'as4.messages.log' => 'AS4 Messages',
  'assign.client' => 'Assign Client',
  'assign.client.on.signup' => 'Assign a client to'
    . ' user upon signing up.',
  'assign.client.on.signup.default.age.minimum.eighteen' =>
    'Assign a client with default minimum'
    . ' age of eighteen to the user upon signing up.',
  'assign.client.on.signup.done' => 'Assigned a client'
    . ' to user upon signing up.',
  'assigned.clients' => 'Assigned Clients',
  'attachment.list' => 'Attachment List',
  'attachments' => 'Attachments',
  'autofit.columns' => 'Auto-fit column widths to content',
  'automatic.email.on.recur' => 'Automatically Email'
    . ' recurring invoices',
  'back' => 'Back',
  'backup' => 'Backup',
  'backup.database' => 'Database Backup',
  'backup.database.description' => 'Download a compressed copy of the entire'
    . ' database — every table, structure and data — as a single .sql.gz'
    . ' file. Keep it somewhere safe outside this server.',
  'backup.database.download' => 'Download Database Backup',
  'backup.download.failed' => 'Database backup failed',
  'balance' => 'Balance',
  'balance.does.not.equal.zero' => 'Balance does not'
    . ' equal zero. Status is Paid therefore '
    . 'Balance should be zero. ',
  'base.invoice' => 'Base Invoice',
  'bcc' => 'BCC',
  'bcc.mails.to.admin' => 'Send all outgoing emails'
    . ' as BCC to the admin account',
  'bcc.mails.to.admin.hint' => 'The admin account'
    . ' is the account that was created while'
    . ' installing InvoicePlane.',
  'before.amount' => 'Before Amount',
  'bill.to' => 'Bill To',
  'birthdate' => 'Birthdate',
  'body' => 'Body',
  'boolean' => 'Boolean',
  'bootstrap5' => 'Bootstrap 5',
  'bootstrap5.alert.close.button.font.size' =>
    'Alert Close Button Font Size',
  'bootstrap5.alert.message.font' => 'Alert Message Font',
  'bootstrap5.alert.message.font.size' =>
    'Alert Message Font Size',
  'bootstrap5.calendar.accent.color' =>
    'Calendar Accent Color',
  // Bare Bootstrap variant-name labels, shared by any accent/variant
  // picker (currently just partial_calendar.php's dropdown options) --
  // 'success'/'warning' already exist elsewhere in this file, reused here.
  'primary' => 'Primary',
  'secondary' => 'Secondary',
  'danger' => 'Danger',
  'info' => 'Info',
  'dark' => 'Dark',
  'bootstrap5.cdn.not.node.module' => 'Bootstrap5 Cdn (Not Node Module)',
  'bootstrap5.layout.guest.navbar.font' =>
    'Layout Guest Navbar Font',
  'bootstrap5.layout.guest.navbar.font.size' =>
    'Layout Guest Navbar Font Size',
  'bootstrap5.layout.invoice.navbar.font' =>
    'Layout Invoice Navbar Font',
  'bootstrap5.layout.invoice.navbar.font.size' =>
    'Layout Invoice Navbar Font Size',
  'bootstrap5.layout.invoice.navbar.sticky' => 'Sticky Navbar',
  'bootstrap5.layout.invoice.navbar.sticky.hint' =>
    'Keeps the top navbar pinned in place while the page scrolls'
    . ' underneath it. Saved immediately — effect visible on your next'
    . ' page load.',
  'bootstrap5.layout.main.navbar.font' =>
    'Layout Main Navbar Font',
  'bootstrap5.layout.main.navbar.font.size' =>
    'Layout Main Navbar Font Size',
  'bootstrap5.form.font.size' =>
    'Form Font Size (px)',
  'bootstrap5.slider.thickness' =>
    'Slider Thickness (px)',
  'bootstrap5.checkbox.size' =>
    'Checkbox Size (px)',
  'bootstrap5.form.input.height' =>
    'Form Input Height (px)',
  'bootstrap5.sidebar.background' =>
    'Sidebar Background Colour',
  'bootstrap5.sidebar.guest.background' =>
    'Guest Sidebar Background Colour',
  'bootstrap5.offcanvas.enable' =>
    'Enable Offcanvas',
  'bootstrap5.offcanvas.placement' =>
    'Offcanvas Placement e.g. top, bottom,'
    . ' start i.e left, end i.e right',
  'breadcrumb.product.index' => 'Product Index',
  'breadcrumb.product.property.index' => 'Product Property Index',
  'calculate.discounts' => 'Calculate Discounts',
  'calendar' => 'Calendar',
  'calendar.day.1' => '1 Day',
  'calendar.day.15' => '15 Days',
  'calendar.day.2' => '2 Days',
  'calendar.day.3' => '3 Days',
  'calendar.day.30' => '30 Days',
  'calendar.day.4' => '4 Days',
  'calendar.day.5' => '5 Days',
  'calendar.day.6' => '6 Days',
  'calendar.month.1' => '1 Month',
  'calendar.month.10' => '10 Months',
  'calendar.month.11' => '11 Months',
  'calendar.month.2' => '2 Months',
  'calendar.month.3' => '3 Months',
  'calendar.month.4' => '4 Months',
  'calendar.month.5' => '5 Months',
  'calendar.month.6' => '6 Months',
  'calendar.month.7' => '7 Months',
  'calendar.month.8' => '8 Months',
  'calendar.month.9' => '9 Months',
  'calendar.week.1' => '1 Week',
  'calendar.week.2' => '2 Weeks',
  'calendar.week.3' => '3 Weeks',
  'calendar.week.4' => '4 Weeks',
  'calendar.year.1' => '1 Year',
  'calendar.year.2' => '2 Years',
  'calendar.year.3' => '3 Years',
  'calendar.year.4' => '4 Years',
  'calendar.year.5' => '5 Years',
  'can.be.changed' => 'Can be changed',
  'cancel' => 'Cancel',
  'canceled' => 'Cancelled',
  'cannot.delete' => 'Cannot delete. Delete associated records first',
  'case.date' => 'Case Date',
  'case.number' => 'Case Number',
  'capture.gps.on.send' => 'Capture GPS Location When Releasing to Sent',
  'capture.gps.on.send.description' =>
    'Reserved for a future worker/manager status workflow (started/'
    . ' completed statuses between draft and sent, with a "worker" role'
    . ' scoped to only their allocated jobs) — not built yet, so turning'
    . ' this on currently has no effect.',
  'cash.discount' => 'Cash Discount',
  'category.primary' => 'Category Primary',
  'category.secondary' => 'Category Secondary',
  'caution.delete.invoices' => 'Testing Only:'
    . ' Delete all invoices and related records.'
    . ' (See function inv/flush)',
  'caution.deleted.invoices' => 'Testing Only:'
    . ' All invoice and related fields'
    . ' have been deleted.',
  'cart.insufficient.stock' => 'We only had enough in stock to add part of'
    . ' what you asked for — your cart has been updated to the largest'
    . ' quantity currently available.',
  'cc' => 'CC',
  'change.client' => 'Change Client',
  'change.log' => 'Change log',
  'change.log.action' => 'Action',
  'change.log.changes' => 'Changes',
  'change.log.guest' => 'Guest or system',
  'change.log.deleted.user' => 'Deleted user',
  'change.log.revert' => 'Revert',
  'change.log.reverted' => 'Reverted',
  'change.log.revert.title' => 'Revert this change',
  'change.log.revert.confirm' => 'Put the old values back',
  'change.log.revert.now' => 'Now',
  'change.log.revert.to' => 'Will go back to',
  'change.log.revert.done' => 'The change was reverted, and the reversal is in the log.',
  'change.log.field' => 'Field',
  'change.log.refuse.reverted' => 'This change has already been reverted.',
  'change.log.refuse.not.update' => 'Only an update can be reverted.',
  'change.log.refuse.masked' => 'A secret value was hidden in the log, so it cannot be put back.',
  'change.log.refuse.paid' => 'A change to or from the paid status moves payments and balances too, so it cannot be put back here. Correct the payment instead.',
  'change.log.refuse.missing' => 'The record no longer exists.',
  'change.log.refuse.changed' => 'The record has been changed since, so reverting would overwrite a later edit.',
  'change.log.refuse.unreadable' => 'This log row cannot be read, so it cannot be reverted.',
  'change.log.route' => 'Route',
  'change.log.table' => 'Table',
  'change.log.user.id' => 'User id',
  'change.log.when' => 'When',
  'change.log.who' => 'Who',
  'change.password' => 'Change Password',
  'checkout' => 'Checkout',
  'checking.for.news' => 'Checking for News...',
  'checking.for.updates' => 'Checking for Updates...',
  // Was missing entirely — App\Webshop\Checkout\CheckoutController::
  // submit() has called translate('checkout.failed') since the original
  // webshop merge, silently falling back to the raw key. Same bug class
  // as 'error_duplicate_file' found live this session (see
  // ExchangeRateUpdateService's own siblings for context) — a translate()
  // call with no matching resources/messages entry anywhere.
  'checkout.failed' => 'Sorry, we could not place your order.'
    . ' Please try again.',
  // The order is placed but the customer is not signed in (see App\Api\OrderService).
  'checkout.placed' => 'Thank you, your order has been placed. To view your invoice, sign in with the email'
    . ' address you gave; if you have not signed in before, use Forgot password to choose a password.',
  'city' => 'City',
  'claim' => 'Started a Legal Claim',
  'cldr' => 'en',
  'client' => 'Client',
  'client.access' => 'Client Access',
  'client.add' => 'Client Add',
  'client.age' => 'Age',
  'client.age.hint' => 'This field is required'
    . ' and the client should legally'
    . ' be at least 16 years of age',
  'client.already.exists' => 'Client already exists!',
  'client.birthdate.hint' => 'If the birthdate'
    . ' is not known, enter 01/01/1901',
  'client.building.number' => 'Client Building Number',
  'client.contract.period.end' => 'Period End',
  'client.contract.period.start' => 'Period Start',
  'client.contract.reference' => 'Contract Reference',
  'client.custom' => 'Client Custom',
  'client.custom.add' => 'Client Custom Add',
  'client.deactivate.warning' =>
    'Warning: Invoices and related source documentation, will not be viewable'
    . ' if the client is not active.',
  'client.delete.history.exits.no' =>
    'Cannot delete. Client History exists.',
  'client.detail.changes' =>
    'Please send us an email if this detail changes.',
  'client.error.summary' => 'Error Summary',
  'client.form' => 'Client Form',
  'client.frequency' => 'Client Frequency',
  'client.group' => 'Client Group',
  'client.has.not.assigned' =>
    'These clients have not been assigned'
    . ' to a user account.'
    . ' One or more clients per user account.',
  'client.has.not.user.account' => 'This client'
    . ' does not have a user account or is not currently assigned to a user.'
    . '1. Ensure Client is Signed up i.e'
    . 'has a user account or assign this'
    . 'client to a user currently registered.'
    . '2. Settings ... Invoice User Account ... Add a User Account'
    . '3. Assign this client to the user account'
    . '4. Invoices and Quotes will not be able'
    . 'to be created for this Client in this current state.',
  'client.has.user.account' => 'User Account',
  'client.import.list.blank' => 'Client Import List Blank',
  'client.name' => 'Client Name',
  'client.not.allocated.to.user' => 'Client not'
    . ' allocated to user',
  'client.not.found' => 'Client not found',
  'client.note' => 'Client Note',
  'client.note.add' => 'Client Note Add',
  'client.note.date' => 'Client Date',
  'client.note.view' => 'Client Note View',
  'client.notes' => 'Client Notes',
  'client.number' => 'Client Number',
  'client.telegram.chat.id' => 'Telegram Chat ID',
  'client.po.number' => 'Customer Purchase Order Number',
  'client.po.person' => 'Customer Purchase Order Contact',
  'client.peppol' => 'Client Peppol Details',
  'client.peppol.accounting.cost' => 'Client Accounting'
    . ' Cost Code for Bookkeeping',
  'client.peppol.add' => 'Add Peppol details for e-Invoicing',
  'client.peppol.buyer.reference.default' =>
    'Buyer Reference:'
    . ' If no Client Purchase Order Contact Person'
    . ' is specified by the client, this is the'
    . ' default Buyer Reference or person Ordering.',
  'client.peppol.buyer.reference.example' =>
    'eg. name of the person normally ordering,'
    . ' employee number of the person normally'
    . ' ordering or a code identifying'
    . ' this person or department/group',
  'client.peppol.clientpeppols.form' =>
    'Accounting Client/Customer Party Form',
  'client.peppol.edit' => 'Edit Peppol details for e-Invoicing',
  'client.peppol.endpointid' => 'End Point ID',
  'client.peppol.endpointid.schemeid' =>
    'End Point ID -  schemeID based on '
    . 'EAS (Electonric Address Scheme) 4 digit code eg. 0192',
  'client.peppol.financial.institution.branchid' =>
    'Financial Institution Branch Id',
  'client.peppol.identificationid' => 'Identification ID',
  'client.peppol.identificationid.schemeid' =>
    'Identification ID - schemeID',
  'client.peppol.legal.entity.company.legal.form' =>
    'Legal Entity Company Legal Form -'
    . ' Additional Legal Information'
    . ' relevant to the Seller eg. Share Capital',
  'client.peppol.legal.entity.companyid' =>
    'Legal Entity Company ID',
  'client.peppol.legal.entity.companyid.schemeid' =>
    'Legal Entity Company ID - schemeID',
  'client.peppol.legal.entity.registration.name' =>
    'Legal Entity Registration Name',
  'client.peppol.not.found' =>
    'The client or customer has not setup'
    . ' their Peppol details.',
  'client.peppol.not.found.accounting.cost' =>
    'Not Found: Accounting Cost or a textual value'
    . ' that specifies where to book the relevant'
    . ' data into the Buyers financial accounts.',
  'client.peppol.not.found.delivery.location' =>
    'Delivery location Country Name not found',
  'client.peppol.not.found.id' => 'The client'
    . ' has not filled in their Account Id'
    . ' under their Client Peppol details online.',
  'client.peppol.not.found.id.supplier.assigned' =>
    'Client Peppol Supplier Assigned Account Id Not Found',
  'client.peppol.not.found.invoice' => 'No Linked Invoice Found',
  'client.peppol.not.found.purchase.order' => 'The Sales Order'
    . ' has no Purchase Order Number associated with it',
  'client.peppol.not.found.purchase.order.item.number' =>
    'The Sales Order Line Item has no matching'
    . ' Purchase Order Line Item Identification'
    . ' Number (Buyers Item Identification)'
    . ' associated with it. Administrator:'
    . ' Edit the Invoice\'s Sales Order Item Number.',
  'client.peppol.not.found.purchase.order.line.number' =>
    'The Sales Order Line Number has no matching'
    . ' Purchase Order Line Number'
    . ' (OrderLineReference LineID)associated with it.'
    . ' Administrator: Edit the Invoice\'s Sales Order Line Number. ',
  'client.peppol.not.found.sales.order' => 'Sales Order does not exist',
  'client.peppol.po.item.id' => 'Peppol PO Item Id',
  'client.peppol.po.line.id' => 'Peppol PO Line Id',
  'client.peppol.payee.financial.account.name' =>
    'Payee Financial Account Name',
  'client.peppol.payee.financial.accountid' =>
    'Payee Financial Account ID',
  'client.peppol.record.updated.successfully' =>
    'Peppol record updated successfully',
  'client.peppol.supplier.assigned.account.id' =>
    'Supplier Assigned Account Id',
  'client.peppol.taxschemecompanyid' => 'Tax Scheme Company ID',
  'client.peppol.taxschemeid' => 'Tax Scheme ID',
  'client.postaladdress' => 'Postal Address',
  'client.address.billing' => 'Billing / registered address',
  'client.address.billing.hint' => 'The legal address shown on invoices and used for tax.',
  'client.address.delivery' => 'Delivery / correspondence address',
  'client.address.delivery.hint' => 'Only needed when this differs from the billing address.',
  'client.address.delivery.same' => 'Same as billing address',
  'client.address.more' => 'More address fields',
  'client.address.service' => 'Service address (HomeCare)',
  'client.address.service.hint' => 'The house the cleaner visits. Used on the HomeCare run sheet and Maps link. Leave blank for non-HomeCare clients.',
  'client.addresses' => 'Addresses',
  'client.contact.more' => 'More contact fields',
  'client.details' => 'Contact & details',
  'client.dwelling' => 'Dwelling',
  'dwellings' => 'Dwellings',
  'dwellings.generate.homecare.off' => 'Dwellings are generated while Home Care is switched on (HomeCare tab).',
  'dwellings.generate.no.family.ticked' => 'Tick at least one family to generate its dwellings.',
  'dwellings.generate.family.no.commalist' => 'The family "%s" has no comma list of house numbers, so no dwellings were made for it.',
  'dwellings.generated.summary' => '%1$d dwelling(s) made, %2$d already existed.',
  'dwellings.generated.invalid' => 'Not a house number or a name, left out: %s',
  'dwelling.link.clients' => 'Link dwellings to clients',
  'dwelling.link.clients.help' => 'A client holds one dwelling and a dwelling has one client. Only clients with no dwelling are listed;'
    . ' leave a row empty to link it later from the client form.',
  'dwelling.link.no.client' => '— no client —',
  'dwelling.link.held.by' => 'Held by %s',
  'dwelling.link.saved' => '%d dwelling(s) linked to a client.',
  'dwelling.link.refused.client.has.dwelling' => 'Not linked (that client already has a dwelling): dwelling %s',
  'dwelling.link.refused.dwelling.taken' => 'Not linked (another client already holds it): dwelling %s',
  'dwelling.link.refused.client.twice' => 'Not linked (the same client was chosen for more than one dwelling; the first row won): dwelling %s',
  'dwelling.link.refused.not.found' => 'Not linked (the dwelling or the client was not found): dwelling %s',
  'dwelling.link.back.to.families' => 'Back to families',
  'client.name.already.exists' => 'A client named %s already exists. Choose a different name, or open that client instead.',
  'client.dwelling.already.claimed' => 'That Dwelling is already linked to another client.',
  'client.dwelling.none' => 'None',
  'client.dwelling.search' => 'Search by street, number or postcode',
  'client.dwelling.use.as.billing' => 'Use service address as billing address',
  'client.postaladdress.add' => 'Add a Client Postal Address',
  'client.postaladdress.add.save.first' => 'Save this client first, then add a postal address',
  'client.postaladdress.additional.street.name' =>
    'Additional Street Name',
  'client.postaladdress.available' => 'Available Postal Addresses',
  'client.postaladdress.building.number' => 'Building Number',
  'client.postaladdress.city.name' => 'City Name',
  'client.postaladdress.country' => 'Country',
  'client.postaladdress.countrysubentity' => 'Country Sub Entity',
  'client.postaladdress.none' => 'The Client does not'
    . ' have a postaladdress',
  'client.postaladdress.postalzone' => 'Postalzone',
  'client.postaladdress.street.name' => 'Street Name',
  'client.purchase.order.number' => 'Client Purchase Order Number',
  'client.streets' => 'Streets',
  'client.surname' => 'Client Surname',
  'client.surname.optional' => 'Client Surname (Optional)',
  'client.title' => 'Client Title (Mr/Mrs/Miss/Dr/Prof)',
  'client.title.doctor' => 'Dr',
  'client.title.miss' => 'Miss',
  'client.title.mr' => 'Mr',
  'client.title.mrs' => 'Mrs',
  'client.title.professor' => 'Professor',
  'client.view' => 'Client View',
  'clients' => 'Clients',
  'close' => 'Close',
  'closed' => 'Closed',
  'column' => 'Column',
  'common.date.created' => 'Date created',
  'common.date.modified' => 'Date modified',
  'common.name' => 'Name',
  'company' => 'Company',
  'company.deleted' => 'Company has been deleted',
  'company.not.deleted' => 'Company has not been'
    . ' deleted because you have a Company Profile attached to it.',
  'company.private' => 'Company Private',
  'company.private.logo' => 'Company Logo',
  'company.private.logo.height' => 'Logo Height',
  'company.private.logo.margin' => 'Logo Margin',
  'company.private.logo.no.file' => 'Choose a logo file to upload.',
  'company.private.logo.not.saved' => 'The new logo could not be saved, so the'
    . ' existing logo was kept.',
  'company.private.logo.refused' => 'The logo was refused: {reasons}',
  'company.private.logo.upload.error' => 'The logo upload failed with PHP'
    . ' error code {code}. The server may limit the file size.',
  'company.private.logo.width' => 'Logo Width',
  'company.private.logo.will.be.removed.from.uploads.and.public.folder' =>
    'Logo will be deleted from'
    . ' uploads and public folder',
  'company.public' => 'Company Public',
  'company.seo' => 'Search Engine Optimization (SEO) Description',
  'complete' => 'Complete',
  'confirm' => 'Confirm',
  'confirm.deletion' => 'Confirm deletion',
  'consent.periodic.invoice' => 'Monthly/Weekly Subscription Invoicing via Telegram'
    . ' ',
  'consent.telegram.outstanding' => 'I agree to be notified via Telegram when'
    . ' a payment is outstanding.',
  'consent.telegram.chat.id' => 'Telegram Chat ID (required for payment'
    . ' notifications — message @userinfobot on Telegram to find yours)',
  'cookie.consent.accept' => 'Accept',
  'cookie.consent.decline' => 'Decline',
  'cookie.consent.message' => 'We use a few essential cookies to keep you'
    . ' signed in, remember your language, and protect the site from'
    . ' forgery. We do not use cookies for advertising or tracking.',
  'cookie.consent.preferences' => 'Cookie preferences',
  'contact.information' => 'Contact Information',
  'continue' => 'Continue',
  'continue.with.developersandboxhmrc' => 'Continue with Developer Gov Sandbox UK',
  'continue.with.facebook' => 'Continue with Facebook',
  'continue.with.github' => 'Continue with Github',
  'continue.with.google' => 'Continue with Google',
  'continue.with.govuk' => 'Continue with Gov Uk',
  'continue.with.linkedin' => 'Continue with LinkedIn',
  'continue.with.microsoftonline' => 'Continue with MicrosoftOnline',
  'continue.with.oidc' => 'Continue with Open Id Connect',
  'continue.with.openbanking' => 'Continue with Open Banking',
  'continue.with.vkontakte' => 'Continue with VKontakte',
  'continue.with.x' => 'Continue with X',
  'continue.with.yandex' => 'Continue with Yandex',
  'contract' => 'Contract',
  'contract.add' => 'Add a Contract',
  'contract.contracts' => 'Contracts',
  'contract.create' => 'Create your Contracts via.'
    . ' Invoice...View...Options...Edit. A contract'
    . ' will be created for the client that the'
    . ' Invoice is being made out to.'
    . ' Link this contract to future invoices.',
  'contract.index.button.list' => 'Invoices',
  'contract.name' => 'Name',
  'contract.none' => 'Reminder: No Contract'
    . ' has been setup for this invoice',
  'contract.period.end' => 'Period End',
  'contract.period.start' => 'Period Start',
  'contract.reference' => 'Reference',
  'contracts' => 'Contracts',
  'converted.to.invoice' => 'Converted to Invoice',
  'converted.to.so' => 'Converted to Sales Order',
  'copied' => 'Copied!',
  'copy' => 'Copy',
  'copy.to.clipboard' => 'Copy to clipboard',
  'copy.all.to.date' => 'Copy All to Date',
  'copy.all.to.date.new.date' => 'New Date',
  'copy.all.to.date.warning' =>
    'This will copy every invoice currently shown by your filters above'
    . ' to the date below, each staying with its own client.',
  'copy.invoice' => 'Copy Invoice',
  'copy.invoice.suppress.fields' => 'Leave these fields empty on the copy:',
  'copy.quote' => 'Copy Quote',
  'count' => 'Invoice Count',
  'country' => 'Country',
  'create' => 'Create',
  'create.credit.invoice' => 'Create credit invoice',
  'create.credit.invoice.alert' => 'Creating a credit'
    . ' invoice will make the current invoice'
    . ' <em>read-only</em> which means you will not be'
    . ' able to edit the invoice anymore. The credit'
    . ' invoice will contain the current state with'
    . ' all items but with negative amounts and balances.',
  'create.invoice' => 'Create Invoice',
  'create.new.client' => 'Create a new Client',
  'create.product' => 'Create product',
  'create.project' => 'Create Project',
  'create.quote' => 'Create Quote',
  'create.recurring' => 'Create Recurring',
  'create.task' => 'Create Task',
  'created' => 'Created',
  'creation.unsuccessful' => 'Invoice Creation Unsuccessful',
  'credit.invoice' => 'Credit Invoice',
  'credit.invoice.date' => 'Credit invoice date',
  'credit.invoice.details' => 'Credit invoice details',
  'credit.invoice.for.invoice' => 'Credit Note',
  'credit.note.creation.successful' => 'Credit Note Creation Successful',
  'credit.note.creation.unsuccessful' =>
    'Credit Note or Credit Memo Creation,'
    . ' to cancel the Invoice, was unsuccessful',
  'creditcard.cvv' => 'CVV / CSC',
  'creditcard.details' => 'Credit Card details',
  'creditcard.expiry.month' => 'Expiry Month',
  'creditcard.expiry.year' => 'Expiry Year',
  'creditcard.number' => 'Credit Card Number',
  'cron.key' => 'CRON Key',
  'curl.store.cove.api.get.legal.entity.id.successful' =>
    'Get Legal Entity Successful',
  'curl.store.cove.api.setup.legal.entity.successful' =>
    'Store Cove Setup Api Call - Legal Entity Successful',
  'curl.store.cove.api.setup.successful' =>
    'Store Cove Setup Api Call Successful',
  'currency' => 'Currency',
  'currency.and.number.settings' => 'Currency and Number Settings',
  'currency.code' => 'Currency Code',
  'currency.symbol' => 'Currency Symbol',
  'currency.symbol.placement' => 'Currency Symbol Placement',
  'current.day' => 'Current day',
  'current.month' => 'Current month',
  'current.version' => 'Current Version',
  'current.year' => 'Current year',
  'current.yy' => 'Current year (2-digit format)',
  'custom' => 'Invoice Custom',
  'custom.field' => 'Custom Field',
  'custom.field.add' => 'Custom Field Add',
  'custom.field.edit' => 'Custom Field Edit',
  'custom.field.form' => 'Custom Field Form',
  'custom.field.location' => 'Document Position',
  'custom.field.number' => 'Number',
  'custom.field.required' => 'Required i.e.'
    . ' If the user enters nothing in this field, '
  . 'the user will be required to enter at least something.',
  'custom.fields' => 'Custom Fields',
  'custom.invoice.add' => 'Custom Invoice Add',
  'custom.title' => 'Custom Title',
  'custom.value' => 'Custom Value',
  'custom.value.delete' => 'Delete Custom Value First',
  'custom.value.new' => 'Custom Value New',
  'custom.values' => 'Custom Values',
  'custom.values.edit' => 'Edit Custom Value',
  'custom.values.new' => 'New Custom Value',
  'dashboard' => 'Dashboard',
  'database' => 'Database',
  'database.properly.configured' => 'The database is properly configured',
  'date' => 'Invoice Date',
  'date.actual.delivery' => 'Date of Actual Delivery',
  'date.applied' => 'Date Applied',
  'date.created' => 'Date Created',
  'date.format' => 'Date Format',
  'date.issued' => 'Date Issued / Created',
  'date.supplied' => 'Date Supplied',
  'dates' => 'Invoice Dates',
  'datetime.immutable.date.created' => 'Create',
  'datetime.immutable.date.created.mySql.format.year.month.filter' => 'Y-m',
  'datetime.immutable.date.modified' => 'Mod',
  'datetime.immutable.time.created' => 'Time',
  'days' => 'Days',
  'debug' => 'Debug Mode On',
  'debug.reset.tree.confirm' => 'Are you sure you want to continue?',
  'debug.reset.tree.confirm.button' => 'Drop and Rebuild',
  'debug.reset.tree.db.password' => 'Database Password',
  'debug.reset.tree.done' => 'Inv, Quote and SalesOrder tables dropped and rebuilt',
  'debug.reset.tree.failed' => 'Reset failed, nothing else was changed',
  'debug.reset.tree.menu' => 'Reset Inv/Quote/SalesOrder',
  'debug.reset.tree.tables.heading' => 'The following tables will be dropped and recreated empty:',
  'debug.reset.tree.title' => 'Reset Inv, Quote and SalesOrder',
  'debug.reset.tree.warning' =>
    'This permanently deletes every invoice, quote and sales order and all'
    . ' of their line items, amounts, tax rates, custom fields and'
    . ' allowance charges. A gzipped backup is written to /backups first,'
    . ' but this cannot be undone from this screen.',
  'debug.reset.tree.wrong.password' => 'Incorrect database password, nothing was changed',
  'decimal.point' => 'Decimal Point',
  'default' => 'Default',
  'default.country' => 'Default country',
  'default.email.template' => 'Default Email Template',
  'default.hourly.rate' => 'Default hourly rate',
  'default.invoice.group' => 'Default Invoice Group',
  'default.invoice.tax.rate' => 'Default Invoice Tax Rate',
  'default.invoice.tax.rate.placement' =>
    'Default Invoice Tax Rate Placement',
  'default.item.tax.rate' => 'Default Item Tax Rate',
  'default.list.limit' => 'Number of Items in Lists',
  'default.list.limit.hint' => 'Sets how many rows appear on list pages. Saved immediately — effect visible when you visit a list.',
  'default.notes' => 'Default Notes',
  'default.payment.method' => 'Default Payment Method',
  'default.pdf.template' => 'Default PDF Template',
  'default.public.template' => 'Default Public Template',
  'default.quote.group' => 'Default Quote Group',
  'default.terms' => 'Default Terms',
  'delete' => 'Delete',
  'delete.attachment.warning' =>
    'Are you sure you wish to delete this attachment?',
  'delete.client' => 'Delete Client',
  'delete.client.warning' =>
    'If you delete this client you will also'
    . ' delete any invoices, quotes and payments'
    . ' related to this client. Are you sure you'
    . ' want to permanently delete this client?',
  'delete.invoice' => 'Delete Invoice',
  'delete.invoice.archive' => 'Archive Invoice',
  'delete.invoice.action' => 'Delete Invoice Action',
  'delete.invoice.date.soft.deleted' => 'Soft Deleted (Details Restorable)',
  'delete.invoice.warning' => 'This invoice will be archived (soft-deleted)'
    . ' and can be recovered by an administrator.'
    . ' Are you sure you want to archive this invoice?',
  'delete.invoice.trash' => 'Invoice Trash',
  'delete.invoice.trash.empty' => 'No archived invoices.',
  'delete.invoice.restore' => 'Restore',
  'delete.invoice.restore.warning' => 'Are you sure you want to restore this invoice?',
  'delete.invoice.restored' => 'Invoice successfully restored.',
  'delete.quote' => 'Delete Quote',
  'delete.quote.warning' => 'If you delete this quote'
    . ' you will not be able to recover it later.'
    . ' Are you sure you want to permanently delete this quote?',
  'delete.quote.single' => 'This quote can be'
    . ' deleted because no Sales Order'
    . ' or Invoice is associated with it',
  'delete.quote.derived' => 'Either a Sales Order'
    . ' or an Invoice is linked'
    . ' to this Quote and it cannot'
    . ' therefore be deleted.',
  'delete.record.warning' =>
    'Are you sure you wish to delete this record?',
  'delete.sent' => 'Cannot delete - invoice sent',
  'delete.tax.warning' => 'Are you sure you'
    . ' wish to delete this tax?',
  'delete.user.client.warning' =>
    'Are you sure you wish to'
    . ' unassign this client from this user?',
  'deleted' => 'Deleted',
  'deletion.forbidden' => 'Deleting invoices'
    . ' is forbidden.'
    . ' Please contact the administrator'
    . ' or consult the documentation.',
  'delivery' => 'Delivery Details:'
    . ' Invoice/Delivery Period Start/End Dates',
  'delivery.actual.delivery.date' => 'Actual Delivery Date',
  'delivery.add' => 'Add Delivery',
  'delivery.date.created' => 'Date Created',
  'delivery.date.modified' => 'Delivery Date Modified',
  'delivery.end.date' => 'End Date of Delivery/Invoice Period',
  'delivery.location' => 'Delivery Location',
  'delivery.location.add' => 'Delivery Location Add',
  'delivery.location.add.in.invoice' => 'Add the delivery'
    . ' location under Invoice'
    . ' ... View ... Options ... Edit',
  'delivery.location.building.number' => 'Building Number',
  'delivery.location.client' => 'Delivery Locations of Client',
  'delivery.location.delete' => 'Delivery Location Delete',
  'delivery.location.edit' => 'Delivery Location Edit',
  'delivery.location.electronic.address.scheme' =>
    'Electronic Address Scheme (Code List) Default:'
    . ' 0088 European Article Numbering '
    . '(EAN) Location Code a.k.a '
    . '(GLN) Global Location Numbers',
  'delivery.location.global.location.number' =>
    'Global Location Number (13 digits)',
  'delivery.location.id.not.found' =>
    'Delivery Location Global Location Number ID Not Found',
  'delivery.location.index.button.list' => 'Invoices',
  'delivery.location.none' =>
    'No delivery location has'
    . ' been linked to this invoice',
  'delivery.location.peppol.output' => 'There is no'
    . ' delivery location associated'
    . ' with this invoice. Therefore no Peppol output',
  'delivery.location.peppol.output.fix' => 'Set one now',
  'delivery.location.plural' => 'Delivery Locations',
  'delivery.location.view' => 'Delivery Location View',
  'delivery.party' => 'Delivery Party',
  'delivery.party.add' => 'Delivery Party Add',
  'delivery.party.edit' => 'Delivery Party Edit',
  'delivery.party.name' => ' Delivery Party Name',
  'delivery.party.view' => 'Delivery Party View',
  'delivery.start.date' => 'Start Date of Delivery/Invoice Period',
  'description' => 'Description',
  'description.document' => 'Document Description',
  'details' => 'Details',
  'development.progress' => 'Development Progress',
  'development.schema' => 'Schema',
  'disable.flash.messages' => 'Disable Flash Messages',
  'disable.quickactions' => 'Disable the Quickactions',
  'disable.sidebar' => 'Disable the Sidebar',
  'discount' => 'Discount',
  'discount.amount' => 'Discount Amount',
  'discount.percent' => 'Discount Percent',
  'discount.percentage' => 'Discount Percentage',
  'document.description' => 'Peppol Document Description',
  'documentation' => 'Documentation',
  'download' => 'Download',
  'download.pdf' => 'Download PDF',
  'download.template' => 'Download Template',
  'draft' => 'Draft',
  'draft.guest' => 'Draft invoices are not viewable by Clients.',
  'draft.number.off' => 'New draft Invoices'
    . ' will have no Invoice Number. Mark as sent to get Invoice Number',
  'draft.number.on' => 'New draft Invoices will have an Invoice Number',
  'drop.files.here' => 'Drop files here!',
  'due.date' => 'Due Date',
  'dwelling' => 'Dwelling',
  'dwelling.add' => 'Add Dwelling',
  'dwelling.edit' => 'Edit Dwelling',
  'dwelling.family' => 'Street',
  'dwelling.flat.unit' => 'Flat / Unit',
  'dwelling.house.number' => 'House Number',
  'dwelling.house.number.suffix' => 'House Number Suffix',
  'dwelling.latitude' => 'Latitude',
  'dwelling.longitude' => 'Longitude',
  'dwelling.maps.open' => 'Open in Google Maps',
  'dwelling.maps.paste' => 'Right click on {location_icon}, then paste the coordinates here',
  'dwelling.maps.paste.hint' => 'In Google Maps, right-click the spot (zoom in until the house numbers show) and click the coordinates at the top of the menu to copy them, then paste them here.',
  'dwelling.maps.paste.done' => 'Latitude and Longitude filled in. Save the dwelling to keep them.',
  'dwelling.maps.paste.bad' => 'Those are not coordinates. Paste the two numbers Google Maps copies, for example 51.50001, -0.12000.',
  'dwelling.plural' => 'Dwellings',
  'dwellings.set.none' => 'Tick at least one dwelling first.',
  'dwellings.set.active.done' => '%d dwellings set to active.',
  'dwellings.set.inactive.done' => '%d dwellings set to inactive and noted Cancelled.',
  'dwelling.postcode' => 'Postcode',
  'post.code.finder' => 'Post Code Finder',
  'post.code.finder.change' => 'Change the Post Code Finder address',
  'post.code.finder.description' =>
    'The web address of a site for looking up a postcode. It is linked from the'
    . ' Post Code label on the family, dwelling, client and company forms.',
  'dwelling.postcode.pending' => 'No Dwelling linked to this client yet',
  'dwelling.source' => 'Source',
  'dwelling.pull.point' => 'Pull point',
  'dwelling.pull.point.only' => 'Pull points only',
  'dwelling.water.point' => 'Water point',
  'contracted' => 'Contracted',
  'dwelling.pull.point.delegated' => 'Pull point marked as delegated.',
  'dwelling.pull.point.delegate' => 'Delegated',
  'dwelling.pull.point.delegate.tip' => 'Tap once the houses around this pull point have been given to the workers.',
  'dwelling.pull.point.delegated.at' => 'Delegated at %s',
  'dwelling.pull.point.hint' => 'Tick if the crew pulls the surrounding houses from this house.',
  'dwelling.gps.accuracy.poor' => 'The GPS reading is not accurate enough (it must be within %s m). Move to open sky and try again.',
  'dwelling.gps.confirm.replace' => 'This pull point already has coordinates. Replace them with your current position?',
  'dwelling.gps.denied' => 'Location permission was refused. Allow location for this site in your browser settings and try again.',
  'dwelling.gps.invalid' => 'The GPS reading was not valid, so nothing was saved.',
  'dwelling.gps.network' => 'Could not save the position: no connection. Try again.',
  'dwelling.gps.not.pull.point' => 'GPS can only be set on a pull point.',
  'dwelling.gps.reading' => 'Reading your position…',
  'dwelling.gps.refresh' => 'Refresh GPS',
  'dwelling.gps.saved' => 'GPS saved (accurate to about %s m).',
  'dwelling.gps.set' => 'Set GPS',
  'dwelling.gps.unavailable' => 'Your position could not be read. Check that location is switched on and try again.',
  'dwelling.gps.unsupported' => 'This browser cannot read your position.',
  'dwelling.view' => 'View Dwelling',
  'homecare.card.map' => 'Map',
  'homecare.card.no.dwelling' => 'No dwelling',
  'homecare.pullpointmap.button' => 'Download pull point map',
  'homecare.pullpointmap.counts' => '%d pull point(s) with GPS, %d without.',
  'homecare.pullpointmap.left.out' => '%d pull point(s) were left out because they have no GPS yet.',
  'homecare.pullpointmap.none' => 'No pull point has GPS yet, so there is nothing to put on a map.',
  'homecare.pullpointmap.title' => 'Pull points',
  'homecare.view.cards' => 'Cards',
  'homecare.view.table' => 'Table',
  'early.settlement.cash.discount' => 'Early Settlement Cash Discount',
  'edit' => 'Edit',
  'elements' => 'Elements',
  'email' => 'Email',
  'email.address' => 'Email Address',
  'email.date' => 'Date Emailed',
  'email.default' => 'Default',
  'email.default.none.set' => 'No default has been set',
  'email.exception' => 'Emailing Exception.',
  'signup.mail.saved.to.file.warning' =>
    'Warning: this site is in development mode (YII_ENV=dev), so emails, including the sign-up confirmation email, are saved to a file and are NOT sent. You will not receive a confirmation link. The administrator can set MAIL_TO_FILE=0 in the .env file to send real email while testing, or YII_ENV=prod for a live site.',
  'signup.failed.turnstile' =>
    'The sign-up security check (Cloudflare Turnstile) failed, or is not set up for this site. No account was created. If you are the administrator, enter the Turnstile keys in Settings, or create the first user from the console.',
  'signup.failed.role' =>
    'Your account was created but could not be given its permissions, so it cannot be activated. Please contact the administrator.',
  'signup.failed.mail' =>
    'Your account was created but the confirmation email could not be sent. Please contact the administrator. If you are the administrator, check the mail settings and the application log.',
  'email.from.dropdown' => 'From Email Dropdown Email'
    . ' Addresses to be included in MailerQuote'
    . ' Form and MailerInv Form',
  'email.include' => 'Include',
  'email.invoice' => 'Email Invoice',
  'email.link.click.confirm' => 'Please confirm'
    . ' your email address by clicking this link',
  'email.log' => 'Invoices Emailed Log',
  'email.logs' => 'Invoices Emailed Logs',
  'email.logs.with.filter' => 'Specific emails for this invoice',
  'email.logs.table' => 'A table of email logs specific to this invoice',
  'email.not.configured' => 'Before you can send Email,'
    . ' you have to configure your'
    . ' Email settings in the System Settings area.',
  'email.not.sent.successfully' => 'The email was NOT sent successfully',
  'email.pdf.attachment' => 'Attach Quote/Invoice on email?',
  'email.placeholder' => 'name@example.com',
  'email.quote' => 'Email Quote',
  'email.send.method' => 'Email Sending Method',
  'email.send.method.phpmail' => 'PHP Mail',
  'email.send.method.sendmail' => 'Sendmail',
  'email.send.method.smtp' => 'SMTP',
  'email.client' => 'Email Client',
  'email.settings' => 'Email Settings',
  'email.source.email.template' =>
    ' Retrieved from Settings ... Email Template',
  'email.source.user.account' =>
    ' Retrieved from Settings ... Invoice User Account',
  'email.successfully.sent' => 'Email successfully sent',
  'email.template' => 'Email Template',
  'email.template.add' => 'Email Template Add',
  'email.template.already.exists' => 'Email Template already exists!',
  'email.template.form' => 'Email Template Form',
  'email.template.from.email.leave.blank' =>
    ': If you leave this field blank,'
    . ' the User\'s account email address'
    . ' will be inserted as an editable value'
    . ' on the mailer form.  eg.'
    . ' An accountant\'s server email address.'
    . ' Preferably use a server related email address here.',
  'email.template.from.source' => 'Email Source',
  'email.template.from.source.admin.email' =>
    'Adminstrator\'s Email Address'
    . ' (config/common/params)',
  'email.template.from.source.froms.email' =>
    'From Table Default (settings...From Email'
    . ' Dropdown Email Addressess)',
  'email.template.from.source.sender.email' =>
    'Sender\'s Email Address (config/common/params)',
  'email.template.not.configured' =>
    'Email templates not configured. '
    . 'Settings...Invoices...'
    . 'Invoice Templates...Default Email Template',
  'email.template.overdue' => 'Overdue Email Template',
  'email.template.paid' => 'Paid Email Template',
  'email.template.successfully.added' =>
    'Email Template Successfully Added',
  'email.template.successfully.deleted' =>
    'Email Template Successfully Deleted',
  'email.template.successfully.edited' =>
    'Email Template Successfully Edited',
  'email.template.tags' => 'Email Template Tags',
  'email.template.tags.instructions' =>
    'Template tags can be used to add'
    . ' dynamic information like the'
    . ' client name or an invoice number'
    . ' to the email template.'
    . ' Click on the Body textfield and then'
    . ' select a tag from the drop down.'
    . ' It will be automatically inserted into the textfield.',
  'email.template.type' => 'Email Template Type',
  'email.templates' => 'Email Templates',
  'batch.email.preview.no.email' => 'No email address: skipped',
  'batch.email.skipped.no.email' => 'Invoices not emailed because their'
    . ' client has no email address: {count}',
  'email.to.address.missing' => 'You have to specify'
    . ' an email address the email should be sent to.',
  'email.warning.draft' => 'Draft invoices must first'
    . ' be marked sent so they appear on the client\'s'
    . ' side and then they can be emailed.',
  'enable.debug.mode' => 'Enable the Debug Mode',
  'enable.online.payments' => 'Enable Online Payments',
  'enable.permissive.search.clients' => 'Enable permissive search',
  'enable.projects' => 'Enable the Projects module',
  'enable.vat' => 'Enable VAT',
  'enable.vat.message' => 'Display VAT reminder message'
    . ' above options button on views',
  'enable.vat.warning.line.1' => '1. With VAT enabled,'
    . ' only individual line items on the invoice'
    . ' are taxed with vat. ie. Quote/Invoice'
    . ' Taxes will not appear on the invoice'
    . ' and will be reduced to 0.',
  'enable.vat.warning.line.2' => '2. With VAT enabled,'
    . ' no non-line-item taxes,'
    . ' as mentioned above, make up the tax total. ',
  'enable.vat.warning.line.3' => '3. Create VAT'
    . ' quotes/invoices on a separate database.',
  'enable.vat.warning.line.4' => '4. All new VAT'
    . ' invoice line items are flagged'
    . ' with the belongs_to_vat_invoice flag.',
  'enabled' => 'Enabled',
  'end' => 'End',
  'end.date' => 'End Date',
  'enforcement' => 'Enforcement Officer Attending Address',
  'enter' => 'Enter',
  'enter.payment' => 'Enter Payment',
  'error.duplicate.file' =>
    'Error: Duplicate file name, please change it!',
  'error.summary' => 'Error Summary',
  'errors' => 'Errors',
  'every' => 'Every',
  'example' => 'Example',
  'expired' => 'Expired',
  'expires' => 'Expires',
  'extended' => 'Extended',
  'extended.language' => 'Extended Language',
  'extra.information' => 'Extra information',
  'failure' => 'Failure',
  'false' => 'False',
  'families' => 'Families',
  'family' => 'Family',
  'family.add' => 'Family Add',
  'family.already.exists' => 'Family already exists!',
  'family.history' => 'Family History exists. Cannot delete',
  'family.comma.list' => 'Product/Dwelling Number List e.g. 1, 2, 5, 7 for the Product and Dwelling Generators',
  'family.product.prefix' => 'Product Number List Prefix e.g. House',
  'family.product.prefix.required.when.commalist.filled' =>
    'Product prefix is required when a comma list is provided.',
  'family.name' => 'Family name',
  'family.search' => 'Family Search',
  'street.order' => 'Cleaning Run — Street Order',
  'street.sort.order' => 'Street Order',
  'street.order.drag.hint' => 'Drag the streets into the order you want to clean them. The order is saved automatically when you drop a row.',
  'street.order.back.to.families' => 'Back to Families',
  'street.order.position' => 'Cleaning run position:',
  'street.order.manage.link' => 'Manage street order →',
  'homecare.street' => 'Street',
  'homecare.streets' => 'Streets',
  'homecare.street.add' => 'Street Add',
  'homecare.street.name' => 'Street name',
  'homecare.street.search' => 'Street Search',
  'homecare.search.street' => 'Search Street',
  'homecare.street.already.exists' => 'Street already exists!',
  'homecare.street.history' => 'Street History exists. Cannot delete',
  'homecare.street.order.back' => 'Back to Streets',
  'street.order.route.legs' => 'Route for the phone (Google Maps, 9 stops a leg, in street order)',
  'street.order.route.leg' => 'Leg',
  'street.order.run.sheet' => 'Cleaning Run Sheet — Street Order',
  'street.order.route.choose.category' => 'Choose a category (a run) to get its route for the phone.',
  'run.sheet.pdf' => 'Run Sheet (PDF)',
  'run.sheet.pdf.tooltip' =>
      'Download a PDF of every invoice currently shown by your'
      . ' filters, address foremost as a clickable Google Maps link --'
      . ' useful for a HomeCare cleaning run or any other invoice list'
      . ' you need to visit or reference offline.',
  'faq' => 'FAQ\'s',
  'faq.ai.callback.session' =>
    'Copilot: How can I include '
    . 'https://github.com/rossaddison/yii-auth-client/'
    . 'blob/master/src/StateStorage/SessionStateStorage.php'
    . ' to improve the state management '
    . 'in the `callbackGithub` function?',
  'faq.answer' => 'Answer',
  'faq.business.rules' => 'What are the Peppol Business Rules?',
  'faq.gov.developer.sandbox.hmrc' => 'How do I connect'
    . ' this repository to the HMRC Developer Sandbox?',
  'faq.homecare.auto.invoice' => 'What is Homecare Cleaning Auto Invoice?',
  'faq.lamp.alpine' => 'How can I setup this'
    . ' repository onto Linux Alpine,'
    . ' Apache2, mySql/mariadb and php?',
  'faq.oauth2' => 'How do I setup an OAuth2 Identity'
    . ' Provider e.g. signing-up and logging-in with Facebook',
  'faq.payment.provider' => 'How do I setup an Online Payment Provider?',
  'faq.php.info.all' => 'All',
  'faq.php.info.configuration' => 'Configuration',
  'faq.php.info.credits' => 'Credits',
  'faq.php.info.details' => 'Php Info Details',
  'faq.php.info.environment' => 'Environment',
  'faq.php.info.general' => 'General',
  'faq.php.info.licence' => 'License',
  'faq.php.info.modules' => 'Modules',
  'faq.php.info.variables' => 'Variables',
  'faq.question' => 'Question',
  'faq.shared.hosting' => 'How do I host yii3i on shared hosting?',
  'faq.sort.order' => 'Sort Order',
  'faq.taxpoint' => 'How to determine what the Tax Point is?',
  'faq.wsl.to.alpine' => 'How do I update an alpine hosted site using'
    . ' Windows 11\'s wsl (Windows Subsystem for Linux)',
  'faq.yii.requirement.checker' => 'Yii Application Requirement Checker',
  'fax' => 'Fax',
  'fax.abbr' => 'F',
  'fax.number' => 'Fax Number',
  'field' => 'Field',
  'file' => 'File',
  'filter.by' => 'Filter by',
  'filter.clients' => 'Filter Clients',
  'filter.invoices' => 'Filter Invoices',
  'filter.payments' => 'Filter Payments',
  'filter.quotes' => 'Filter Quotes',
  'first' => 'First',
  'first.day.of.week' => 'First day of week',
  'first.reset' => 'First delete the test quotes'
    . ' and invoices that you created for testing.'
    . ' Then the test data can be deleted.',
  'flash.messages.appear.here' => 'Flash messages appear here.',
  'footer' => 'Footer',
  'forgot.your.password' => 'I forgot my password',
  'form.error' => 'Form errors',
  'from.date' => 'From Date',
  'from.default.in.dropdown' => 'Default email'
    . ' address in the dropdown list',
  'from.email' => 'From Email',
  'from.email.address' => 'From Email Addresses: Choose a default',
  'from.include.in.dropdown' => 'Include this email in the dropdown list',
  'from.name' => 'From Name',
  'front.page' => 'Front Page',
  'front.page.hide.email' => 'Hide the email address on the front page',
  'front.page.change.email' => 'Change the email address (Company, Email)',
  'gateway.online.payment' =>
    'Online Payment',
  'gateway.status.page.summary' => 'Page %d of %d',
  'gender' => 'Gender',
  'gender.female' => 'Female',
  'gender.male' => 'Male',
  'gender.other' => 'Other',
  'general' => 'General',
  'general.no' => 'No',
  'general.settings' => 'General Settings',
  'general.yes' => 'Yes',
  'generate' => 'Generate',
  'generate.copy' => 'Generate Copy',
  'generate.invoice.number.for.draft' =>
    'Generate the invoice number for draft invoices',
  'generate.quote.number.for.draft' =>
    'Generate the quote number for draft quotes',
  'generator' => 'Generator',
  'generator.add' => 'Generator Add',
  'generator.camelcase.capital.name' =>
    'Camelcase Capital Name used in'
    . ' Controller and Repository names eg.'
    . ' TaxRate. Use \'Product\' if using above example of \'product\'',
  'generator.camelcase.capital.name.product' => 'Product',
  'generator.controller.and.repository' => 'Controller and Repository',
  'generator.controller.layout.directory' => 'Controller'
    . ' Layout Directory eg. dirname(dirname(__DIR__))'
    . ' that appears just after controller construct.'
    . ' The Controller file sits in (__DIR__) and'
    . ' is two directories below \'src\' directory'
    . ' which wil be used as a \'base\' to append'
    . ' a path to Layout directory.',
  'generator.controller.layout.directory.dot.path' =>
    'Controller Layout Directory Dot Path eg.'
    . ' \'/views/layout/invoice.php\' that appears'
    . ' just after controller construct'
    . ' (exclude the apostrophe\'s) and is appended'
    . ' to the above src directory location.',
  'generator.controller.layout.directory.dot.path.placeholder' =>
    'Controller Layout Directory Dot Path',
  'generator.controller.layout.directory.placeholder' =>
    'Controller Layout Directory eg. dirname(dirname(__DIR__))',
  'generator.controller.path.layout' =>
    'Path to Layout File',
  'generator.created.at.include' =>
    'Include created_at field in Entity',
  'generator.deleted.at.include' =>
    'Include deleted_at field in Entity',
  'generator.external.entity' =>
    'External Entity used in this Entity. '
    . 'The Setting Entity is a simple key =>'
    . ' value pair id indexed database.',
  'generator.external.entity.default' =>
    'External Entity eg. MyEntity exclusive'
    . ' of path. Path built in Generator.'
    . ' Default: Setting',
  'generator.external.entity.placeholder' =>
    'External Entity eg. MyEntity exclusive of path.'
    . ' Path built in Generator. Default:'
    . ' Setting. Additional Repository eg.'
    . ' Setting Repository in addition to main repository.',
  'generator.file.type.not.found' => 'File type not found.',
  'generator.flash.include' => 'Include Flash Message'
    . ' in Add/Edit/View/Delete function'
    . ' in Controller',
  'generator.generate' => 'Generate',
  'generator.generated' => ' generated at ',
  'generator.google.translate.all.locales' =>
    'Google Translate All Locales (Diff)',
  'generator.google.translate.any' =>
    'Translate English\\any_lang.php',
  'generator.google.translate.app' =>
    'Translate English\\app_lang.php',
  'generator.google.translate.common' =>
    'Translate English\\common_lang.php',
  'generator.google.translate.diff' =>
    'Translate English\\diff_lang.php',
  'generator.google.translate.gateway' =>
    'Translate English\\gateway_lang.php',
  'generator.google.translate.info' =>
    'Translate Info Documentation (invoice.php)',
  'generator.google.translate.ip' =>
    'Translate English\\ip_lang.php',
  'generator.google.translate.latest.a' =>
    'Translate English\\a_latest_lang.php',
  'generator.google.translate.latest.b' =>
    'Translate English\\b_latest_lang.php',
  'generator.headerline.include' =>
    'Include Headerline if Ajax required',
  'generator.history' =>
    'This record has existing Generator Relations'
    . ' so it cannot be deleleted. Delete these relations first.',
  'generator.modified.at.include' => 'Include modified_at field in Entity',
  'generator.namespace' => 'Namespace',
  'generator.namespace.before.entity' =>
    'Namespace before Entity Path eg.'
    . ' App\\Invoice (NOT App\\Invoice\\Entity)',
  'generator.relation.form' => 'Generator Relation Form',
  'generator.relation.form.camelcase.name' =>
    'Camelcase name excluding id '
    . '(eg. tax_rate_id \'foreign key/relation\' in'
    . ' Product table simplified to TaxRate'
    . ' AND is the name of an Entity)',
  'generator.relation.form.entity.generator' => 'Entity Generator',
  'generator.relation.form.lowercase.name' =>
    'Lowercase name excluding id'
    . ' (eg. tax_rate_id \'foreign key/relation\' in'
    . ' Product table simplified to tax.rate) ',
  'generator.relation.form.view.field.name' => 'View Field Name',
  'generator.relation.form.foreign.key.column' => 'Foreign Key Column',
  'generator.relation.form.foreign.key.column.hint' =>
    'Optional. Only needed when the target entity\'s primary key is NOT'
    . ' an auto-increment integer (e.g. currencies.curr_abrev) -- set this'
    . ' to the real source column name for this relation (e.g. curr_code),'
    . ' since the generator can\'t derive it automatically in that case.'
    . ' Leave blank for a normal auto-increment-int relation.',
  'generator.relations' => 'Generator Relations',
  'generator.relations.add' => 'Generators Relation Add',
  'generator.route.prefix' => 'Route Prefix eg.'
    . ' invoice in \'invoice/product\' that'
    . ' will appear after the controller construct.',
  'generator.route.suffix' => 'Route suffix eg.'
    . ' product in \'invoice/product\' that'
    . ' will appear after the controller construct.',
  'generator.small.plural.name' => 'Small plural'
    . ' name used in Controller for index'
    . ' controller function to list all'
    . ' entity generators. Normally the'
    . ' above value with an s on the end.',
  'generator.small.plural.name.placeholder' => 'Small Plural Name',
  'generator.small.plural.name.products' => 'products',
  'generator.small.singular.name' => 'Small singular name'
    . ' used in Controller for edit, and view controller'
    . ' functions. Normally the same as the Route Suffix. eg. product',
  'generator.small.singular.name.placeholder' => 'Small Singular Name',
  'generator.small.singular.name.product' => 'product',
  'generator.table' => 'Table',
  'generator.table.used.to.generate.entity.controller.repository' =>
    'Table used to generate Entity, Controller'
    . ' Add Edit Delete View, Repository, Service, Mapper',
  'generator.updated.at.include' => 'Include updated.at field in Entity',
  'generators' => 'Generators',
  'generators.relation' => 'Generators Relation',
  'gln' => 'GLN',
  'gocardless.direct.debit.collection.scheduled.for' =>
    'Your Direct Debit collection is scheduled for %s.',
  'gov.developer.sandbox' => 'Developer Sandbox',
  'gov.developer.sandbox.uk' => 'Hmrc',
  'grand.fathered' => 'Grand Fathered',
  'gridview.api' => 'API',
  'gridview.create.at' => 'Created at',
  'gridview.login' => 'Login',
  'gridview.profile' => 'Profile',
  'gridview.title' => 'List of users',
  'group' => 'Group',
  'group.add' => 'Group Add',
  'group.by' => 'Group by',
  'group.document.number' => 'Document Number Not Generated. Check Groups.',
  'group.form' => 'Group Form',
  'group.history' => 'Group History exists. Cannot delete',
  'grouping' => 'Grouping',
  'grouping.none' => 'No Grouping',
  'groups' => 'Groups',
  'guest.account.denied' => 'This account is not configured.'
    . ' Please contact the system administrator.',
  'guest.read.only' => 'Guest (Read Only)',
  'guest.url' => 'Guest URL',
  'hide.or.unhide.columns' => 'Hide or unhide columns',
  'hint.greater.than.zero.please' => 'Greater than 0.00 please!',
  'hint.this.field.is.not.required' => 'This field is not required',
  'hint.this.field.is.required' => 'This field is required',
  'home' => 'Home',
  'home.admin.setup.walkthrough' => 'Admin Setup Walkthrough',
  'home.built.on.yii3' => 'Built on the {yii3_link} PHP framework.'
    . ' The Yii 3 sign shown above is {yii_software_link} own'
    . ' official mark, used unmodified under their {license_link}.',
  'home.caption.slide1' => 'Signup and Login'
    . ' as administrator. No internet ...'
    . ' ignore email error connection.',
  'home.caption.slide2' => 'As administator,'
    . ' signup a user. Email account is legit and'
    . ' internet connection ... verify.'
    . ' User will get client account.',
  'home.caption.slide3' => 'Email account not legit,'
    . ' and no internet connection ... admin'
    . ' log in and user\'s Invoice User Account make'
    . ' active under Settings.'
    . ' Create client account. Assign it to user',
  'home.caption.slides.location.debug.mode' =>
    'This location of content: ./resources/views/site/index.php'
    . ' within ./resources/views/layout/.  ... and'
    . ' translation slide location ./resources/messages/app.php',
  'home.description' => 'A self-hosted, open-source invoicing platform'
    . ' built in PHP on the Yii3 framework. It produces Peppol/UBL 2.4-'
    . 'compliant electronic invoices (including AS4 transmission),'
    . ' accepts online payment through 17 integrated payment gateways'
    . ' spanning Europe, North and South America, Asia, Africa and'
    . ' Oceania, and includes a HomeCare module for automating recurring'
    . ' service invoicing — cleaning-run scheduling, worker allocation,'
    . ' and an offline-capable PWA for field staff. Scheduled console'
    . ' commands handle automated backups and recurring billing.',
  'home.github.click.tracking.explanation' => 'Clicking through to'
    . ' GitHub records which country it came from (nothing more'
    . ' identifying than that) — it directly helps decide which payment'
    . ' gateways get prioritized next, since regions we see real'
    . ' interest from are the ones worth building for.',
  'home.oauth2.client.description' => 'A separate, related development'
    . ' project — an OAuth 2.0 client library for the Yii3 framework.',
  'home.oauth2.client.heading' => 'Also on this site: OAuth2.0 Client'
    . ' Development',
  'home.open.source.license' => 'Open source under the BSD-3-Clause'
    . ' license.',
  'home.hmrc.api.status' => 'HMRC API status ➡️',
  'home.payment.gateway.coverage' => 'Payment gateway coverage ➡️',
  'home.peppol.access.point.status' => 'Peppol Access Point status ➡️',
  'home.title' => 'Yii3-i — Open Source Invoicing &amp; E-Invoicing'
    . ' System',
  'home.view.source.github' => 'View the source on GitHub —'
    . ' github.com/rossaddison/inv',
  'hostname' => 'Hostname',
  'id' => 'ID',
  'identifier.format' => 'Identifier formatting',
  'identifier.format.template.tags' =>
    'Template tags for the Identifier',
  'identifier.format.template.tags.instructions' =>
    'Template tags can be used to add dynamic'
    . ' information like the client name'
    . ' or an invoice number to the email template.'
    . ' Click on the <b>Identifier formatting</b>'
    . ' field and then select a tag from the drop down.'
    . ' It will be automatically inserted into the textfield.',
  'identity.provider.authentication.successful' =>
    'You have been successfully authenticated'
    . ' through your chosen Identity Provider,'
    . ' signed up, and allocated a client account.'
    . ' Click here within the next hour to'
    . ' make your account active. You have an'
    . ' hour to first-time login.',
  'image.overdue' => '  Location of image:'
    . ' ./invoice/public/img/overdue.png',
  'image.paid' => '  Location of image:'
    . ' ./invoice/public/img/paid.png',
  'import' => 'Import',
  'import.data' => 'Import Data',
  'import.from.csv' => 'Import from CSV',
  'import.spreadsheet' => 'Import Spreadsheet',
  'in.progress' => 'In progress',
  'inactive' => 'Inactive',
  'index.checkbox.add.some.items.to.enable' =>
    'Invoice has no items. Add items to enable checkbox',
  'index.footer.showing' => 'Showing %s out of %s',
  'index.showing' => 'Showing %s out of %s',
  'info.task.readonly' => 'This task cannot'
    . ' be altered anymore because it is already invoiced.',
  'install.test.data' => 'Test data can now be installed',
  'install.test.data.exists.already' => 'Debug mode'
    . ' (Non-production) '
    . 'ON: Invoice Test Data exists already.'
    . ' This message will disappear if in production.',
  'install.test.data.goto.tab.index' =>
    'Goto Settings ... General ... Install Test Data',
  'interface' => 'Interface',
  'invalid.amount' => 'Invalid Amount',
  'invalid.subscriber.number' => 'Invalid Subscriber Number',
  'inv.cdn.not.node.module' => 'Use InvoiceCdnAsset'
    . ' (Not InvoiceNodeModulesAsset)',
  'grid.sticky.header' => 'Sticky Grid Header',
  'grid.sticky.header.hint' =>
    'Keeps column headers pinned to the top while scrolling a long'
    . ' Invoice, Quote, Sales Order or Product list. Saved immediately —'
    . ' effect visible when you visit a list.',
  'invoice' => 'Invoice',
  'invoice.to.html' => 'Invoice to Html',
  'invoice.created.from.quote' => 'Invoice created from quote',
  'invoice.needs.to.be.sent' => 'To see Pay buttons change'
    . ' status to sent.',
  'invoice.trash' => 'Invoice Trash',
  'invoice.validation.errors' => 'Invoice Validation Errors',
  'invoiced' => 'Invoiced',
  'invoiceplane' => 'InvoicePlane',
  'invoiceplane.clients' => 'Clients inserted',
  'invoiceplane.database.name' => 'Database Name',
  'invoiceplane.database.password' => 'Password',
  'invoiceplane.database.username' => 'Username',
  'invoiceplane.families' => 'Families inserted',
  'invoiceplane.import' => 'Test Connection',
  'invoiceplane.import.complete.connection.closed' =>
    'Import complete! Connection closed!',
  'invoiceplane.import.connected' => 'You have a Connection!',
  'invoiceplane.import.proceed' =>
    'Proceed with the import process',
  'invoiceplane.import.proceed.alert' =>
    'Are you sure you want to proceed?',
  'invoiceplane.imported' => 'Tables have been imported',
  'invoiceplane.news' => 'InvoicePlane News',
  'invoiceplane.no.connection' => 'No Connection',
  'invoiceplane.no.username.or.password' =>
    'Please save your Database name, Username,'
    . ' and Password for InvoicePlane',
  'invoiceplane.products' => 'Products inserted',
  'invoiceplane.tables' =>
    'Import InvoicePlane Tables Client, Product,
        Unit, Family, TaxRate into blank tables.
There should be no existing data in these tables
prior to importing and no existing documents e.g. Invoices.',
  'invoiceplane.tables.not.empty' =>
    'Your Client, Product, Unit, Family,'
    . ' and TaxRate Tables must be empty before importing',
  'invoiceplane.taxrates' => 'Tax Rates inserted'
    . ' with mandatory Zero Tax Rate'
    . ' and Standard Tax Rate.',
  'invoiceplane.units' => 'Units inserted',
  'invoiceplane.yes.connection' => 'Yes You have'
    . ' a Connection to your Invoiceplane database!',
  'invoices' => 'Invoices',
  'invoices.due.after' => 'Invoices Due After (Days)',
  'is.not.writable' => 'is not writable',
  'is.writable' => 'is writable',
  'item' => 'Item',
  'item.add' => 'Item Add',
  'item.allowance' => 'Item Allowance',
  'item.charge' => 'Item Charge',
  'item.date' => 'Item Date',
  'item.discount' => 'Cash Discount',
  'item.lookup' => 'Item Lookup',
  'item.lookup.form' => 'Item Lookup Form',
  'item.lookups' => 'Item Lookups',
  'item.name' => 'Item Name',
  'item.tax' => 'Item Tax',
  'item.tax.excluded' => 'SubTotal x Tax'
    . ' Percentage (Item Tax has been excluded)',
  'item.tax.included' => '(SubTotal + Item Tax)'
    . ' x Tax Percentage',
  'item.tax.rate' => 'Item Tax Rate',
  'items' => 'Items',
  'judgement' => 'Judgment Obtained',
  'label' => 'Label',
  'label.switch.off' => 'VAT Invoice',
  'label.switch.on' => 'NON VAT Invoice',
  'language' => 'Language',
  'last' => 'Last',
  'last.month' => 'Last Month',
  'last.quarter' => 'Last Quarter',
  'last.year' => 'Last Year',
  'layout.add' => 'Add',
  'layout.add.post' => 'Add post',
  'layout.add.random-content' => 'Add random content',
  'layout.add.tag' => 'Add tag',
  'layout.archive' => 'Archive',
  'layout.archive.for-year' => 'Archive for {year}',
  'layout.blog' => 'Blog',
  'layout.change-language' => 'Change language',
  'layout.console' => 'Console',
  'layout.content' => 'Content',
  'layout.create.new-user' => 'Create new user',
  'layout.db.schema' => 'DB Schema',
  'layout.go.home' => 'Go Back Home',
  'layout.login' => 'Login',
  'layout.migrations' => 'Migrations',
  'layout.no-records' => 'No records',
  'layout.not-found' => 'Not found',
  'layout.page.not-authorised' => 'Not Authorised:'
    . ' Authentication credentials are incorrect.',
  'layout.page.not-found' => 'The page {url}'
    . ' could not be found.',
  'layout.page.user-cancelled-oauth2' => 'User'
    . ' Cancelled Logging in / Registering'
    . ' via Identity Provider e.g Facebook',
  'layout.pagination-summary' => 'Showing'
    . ' {pageSize} out of {total} posts',
  'layout.password' => 'Password',
  'layout.password-verify' => 'Confirm your password',
  'layout.password-verify.new' => 'Confirm your new password',
  'layout.password.new' => 'New Password',
  'layout.password.otp' => 'OTP Password',
  'layout.password.otp.6.first' => 'Enter the 6-digit code from your'
    . ' authenticator app',
  'layout.password.otp.6.8' => 'Enter the 6-digit code from your'
    . ' authenticator app, or an 8-digit backup recovery code',
  'layout.password.otp.verify.6' => 'Enter Second Different Aegis Generated'
    . ' OTP Password (6 digits)',
  // "characters" not "digits" — a recovery code is hex (0-9A-F), not
  // purely numeric.
  'layout.password.otp.recovery.8' => 'Enter your Backup Recovery Code (8 characters)',
  'layout.password.otp.use.recovery.code' => 'Use a recovery code instead',
  'layout.password.otp.use.6.digit.code' => 'Use your 6-digit code instead',
  'layout.rbac.assign-role' => 'Assign RBAC role to user',
  'layout.remember' => 'Remember me',
  'session.expired' => 'Your session has expired',
  'session.expired.log.in.again' => 'For your security you were signed out. Please log in again to continue.',
  'layout.reset' => 'Reset',
  'layout.show-more' => 'show more',
  'layout.submit' => 'Submit',
  'layout.title' => 'Title',
  'layout.total.posts' => 'Total {count} posts',
  'left.pad' => 'Left Pad',
  'letter' => '7 day Letter Before Action sent',
  'loading.error' => 'It seems that the'
    . ' application stuck because of an error.',
  'loading.error.help' => 'Get Help',
  'location' => 'Location',
  'location.accuracy' => 'Accuracy',
  'location.latitude' => 'Latitude',
  'location.longitude' => 'Longitude',
  'location.test.button' => 'Test My Location',
  'location.tester' => 'Test Your Device Location',
  'location.tester.description' =>
    'Uses your browser\'s location permission to show this device\'s'
    . ' current GPS coordinates. Nothing is saved — this is only to'
    . ' confirm geolocation works on this device before relying on it'
    . ' elsewhere. Requires HTTPS and a location-permission prompt you'
    . ' accept.',
  'login' => 'Login',
  'login.logo' => 'Login Logo',
  'loginalert.credentials.incorrect' => 'Email'
    . ' or Password incorrect.',
  'loginalert.no.password' => 'Please enter a password.',
  'loginalert.user.emailnotverified' => 'Access Denied: Click on'
    . ' the verification link sent to your email address.',
  'loginalert.user.inactive' => 'This user is'
    . ' marked as inactive. Please contact'
    . ' the system administrator.',
  'loginalert.user.not.found' => 'There is no'
    . ' account registered with this'
    . ' Email address.',
  'loginalert.wrong.auth.code' => 'Password reset'
    . ' denied. You provided an'
    . ' invalid auth token.',
  'logo' => 'Invoice Logo',
  'logout' => 'Logout',
  'loss' => 'Written off',
  'mark.invoices.sent.copy' => 'Mark invoices as sent when copying an invoice',
  'mark.invoices.sent.pdf' => 'Mark invoices as sent when PDF is generated',
  'mark.quotes.sent.pdf' => 'Mark quotes as sent when PDF is generated',
  'mark.sent.copy.on' => 'Mark invoices as sent when copying an Invoice'
    . ' is On. It should only be on during development',
  'mark.sent.off' => 'Mark invoices'
    . ' as sent on copying invoices '
    . '... is currently OFF. '
    . 'Only set to ON during development. '
    . 'Click here to turn it ON',
  'mark.sent.on' => 'Mark invoices'
    . ' as sent on copying invoices '
    . '... is currently ON. '
    . 'Always have it on OFF during production.'
    . ' Click here to turn it OFF',
  'max' => 'Max',
  'max.quantity' => 'Maximum Quantity',
  'menu' => 'Menu',
  'menu.about' => 'About',
  'menu.accreditations' => 'Accreditations',
  'menu.blog' => 'Blog',
  'menu.comments-feed' => 'Comments Feed',
  'menu.contact.details' => 'Contact Details',
  'menu.contact.interest' => 'Trade Quote / Contact Form',
  'menu.contact.soon' => 'Thank you for contacting us,'
    . ' we\'ll get in touch with'
    . ' you as soon as possible.',
  'menu.contact.us' => 'Contact Us',
  'menu.gallery' => 'Gallery',
  'menu.gateway.status' => 'Payment Gateway Status',
  'menu.hmrc.api.status' => 'HMRC API Status',
  'menu.peppol.status' => 'Peppol Access Point Status',
  'menu.language' => 'Language',
  'menu.login' => 'Login',
  'menu.logout' => 'Logout ({login})',
  'menu.more' => 'More',
  'menu.pricing' => 'Pricing',
  'menu.privacy.policy' => 'Privacy Policy',
  'menu.signup' => 'Signup',
  'menu.swagger' => 'Swagger',
  'menu.team' => 'Team',
  'menu.terms.of.service' => 'Terms of Service',
  'menu.testimonial' => 'Testimonial',
  'menu.users' => 'Users',
  'menu.webshop' => 'Webshop',
  'merchant' => 'Merchant',
  'merchant.add' => 'Merchant Add',
  'merchant.driver' => 'Driver',
  'merchant.reference' => 'Reference',
  'merchant.response' => 'Response',
  'min.quantity' => 'Minimal Quantity',
  'mobile' => 'Mobile',
  'mobile.hint' => 'e.g. +447700900000',
  'phone.hint.mobile' => 'Only used to contact the client about their invoices and visits, and kept secure.',
  'phone.invalid' => 'Enter a valid number for the country shown, or start it with + and the country code.',
  'phone.country.code' => 'Country calling code',
  'mobile.number' => 'Mobile Number',
  'mobile.placeholder' => '+447700900000',
  'monday' => 'Monday',
  'monospaced.font.for.amounts' =>
    'Use a Monospace font for amounts',
  'month' => 'Month',
  'month.prefix' => 'Month Prefix',
  'mpdf' => 'Mpdf',
  'mpdf.allow.charset.conversion' =>
    'Allow Character-set Conversion',
  'mpdf.auto.arabic' => 'Auto Arabic',
  'mpdf.auto.language.to.font' => 'Auto Language to Font',
  'mpdf.auto.script.to.lang' => 'Auto Script to Language',
  'mpdf.auto.vietnamese' => 'Auto Vietnamese',
  'mpdf.cjk' => 'Chinese, Japanese, Korean Font',
  'mpdf.ltr' => 'Left to right',
  'mpdf.show.image.errors' => 'Show image errors',
  'mtd' => 'Making Tax Digital',
  'mtd.hmrc' => 'HMRC Making Tax Digital',
  'mtd.hmrc.developer.hub' => 'HMRC Developer Hub',
  'mtd.hmrc.developer.hub.application.id' => 'Developer Hub Application ID',
  'mtd.hmrc.developer.hub.application.id.not.set' => 'Not set — add'
      . ' DEVELOPER_GOV_SANDBOX_HMRC_API_APPLICATION_ID to .env (the UUID'
      . ' from Developer Hub\'s own "Manage application" URL, not the'
      . ' OAuth client_id)',
  'mtd.hmrc.developer.hub.login' => 'Log in',
  'mtd.hmrc.developer.hub.profile' => 'Profile',
  'mtd.hmrc.developer.hub.email.preferences' => 'Email preferences',
  'mtd.hmrc.developer.hub.change.password' => 'Change password',
  'mtd.hmrc.developer.hub.security.preferences' => 'Security preferences',
  'mtd.hmrc.developer.hub.add.sandbox.application' => 'Add sandbox application',
  'mtd.hmrc.developer.hub.add.production.application' =>
      'Add production application',
  'mtd.hmrc.developer.hub.logout' => 'Log out',
  'mtd.hmrc.developer.hub.manage.application' => 'Manage application',
  'mtd.hmrc.developer.hub.subscriptions' => 'Subscriptions',
  'mtd.hmrc.developer.hub.change.name.and.description' =>
      'Change name & description',
  'mtd.hmrc.developer.hub.client.secrets' => 'Client secrets',
  'mtd.hmrc.developer.hub.redirect.uris' => 'Redirect URIs',
  'mtd.hmrc.developer.hub.ip.allowlist' => 'IP allowlist',
  'mtd.hmrc.developer.hub.team.members' => 'Team members',
  'mtd.hmrc.developer.hub.tc.and.privacy.policy.url' =>
      'T&Cs / privacy policy URL',
  'mtd.hmrc.developer.hub.delete.application' => 'Delete application',
  'mtd.fph' => 'Fraud Prevention Headers',
  'mtd.fph.all.valid' => 'All Fraud Prevention Headers Valid',
  'mtd.fph.generate' => 'Generate',
  'mtd.fph.no.provided' => 'No Fraud Prevention Headers Provided',
  'mtd.fph.record.alert' =>
    'Are you sure you want to record'
    . ' new Fraud Prevention Header details?'
    . ' Previous details will be overwritten if saved!',
  'mtd.fph.screen.timestamp' => 'Timestamp',
  'mtd.fph.some.advisories' =>
    'At least one header is potentially invalid',
  'mtd.fph.some.invalid' => 'At least one header is invalid',
  'mtd.fph.validate.error.generic' =>
    'HMRC returned an error validating your Fraud Prevention Headers:'
      . ' "{code}" — {message}',
  'mtd.fph.validate.error.not.subscribed' =>
    'HMRC returned "{code}": {message} Your Developer Hub application'
      . ' needs the Test Fraud Prevention Headers API added under its'
      . ' subscriptions — {link}.',
  'mtd.fph.manage.subscriptions.link.text' => 'add it here',
  'mtd.fph.missing.otp.session' =>
    'Your two-factor authentication session details are missing or'
      . ' expired, which Fraud Prevention Headers testing needs. Log'
      . ' out and back in, then try again.',
  'mtd.fph.missing.hmrc.token' =>
    'You are not logged in to HMRC. {link}, then try again.',
  'mtd.fph.feedback.no.client.credentials.token' =>
    'DEVELOPER_GOV_SANDBOX_HMRC_API_CLIENT_ID or _CLIENT_SECRET is not'
      . ' set in .env -- FPH Feedback needs its own application-'
      . ' restricted access token from HMRC, separate from the token'
      . ' used by every other HMRC page here.',
  'mtd.fph.feedback.client.credentials.error' =>
    'HMRC rejected the request for an application-restricted access'
      . ' token: "{error}" — {description}',
  'mtd.fph.feedback.unexpected.token.response' =>
    'HMRC returned a 200 for the application-restricted access token'
      . ' request, but no access_token was in the response body.',
  'mtd.gov.client.browser.do.not.track' =>
    'A value that indicates whether'
    . ' the Do Not Track option is turned on in the browser',
  'mtd.gov.client.browser.do.not.track.eg' => 'e.g. false',
  'mtd.gov.client.browser.js.user.agent' => 'Gov-Client-Browser-JS-User-Agent',
  'mtd.gov.client.browser.js.user.agent.eg' => 'e.g. Mozilla/5.0 '
    . '(iPad; U; CPU OS 3 2.1 like Mac OS X; en-us) '
    . '(KHTML, like Gecko) Mobile/7B405',
  'mtd.gov.client.browser.plugins' => 'A list of browser'
    . ' plug-ins on the originating device',
  'mtd.gov.client.browser.plugins.eg' => 'e.g. Shockwave%20F1ash'
    . ' Chromium%20PDF%20Viewer',
  'mtd.gov.client.connection.method' => 'Gov-Client-Connection-Method',
  'mtd.gov.client.device.id' => 'Device Id',
  'mtd.gov.client.device.id.eg' => 'e.g. beec798b-b366-47fa-b1f8-92cede14a1ce',
  'mtd.gov.client.local.ips' => 'Local Ips',
  'mtd.gov.client.multi.factor' => 'Multi Factor',
  'mtd.gov.client.multi.factor.eg' => 'e.g.'
    . ' type=OTP;status=success,type=SMS;'
    . 'status=failure,type=Biometric, type=SMS;'
    . ' timestamp=2023-04-01T12:34:56Z;'
    . ' unique-reference=abc123xyz',
  'mtd.gov.client.multi.factor.otp' => 'One Time Password (OTP): ',
  'mtd.gov.client.public.ip' => 'Public Ip',
  'mtd.gov.client.public.port' => 'Public Port'
    . ' (not http 80, and not https 443 e.g 57961)',
  'mtd.gov.client.screens' => 'Gov-Client-Screens',
  'mtd.gov.client.screens.colour.depth' => 'Colour Depth',
  'mtd.gov.client.screens.height' => 'Screen Height',
  'mtd.gov.client.screens.pixels' => 'pixels',
  'mtd.gov.client.screens.scaling.factor' => 'Scaling Factor',
  'mtd.gov.client.screens.scaling.factor.bits' => 'bits',
  'mtd.gov.client.screens.width' => 'Screen Width',
  'mtd.gov.client.timezone' => 'Timezone',
  'mtd.gov.client.user.ids' => 'User Ids',
  'mtd.gov.client.user.ids.uuid' => 'uuid',
  'mtd.gov.client.window.size' => 'Window Size',
  'mtd.gov.client.window.size.pixels' => 'pixels',
  'mtd.gov.vendor.forwarded' => 'A list that details'
    . ' the hops over the internet between services'
    . ' that terminate Transport Layer Security (TLS)',
  'mtd.gov.vendor.license.ids' => 'A key-value data'
    . ' structure of hashed license keys'
    . ' that are related to the vendor'
    . ' software that initiated the API'
    . ' request on the originating device',
  'mtd.gov.vendor.public.ip' => 'The public IP address'
    . ' of the servers that the originating'
    . ' device sent its requests to',
  'mtd.gov.vendor.version' => 'A key-value data structure'
    . ' of the software versions that'
    . ' are involved in handling a request',
  'mtd.vat.obligations.missing.vrn.or.token' => 'VAT Registration Number or HMRC access token not set',
  'mtd.vat.registration.number' => 'VAT Registration Number (VRN)',
  'mtd.vat.registration.number.hint' => '9-digit number on your VAT registration certificate',
  'mtd.nino' => 'National Insurance Number (NINO)',
  'mtd.nino.hint' => 'Needed for every NINO-based API below (Self-employed'
      . ' Business, Business Details, etc.) -- for the HMRC sandbox, use'
      . ' the nino returned by Create Test User, not your own real NINO',
  'mtd.eori' => 'Economic Operators Registration and Identification'
      . ' (EORI) number',
  'mtd.eori.hint' => 'Needed to identify this business to HMRC\'s'
      . ' Customs Declarations API -- e.g. GB123456789000',
  'mtd.business.missing.nino.or.token' =>
      'National Insurance Number or HMRC access token not set',
  'mtd.vat.obligations' => 'VAT Obligations',
  'mtd.vat.return.submit' => 'Submit VAT Return',
  // Live-testing fix 2026-09-10: vatReturnResult.php's top banner used
  // to read only "HMRC returned HTTP {statusCode}." -- reported live as
  // not meaningful on its own (the raw HTTP status alone doesn't say
  // what actually went wrong). These map every error code HMRC's own
  // vat-api/1.0 reference guide documents for Submit-VAT-return-for-period
  // (fetched live, not guessed) to a plain-English explanation, keyed by
  // the exact code strings HMRC returns (VRN_INVALID/PERIOD_KEY_INVALID/
  // INVALID_REQUEST/VAT_TOTAL_VALUE/VAT_NET_VALUE/INVALID_NUMERIC_VALUE/
  // INVALID_MONETARY_AMOUNT at HTTP 400; NOT_FINALISED/
  // DUPLICATE_SUBMISSION/TAX_PERIOD_NOT_ENDED/
  // CLIENT_OR_AGENT_NOT_AUTHORISED/RULE_INSOLVENT_TRADER at HTTP 403).
  'mtd.vat.return.error.vrn_invalid' =>
      'The VAT Registration Number provided is invalid.',
  'mtd.vat.return.error.period_key_invalid' =>
      'The period key for this VAT return is invalid or unrecognised.',
  'mtd.vat.return.error.invalid_request' =>
      'HMRC rejected this request as malformed.',
  'mtd.vat.return.error.vat_total_value' =>
      'Box 3 (Total VAT due) must equal Box 1 + Box 2.',
  'mtd.vat.return.error.vat_net_value' =>
      'Box 5 (Net VAT due) must equal the difference between Box 3 and'
      . ' Box 4.',
  'mtd.vat.return.error.invalid_numeric_value' =>
      'One of the submitted values is not a valid number.',
  'mtd.vat.return.error.invalid_monetary_amount' =>
      'One of the submitted amounts is not a valid monetary value (0 to'
      . ' 99,999,999,999.99, to 2 decimal places).',
  'mtd.vat.return.error.not_finalised' =>
      'This return was not declared as final -- tick the declaration'
      . ' checkbox and resubmit.',
  'mtd.vat.return.error.duplicate_submission' =>
      'A VAT return has already been submitted for this period.',
  'mtd.vat.return.error.tax_period_not_ended' =>
      'This tax period has not ended yet -- HMRC cannot accept a return'
      . ' before the period closes.',
  'mtd.vat.return.error.client_or_agent_not_authorised' =>
      'This account is not authorised to submit VAT returns for this'
      . ' VRN.',
  'mtd.vat.return.error.rule_insolvent_trader' =>
      'HMRC\'s records show this trader as insolvent, so returns cannot'
      . ' be accepted.',
  'mtd.individual.calculations.triggered' =>
      'Calculation triggered (ID: {calculationId}).',
  'mtd.individual.calculations.trigger.error' =>
      'HMRC returned an error triggering the calculation: "{code}" —'
      . ' {message}',
  'purchase.entry.add' => 'Add Purchase Entry',
  'purchase.entry.csv.imported' => 'Imported {count} purchase entries ({skipped} rows skipped).',
  'purchase.entry.csv.no.file' => 'No CSV file uploaded or upload error.',
  'purchase.entry.delete' => 'Delete Purchase Entry',
  'purchase.entry.edit' => 'Edit Purchase Entry',
  'purchase.entry.index' => 'Purchase Entries',
  'purchase.entry.tax.year.not.configured' => 'VAT quarter grouping is unavailable: Tax Year Start (year, month, day) is not fully configured. Use the breadcrumb links below to set it.',
  'purchase.entry.tax.year.locale.applied' => 'Tax year start date applied. You can now group purchase entries by VAT quarter.',
  'purchase.entry.tax.year.locale.invalid' => 'Invalid month or day value. Please select a valid locale.',
  'multiple.choice' => 'Multiple Choice',
  'name' => 'Name',
  'new' => 'New',
  'new.password' => 'New password',
  'new.product' => 'New product',
  'new.task' => 'New task',
  'next' => 'Next',
  'next.date' => 'Next Date',
  'next.id' => 'Next ID',
  'no' => 'No',
  'no.attachments' => 'No attachments',
  'no.client' => 'No client',
  'no.file.uploaded' => 'No file uploaded',
  'no.overdue.invoices' => 'No overdue Invoices',
  'no.quotes.requiring.approval' => 'There are no quotes requiring approval.',
  'no.records' => 'No records',
  'no.updates.available' => 'No updates available.',
  'none' => 'None',
  'not.available' => 'Not available',
  'not.found' => 'Invoice not found',
  'not.set' => '⌛',
  'not.started' => 'Not started',
  'note' => 'Note',
  'notes' => 'Notes',
  'number' => '#',
  'number.format' => 'Number Format',
  'number.format.compact.comma' =>
    '1000000,00 (Compact format with decimal comma)',
  'number.format.compact.point' =>
    '1000000.00 (Compact format with decimal point)',
  'number.format.european' =>
    '1.000.000,00 (European format)',
  'number.format.iso.80k.1' =>
    '1 000 000.00 (ISO 80000-1)',
  'number.format.iso80k1.comma' =>
    '1 000 000,00 (ISO 80000-1 with decimal comma)',
  'number.format.iso80k1.point' =>
    '1 000 000.00 (ISO 80000-1 with decimal point)',
  'number.format.us.uk' =>
    '1,000,000.00 (US/UK format)',
  'number.missing.therefore.use.invoice.id' =>
    'invoice-number-missing-therefore-invoice-id-',
  'number.no' => 'No Invoice Number',
  'oauth2' => 'OAuth 2.0',
  'oauth2.account.locked' => 'Account Locked',
  'oauth2.backup.recovery.codes' =>
    'Backup recovery codes. Keep in a safe place.',
  'oauth2.backup.recovery.codes.regenerate' =>
    'Regenerate Backup Recovery Codes',
  'oauth2.consent.required' => 'Consent required',
  'oauth2.default' => 'Default oauth2.0 configuration used',
  'oauth2.google.people.api.v1.client.id' => 'Client Id',
  'oauth2.google.people.api.v1.client.secret' => 'Client Secret',
  'oauth2.invalid.request' => 'Invalid Request',
  'oauth2.invalid.client' => 'Invalid Client',
  'oauth2.invalid.grant' => 'Invalid Grant',
  'oauth2.login.required' => 'Login required',
  'oauth2.missing.authentication.code.or.state.parameter' =>
    'Missing authentication code or state parameter.',
  'oauth2.missing.state.parameter.possible.csrf.attack' =>
    'State Parameter missing. Possible csrf attack',
  'oauth2.server.error' => 'Server error',
  'oauth2.temporarily.unavailable' => 'Temporarily unavailable',
  'oauth2.test.user.creation.not.allowed.prod.env' =>
    'Test user creation not allowed in production environment.',
  'oauth2.unauthorized.client' => 'Unauthorized client',
  'oauth2.unsupported.response.type' => 'Unsupported Response Type',
  'oauth2.unsupported.grant.type' => 'Unsupported Grant Type',
  'off' => 'Off',
  'on' => 'On',
  'online.log' => 'Online Log',
  'online.payment' => 'Online Payment',
  'online.payment.3dauth.redirect' =>
    'Please wait while we redirect you'
    . ' to your card issuer for authentication...',
  'online.payment.accessKey' => 'Access Key',
  'online.payment.adyen.hmac.kcv.hint' =>
    'Adyen shows a new HMAC key\'s value only once — copying it is not'
    . ' the same as saving the webhook\'s own configuration page.'
    . ' Verify, then compare the KCV shown here against the KCV in'
    . ' Adyen\'s Customer Area for this webhook before relying on it.',
  'online.payment.adyen.hmac.kcv.not.configured' =>
    'No Adyen webhook HMAC key is configured, or it is not valid'
    . ' hexadecimal.',
  'online.payment.adyen.hmac.kcv.result' =>
    'This key\'s KCV is %s — compare it against the KCV shown in'
    . ' Adyen\'s Customer Area for this webhook. If they don\'t match,'
    . ' the key was likely copied but never saved on Adyen\'s side —'
    . ' regenerate it and be sure to click Save this time.',
  'online.payment.adyen.hmac.kcv.verify' => 'Verify HMAC key (show KCV)',
  'online.payment.accessToken' => 'Access Token',
  'online.payment.accountId' => 'Account Id',
  'online.payment.accountNumber' => 'Account Number',
  'online.payment.apiKey' => 'Api Key',
  'online.payment.apiLoginId' => 'Api Login Id',
  'online.payment.appId' => 'App Id',
  'online.payment.appSecret' => 'App Secret',
  'online.payment.bitpay.generic.complete.message' =>
    'Your BitPay payment is being processed. Your invoice will update automatically once BitPay confirms it'
    . ' on-chain — please check your invoice directly for the latest status.',
  'online.payment.callbackPassword' => 'Callback Password',
  'online.payment.card.invalid' => 'This credit card is'
    . ' invalid. Please check the provided information.',
  'online.payment.clientId' => 'Client Id',
  'online.payment.clientKey' => 'Client Key',
  'online.payment.clientSecret' => 'Client Secret',
  'online.payment.creditcard.hint' => 'If you want to pay'
    . ' via credit card please enter'
    . ' the information below.<br/>The'
    . ' credit card information are not'
    . ' stored on our servers and will be'
    . ' transferred to the online payment'
    . ' gateway using a secure connection.',
  'online.payment.developerMode' => 'Developer Mode',
  'online.payment.for' => 'Online Payment for',
  'online.payment.for.invoice' => 'Online Payment for Invoice',
  'online.payment.find.here' => 'Find it here →',
  'online.payment.get.credentials' => 'Get credentials →',
  'online.payment.installationId' => 'Installation Id',
  'online.payment.keyId' => 'Key ID',
  'online.payment.keySecret' => 'Key Secret',
  'online.payment.locationId' => 'Location ID',
  'online.payment.login' => 'Merchant Login',
  'online.payment.merchantAccessCode' => 'Merchant Access Code',
  'online.payment.merchantAccount' => 'Merchant Account',
  'online.payment.merchantId' => 'Merchant Id',
  'online.payment.merchantKey' => 'Merchant Key',
  'online.payment.method' => 'Online Payment Method',
  'online.payment.partner' => 'Partner',
  'online.payment.partnerID' => 'Partner ID',
  'online.payment.password' => 'Password',
  'online.payment.password1' => 'Password #1',
  'online.payment.password2' => 'Password #2',
  'online.payment.password3' => 'Password #3 (Refund API, optional)',
  'online.payment.payment.cancelled' => 'Payment cancelled.',
  'online.payment.payment.failed' => 'Payment failed. Please try again.',
  'online.payment.payment.processing' =>
    'Payment for Invoice %s is still processing. Please check back shortly to confirm.',
  'online.payment.payment.processing.generic' => 'Thank you',
  'online.payment.payment.redirect' =>
    'Please wait while we redirect you to the payment page...',
  'online.payment.payment.successful' => 'Payment for Invoice %s successful!',
  'online.payment.pdtKey' => 'Pdt Key',
  'online.payment.posToken' => 'POS Token',
  'online.payment.privateKey' => 'Private Key',
  'online.payment.profileID' => 'Profile ID',
  'online.payment.profileId' => 'Profile Id',
  'online.payment.publicKey' => 'Public Key',
  'online.payment.publicKeyId' => 'Public Key Id',
  'online.payment.publishableKey' => 'Publishable Key',
  'online.payment.pxPostPassword' => 'Px Post Password',
  'online.payment.pxPostUsername' => 'Px Post Username',
  'online.payment.referrerId' => 'Referrer Id',
  'online.payment.region' => 'Region',
  'online.payment.returnUrl' => 'Return Url',
  'online.payment.sandbox' => 'Sandbox',
  'online.payment.sandboxId' => 'Sandbox Id',
  'online.payment.secret' => 'Secret',
  'online.payment.secretKey' => 'Secret Key',
  'online.payment.secretWord' => 'Secret Word',
  'online.payment.secureHash' => 'Secure Hash',
  'online.payment.signingKid' => 'Signing Key Id (kid)',
  'online.payment.sharedSecret' => 'Shared Secret',
  'online.payment.shopId' => 'Shop ID',
  'online.payment.signature' => 'Signature',
  'online.payment.siteCode' => 'Site Code',
  'online.payment.siteId' => 'Site Id',
  'online.payment.storeId' => 'Store Id',
  'online.payment.storePassword' => 'Store Password',
  'online.payment.subAccountId' => 'Sub Account Id',
  'online.payment.testMode' => 'Test Mode',
  'online.payment.testOrLiveApiKey' =>
    'Test or Live Api Key i.e starts with test_ or live_',
  'online.payment.apiToken' => 'Api Token',
  'online.payment.thirdPartyProvider' =>
    'Third Party Provider e.g. Wonderful',
  'online.payment.transactionKey' => 'Transaction Key',
  'online.payment.transactionPassword' => 'Transaction Password',
  'online.payment.username' => 'Username',
  'online.payment.vendor' => 'Vendor',
  'online.payment.version' =>
    'Omnipay Version (checked) / '
    . 'PCI Compliant (No credit card details'
    . ' stored on this database) (unchecked)',
  'online.payment.webhookHmacKey' => 'Webhook Hmac Key',
  'online.payment.webhookId' => 'Webhook Id',
  'online.payment.webhookSecret' => 'Webhook Secret',
  'online.payment.websiteKey' => 'Website Key',
  // Per-gateway overrides — partial_settings_online_payment.php tries
  // 'online.payment.{driver}.{key}' before falling back to the generic
  // 'online.payment.{key}' above. Only add one here when a gateway's own
  // dashboard genuinely uses different wording than the generic label —
  // most gateways should keep sharing the generic key as-is.
  'online.payment.checkout_com.secretKey' => 'Secret API Key',
  'online.payment.checkout_com.publicKey' => 'Public API Key',
  'online.payment.checkout_com.webhookSecret' => 'Webhook Signature Key',
  'online.payment.checkout_com.processingChannelId' => 'Processing Channel Id',
  'online.payment.checkout_com.environmentSubdomain' => 'Environment Subdomain',
  'online.payments' => 'Online Payments',
  'open.banking.pay.with' => 'Pay with Open Banking: ',
  'open.banking.not.configured' =>
    'Open Banking is not configured.'
    . ' Please contact support.',
  'open' => 'Open',
  'open.invoices' => 'Open Invoices',
  'open.quotes' => 'Open Quotes',
  'open.reports.in.new.tab' => 'Open Reports in a new Browser Tab',
  'optional' => 'Optional',
  'options' => 'Options',
  'order' => 'Order',
  'orm' => 'Orm',
  'other.settings' => 'Other Settings',
  'overdue' => 'Overdue',
  'overdue.invoices' => 'Overdue Invoices',
  'overview' => 'Invoice Overview',
  'overview.period' => 'Invoice Overview Period',
  'page' => 'Page',
  'paid' => 'Paid',
  'password' => 'Password',
  'password.change' => 'Change Password',
  'password.changed' => 'Password successfully changed',
  'password.reset' => 'Reset Password',
  'password.reset.email' =>
    'You requested a new password for your'
    . ' installation. Please click the link'
    . ' in your inbox to reset your password.',
  'password.reset.failed' => 'An error occurred'
    . ' while trying to send your password reset email.'
    . ' Please review the application logs'
    . ' or contact the system administrator.',
  'password.reset.info' => 'You will get an Email'
    . ' with a link to reset your password.',
  'password.reset.request.token' => 'Request Password Reset Token',
  'past.month' => 'Past Month',
  'past.quarter' => 'Past Quarter',
  'past.year' => 'Past Year',
  'pay.now' => 'Pay Now',
  'payment' => 'Payment',
  'payment.add' => 'Payment Add',
  'payment.cannot.delete' => 'Cannot delete payment',
  'payment.cannot.exceed.balance' => 'Payment amount'
    . ' cannot exceed invoice balance.',
  'payment.custom' => 'Payment Custom',
  'payment.custom.add' => 'Payment Custom Add',
  'payment.date' => 'Payment Date',
  'payment.deleted' => 'Payment Deleted',
  'payment.description' => 'Payment for Invoice %s',
  'payment.form' => 'Payment Form',
  'payment.gateway.default.locale' =>
    'Default Locale e.g en.GB',
  'payment.gateway.mollie.api.key.has.been.setup' =>
    'Mollie Payment Gateway Test '
    . 'or Live Api Key has been setup.',
  'payment.gateway.mollie.api.key.needs.to.be.setup' =>
    'Mollie Payment Gateway Test '
    . 'or Live Api Key needs to be setup.',
  'payment.gateway.mollie.api.payment.id' => 'Mollie Payment Id: ',
  'payment.gateway.no' => 'No payment gateways'
    . ' have been setup under Settings ... View ... Online Payment',
  'payment.history' => 'Payment History',
  'payment.information.braintree.braintree.no.omnipay.version' =>
    'There currrently is no Braintree Omnipay Version'
    . ' compatible with Braintree Version 6.9.1.'
    . ' Uncheck Omnipay Version to use the'
    . ' PCI compliant version under Settings View',
  'payment.information.invoice.number.not.provided' =>
    'Invoice number has not been provided',
  'payment.information.no.information.provided' =>
    'No Information has been provided',
  'payment.information.none' => 'None',
  'payment.information.omnipay.driver.being.used' =>
    'A driver {{$d}} from Omnipay is being used.',
  'payment.information.payment.method.required' =>
    'A payment method is required for this invoice.',
  'payment.information.stripe.api.key' =>
    'Stripe Payment Gateway Secret Key / Api Key needs to be setup.',
  'payment.logs' => 'Payment Logs',
  'payment.method' => 'Payment Method',
  'payment.method.add' => 'Payment Method Add',
  'payment.method.already.exists' => 'Payment Method already exists!',
  'payment.method.form' => 'Payment Method Form',
  'payment.method.history' =>
    'Cannot delete. Payment Method history exists.',
  'payment.methods' => 'Payment Methods',
  'payment.option' => 'How would you like to pay?',
  'payment.no.invoice.sent' =>
    'No invoices have been sent'
    . ' by us or viewed by the customer.',
  'payment.provider' => 'Payment Provider',
  'payment.term' => 'Payment Terms',
  'payment.term.0.days' =>
    'Please use one of the payment methods provided',
  'payment.term.add.additional.terms.at.setting.repository' =>
    'Add Additional Terms at'
    . ' Setting Repository getPaymentTerms function.',
  'payment.term.eom.120.days' =>
    'EOM(120): Please pay within 120 days End of Month of issue date',
  'payment.term.eom.15.days' =>
    'EOM(15): Please pay within 15 days of End of Month of issue date',
  'payment.term.eom.30.days' =>
    'EOM(30): Please pay within 30 days of End of Month of issue date',
  'payment.term.eom.60.days' =>
    'EOM(60): Please pay within 60 days of End of Month of issue date',
  'payment.term.eom.90.days' =>
    'EOM(90): Please pay within 90 days of End of Month of issue date',
  'payment.term.general' => 'Payment due within 30 days',
  'payment.term.mfi.15' => 'MFI(15):'
    . ' Please pay on the 15th'
    . ' of the Month Following the Issue-date-month',
  'payment.term.net.120.days' => 'Net(120):'
    . ' Please pay within 120 days of issue date',
  'payment.term.net.15.days' => 'Net(15):'
    . ' Please pay within 15 days of issue date.',
  'payment.term.net.30.days' => 'Net(30):'
    . ' Please pay within 30 days of issue date',
  'payment.term.net.60.days' => 'Net(60):'
    . ' Please pay within 60 days of issue date',
  'payment.term.net.90.days' => 'Net(90):'
    . ' Please pay within 90 days of issue date',
  'payment.term.pia' => 'Payment is required in Advance (PIA)',
  'payment.term.polite' => 'We appreciate your business.'
    . ' Please send your payment'
    . ' within 30 days of receiving this invoice.',
  'payment.terms.default' => 'Pay within 14 days',
  'paymentpeppol' => 'Payments made through Peppol',
  'paymentpeppol.reference.plural' =>
    'Payment References using Peppol',
  'payments' => 'Payments',
  'paymentterm' => 'Payment Term',
  'pdf' => 'PDF',
  'pdf.archived.no' => 'Pdf NOT Archived'
    . ' at Uploads/Archive/Invoice',
  'pdf.archived.yes' => 'Pdf Archived'
    . ' at Uploads/Archive/Invoice',
  'pdf.include.zugferd' => 'Include ZUGFeRD',
  'pdf.include.zugferd.help' => 'Enabling this option'
    . ' will include ZUGFeRD XML'
    . ' in invoice PDFs, which is '
    . 'an XML standard for invoices. '
    . '<a href="https://www.ferd-net.de/">More information</a>',
  'pdf.invoice.footer' => 'PDF Footer',
  'pdf.invoice.footer.hint' =>
    'You can enter any HTML here which'
    . ' will be displayed on the bottom'
    . ' of your PDF invoices.',
  'pdf.modal' => 'Modal Pdf',
  'install.pdf.viewer.extension' => 'Install PDF Viewer Extension',
  'pdf.playwright' => 'Chromium PDF (Playwright)',
  'pdf.quote.footer' => 'Quote footer',
  'pdf.quote.footer.hint' => 'You can enter '
    . 'any HTML here which will be displayed'
    . ' on the bottom of your PDF quotes.',
  'pdf.render.playwright.failed' => 'Failed to Render PDF via Playwright',
  'pdf.render.playwright.failed.solution' => 'Please try again. If this '
    . 'persists, check that `npm run build:playwright` has been run and '
    . 'the configured render account (PLAYWRIGHT_TEST_EMAIL in .env) can '
    . 'log in.',
  'pdf.settings' => 'PDF Settings',
  'pdf.template' => 'PDF Template',
  'pdf.template.overdue' => 'Overdue PDF Template',
  'pdf.template.paid' => 'Paid PDF Template',
  'pdf.watermark' => 'Enable PDF Watermarks',
  'peppol' => 'Peppol Universal Business Language'
    . ' (UBL) 2.4 Invoice - Ecosio Validated',
  'peppol.abbreviation' => 'Peppol',
  'peppol.access.point.provider' => 'Access Point Provider',
  'peppol.messages.log' => 'Peppol Messages',
  'peppol.allowance.or.charge.inherit.inv' =>
    'Invoice Allowance Charges and Invoice'
    . ' Item Allowance Charges inherit from a'
    . ' completed '
    . 'Peppol Document Level Allowance Charge',
  'peppol.allowance.or.charge.inherit.quote' =>
    'Quote Allowance Charges and Quote'
    . ' Item Allowance Charges inherit from a'
    . ' completed '
    . 'Peppol Document Level Allowance Charge',
  'peppol.client.check' => 'Peppol setup is incomplete for this client — click a field below to fix it:',
  'peppol.client.check.missing' =>
    'This client has no Peppol details set up at all.',
  'peppol.client.check.no.client' =>
    'This invoice has no client attached — Peppol cannot be sent without one.',
  'peppol.endpointid.looks.like.email' =>
    'This looks like an email address, but no real Peppol scheme uses'
    . ' one as the identifier — enter the business identifier'
    . ' (registration number, VAT number, GLN, etc.) that matches the'
    . ' selected scheme instead.',
  'peppol.endpointid.checksum.invalid' =>
    'This value fails the checksum required by scheme',
  'peppol.client.defaults' =>
    'Fill Client Peppol Form'
    . ' with OpenPeppol defaults for testing.',
  'peppol.currency.code.from' =>
    'From Currency ie. '
    . 'Country of Origin Tax Currency'
    . ' (To change see '
    . 'config/common/params.php TaxCurrencyCode)',
  'peppol.currency.code.to' =>
    'To Currency:'
    . ' see function get.setting(\'currency.code.to\')',
  'peppol.currency.from.to' =>
    'One of From Currency today'
    . ' converts to this of To Currency',
  'peppol.currency.to.from' =>
    'One of To Currency today converts to this of From Currency',
  'peppol.auto.update.exchange.rate' =>
    'Auto-update exchange rate daily (European Central Bank rate,'
    . ' no manual xe.com lookup)',
  'peppol.currency.rate.last.updated' =>
    'Last updated: {date}',
  'peppol.debug.with.emojis' => 'Debug e-invoices with emojis',
  'peppol.debug.with.internal.validator' => 'Debug e-invoices with'
    . ' Internal Validator',
  'peppol.validate.before.send' => 'Do not send an invoice that fails Peppol'
    . ' validation',
  'peppol.send.blocked.by.validation' => 'Not sent: the invoice has {count}'
    . ' Peppol validation error(s). Fix them and send again.',
  'peppol.send.warnings' => 'The invoice passed, with {count} warning(s):',
  'peppol.send.blocked.more' => '…and {count} more',
  'peppol.send.blocked.preview' => 'Open the Peppol XML preview',
  'peppol.doc.currency.toggle' => 'Peppol Toggle Doc Currency',
  'peppol.document.reference.null' => 'inv-number-null-inv-id',
  'peppol.document.currency' => 'Peppol Document Currency - toggle on View',
  'peppol.ecosio.validator' =>
    'Ecosio Validator for OpenPeppol'
    . ' UBL Invoice (3.15.0) (aka BIS Billing 3.0.14)',
  'PEPPOL.EN16931.R001' => 'Business process MUST be provided',
  'PEPPOL.EN16931.R002' => 'Max one note allowed unless both parties are DE',
  'PEPPOL.EN16931.R003' => 'Buyer reference or order reference required',
  'PEPPOL.EN16931.R004.INVALID' => 'Invalid specification identifier format',
  'PEPPOL.EN16931.R004.REQUIRED' => 'Specification identifier required',
  'PEPPOL.EN16931.R005' => 'Tax currency must differ from document currency',
  'PEPPOL.EN16931.R007' => 'Business process MUST be in format ',
  'PEPPOL.EN16931.R008' => 'Empty element: ',
  'PEPPOL.EN16931.R010' => 'Buyer electronic address required',
  'PEPPOL.EN16931.R020' => 'Seller electronic address required',
  'PEPPOL.EN16931.R040' => 'Amount must equal base * percentage/100',
  'PEPPOL.EN16931.R041' => 'Base amount required when percentage provided',
  'PEPPOL.EN16931.R042' => 'Percentage required when base amount provided',
  'PEPPOL.EN16931.R043' => 'ChargeIndicator must be \'true\' or \'false\'',
  'PEPPOL.EN16931.R044' => 'Price level charge not allowed',
  'PEPPOL.EN16931.R046' => 'Item net price calculation error',
  'PEPPOL.EN16931.R051' => 'All amounts must use document currency',
  'PEPPOL.EN16931.R053' => 'One tax total with subtotals required',
  'PEPPOL.EN16931.R054' => 'Invalid tax total without subtotals count',
  'PEPPOL.EN16931.R055' => 'Tax amounts must have same sign',
  'PEPPOL.EN16931.R061' => 'Mandate reference required for direct debit',
  'PEPPOL.EN16931.R080' => 'Max one project reference allowed',
  'PEPPOL.COMMON.R040' => 'GLN must have a valid format according to GS1 rules',
  'PEPPOL.COMMON.R041' => 'Norwegian organization number MUST be stated in the correct format',
  'PEPPOL.COMMON.R042' => 'Danish CVR number MUST be stated in the correct format',
  'PEPPOL.COMMON.R043' => 'Belgian enterprise number MUST be stated in the correct format',
  'PEPPOL.COMMON.R044' => 'IPA Code (Codice Univoco Unità Organizzativa) must be stated in the correct format',
  'PEPPOL.COMMON.R045' => 'Tax Code (Codice Fiscale) must be stated in the correct format',
  'PEPPOL.COMMON.R046' => 'Tax Code (Codice Fiscale) for national scheme MUST be stated in the correct format',
  'PEPPOL.COMMON.R047' => 'Italian VAT Code (Partita Iva) must be stated in the correct format',
  'PEPPOL.COMMON.R049' => 'Swedish organization number MUST be stated in the correct format',
  'PEPPOL.COMMON.R050' => 'Australian Business Number (ABN) MUST be stated in the correct format',
  'PEPPOL.COMMON.R052' => 'Danish chamber of commerce number MUST be stated in the correct format',
  'PEPPOL.COMMON.R053' => 'Danish ERSTORG number MUST be stated in the correct format',
  'peppol.electronic.invoicing' =>
    'Peppol Electronic Invoicing',
  'peppol.enable' =>
    'Enable Peppol using'
    . ' Universal Business Language (UBL) 2.4',
  'peppol.include.delivery.period' => 'Include Delivery Periods',
  'peppol.invoice.note.not.found' => 'Invoice note not found',
  'peppol.label.switch.off' => 'Peppol Defaults Enabled',
  'peppol.label.switch.on' => 'Peppol Defaults Disabled',
  'peppol.mandatory' => ' (Mandatory)',
  'peppol.optional' => ' (Optional)',
  'peppol.stand.in.code' =>
    'Description code -'
    . ' indicating what basis will be used'
    . ' for the future tax-point date'
    . ' when goods are supplied/paid.'
    . ' If a tax-point can be determined,'
    . ' the description code is mutually excluded'
    . ' in the Invoice Period.',
  'peppol.store.cove.1.1.1' => 'Register for API Access'
    . ' on the Store Cove website',
  'peppol.store.cove.1.1.2' => 'Create your API key'
    . ' from the Store Cove website'
    . ' and store in Settings'
    . '...View'
    . '...Storecove'
    . '...Api key',
  'peppol.store.cove.1.1.3' => 'Make your first API call'
    . ' to get JSON response',
  'peppol.store.cove.1.1.4' => 'Send your first'
    . ' test Json invoice that you acquired'
    . ' from clicking on green button World=>DE',
  'peppol.stream.toggle' => 'Peppol - \'Stream\''
    . ' or \'Save to File\''
    . ' Toggle Button On View',
  'peppol.tax.category.not.found' =>
    'Peppol Tax Category code'
    . ' (https://docs.peppol.eu/poacc/billing/3.0/codelist/UNCL5305/)'
    . ' missing.',
  'peppol.tax.category.not.found.fix' => 'Set it now',
  'peppol.buyer.postal.address.not.found.fix' => 'Fix it now',
  'peppol.tax.category.percent.not.found' =>
    'Peppol Tax Category percent'
    . ' (https://docs.peppol.eu/poacc/billing/3.0/codelist/UNCL5305/)'
    . ' missing.',
  'peppol.tax.rate.code' => 'Peppol Tax Rate Code',
  'taxrate.peppol.tax.rate.code.hint' =>
    'Not required to save this tax rate, but required (UNCL5305 code,'
    . ' e.g. S/Z/E/AE) the moment an invoice using this tax rate is'
    . ' sent via Peppol — set it now if this rate will ever be used on'
    . ' a Peppol invoice.',
  'taxrate.peppol.tax.rate.code.missing' => 'Not set',
  'peppol.trying.to.send.non.pdf.file' =>
    'Only pdf files are currently'
    . ' being sent with Peppol Invoices',
  'peppol.unit' => 'Unit Classification using Peppol',
  'peppol.unknown.document.type' => 'Unknown Document Type',
  'peppol.validator.Invoice.cac.AdditionalDocumentReference.cbc.DocumentDescription' =>
    'Source: src/Invoice/Ubl/Invoice:'
    . ' Missing document description - Ecosio:'
    . ' Document MUST not contain empty elements.'
    . ' Solution: In Invoice View: '
    . 'Options '
    . '... Edit '
    . '... Document'
    . ' Description',
  'peppol.validator.Invoice.cac.Note' =>
    'Source: src/Invoice/Ubl/Invoice:'
    . '  Missing invoice note '
    . '- Ecosio: Document MUST not contain empty elements.',
  'peppol.validator.Invoice.cac.Party.cbc.EndPointID' =>
    'src/Invoice/Ubl/Party:'
    . ' Missing email address - Ecosio:'
    . ' Electronic Address MUST be provided. Solution:'
    . ' Client '
    . '... View '
    . '... Options '
    . '... Edit Peppol details for e-invoicing ... EndPointID',
  'peppol.version' => 'Peppol Version',
  'peppol.xml.stream' => 'Stream ie.'
    . ' show on screen in browser'
    . ' instead of downloads folder.',
  'per.item' => 'per Item',
  'per.page.total' => ' per page. Total ',
  'performance' => 'Performance',
  'performance.label.switch.off' =>
    'Faster Read and Write Mode '
    . '- refer to config/common/params.php search \'mode\' ',
  'performance.label.switch.on' =>
    'Slower Write Only Mode - '
    . 'refer to config/common/params.php'
    . ' search \'mode\' ',
  'demographics' => 'Demographics',
  'period' => 'Period',
  'permission' => 'You do not have the required permission.',
  'personal.information' => 'Personal Information',
  'phone' => 'Phone',
  'phone.abbr' => 'P',
  'phone.number' => 'Phone Number',
  'php.timezone.fail' => 'There seems to be no'
    . ' timezone configured.'
    . ' Please check date.timezone'
    . ' in your php configuration.'
    . ' Otherwise <strong>%s</strong> will be selected.',
  'php.timezone.success' => 'A valid timezone is configured.',
  'php.version.fail' =>
    'PHP version %s is installed'
    . ' but InvoicePlane requires'
    . ' PHP version %s or higher',
  'php.version.success' => 'PHP appears to'
    . ' meet the installation requirement',
  'platform' => 'Platform',
  'platform.PhpMyAdmin' => 'PhpMyAdmin Version',
  'platform.PhpSupport' => 'Php Support',
  'platform.PhpVersion' => 'Php Version',
  'platform.csrf' => 'Cross Site Forgery Protection',
  'platform.editor' => 'Editor',
  'platform.mySqlVersion' => 'mySql Version',
  'platform.netbeans.UTF-8' => 'Netbeans UTF-8 encoding',
  'platform.server' => 'Server',
  'platform.sqlPath' => 'Sql Path',
  'platform.update' => 'WampServer Files and Addons',
  'platform.windowsVersion' => 'Windows 11 Home Edition',
  'platform.xdebug' => 'Xdebug Extension',
  'please.enable.js' => 'Please enable'
    . ' Javascript to use InvoicePlane',
  'po.group' => 'Purchase Order Group',
  'port' => 'Port',
  'position' => 'Position',
  'possible.file.upload.attack' => 'Possible file upload attack: ',
  'pre.password' => 'Invoice standard PDF password (optional)',
  'prefix' => 'Prefix',
  'prev' => 'Prev',
  'preview' => 'Preview',
  'price' => 'Price',
  'product' => 'Product',
  'product.add' => 'Product Add',
  'product.added.despite.insufficient.stock' =>
    'Added despite insufficient stock:',
  'product.additional.item.property.name' =>
    'Peppol Additional Property Item Name eg. Colour',
  'product.additional.item.property.value' =>
    'Peppol Additional Property Item Value eg. Black',
  'product.client.association' => 'Product Client Association',
  'product.client.association.options' => 'Product Client Association Options',
  'product.client.associations.completed' =>
    'Product Client Associations Completed',
  'product.country.of.origin.code' =>
    'Peppol Country of Origin Code using'
    . ' ISO-3166-1:Alpha2 Country Codes',
  'product.custom.fields' =>
    'Product Custom Fields '
    . '(eg. Peppol: AdditionalItemProperty multiple'
    . ' choice field colour value black)',
  'product.description' => 'Product description',
  'product.edit' => 'Edit Product',
  'product.error.summary' => 'Product Error Summary',
  'product.families' => 'Product families',
  'product.form.tab.category' => 'Category',
  'product.form.tab.not.required' => 'Not Required Fields',
  'product.form.tab.required' => 'Required Fields',
  'product.found' => 'Product found',
  'product.history' => 'Cannot delete.'
    . ' This product is on an invoice or quote.',
  'product.icc.id' => $picc . ' ID eg. 9873242',
  'product.icc.listid' => $picc . ' List id - eg. SRV',
  'product.icc.listversionid' => $picc . ' Code List Version'
    . ' ID (Optional)'
    . ' - eg. If ItemClassification is provided'
    . ' from Danish suppliers, UNSPSC version '
    . '19.0501 should be used.',
  'product.availability' => 'Availability',
  'product.availability.b2b' => 'B2B Client Portal (Wholesale)',
  'product.availability.hint' => 'Webshop (Retail) lists this product on'
    . ' the public /shop storefront at its Retail Price below. B2B Client'
    . ' Portal (Wholesale) keeps it available only to staff and'
    . ' client-portal quotes/sales orders/invoices, at the Price above.',
  'product.availability.webshop' => 'Webshop (Retail)',
  'product.available.stock' => 'Available Stock',
  'product.id' => 'Product Id',
  'product.image' => 'Image',
  'product.item.classification.code.scheme.id.not.found' =>
    'Product Item Classification Code Scheme Id not found',
  'product.name' => 'Product name',
  'product.not.found' => 'Product not found',
  'product.peppol.unit' => 'Unit with Peppol',
  'product.peppol.unit.hint' =>
    'Not required to save this product, but required the moment an'
    . ' invoice using this product is sent via Peppol — this must be a'
    . ' UnitPeppol record for the same Unit selected above, not just'
    . ' any UnitPeppol record. Set it now if this product will ever be'
    . ' used on a Peppol invoice.',
  'product.peppol.unit.missing' => 'Not set',
  'product.price' => 'Price',
  'product.price.base.quantity' => 'qty in Product',
  'product.trade.min.order.quantity' => 'Trade Minimum Order Quantity'
    . ' (blank = no trade terms, hides the storefront\'s Trade Pricing'
    . ' button)',
  'product.trade.min.order.spend' => 'Trade Minimum Order Spend'
    . ' (blank = no trade terms, hides the storefront\'s Trade Pricing'
    . ' button)',
  'product.property' => 'Product Property',
  'product.property.add' => 'Product Property Add',
  'product.property.edit' => 'Product Property Edit',
  'product.property.index' => 'Product Property Index',
  'product.property.name' => 'Name',
  'product.property.table' => 'Product Property Table',
  'product.property.value' => 'Value',
  'product.record.successfully.added' =>
    'Product Record successfully added',
  'product.retail.price' => 'Retail Price (webshop only — leave blank to'
    . ' use Price above)',
  'product.reorder.threshold' => 'Reorder Threshold (a reserved buffer —'
    . ' blank = no buffer, the full stock quantity is shown/sold)',
  'product.stock.quantity' => 'Current Stock',
  'product.stock.quantity.not.yet.available' => 'Not available until this'
    . ' product is saved',
  'product.track.stock' => 'Track Stock',
  'product.sii.id' => 'Peppol Standard Item Identification'
    . ' id associated with the above scheme - eg.'
    . ' 14 digit zero-padded identifier in'
    . ' Global Trade Item Number database'
    . ' (appearing under barcode)',
  'product.sii.schemeid' => 'Peppol Standard Item'
    . ' Identification schemeid - eg. 0160',
  'product.sku' => 'SKU',
  'product.tariff' => 'Tariff',
  'product.type' => 'Product Type',
  'product.unit' => 'Product Unit',
  'product.unit.code.not.found' => 'Product does not'
    . ' have a unit Code associated with it.'
    . ' Product ... Edit ... Unit with Peppol.',
  'product.units' => 'Product Units',
  'product.view.tab.details' => 'Product Details',
  'product.view.tab.gallery' => 'Product Gallery',
  'product.view.tab.images' => 'Product Images',
  'product.view.tab.properties' => 'Product Properties',
  'productimage.add' => 'Add a Product Image',
  'productimage.deleted.from' => 'The image has been'
    . ' successfully deleted from'
    . ' the following directory: ',
  'productimage.form' => 'Product Image Form',
  'productimage.gallery' => 'Images relating to: ',
  'productimage.index' => 'Product Image Index',
  'productimage.list' => 'List of images associated'
    . ' with this product',
  'productimage.no.file.uploaded' => 'No image has been'
    . ' uploaded. Possible duplicate.',
  'productimage.plural' => 'Product Images',
  'productimage.possible.file.upload.attack' =>
    'Possible file upload attack: ',
  'productimage.upload' => 'Upload Product Image',
  'productimage.uploaded.to' => 'The image has been'
    . ' uploaded to the following directory: ',
  'productimage.view' => 'Multiple images relating'
    . ' to the product can be added under Product View',
  'products' => 'Products',
  'products.remaining.after.this' => 'Products remaining after this one',
  'products.form' => 'Product Form',
  'profile.deleted' => 'Profile has been deleted',
  'profile.history' => 'Cannot delete Profile. History exists',
  'profile.new' => 'Create a profile with a new email address,'
    . ' or mobile number, make it active,'
    . ' and select the company details you wish to link it to.'
    . ' This information will automatically appear'
    . ' on the documentation eg. quotes and invoices.',
  'profile.not.deleted' => 'Profile has not been deleted',
  'profile.plural' => 'Profiles',
  'profile.property.label.company' => 'Company',
  'profile.property.label.current' => 'Current',
  'profile.property.label.description' => 'Description',
  'profile.property.label.email' => 'Email',
  'profile.property.label.mobile' => 'Mobile',
  'profile.singular' => 'Profile',
  'project' => 'Project',
  'project.add' => 'Project Add',
  'project.name' => 'Project name',
  'projects' => 'Projects',
  'projects.form' => 'Projects',
  'properties' => 'Properties',
  'provider.name' => 'Provider Name',
  'provider.response' => 'Provider Response',
  'purchase.price' => 'Purchase price',
  'Q1' => 'Q1',
  'Q2' => 'Q2',
  'Q3' => 'Q3',
  'Q4' => 'Q4',
  'qr.absolute.url' => 'Absolute Url used to build above Qr Code',
  'qr.code' => 'QR Code',
  'qr.code.1' => 'QR Code 1',
  'qr.code.details' => 'QR Code Details',
  'qr.code.level.1' => 'Level of coding is Basic',
  'qr.code.level.2' => 'Level of coding is Intermediate',
  'qr.code.level.3' => 'Level of coding is Advanced',
  'qr.code.settings' => 'QR Code Settings',
  'qr.code.settings.bic' => 'BIC',
  'qr.code.settings.effect' =>
    'What effect do the above settings have on this Qr Code?',
  'qr.code.settings.effect.explanation' =>
    'In the actual code ... none.'
    . ' All the defaults are used because'
    . ' the very basic actual code above is used.',
  'qr.code.settings.enable' =>
    'Enable QR Code',
  'qr.code.settings.enable.hint' =>
    'Enabling this option'
    . ' will include a QR code for invoice PDFs.'
    . ' You have to fill out the recipient,'
    . ' IBAN and BIC below to work correctly.'
    . ' Otherwise the QR code will not be displayed.',
  'qr.code.settings.iban' => 'IBAN',
  'qr.code.settings.recipient' => 'Recipient',
  'qr.code.settings.remittance.text' => 'Remittance Text',
  'qr.code.settings.remittance.text.tags' => 'Remittance Text Tags',
  'qr.code.source' => 'Qr Code Source',
  'qr.code.source.path' =>
    'resources\\views\\invoice\\setting\\company.logo.and.address.php',
  'qr.code.type' => 'QR Code Type',
  'qr.code.type.absolute.url' => 'Absolute (the whole) Url Based',
  'qr.code.widget.used' => 'Widget used',
  'qr.ecc.level' => 'QR Code Ecc Level (Default: L)',
  'qr.height.and.width' => 'QR Code Height and Width (Default: 60)',
  'qr.meaning' => 'Meaning',
  'qr.meaning.benefit' =>
    'Scan and return to view '
    . '(without typing in url) '
    . 'where invoice can be printed'
    . ' in pdf format.'
    . ' Applicable to all users'
    . ' with active client account.',
  'qr.output.type' => 'QR Code Output Type'
    . ' (e.g. .svg, .png) (Default: png)',
  'qr.version' => 'QR Code Version Number'
    . ' (earliest 0 latest 40) (Default: 40)',
  'qty' => 'Qty',
  'quantity' => 'Quantity',
  'quarter' => 'Quarter',
  'quick.actions' => 'Quick Actions',
  'quick.pay' => 'Quick Pay',
  'bank.ref' => 'Bank Ref',
  'append.date.to.note' => 'Append date to Note',
  'show.tax.point.note' => 'Show Tax Point information on the invoice edit form (UK)',
  'quote' => 'Quote',
  'quote.add' => 'Quote Add',
  'quote.amount' => 'Quote Amount',
  'quote.amount.add' => 'Quote Amount Add',
  'quote.amounts' => 'Quote Amounts',
  'quote.approve' => 'Approve',
  'quote.approved' => 'This quote has been approved',
  'quote.copied.to.invoice' => 'Quote copied to NEW Invoice',
  'quote.client.no.single.active.user' => 'The quote was not saved: its client has no single active user assigned to'
    . ' it, so there is nobody to own the quote and show it to.',
  'client.already.has.user' => 'That client already has a user assigned. A client can have only one user.',
  'record.client.no.single.active.user' => 'Not saved: the client has no single active user assigned to it, so there is'
    . ' nobody to own the record and show it to.',
  'quote.copied.to.quote' => 'Quote copied to NEW Quote!',
  'quote.copied.to.so' => 'Quote Copied to Sales Order',
  'quote.custom' => 'Quote Custom',
  'quote.custom.add' => 'Quote Custom Add',
  'quote.date' => 'Quote Date',
  'quote.dates' => 'Quote Dates',
  'quote.delete.not' => 'The invoice has not been deleted.',
  'quote.delivery.location.index.button.list' => 'Quotes',
  'quote.delivery.location.none' =>
    'No delivery location has been linked to this quote.',
  'quote.email.templates.not.configured' =>
    'Email templates not configured.'
    . ' Settings'
    . '...Quotes'
    . '...Quote Templates'
    . '...Default Email Template',
  'quote.group' => 'Quote Group',
  'quote.id' => 'Quote ID ',
  'quote.item' => 'Quote Item',
  'quote.item.add' => 'Quote Item Add',
  'quote.item.amount' => 'Quote Item Amount',
  'quote.item.amount.add' => 'Quote Item Amount Add',
  'quote.item.cannot.delete' => 'Cannot delete quote item',
  'quote.label.switch.off' => 'VAT Quote',
  'quote.label.switch.on' => 'NON VAT Quote',
  'quote.not.copied.to.invoice' =>
    'Invoice NOT created from Quote!'
    . ' Duplicate Invoice. '
    . 'Copy your Quote'
    . ' to another quote and then copy to invoice. '
    . 'Each quote must have a matching invoice.',
  'quote.number' => 'Quote Number',
  'quote.number.status' => 'Quote Number Status',
  'quote.overview' => 'Quote Overview',
  'quote.overview.period' => 'Quote Overview Period',
  'quote.password' => 'Quote PDF password (optional)',
  'quote.pre.password' => 'Quote standard PDF password (optional)',
  'quote.reject' => 'Reject',
  'quote.rejected' => 'This quote has been rejected',
  'quote.sales.order.created.from.quote' =>
    'Sales Order created from '
    . 'Quote and'
    . ' you entered your Purchase Order Number!',
  'quote.sales.order.not.created.from.quote' =>
    'Sales Order not created from Quote!'
    . ' Duplicate Sales Order.'
    . ' Copy your Quote to another quote'
    . ' and then copy to sales order.'
    . ' Each quote must have a matching sales order.',
  'quote.status.email.body' =>
    'The client %1$s has %2$s the quote %3$sLink to Quote: %4$s',
  'quote.status.email.subject' => 'Client %1$s %2$s quote %3$s',
  'quote.tax' => 'Quote Tax',
  'quote.tax.rate' => 'Quote Tax Rate',
  'quote.tax.rate.add' => 'Quote Tax Rate Add',
  'quote.tax.rate.cannot.delete' => 'Cannot delete Quote Tax Rate',
  'quote.tax.rate.incomplete.fields' =>
    'Incomplete fields:'
    . ' You must include a tax rate.'
    . ' Tip: Include a zero tax rate.',
  'quote.tax.rate.saved' => 'Quote Tax Rate has been saved',
  'quote.template' => 'Quote Template',
  'quote.templates' => 'Quote Templates',
  'quote.to.invoice' => 'Quote to Invoice',
  'quote.to.so' => 'Quote to Sales Order',
  'quote.to.so.password' => 'Sales Order Password',
  'quote.vat.quote' => 'VAT Quote',
  'quote.with.purchase.order.line.number' =>
    'Purchase Order Line Number'
    . ' (Peppol Requirement) '
    . '- to be matched '
    . 'with Sales Order Line Number',
  'quote.with.purchase.order.number' =>
    'Purchase Order Number'
    . ' - to be matched with Sales Order Number',
  'quote.with.purchase.order.person' =>
    'Person/Department placing the order',
  'quotes' => 'Quotes',
  'quotes.expire.after' => 'Quotes Expire After (Days)',
  'quotes.requiring.approval' => 'Quotes Requiring Approval',
  'radiolist.choice' => 'Radio List Choice',
  'read.only' => 'Read only',
  'read.this.please' => 'Read this please!',
  'reason' => 'Reason',
  'reason.accident' => 'Accident',
  'reason.birthdefect' => 'Birth defect',
  'reason.disease' => 'Disease',
  'reason.maternity' => 'Maternity',
  'reason.prevention' => 'Prevention',
  'reason.unknown' => 'Unknown',
  'recent.clients' => 'Recent Clients',
  'recent.invoices' => 'Recent Invoices',
  'recent.payments' => 'Recent Payments',
  'recent.quotes' => 'Recent Quotes',
  'record.successfully.created' =>
    'Record successfully created',
  'record.successfully.created.not' =>
    'Record NOT successfully created',
  'record.successfully.deleted' =>
    'Record successfully deleted',
  'record.successfully.updated' =>
    'Record successfully updated',
  'records.no' => 'No Records',
  'recurring' => 'Recurring',
  'recurring.add' => 'Recurring Add',
  'recurring.client' => 'Client',
  'recurring.create' => 'Create Recurring Invoice',
  'recurring.create.from.productclient' => 'Set Up Recurring Invoice from Product List',
  'recurring.setup' => 'Set Up Recurring',
  'recurring.no.products.associated' => 'No products are associated with this client. Please use the Generate Products function first.',
  'recurring.deleted' => 'Deleted',
  'recurring.frequency' => 'Frequency',
  'recurring.invoices' => 'Recurring Invoices',
  'recurring.no.invoices.selected' =>
    'You have not selected any invoices.',
  'recurring.original.invoice.date' =>
    'Original Invoice Date: ',
  'recurring.status.sent.only' =>
    'Only invoices with a status of sent can be made recurring',
  'recurring.tooltip.next' =>
    'The next date is set by means of the index.',
  'redirect.map' => 'Redirect Map',
  'refund' => 'Refund',
  'refund.confirm' =>
    'Are you sure you wish to refund this payment via %s?',
  'refund.failed' =>
    'Refund via %s failed. Check the payment gateway logs for details.',
  'refund.no.provider.reference' =>
    'No %s payment reference was recorded against this payment, so it'
    . ' cannot be refunded automatically.',
  'refund.recorded' => 'Refunded via %s. Provider reference: %s',
  'refund.successful' => 'Refund via %s was successful.',
  'region' => 'Region',
  'reject' => 'Reject',
  'reject.this.quote' => 'Reject This Quote',
  'rejected' => 'Rejected',
  'remember.me.days' => 'Remember Me Duration (Days)',
  'session.idle.minutes' => 'Session Idle Timeout (Minutes)',
  'reminder' => 'Reminder sent',
  'remove' => 'Remove',
  'remove.logo' => 'Remove Logo',
  'report' => 'Report',
  'report.options' => 'Report Options',
  'report.sales.by.product' => 'Sales by Product',
  'report.sales.by.product.info' =>
    'This report'
    . ' gives the product sales total'
    . ' along with its item tax.'
    . ' It does not include additional'
    . ' invoice tax related to these products.',
  'report.sales.by.task' => 'Sales by Task',
  'report.sales.by.task.info' => 'This report'
    . ' gives the task sales total'
    . ' along with its item tax.'
    . ' It does not include additional invoice tax'
    . ' related to these tasks.',
  'report.test.fraud.prevention.headers.api' =>
    'Test Fraud Prevention Headers API',
  'reports' => 'Reports',
  'reset' => 'Reset',
  'reset.column.widths' => 'Reset column widths to default',
  'reset.password' => 'Reset password',
  'rules.peppol.en16931.001' => 'Business Process'
    . ' or the Profile ID'
    . ' must be provided.'
    . ' Refer to config/common/params.php'
    . ' search ProfileID',
  'run.report' => 'Run Report',
  'sales' => 'Sales',
  'sales.by.client' => 'Sales by Client',
  'sales.by.date' => 'Sales by Date',
  'sales.with.tax' => 'Sales with Tax',
  'salesorder' => 'Sales Order',
  'salesorder.agree.to.terms' =>
    'Please agree to the'
    . ' Terms that will now be sent to you',
  'salesorder.assembled.packaged.prepared' =>
    'Assembled/Packaged/Prepared',
  'salesorder.cancelled' => 'Sales Order Cancelled',
  'salesorder.client.confirmed.terms' =>
    'Client Confirmed Terms',
  'salesorder.clients.purchase.order.number' =>
    'Client\'s Purchase Order Number',
  'salesorder.clients.purchase.order.person' =>
    'Client\'s Purchase Order Person Handling their order',
  'salesorder.copied.to.invoice' =>
    'Sales Order copied to Invoice',
  'salesorder.copied.to.invoice.not' => 'Invoice'
    . ' NOT created from Sales Order!'
    . ' Duplicate Invoice.'
    . ' Copy your Sales Order'
    . ' to another Sales Order'
    . ' and then copy to invoice.'
    . ' Each Sales Order'
    . ' must have a matching invoice',
  'salesorder.date.created' => 'Sales Order Date Created',
  'salesorder.default.group' => 'Sales Order Default Group',
  'salesorder.goods.services.confirmed' =>
    'Client Confirmed Delivery',
  'salesorder.goods.services.delivered' =>
    'Goods/Service Delivered',
  'salesorder.invoice' => 'Invoice',
  'salesorder.invoice.generate' => 'Invoice Generate',
  'salesorder.invoice.generated' => 'Invoice Generated',
  'salesorder.invoice.number' => 'Invoice Number',
  'salesorder.number' => 'Sales Order Number',
  'salesorder.number.status' => 'Sales Order No. Status',
  'salesorder.peppol.response.ab' => 'Acknowledged -- received, not yet processed',
  'salesorder.peppol.response.acknowledge' => 'Acknowledge Only',
  'salesorder.peppol.response.acknowledge.description' => 'Sends a whole-order'
    . ' "received, not yet processed" reply, without deciding any line yet.'
    . ' Use "Send Peppol Order Response" instead once you\'re ready to accept,'
    . ' reject or change individual lines.',
  'salesorder.peppol.response.ap' => 'Accepted',
  'salesorder.peppol.response.ca' => 'Accepted with changes',
  'salesorder.peppol.response.failed' => 'Could not send the Peppol order response.',
  'salesorder.peppol.response.failed.no.client' =>
    'Could not send the Peppol order response: Sales Order has no Client.',
  'salesorder.peppol.response.failed.no.peppol' => 'Could not send the Peppol order response:'
    . ' Client has no Peppol registration.',
  'salesorder.peppol.response.linestatus.accepted' => 'Accepted',
  'salesorder.peppol.response.linestatus.added' => 'Added',
  'salesorder.peppol.response.linestatus.alreadydelivered' => 'Already delivered',
  'salesorder.peppol.response.linestatus.changed' => 'Changed',
  'salesorder.peppol.response.linestatus.rejected' => 'Rejected',
  'salesorder.peppol.response.perline' => 'Peppol Order Response',
  'salesorder.peppol.response.preview' => 'Preview XML',
  'salesorder.peppol.response.re' => 'Rejected',
  'salesorder.peppol.response.send' => 'Send Peppol Order Response',
  'salesorder.peppol.response.sent' => 'Peppol order response sent',
  'salesorder.password' => 'Sales Order Password',
  'salesorder.payment.terms' => 'Sales Order Payment Terms eg.'
    . ' Please pay within 30 days',
  'salesorder.quote' => 'Quote',
  'salesorder.recent' => 'Recent Sales Orders',
  'salesorder.reject' => 'Sales Order Reject',
  'salesorder.rejected' => 'Sales Order Rejected',
  'salesorder.sent.to.customer' => 'Terms Agreement Required',
  'salesorder.to.invoice' => 'Sales Order to Invoice',
  'salesorder.vat.salesorder' => 'VAT Sales Order',
  'salesorders' => 'Sales Orders',
  'save' => 'Save',
  'save.item.as.lookup' => 'Save item as lookup',
  'script' => 'Script',
  'search.family' => 'Search Family',
  'search.product' => 'Search product',
  'security.disable.read.only.empty' =>
    'The disable read-only setting'
    . ' currently has neither a 0 or a 1 value.'
    . ' Legally set it to 0 by default '
    . 'so that a read-only function is available'
    . ' to prevent invoice deletion.',
  'security.disable.read.only.info' =>
    'Warning:'
    . ' Read Only Functionality'
    . ' for Invoice Protection and Deletion Prevention'
    . ' is enabled. '
    . 'Disable the \'disable.read.only\' to allow sent invoices to be reset to draft',
  'security.disable.read.only.success' =>
    'Success:'
    . ' Read Only Functionality for'
    . ' Invoice Protection and Deletion Prevention'
    . ' has been re-enabled',
  'security.disable.read.only.true.draft.check.and.mark' =>
    'Warning:'
    . ' You are editing a draft'
    . ' with the disable read-only setting on true',
  'security.disable.read.only.true.sent.check.and.mark' =>
    'Warning:'
    . ' You are editing a sent invoice'
    . ' with the disable read-only setting on true',
  'security.disable.read.only.warning' =>
    'Warning:'
    . ' Read Only Functionality'
    . ' for Invoice Protection and Deletion Prevention'
    . ' has been disabled',
  'select.existing.client' => 'Select the existing client',
  'select.family' => 'Select family',
  'select.payment.method' => 'Select the Payment Method',
  'select.project' => 'Select project',
  'select.unit' => 'Select unit',
  'send' => 'Send',
  'send.email' => 'Send Email',
  'send.telegram.invoice' => 'Send Telegram Invoice',
  'sent' => 'Sent',
  'select.all' => 'Select All',
  'set.new.password' => 'Set a new password',
  'set.to.read.only' => 'Set the Invoice to read-only on',
  'setting' => 'Setting',
  'setting.add' => 'Setting Add',
  'setting.arbitration.details.note' => 'The Arbitration Body and'
    . ' Arbitration Jurisdiction fields used in the Dispute Resolution'
    . ' and Governing Law sections are also set on the Company page.',
  'setting.as.a.result.of ' => ' as a result of ',
  'setting.assets.cleared.at' => 'Assets cleared at ',
  'setting.assets.were.not.cleared.at' => 'Assets were not cleared at ',
  'setting.company' => 'Company Public Details',
  'setting.company.details.note' => 'The company name, contact'
    . ' details, and address shown on this page are managed on the'
    . ' Company page.',
  'setting.company.private' => 'Company Private Details',
  'setting.company.profile' => 'Changing Profile eg.'
    . ' mobile and email address',
  'setting.duplicate.key' => 'Could not complete the save.'
    . ' You have a duplicate with the following key: ',
  'setting.error.on.the.public.assets.folder' =>
    ' error on the public assets folder.',
  'setting.form' => 'Setting Form',
  'setting.hide.from.front.page' => 'Hide from Front Page',
  'setting.key' => 'Setting Key',
  'setting.privacy.policy.preview' => 'Preview Privacy Policy',
  'setting.section' => 'Section',
  'setting.subsection' => 'Subsection',
  'setting.terms.of.service.preview' => 'Preview Terms of Service',
  'setting.translator.key' => 'Translator Key',
  'setting.value' => 'Setting Value',
  'setting.you.have.cleared.the.cache' => 'You have cleared the cache.',
  'setting.you.have.not.cleared.the.cache.due.to.a' =>
    'You have not cleared the cache  to a ',
  'settings' => 'Settings',
  'settings.successfully.saved' => 'Settings successfully saved',
  'setup.create.user' => 'Create User Account',
  'setup.db.username.info' => 'Username associated with the database.',
  'showing.of' => 'Showing %s out of %s ',
  'signup' => 'Signup',
  'single.choice' => 'Single Choice',
  'site.soletrader.about.choose' =>
    'Here are some appealing reasons to choose us:',
  'site.soletrader.about.competitive.rates' => 'Competitive Rates',
  'site.soletrader.about.contemporary' => 'Contemporary skills',
  'site.soletrader.about.dissatisfaction' =>
    'In the event of service dissatisfaction'
    . ' we will redo the work free of charge.',
  'site.soletrader.about.finished' => 'Finished Projects',
  'site.soletrader.about.happy' => 'Happy Customers',
  'site.soletrader.about.quality' => 'Without sacrificing quality',
  'site.soletrader.about.return' => 'Return Customers',
  'site.soletrader.about.simply' => 'Simply pick up'
    . ' a phone and we will redo the work.',
  'site.soletrader.about.solved' => 'Issues Solved',
  'site.soletrader.about.trained' => 'Our team is well'
    . ' trained and experienced.',
  'site.soletrader.about.we' => 'We diligently apply'
    . ' our skills to the best of our ability.',
  'site.soletrader.about.willing' => 'Willing Return Support',
  'site.soletrader.contact.address' => 'Address',
  'site.soletrader.contact.email' => 'Email',
  'site.soletrader.contact.lookout' => 'We are always'
    . ' on the lookout'
    . ' to work with new clients.'
    . ' If you are interested in working with us,'
    . ' please get in touch in one of the following ways.',
  'site.soletrader.contact.phone' => 'Phone',
  'site.soletrader.contact.touch' => 'Get in touch',
  'site.soletrader.pricing.basic' => 'basic',
  'site.soletrader.pricing.choosePlan' => 'Choose Plan',
  'site.soletrader.pricing.currencyPerMonth' => 'per Month',
  'site.soletrader.pricing.explore' => 'Explore our'
    . ' flexible pricing'
    . ' to find an excellent fit'
    . ' to run your business.',
  'site.soletrader.pricing.plans' => 'More Plans',
  'site.soletrader.pricing.pricing' => ' Our Pricing',
  'site.soletrader.pricing.pro' => 'Professional',
  'site.soletrader.pricing.proPrice' => 'pro Price',
  'site.soletrader.pricing.special' => 'special',
  'site.soletrader.pricing.starter' => 'Starter',
  'site.soletrader.pricing.visits' => 'visits',
  'site.soletrader.team.assistant' => 'Assistant',
  'site.soletrader.team.coordinator' => 'Coordinator',
  'site.soletrader.team.we' =>
    'We are a group of caring,'
    . ' experienced,'
    . ' and diligent individuals.',
  'site.soletrader.testimonial.we' => 'These are the testimonials',
  'site.soletrader.testimonial.worker1' => 'This is my testimonial',
  'site.soletrader.testimonial.worker2' => 'This is my testimonial',
  'site.soletrader.testimonial.worker3' => 'This is my testimonial',
  'site.todays.date' => 'Today\'s date',
  'six.months' => 'Six Months',
  'smtp.mail.from' => 'SMTP Sender Address for system emails',
  'smtp.password' => 'SMTP Password',
  'smtp.port' => 'SMTP Port',
  'smtp.requires.authentication' => 'Requires Authentication',
  'smtp.security' => 'Security',
  'smtp.server.address' => 'SMTP Server Address',
  'smtp.ssl' => 'SSL',
  'smtp.tls' => 'TLS',
  'smtp.username' => 'SMTP Username',
  'smtp.verify.certs' => 'Verify SMTP certificates',
  'sql.file' => 'SQL File',
  'start' => 'Start',
  'start.date' => 'Start Date',
  'state' => 'State',
  'status' => 'Status',
  'sticky.navbar' => 'Sticky Navbar',
  'sticky.navbar.hint' => 'Keeps the top navbar pinned in place while you scroll this page. Saved immediately — takes effect on your next page load.',
  'sticky.grid.header' => 'Sticky Grid Header',
  'sticky.grid.header.hint' => 'Keeps the invoice list\'s column headers pinned in place while you scroll. Saved immediately — takes effect on your next page load.',
  'stop' => 'Stop',
  'stop.homecare.signing.up' => 'No home care signup needed',
  'stop.logging.in' => 'Stop logging in',
  'stop.signing.up' => 'Stop signing up',
  'peppol.access.point' => 'Peppol Access Point',
  'peppol.access.point.hint' =>
    'Choose which Access Point actually transmits your Peppol'
    . ' documents, then fill in that provider\'s details below —'
    . ' only the selected provider\'s card is used when sending.',
  'peppol.access.point.get.credentials' => 'Get credentials →',
  'oxalis.env.only.note' =>
    'Oxalis is configured via .env variables, not here — shown below'
    . ' read-only. See src/Invoice/Peppol/README.md for setup steps.'
    . ' Oxalis has not yet been used for a real send in this'
    . ' deployment.',
  'oxalis.env.not.set' => 'Not set',
  'oxalis.setup.guide' => 'Oxalis setup guide →',
  'storecove' => 'Storecove',
  'storecove.api.key' => 'API Key',
  'storecove.advisory.to.developer.field.easily.missed'
    => 'Field easily missed by customer',
  'storecove.create.a.sender.legal.entity.country'
    => 'Legal Entity Country',
  'storecove.invoice.json.encoded' =>
    'StoreCove Json Encoded Invoice',
  'peppol.send.via.oxalis' => 'Send via Peppol (Oxalis)',
  'peppol.send.via' => 'Send via Peppol',
  'oxalis' => 'Oxalis',
  'storecove.legal' => 'Legal',
  'storecove.legal.entity.id.for.json' => 'Legal Entity ID',
  'storecove.legal.entity.identifier.id.not.found' =>
    'Config params'
    . ' Accounting Supplier'
    . ' Party Legal Entity Company Id not found.',
  'storecove.no.contract.exists' => 'No contract exists',
  'storecove.not.available' => 'Not Available',
  'storecove.purchase.order.item.id.null' => 'po-item-id-null',
  'storecove.receiver.identifier' =>
    'Receiver Identifier - see StoreCove 6.3',
  'storecove.region.country.legal.tax' =>
    'Region ---------- Country --------- Legal --------- Tax',
  'storecove.salesorder.number.not.exist' =>
    'Sales Order Number does not exist',
  'storecove.sender.identifier' => 'Sender Identifier',
  'storecove.sender.identifier.basis' =>
    'Sender Identifier Basis (Legal or Tax)',
  'storecove.supplier.contact.email.not.found' =>
    'Supplier Contact Email Not Found.'
    . $referToConfigParamsArray,
  'storecove.supplier.contact.firstname.not.found' =>
    'Supplier Contact FirstName Not Found.'
    . $referToConfigParamsArray,
  'storecove.supplier.contact.lastname.not.found' =>
    'Supplier Contact LastName Not Found.'
    . $referToConfigParamsArray,
  'storecove.supplier.contact.name.not.found' =>
    'Supplier Contact Name Not Found.'
    . $referToConfigParamsArray,
  'storecove.supplier.contact.telephone.not.found' =>
    'Supplier Contact Telephone Not Found.'
    . $referToConfigParamsArray,
  'storecove.tax' => 'Tax',
  'storecove.tax.rate.code' => 'Storecove Tax Rate Code',
  'storecove.tax.scheme.identifier.id.not.found' =>
    'Config params'
    . ' Accounting Supplier Party Tax Scheme Company Id not found.',
  'stream' => 'Stream Pdf in Browser / Modal',
  'spreadsheet.import' => 'Spreadsheet Import',
  'street.address' => 'Street Address',
  'street.address.2' => 'Street Address (cont.)',
  'stripe.key.live.saved' =>
    'A LIVE Stripe key was saved: Stripe payments will now take real money. Use sk_test_ and pk_test_ keys while testing.',
  'stripe.key.mode.live' => 'live mode',
  'stripe.key.mode.test' => 'test mode',
  'stripe.key.mode.unknown' => 'an unknown mode',
  'stripe.key.publishable.invalid' =>
    'The Stripe Publishable Key was not saved: it must start with pk_test_ or pk_live_.',
  'stripe.key.secret.invalid' =>
    'The Stripe Secret Key was not saved: it must start with sk_test_ or sk_live_ (or rk_test_ / rk_live_ for a restricted key).',
  'stripe.keys.mode.mismatch' =>
    'The Stripe keys were not saved: the Secret Key is for %s but the Publishable Key is for %s. Both must be test keys, or both live keys.',
  'subject' => 'Subject',
  'submenu' => 'Submenu',
  'submit' => 'Submit',
  'subtotal' => 'Subtotal',
  'success' => 'Success',
  'successful' => 'Successful',
  'suggested.from.previous.selection' => 'Suggested from previous selection',
  'sunday' => 'Sunday',
  'system.settings' => 'System Settings',
  'system.updates' => 'System Updates',
  'system.updates.check.failed' => 'PHP version check failed',
  'system.updates.check.now' => 'Check Now',
  'system.updates.current.version' => 'Current PHP Version',
  'system.updates.last.checked' => 'Last Checked',
  'system.updates.latest.version' => 'Latest PHP Version',
  'system.updates.status.page' => 'PHP status page: support dates and needed extensions',
  'system.updates.never.checked' => 'Never checked',
  'system.updates.outdated' => 'A newer PHP version is available',
  'system.updates.security.release' => 'Security Release',
  'system.updates.select.platform' => 'Select your platform to see update instructions',
  'system.updates.up.to.date' => 'PHP is up to date',
  'system.updates.update.instructions' => 'Update Instructions',
  'table' => 'Table',
  'task' => 'Task',
  'task.add' => 'Task Add',
  'task.description' => 'Task description',
  'task.finish.date' => 'Finish date',
  'task.name' => 'Task name',
  'task.price' => 'Task price',
  'tasks' => 'Tasks',
  'tasks.form' => 'Task form',
  'tax' => 'Tax',
  'tax.code' => 'Taxes Code',
  'tax.code.short' => 'Tax Code',
  'tax.information' => 'Taxes Information',
  'tax.point' => 'Date Tax Point',
  'tax.rate' => 'Tax Rate',
  'tax.rate.active.not' => 'Warning:'
    . ' No Tax Rates have been made active.'
    . ' Activate at least one tax rate.'
    . ' Settings ... Tax Rate',
  'tax.rate.add' => 'Tax Rate Add',
  'tax.rate.code' => 'Invoice Tax Rate Code',
  'tax.rate.decimal.places' => 'Tax Rate Decimal Places',
  'tax.rate.edit' => 'Edit Tax Rate',
  'tax.rate.form' => 'Tax Rate Form',
  'tax.rate.history.exists' => 'Cannot delete. History already exits',
  'tax.rate.name' => 'Tax Rate Name eg. Standard',
  'tax.rate.percent' => 'Tax Rate Percent',
  'tax.rate.placement' => 'Tax Rate Placement',
  'tax.rates' => 'Tax Rates',
  'taxes' => 'Taxes',
  'telegram' => 'Telegram',
  'telegram.bot.api.chat.id' => 'Your own Telegram chat id',
  'telegram.bot.api.chat.id.not.set' =>
    'Chat Id of non-bot'
    . ' personal telegram account holder'
    . ' that sent the bot its first message'
    . ' and is to receive the \'Hello\' \'World\''
    . ' test message has not been setup.',
  'telegram.bot.api.current.status' =>
    '<b>Current use:</b>'
    . ' The webhook receives pre_checkout_query (auto-approved)'
    . ' and successful_payment updates,'
    . ' recording payments automatically against the invoice.',
  'telegram.bot.api.enable' => 'Enable Telegram',
  'telegram.bot.api.enabled.not' => 'Telegram Not Enabled',
  'telegram.bot.api.future.use' =>
    '<b>Live:</b>'
    . ' Use <em>Send Telegram Invoice</em> on any invoice'
    . ' to deliver a native Telegram payment request.'
    . ' Payment is recorded automatically via the webhook.',
  'telegram.bot.api.general.purpose' => 'The Telegram bot sends your customers payment reminders, lets you send a customer an invoice or a PDF, and can take payments inside Telegram. It also sends you your own alerts. Work through the steps below in order; each says which of these it is for.',
  'telegram.bot.api.get.updates.failed' =>
    'Your Telegram Updates failed.',
  'telegram.bot.api.get.updates.success' =>
    'Your Telegram Updates succeeded'
    . ' using the api method getUpdates.',
  'telegram.bot.api.hello.world.test.message' =>
    'Hello World from Telegram Bot Api.'
    . ' Thank you yiisoft developers!',
  'telegram.bot.api.hello.world.test.message.sent' =>
    'Hello World message sent.',
  'telegram.bot.api.hello.world.test.message.sent.not' =>
    'Hello World message NOT sent.',
  'telegram.bot.api.hello.world.test.message.use' =>
    'Send a basic test message'
    . ' \'Hello World from Telegram Bot Api\''
    . ' to an external chat id',
  'telegram.bot.api.payment.method.id' =>
    'Payment Method Id used when recording an automatic Telegram payment',
  'telegram.bot.api.payment.notification.success' =>
    'Telegram Payment Notification Successful',
  'telegram.bot.api.payment.notifications' =>
    'Telegram Payment Notifications',
  'telegram.bot.api.provider.token' =>
    'Telegram Payment Provider Token (from @BotFather → Payments → Stripe)',
  'telegram.invoice.sent' =>
    'Telegram invoice sent successfully.',
  'telegram.invoice.client.chat.id.not.set' =>
    'Client has no Telegram chat ID. Edit the client and add their Telegram chat ID.',
  'telegram.invoice.link.created' =>
    'Telegram payment link created. Copy the link below.',
  'telegram.invoice.link.created.menu' => 'Create Telegram Payment Link',
  'telegram.pdf.send.menu' => 'Send PDF via Telegram',
  'telegram.pdf.sent' =>
    'Invoice PDF sent to Telegram successfully.',
  'telegram.pdf.not.found' =>
    'No archived PDF found for this invoice.'
    . ' Generate one first via Options → Download PDF.',
  'telegram.location.sent' =>
    'Company location sent to Telegram successfully.',
  'telegram.stars.refunded' =>
    'Telegram Stars payment refunded successfully.',
  'telegram.stars.no.charge.id' =>
    'Cannot refund: payment note does not contain a Telegram charge ID and buyer user ID.',
  'telegram.location.not.configured' =>
    'Company latitude and longitude are not configured. Set them in Settings.',
  'telegram.bot.api.token' => 'Telegram Bot Api Token',
  'telegram.bot.api.token.not.set' => 'Telegram Bot Api Token Not Set',
  'telegram.bot.api.webhook.delete' => 'Delete the Webhook',
  'telegram.bot.api.webhook.deleted' =>
    'Webhook has just been disabled'
    . ' so that manual api get method getUpdates'
    . ' can be used.',
  'telegram.bot.api.webhook.secret.token' => 'Webhook Secret Token (required)',
  'telegram.bot.api.webhook.secret.token.not.set' => 'Set the Webhook Secret Token first and save the settings: the webhook refuses every update that does not carry it, so it cannot be registered without one.',
  'telegram.bot.api.webhook.setup' =>
    'The webhook is setup.',
  'telegram.bot.api.webhook.setup.already' =>
    'The webhook has been setup already.',
  'telegram.bot.api.webhook.url.this.site' =>
    'This site\'s Telegram Webhook Url'
    . ' used in TelegramHelper setWebhook function.',
  'template' => 'Invoice Template',
  'templates' => 'Invoice Templates',
  'term' => 'Terms And Conditions',
  'term.1' => 'I have not read the terms and conditions.',
  'term.2' => 'I have read and agree to the terms and conditions.',
  'term.add.additional.terms.at.setting.repository' =>
    'Add Additional Terms'
    . ' at Setting Repository getPaymentTerms function.',
  'terms' => 'Terms',
  'test.data.install' => 'Install Test Data',
  'test.data.use' => 'Use Test Data',
  'test.remove' => 'Remove Test Data',
  'test.remove.tooltip' => 'View'
    . $dotDotSettings
    . $dotDotGeneral
    . '..Install Test Data'
    . '..No and View'
    . $dotDotSettings
    . $dotDotGeneral
    . '..Use Test Data'
    . '..No',
  'test.reset' => 'Reset Test Data',
  'test.reset.setting' => 'Settings Reinstall',
  'test.reset.setting.tooltip' =>
    'This will remove all current settings'
    . ' and reinstall the default settings'
    . ' in InvoiceController/install.default.settings.on.first.run',
  'test.reset.tooltip' =>
    'View'
    . $dotDotSettings
    . $dotDotGeneral
    . '..Install Test Data'
    . '..Yes and View'
    . $dotDotSettings
    . $dotDotGeneral
    . '..Use Test Data'
    . '..Yes',
  'text' => 'Text',
  'textarea' => 'Text Area',
  'theme' => 'Theme',
  'this.month' => 'This Month',
  'this.quarter' => 'This Quarter',
  'this.year' => 'This Year',
  'thousands.separator' => 'Thousands Separator',
  'time.created' => 'Time Created',
  'time.zone' => 'Time Zone',
  'title' => 'Title',
  'today' => 'Today',
  'to.date' => 'To Date',
  'to.email' => 'To Email',
  'total' => 'Total',
  'total.balance' => 'Total Balance',
  'total.billed' => 'Total Billed',
  'total.paid' => 'Total Paid',
  'transaction.reference' => 'Transaction Reference',
  'transaction.successful' => 'Transaction successful',
  'treatment' => 'Treatment',
  'treatment.end' => 'End of Treatment',
  'treatment.start' => 'Start of Treatment',
  'true' => 'True',
  'try.again' => 'Try Again',
  'two.factor.authentication' => 'Two Factor Authentication',
  'two.factor.authentication.attempt.failure' =>
    'Two Factor Authentication Attempt Failure',
  'two.factor.authentication.attempt.failure.must.setup' =>
    'Two Factor Authentication Attempt Failure:'
    . ' You must setup a new QR code'
    . ' with secret (➕ ... SCROLL UP or DOWN to reveal the plus sign)'
    . ' and with the SAME name (typically an email address)'
    . ' SAVE (top right) and choose the OVERWRITE EXISTING ENTRY / ENTRIES'
    . '  when prompted .... DELETE'
    . ' You will be asked to overwrite because you are saving with the SAME name'
    . ' Enter the first of two 6 digits and on the '
    . ' next screen WAIT and enter a DIFFERENT NEW 6 digit code.',
  'two.factor.authentication.attempt.success' =>
    'Two Factor Authentication Attempt Success',
  'two.factor.authentication.disabled' =>
    'Two Factor Authentication'
    . ' has now been disabled for additional security.',
  'two.factor.authentication.enable' =>
    'Enable Two Factor Authentication',
  'two.factor.authentication.enabled.badge' =>
    'Two Factor Authentication Enabled',
  'two.factor.authentication.enabled.with.disabling' =>
    'Two Factor Authentication is currently enabled.'
    . ' Compulsory scanning of Qr code.'
    . ' Press +  to enter a new secret.'
    . ' (Option 1)',
  'two.factor.authentication.enabled.without.disabling' =>
    'Two Factor Authentication is currently enabled.'
    . ' The Qr code will not be seen again for scanning.'
    . ' (Option 2)',
  'two.factor.authentication.error' => 'Two Factor Authentication Error',
  'two.factor.authentication.form.verify.login' => 'Verify Login',
  'two.factor.authentication.invalid.code.format' =>
    'Invalid code format.'
    . ' Please enter the 6-digit code from your app.',
  'two.factor.authentication.invalid.backup.recovery.code' =>
    'Invalid 8 digit backup recovery code',
  'two.factor.authentication.invalid.totp.code' =>
    'Invalid 6 digit timed one-time authentication code',
  'two.factor.authentication.missing.code.or.secret' =>
    'Missing authentication code or 2FA secret.',
  'two.factor.authentication.new.six.digit.code' =>
    'Please enter another confirmation 6-digit authentication code'
    . ' (different to the setup code) from your app.',
  'two.factor.authentication.new.recovery.code' =>
    'Please enter one of your unused Backup Recovery Codes'
    . ' (8 characters) below.',
  'two.factor.authentication.no.secret.generated' =>
    'No secret generated. Please restart setup.',
  'two.factor.authentication.qr.code.enter.manually' =>
    'Or enter this code manually into your authenticator app: ',
  'two.factor.authentication.rate.limit.reached' =>
    'Rate Limit reached. Please wait 10 seconds.',
  'two.factor.authentication.scan' =>
    'Scan this QR code with your authenticator app:',
  'two.factor.authentication.compatible.apps' =>
    'Works with any TOTP authenticator app — for example Google'
    . ' Authenticator, Microsoft Authenticator, Authy, 1Password,'
    . ' Bitwarden, Yandex ID, or Aegis. Use whichever one you already'
    . ' have.',
  'two.factor.authentication.setup' =>
    'Setup Two Factor Authentication',
  'two.factor.authentication.use.backup.code' =>
    'Use 8-character backup recovery code instead',
  'type' => 'Type',
  'ubl.version.required.2.4' => 'UBL version must be 2.1, 2.2, 2.3, or 2.4',
  'unit' => 'Unit',
  'unit.add' => 'Unit Add',
  'unit.already.exists' => 'Unit already exists!',
  'unit.description.not.provided' => 'Description not provided',
  'unit.edit' => 'Edit Unit',
  'unit.history' => 'Cannot delete. History exists.',
  'unit.name' => 'Unit Name',
  'unit.name.plrl' => 'Unit Name (plural form)',
  'unit.peppol' => 'Peppol',
  'unit.peppol.add' => 'Unit Peppol Add',
  'unit.peppol.code' => 'Unit Peppol Code',
  'unit.peppol.edit' => 'Unit Peppol Edit',
  'unit.peppol.index' => 'Unit Peppol Index',
  'units' => 'Units',
  'unknown' => 'Unknown',
  'unpaid' => 'Unpaid',
  'updatecheck' => 'Updatecheck',
  'updatecheck.failed' =>
    'Updatecheck failed! Check your network connection.',
  'updates' => 'Updates',
  'updates.available' => 'Updates available!',
  'upload.date' => 'Upload Date',
  'upload.description' => 'Description',
  'upload.filename.description' => 'Filename Description',
  'upload.filename.new' => 'New Filename',
  'upload.filename.original' => 'Original Filename',
  'upload.index' => 'Upload Index',
  'upload.plural' => 'Uploads',
  'upload.url.key' => 'Url Key',
  'url' => 'Url',
  'use.system.language' => 'Use System language',
  'user' => 'User',
  'user.account' => 'Invoice User Account',
  'user.account.clients' => 'Clients with User Accounts',
  'user.accounts' => 'Invoice User Accounts',
  'user.all.clients' => 'Add all customers',
  'user.all.clients.text' =>
    '* If this option is checked,'
    . ' the user will be able to see all the clients,'
    . ' including the ones that are added later.',
  'user.api.list' => 'Pre-Invoice Users - Signed Up Users',
  'user.client.active.no' => 'You have no clients'
    . ' with active user accounts.'
    . ' Administrators assign client(s) to a signed-up user account.',
  'user.client.count' => '#',
  'user.client.no.account' =>
    'This client'
    . ' has no user account associated with it'
    . ' and therefore this document cannot be created.',
  'user.client.delete.not' => 'Cannot delete! Client has pre-existing documents',
  'user.clients.assigned.not' => 'This user has no Clients assigned to it.',
  'user.form' => 'User Form',
  'user.iban' => 'IBAN',
  'user.inv.active.not' => 'The User Account is not Active',
  'user.inv.list.limit' => 'Number of records'
    . ' listed per page (Note: Overrides default)',
  'user.inv.more.than.one.assigned' => 'Invoice Creation Unsuccessful:'
    . ' Consult your Settings '
    . '... User Account.'
    . ' More than one user has been assigned to this client.',
  'user.inv.refer.to' => 'The default of 10 records'
    . ' per page'
    . ' may be overwritten by clicking here.',
  'user.inv.role.accountant' => 'Accountant',
  'user.inv.role.accountant.assigned' => 'Accountant Role Assigned',
  'user.inv.role.accountant.default' => 'The Accountant of a client,'
    . ' by default,'
    . ' can view invoices,'
    . ' pay invoices,'
    . ' view payments of invoices,'
    . ' and edit payments of invoices.',
  'user.inv.role.administrator' => 'Administrator',
  'user.inv.role.administrator.already.assigned' =>
    'The Administrator role'
    . ' has already been assigned',
  'user.inv.role.administrator.assigned' =>
    'The Administrator role'
    . ' has now been assigned. ',
  'user.inv.role.all.new' => 'All new users'
    . ' will by default'
    . ' assume the observer role ie.'
    . ' can view Documentation'
    . ' and not edit Documentation sent to them ie.'
    . ' observe or look at the documentation.',
  'user.inv.role.observer' => 'Observer',
  'user.inv.role.observer.assigned' => 'Observer Role Assigned',
  'user.inv.role.observer.assigned.already' =>
    'The Observer Role has been assigned already.',
  'user.inv.role.worker' => 'Worker',
  'user.inv.role.worker.assign' => 'Assign',
  'user.inv.role.worker.assigned' => 'Worker Role Assigned',
  'user.inv.role.worker.none.available' =>
    'No unlinked Worker records — add one under Worker first.',
  'user.inv.role.worker.unavailable' =>
    'Could not assign — the selected Worker is already linked to another user.',
  'user.inv.rbac.link' => 'RBAC Link',
  'user.inv.rbac.link.stable' => 'RBAC link stable — role assigned and bridge row present',
  'user.inv.rbac.link.sync.confirm' => 'Assign observer role (if missing) and sync the RBAC bridge row for this user?',
  'user.inv.rbac.link.synced' => 'RBAC link synced — observer role assigned if it was missing',
  'user.inv.delete.blocked.roles' =>
    'Cannot delete: user still holds RBAC role(s):',
  'user.inv.delete.blocked.callback' =>
    'A user with active RBAC roles will receive a 403 Forbidden on their next'
    . ' OAuth callback return to /invoice. Use Revoke All Roles first, then delete.',
  'user.inv.role.revoke.all' => 'Revoke All Roles',
  'user.inv.role.warning.revoke.all' =>
    'Are you sure you want to revoke all roles',
  'user.inv.role.warning.role' =>
    'Are you sure you want to adopt this role?',
  'user.inv.type.cannot.allocate.administrator.type.to.non.administrator' =>
    'Cannot allocate dropdown\'s'
    . ' administrator type to a non administrator',
  'user.inv.type.cannot.allocate.guest.type.to.administrator' =>
    'Cannot allocate dropdown\'s'
    . ' guest type to an administrator',
  'user.signup.please' => 'Please signup!',
  'user.subscriber.number' => 'Subscriber Number',
  'user.type' => 'User Type',
  'username' => 'Username',
  'signup.confirm.account' => 'Confirm my account',
  'signup.confirm.account.intro' => 'Press the button to confirm your email address and activate your account.',
  'telegram.link.heading' => 'Telegram reminders',
  'telegram.linked' => 'Your Telegram is linked. A payment reminder is sent there when you have ticked the Telegram reminder box above.',
  'telegram.not.linked' => 'Your Telegram is not linked.',
  'telegram.link.button' => 'Link Telegram',
  'telegram.unlink.button' => 'Unlink Telegram',
  'telegram.link.intro' => 'Open Telegram with the button below and press Start. That links your Telegram to your account; nobody can do it for you, and the link works once.',
  'telegram.link.open' => 'Open Telegram',
  'telegram.link.expires' => 'This link expires in %s minutes.',
  'telegram.link.after' => 'When Telegram confirms the link, come back to your profile: it will show your Telegram as linked.',
  'telegram.link.back' => 'Back to my profile',
  'telegram.link.unavailable' => 'Telegram is not available on this site at the moment.',
  'telegram.unlinked' => 'Your Telegram has been unlinked and the reminders switched off.',
  'telegram.tab.further.reading' => 'Further reading:',
  'telegram.tab.section.bot' => 'Set up the bot and the webhook',
  'telegram.tab.step.create.bot' => 'In Telegram, open a chat with @BotFather (search for "botfather"), send /newbot and answer its questions. Then send /setjoingroups, choose your bot and pick Disable, so that nobody can add it to a group.',
  'telegram.tab.step.token' => 'Paste the token BotFather gives you. Keep it secret: anyone who has it controls the bot. If it leaks, revoke it in BotFather (/mybots, your bot, API Token, Revoke current token) and paste the new one here.',
  'telegram.tab.step.secret' => 'Make up a Webhook Secret Token and paste it here. It is required: Telegram sends it with every update and the webhook refuses any update without it, so nobody else can post fake payments or link requests to your webhook address. Use 32 or more random letters, digits, hyphens or underscores (Telegram allows 1 to 256 of them).',
  'telegram.tab.step.app.url' => 'Reminders sent to customers carry a View invoice button. A job that runs without a request cannot tell what this site\'s address is, so set APP_URL in the server\'s .env file to it, for example https://invoice.example.test (no trailing slash), and restart Apache. Without it the reminder is plain text asking the customer to log in.',
  'telegram.tab.step.register' => 'Tick Enable Telegram above and save these settings. Then register the webhook with the first button below. It registers the webhook with your secret token and, if step 7 is Yes, sends the Hello World test to your own chat. Webhook info shows what Telegram reports: the address, the updates waiting and the last error.',
  'telegram.tab.button.register' => 'Register the webhook',
  'telegram.tab.button.webhook.info' => 'Webhook info',
  'telegram.tab.webhook.address' => 'This site\'s webhook address:',
  'telegram.tab.section.owner' => 'Your own alerts (optional)',
  'telegram.tab.step.chat.id' => 'Low-stock and gateway-check alerts, and the test message, go to your own chat. To find its id: send any message to your bot from your own Telegram account (a bot cannot message itself), switch the webhook off, open getUpdates and read the Chat Id, paste it below and save, then register the webhook again with the button in step 5. Telegram delivers updates either to the webhook or to getUpdates, never to both.',
  'telegram.tab.button.webhook.off' => 'Switch the webhook off',
  'telegram.tab.button.get.updates' => 'Open getUpdates',
  'telegram.tab.step.test.message' => 'Choose whether registering the webhook also sends the Hello World test message to your own chat.',
  'telegram.tab.section.customers' => 'Customers',
  'telegram.tab.step.customers.link' => 'Customers link their own Telegram: on their profile page they press Link Telegram, open Telegram and press Start. Only they can do it, and the link works once. They get a reminder when an invoice is awaiting payment only if they have also ticked the Telegram reminder box on their profile. Sending /stop to the bot, or blocking it, unlinks them. The reminder says nothing about the invoice: it carries a View invoice button instead.',
  'telegram.tab.step.client.chat.id' => 'To send a customer an invoice or a PDF from the invoice screen, their chat id must be on their client record (Clients, edit, Telegram chat id). An administrator types it there. It is cleared if the person sends /stop to the bot or blocks it.',
  'telegram.tab.section.payments' => 'Telegram Payments (optional)',
  'telegram.tab.step.provider' => 'In @BotFather go to Payments, connect your payment provider (for example Stripe) and paste the provider token below. Leave it out and use the currency XTR to be paid in Telegram Stars, which needs no provider.',
  'telegram.tab.payments.docs' => 'Telegram Payments documentation',
  'telegram.tab.providers' => 'Providers',
  'telegram.tab.payment.methods' => 'Payment Methods',
  'telegram.tab.step.send.invoice' => 'Save, then open any invoice and use Send Telegram Invoice. It goes to the chat id on the client record (step 9). When the customer pays, the webhook records the payment against the invoice with the payment method chosen above.',
  'users' => 'Users',
  'validator.fail' => 'Unable to process field %s: %s',
  'validator.invalid.login.password' => 'Invalid login or password',
  'validator.login.format' => 'A login may only contain letters, digits, dots, underscores and hyphens, and must start with a letter or digit',
  'validator.password.change' => 'Your Password has been changed',
  'validator.password.not.match' => 'Passwords do not match',
  'validator.password.not.match.new' => 'Your new passwords do not match',
  'validator.password.reset' => 'Your Password has been reset',
  'validator.user.exist' => 'A User with this login already exists',
  'validator.user.exist.not' => 'A User with this login does not exist',
  'value' => 'Value',
  'values' => 'Values',
  'values.with.taxes' => 'Values with taxes',
  'variant' => 'Variant',
  'vat' => 'VAT',
  'vat.abbreviation' => 'VAT',
  'vat.break.down' => 'VAT Summary',
  'vat.document.exists.no.non.vat' => 'This database already holds a VAT'
    . ' document, so a document without VAT registration cannot be added.'
    . ' Use a separate database.',
  'vat.id' => 'VAT ID',
  'vat.id.short' => 'VAT',
  'vat.invoice' => 'VAT INVOICE',
  'vat.rate' => 'VAT Rate',
  'vat.reg.no' => 'VAT Reg No',
  'vat.registered' => 'VAT Registered',
  'vendor.nikic.fast-route' => 'Building Faster Routes',
  'verify.password' => 'Verify Password',
  'version.history' => 'Version History',
  'view' => 'View',
  'view.all' => 'View All',
  'view.client' => 'View Client',
  'view.clients' => 'View Clients',
  'view.contact.form.body' => 'Body',
  'view.contact.form.email' => 'Email',
  'view.contact.form.name' => 'Name',
  'view.contact.form.subject' => 'Subject',
  'view.invoices' => 'View Invoices',
  'view.payment.logs' => 'View Online Payment Logs',
  'view.payments' => 'View Payments',
  'view.product.families' => 'View Product Families',
  'view.product.units' => 'View Product Units',
  'view.products' => 'View Products',
  'view.projects' => 'View Projects',
  'view.quotes' => 'View Quotes',
  'view.recurring.invoices' => 'View Recurring Invoices',
  'view.tasks' => 'View Tasks',
  'viewed' => 'Viewed',
  'warning' => 'Warning',
  'web' => 'Web',
  'web.address' => 'Web Address',
  'webshop.currency.refresh.updated' => 'Exchange rate updated.',
  'webshop.currency.refresh.already.current' =>
    'Exchange rate is already up to date for today.',
  'webshop.currency.refresh.disabled' =>
    'Automatic exchange rate updates are turned off.',
  'webshop.currency.refresh.failed' =>
    'Could not fetch a current exchange rate — please try again shortly.',
  'welcome' => 'Welcome',
  'whatsapp' => 'WhatsApp',
  'whatsapp.business.cloud.api.access.token' =>
    'Permanent Access Token (from a System User in Business Settings)',
  'whatsapp.business.cloud.api.business.account.id' =>
    'WhatsApp Business Account ID',
  'whatsapp.business.cloud.api.enable' => 'Enable WhatsApp',
  'whatsapp.business.cloud.api.enabled.not' => 'WhatsApp Not Enabled',
  'whatsapp.business.cloud.api.general.purpose' =>
    '<b>WhatsApp Business Cloud API sends invoice-ready notifications'
    . ' to clients via a pre-approved message template,'
    . ' identified by the Phone Number ID and access token below.</b>',
  'whatsapp.business.cloud.api.not.configured' =>
    'WhatsApp is not fully configured'
    . ' (Phone Number ID, Access Token and Template Name are all required).',
  'whatsapp.business.cloud.api.phone.number.id' =>
    'Phone Number ID (from WhatsApp -> API Setup — not the visible phone number)',
  'whatsapp.business.cloud.api.template.language' =>
    'Message Template Language Code (e.g. en_GB)',
  'whatsapp.business.cloud.api.template.name' =>
    'Approved Message Template Name',
  'whatsapp.business.cloud.api.test.message.sent' =>
    'WhatsApp test message sent.',
  'whatsapp.business.cloud.api.test.message.sent.not' =>
    'WhatsApp test message NOT sent.',
  'whatsapp.business.cloud.api.test.recipient.not.set' =>
    'Test Recipient Number has not been set.',
  'whatsapp.business.cloud.api.test.recipient.number' =>
    'Test Recipient Number (must be pre-verified in Meta while the app is in development mode)',
  'whatsapp.business.cloud.api.webhook.current.status' =>
    '<b>Current use:</b>'
    . ' The GET verification handshake is implemented so a webhook'
    . ' subscription can be saved in the Meta dashboard.'
    . ' Incoming POST events (delivery statuses, replies) are logged'
    . ' only — they are not yet processed, the same as Telegram\'s'
    . ' webhook today.',
  'whatsapp.business.cloud.api.webhook.future.use' =>
    '<b>Future:</b>'
    . ' Processing incoming events could auto-record delivery/read'
    . ' status or handle customer replies.',
  'whatsapp.business.cloud.api.webhook.url.this.site' =>
    'This site\'s WhatsApp Webhook Url'
    . ' — enter it, and the Verify Token below, in'
    . ' WhatsApp > Configuration > Webhooks in the Meta dashboard.',
  'whatsapp.business.cloud.api.webhook.verify.token' =>
    'Webhook Verify Token'
    . ' (a value you choose; entered in the Meta dashboard'
    . ' and echoed back during the verification handshake)',
  'worker' => 'Worker',
  'worker.assign' => 'Assign',
  'worker.assigned' => 'Worker Assigned',
  'allocation' => 'Allocation',
  'allocation.side' => 'Side',
  'allocation.side.both' => 'Whole house',
  'allocation.side.front' => 'Fronts',
  'allocation.side.back' => 'Backs',
  'allocation.status.allocated' => 'Allocated',
  'allocation.status.completed' => 'Completed',
  'allocation.status.postponed' => 'Postponed',
  'allocation.status.cancelled' => 'Cancelled',
  'allocation.postpone.because' => 'Postpone because…',
  'allocation.postpone.reason.gate_locked' => 'Gate locked',
  'allocation.postpone.reason.no_access' => 'No access',
  'allocation.postpone.reason.customer_away' => 'Customer away',
  'allocation.postpone.reason.other' => 'Other',
  'allocation.blocksEmail' => 'This draft cannot be sent until its job is completed: every allocated side must be completed, postponed or cancelled, with at least one completed.',
  'allocation.tip.status.allocated' => 'Waiting for the job on this side to be done',
  'allocation.tip.status.completed' => 'The job on this side is done',
  'allocation.tip.status.postponed' => 'Not done this visit; it carries over to the next visit',
  'allocation.tip.status.cancelled' => 'This side will not be done',
  'allocation.tip.button.completed' => 'Mark this side as done',
  'allocation.tip.button.postponed' => 'Not done this visit (for example the gate is locked). Opens a short list of reasons: pick one to carry it over to the next visit',
  'allocation.tip.button.cancelled' => 'This side will not be done. Cancels it',
  'allocation.tip.assign.both' => 'Give the whole house to',
  'allocation.tip.assign.front' => 'Give the fronts to',
  'allocation.tip.assign.back' => 'Give the backs to',
  'allocation.tip.assigned' => 'has this. Tap again to take it off',
  'allocation.tip.side' => 'Which part of the house: the whole house, the fronts or the backs',
  'allocation.tip.worker' => 'Who does it. Choose Unassigned to clear this side',
  'allocation.tip.allocate' => 'Save: give the chosen side to the chosen worker',
  'allocation.settled' => 'Allocation updated',
  'allocation.already.settled' => 'That allocation has already been settled',
  'worker.firstname' => 'First Name',
  'worker.lastname' => 'Last Name',
  'homecare.schedule.nav' => 'Run Calendar',
  'homecare.schedule.paste' => 'Paste the schedule',
  'homecare.schedule.paste.hint' => 'Paste the month\'s schedule exactly as it was sent round (WhatsApp text). Nothing is saved until you have checked how each run and worker was read.',
  'homecare.schedule.year' => 'Year',
  'homecare.schedule.month' => 'Month',
  'homecare.schedule.read' => 'Read the schedule',
  'homecare.schedule.nothing.read' => 'No dated lines could be read from that text.',
  'homecare.schedule.warnings' => 'Some lines could not be read:',
  'homecare.schedule.runs.found' => 'Runs',
  'homecare.schedule.runs.hint' => 'Choose which run each name means. Your choice is remembered for next month.',
  'homecare.schedule.crew.found' => 'Workers',
  'homecare.schedule.days.found' => 'Days read',
  'homecare.schedule.create.run' => 'Create as a new run',
  'homecare.schedule.create.worker' => 'Create as a new worker',
  'homecare.schedule.skip.run' => 'Leave these days out',
  'homecare.schedule.skip.worker' => 'Leave off the crew',
  'homecare.schedule.new.run.category' => 'Category for any new run',
  'homecare.schedule.no.start.postcode' => 'This run has no starting postcode yet.',
  'homecare.schedule.open.day' => 'Open day (no run)',
  'homecare.schedule.replaces' => 'Replaces existing',
  'homecare.schedule.save' => 'Save to the calendar',
  'homecare.schedule.saved' => 'Run calendar saved: %d days added, %d replaced.',
  'homecare.schedule.skipped' => 'Days left out because no run was chosen:',
  'homecare.schedule.dropped' => 'Left off the crew because no worker was chosen:',
  'homecare.schedule.empty' => 'Nothing scheduled this month.',
  'homecare.schedule.date' => 'Date',
  'homecare.schedule.crew' => 'Crew',
  'homecare.schedule.clear' => 'Make this an open day',
  'homecare.schedule.day.add' => 'Add a day',
  'homecare.schedule.day.edit' => 'Edit this day',
  'homecare.schedule.area' => 'Run area',
  'homecare.schedule.run' => 'Run (sub-area)',
  'homecare.schedule.notes' => 'Notes',
  'homecare.schedule.day.replaces' => 'This date already has a run. Saving replaces it.',
  'homecare.schedule.day.saved' => 'The day was saved.',
  'homecare.schedule.day.invalid' => 'Choose a valid date and a run.',
  'homecare.schedule.day.run.not.in.area' => 'That run does not belong to the chosen area.',
  'homecare.schedule.day.crew.invalid' => 'One of the chosen workers is not an active worker.',
  'homecare.schedule.day.crew.too.many' => 'A day can have at most three crew.',
  'homecare.schedule.day.worker.inactive' => '(inactive)',
  'homecare.schedule.previous.month' => 'Previous month',
  'homecare.schedule.next.month' => 'Next month',
  'homecare.runimport.nav' => 'Import a Run',
  'homecare.runimport.title' => 'Import a run',
  'homecare.runimport.hint' => 'Paste a run exactly as it is kept in the document: the title first, then each street in capitals followed by its house numbers. Nothing is saved: you see how it was read, and can download the run file.',
  'homecare.runimport.read' => 'Read the run',
  'homecare.runimport.nothing.read' => 'No streets could be read from that text.',
  'homecare.runimport.summary' => '%d houses on %d streets',
  'homecare.runimport.continues' => '(continues)',
  'homecare.runimport.export' => 'Download the run file',
  'homecare.runimport.save.title' => 'Save to the database',
  'homecare.runimport.save.hint' => 'Creates the run, a street for each street, and for every house a client, its dwelling and a draft invoice with the standard product. A house that already has a client is left as it is, so the same run can be imported again safely. Cancelled houses are not created.',
  'homecare.runimport.new.run' => 'Create a new run',
  'homecare.runimport.new.run.name' => 'Name of the new run',
  'homecare.runimport.product' => 'Standard product',
  'homecare.runimport.price' => 'Price (blank: the product\'s price)',
  'homecare.runimport.save' => 'Save the run',
  'homecare.runimport.sheet.title' => 'Import sheet (CSV)',
  'homecare.runimport.sheet.hint' => 'Download the sheet, fill in one row per house (client name, phone and price are optional), then upload it. Names, phones and prices stay in the office and are never shown to workers.',
  'homecare.runimport.sheet.download' => 'Download blank sheet',
  'homecare.runimport.sheet.download.run' => 'Download as sheet to fill in',
  'homecare.runimport.sheet.file' => 'Filled-in sheet',
  'homecare.runimport.sheet.upload' => 'Read the sheet',
  'homecare.runimport.sheet.invalid' => 'That file is not an import sheet: it must be a CSV whose first line starts with street,postcode,number.',
  'homecare.runimport.save.invalid' => 'The run could not be saved: choose a run (or a name and category for a new one) and a product.',
  'homecare.runimport.saved' => 'Run saved: %d houses created on %d new streets; %d already there, %d cancelled and left out.',
  'run.start.postcode' => 'Starting postcode',
  'run.start.postcode.hint' => 'Where this run starts. The Start button opens it in Google Maps for the van.',
  'category.primary.postcode' => 'Meeting point postcode',
  'category.primary.postcode.hint' => 'Where the workers get into the van for this run area.',
  'category.primary.code' => 'Calendar code',
  'category.primary.code.hint' => 'Two letters that mark this area\'s run dates in the Copy Invoice calendar, such as NE. Each area needs its own.',
  'category.primary.code.in.use' => 'Another area already uses that code.',
  'category.primary.postcode.invalid' => 'Enter a UK postcode such as AB1 2CD.',
  'category.primary.code.invalid' => 'Enter exactly two letters, such as NE.',
  'run.start.navigate' => 'Start: open in Google Maps',
  'worker.company' => 'Businesses',
  'worker.company.none' => 'No business',
  'worker.company.default' => 'Default business (every worker belongs to it)',
  'worker.company.hint' => 'Tick every further limited business this worker is registered under as self-employed. A self-employed worker must earn from more than one business, and the default business above always applies.',
  'worker.linked.login' => 'Linked Login',
  'worker.unassigned' => 'Unassigned',
  'workers' => 'Workers',
  'wrong.passwordreset.token' =>
    'No user'
    . ' found for the provided reset token.'
    . ' If you think this is an error,'
    . ' contact your administrator.',
  'year' => 'Year',
  'year.prefix' => 'Year Prefix',
  'years' => 'Years',
  'yes' => 'Yes',
  'zip' => 'Post Code',
  'zip.code' => 'Post Code',

  // Quote approval workflow translations
  'approval.required' => 'Approval Required',
  'quote.approval.required' => 'Quote approval required',
  'quote.must.be.approved.first' =>
    'Quote must be approved before conversion',

  // === ENHANCED TRANSLATION KEYS ===
  // === VALIDATION MESSAGES ===
  'validation.invoice.number.required' => 'Invoice number is required',
  'validation.invoice.date.invalid' => 'Please provide a valid invoice date',
  'validation.client.email.format' => 'Client email must be a valid email address',
  'validation.amount.positive' => 'Amount must be greater than zero',
  'validation.currency.supported' => 'Currency {currency} is not supported',

  // === BUSINESS LOGIC ERRORS ===
  'business.error.invoice.already_paid' =>
    'Invoice #{invoice_number} is already marked as paid',
  'business.error.insufficient_stock' =>
    'Insufficient stock for product {product_name}. Available: {available},'
    . ' Required: {required}',
  'business.error.client.credit_limit' => 'Client {client_name} has exceeded'
    . ' credit limit of {limit}',
  'business.error.payment.gateway_failed' => 'Payment processing failed:'
    . ' {error_message}',

  // === SUCCESS MESSAGES ===
  'success.create.invoice' => 'Invoice #{invoice_number} created successfully',
  'success.update.client' => 'Client {client_name} updated successfully',
  'success.send.invoice' => 'Invoice #{invoice_number} sent to {client_email}',
  'success.payment.received' => 'Payment of {amount} received for invoice'
    . ' #{invoice_number}',

  // === EMAIL TEMPLATES ===
  'email.invoice.created.subject' => 'New Invoice #{invoice_number} from'
    . ' {company_name}',
  'email.invoice.reminder.subject' => 'Payment Reminder - Invoice'
    . ' #{invoice_number}',
  'email.invoice.overdue.subject' => 'OVERDUE: Invoice #{invoice_number}'
    . ' - Immediate Attention Required',

  'email.invoice.created.body' => '
        <h2>Dear {client_name},</h2>
        <p>We have created a new invoice for you:</p>
        <ul>
            <li><strong>Invoice Number:</strong> #{invoice_number}</li>
            <li><strong>Date:</strong> {invoice_date}</li>
            <li><strong>Due Date:</strong> {due_date}</li>
            <li><strong>Amount:</strong> {amount}</li>
        </ul>
        <p><a href="{view_link}">View Invoice</a> | <a href="{payment_link}">
        Pay Now</a></p>
        <p>Payment Terms: {payment_terms}</p>
        <p>Best regards,<br>{company_name}</p>
    ',

  // === DASHBOARD MESSAGES ===
  'dashboard.overview.title' => 'Financial Overview',
  'dashboard.total_revenue' => 'Total Revenue This Month',
  'dashboard.outstanding_invoices' => 'Outstanding Invoices',
  'dashboard.overdue_amount' => 'Overdue Amount',
  'dashboard.recent_payments' => 'Recent Payments',

  // === INVOICE STATUS ===
  'status.invoice.draft' => 'Draft',
  'status.invoice.sent' => 'Sent',
  'status.invoice.viewed' => 'Viewed',
  'status.invoice.partial' => 'Partially Paid',
  'status.invoice.paid' => 'Paid',
  'status.invoice.overdue' => 'Overdue',
  'status.invoice.cancelled' => 'Cancelled',

  // === PAYMENT TERMS ===
  'payment.terms.immediate' => 'Payment due immediately',
  'payment.terms.net15' => 'Payment due within 15 days',
  'payment.terms.net30' => 'Payment due within 30 days',
  'payment.terms.net60' => 'Payment due within 60 days',

  // === CURRENCY & NUMBERS ===
  'currency.symbol.USD' => '$',
  'currency.symbol.EUR' => '€',
  'currency.symbol.GBP' => '£',
  'currency.name.USD' => 'US Dollars',
  'currency.name.EUR' => 'Euros',
  'currency.name.GBP' => 'British Pounds',

  // === TAX MESSAGES ===
  'tax.vat.rate' => 'VAT Rate: {rate}%',
  'tax.total.amount' => 'Total Tax: {amount}',
  'tax.exempt.notice' => 'This transaction is tax-exempt',

  // === REPORT LABELS ===
  'report.aging.title' => 'Accounts Receivable Aging Report',
  'report.revenue.title' => 'Revenue Analysis Report',
  'report.client.statement' => 'Client Account Statement',
  'report.period.from_to' => 'Period: {from_date} to {to_date}',

  // === API RESPONSES ===
  'api.error.unauthorized' => 'Authentication required to access this resource',
  'api.error.forbidden' => 'You do not have permission to access this resource',
  'api.error.not_found' => 'The requested {resource} was not found',
  'api.error.validation_failed' => 'Validation failed. Please check your input.',
  'api.success.created' => '{resource} created successfully',
  'api.success.updated' => '{resource} updated successfully',
  'api.success.deleted' => '{resource} deleted successfully',

  // === INVOICE ORIGIN TRACKING ===
  'invoice.origin' => 'Origin',

  // === BACS QUICK-PAY ===
  'bacs.pay.by.bank.transfer' => 'Pay by Bank Transfer',
  'bacs.quick.pay' => 'Pay by Bank Transfer (BACS / Faster Payments)',
  'bacs.bank.details' => 'Bank Details',
  'bacs.payee' => 'Payee',
  'bacs.sort.code' => 'Sort Code',
  'bacs.account.number' => 'Account Number',
  'bacs.reference' => 'Your Reference',
  'bacs.outstanding.invoices' => 'Outstanding Invoices',
  'bacs.no.outstanding.invoices' => 'No outstanding invoices at this time.',
  'bacs.no.outstanding.invoices.hint' => 'Your balance is clear — nothing to pay right now.',
  'bacs.scan.to.pay' => 'Scan for payment details',
  'bacs.scan.qr.hint' => 'Your banking app will open with payee name, sort code, account number and amount pre-filled — no typing needed.',
  'bacs.copy' => 'Copy to clipboard',
  'bacs.payment.instructions' => 'Use the sort code, account number, and reference shown above when making a bank transfer. The reference helps us match your payment to your account.',
  'bacs.not.yet.configured' => 'Bank transfer details not yet available.',
  'bacs.not.yet.configured.hint' => 'Please contact us directly for payment details.',
  'bacs.mobile.tip' => 'On mobile, tap the copy icons next to each field to paste the details directly into your banking app.',


  // === HOME-CARE QR AUTO-INVOICE ===
  'homecare.auto.invoice.enabled' => 'Enable Home Care QR Auto-Invoice',
  'homecare.needs.title' => 'What Home Care needs',
  'homecare.needs.intro' => 'Home Care is two separate things, each with its own setting. Check both below.',
  'homecare.needs.switch.title' => 'The Home Care switch',
  'homecare.needs.switch.body' => 'The setting "%s", below. When it is on: scanning a client\'s QR code makes their next invoice,'
    . ' the Generate drop-down on the family list gains Generate Dwellings, the Print QR code buttons appear for staff and'
    . ' guests, and the Home Care run filters and the column settings on this tab apply. Leave it off if you do not do'
    . ' recurring home-care jobs.',
  'homecare.needs.signup.title' => 'Public sign-up',
  'homecare.needs.signup.body' => 'The setting "%s", on the General tab. No leaves the sign-up form open and Yes closes it.'
    . ' It does not switch Home Care on or off, and it has no effect on QR scans or Generate Dwellings. For sign-up to work'
    . ' you also need:',
  'homecare.needs.item.turnstile' => 'a Turnstile Secret Key (Turnstile tab)',
  'homecare.needs.item.group' => 'a default invoice group',
  'homecare.needs.item.taxrate.unit' => 'at least one tax rate and one unit',
  'homecare.needs.item.cash' => 'a payment method named exactly Cash (for the "I have already paid cash" choice)',
  'homecare.needs.item.mail' => 'working email settings, so the confirmation email is sent (SYMFONY_MAILER_* and SENDER_EMAIL in .env)',
  'homecare.needs.status.on' => 'On',
  'homecare.needs.status.off' => 'Off',
  'homecare.needs.status.open' => 'Open',
  'homecare.needs.status.closed' => 'Closed',
  'homecare.needs.status.set' => 'Set',
  'homecare.needs.status.not.set' => 'Not set',
  'homecare.needs.note' => 'The badges are read from your settings. The tax rate and unit, the Cash payment method and the email'
    . ' settings cannot be checked from here.',
  'homecare.current.run' => 'Current Run',
  'homecare.lead.worker' => 'Lead worker (allocates the run)',
  'homecare.crew' => 'Today\'s crew',
  'homecare.crew.hint' => 'Up to three workers, including yourself',
  'homecare.crew.front.back' => 'Fronts and backs separately',
  'homecare.crew.save' => 'Save crew',
  'homecare.crew.saved' => 'Crew saved',
  'homecare.crew.tip.member' => 'Tick the workers out today (two or three, you can be one of them). They become one-tap buttons on every house',
  'homecare.crew.tip.front.back' => 'Tick to give the fronts and the backs of a house to different workers. Leave unticked to give whole houses',
  'homecare.crew.tip.save' => 'Save today\'s crew and this setting. Nothing changes on the houses until you tap a worker\'s name on one',
  'homecare.current.run.category.secondary' => 'Current Run — Area',
  'homecare.current.run.last.run.date' => 'Current Run — Last Run Date',
  'since' => 'since',
  'homecare' => 'HomeCare',
  'homecare.mobile.rotate.tip.title' => 'Android tip:',
  'homecare.mobile.rotate.tip.body' => 'If inv/index feels cramped in portrait, try landscape. Swipe down from the top-right corner for Quick Settings, then swipe down again to expand it — the rotate-lock icon is in the expanded panel.',
  'homecare.hidden.columns' => 'inv/index Columns — HomeCare Mode',
  'homecare.hidden.columns.description' => 'Hide these columns on inv/index while Home Care QR Auto-Invoice is enabled, so managers see a shorter, more usable grid on a phone. Worker, Amount, and Do Not Send always stay visible. The general grid is unaffected while Home Care QR Auto-Invoice is off.',
  'homecare.hidden.columns.guest' => 'inv/guest Columns — HomeCare Mode',
  'homecare.hidden.columns.guest.description' => 'Hide these columns on the guest-facing invoice grid (inv/guest) while Home Care QR Auto-Invoice is enabled. Number, PDF downloads, and Status always stay visible. The general guest grid is unaffected while Home Care QR Auto-Invoice is off.',
  'homecare.vision.api.key.title' => 'Run Sheet Vision Scan',
  'homecare.vision.api.key.description' => 'Required for the "Upload & Read" step on a HomeCare run sheet\'s review screen, which reads a scanned run sheet\'s hand-written annotations via Claude Haiku 4.5 vision. Leave blank to disable that step.',
  'homecare.vision.api.key' => 'Anthropic API Key',
  'homecare.vision.api.key.get' => 'Get API Key ↗',
  'homecare.run.tags.title' => 'Run import heading tags',
  'homecare.run.tags.description' => 'Words a street heading in a pasted run may end with, separated by commas. They are taken off the street name when a run is read.',
  'homecare.run.tags' => 'Heading tags',
  'homecare.run.contracted.tags' => 'Tags that mean contracted out',
  'homecare.runsheet.nav' => 'Run Sheets',
  'homecare.runsheet.index.title' => 'HomeCare Run Sheets',
  'homecare.runsheet.index.description' => 'Export today\'s (or a past) run as a printable sheet, then come back here once it\'s been signed and scanned.',
  'homecare.runsheet.index.run.date' => 'Run Date',
  'homecare.runsheet.index.export' => 'Export Run Sheet',
  'homecare.runsheet.index.export.invalid' => 'Choose a run and a valid date before exporting.',
  'homecare.runsheet.index.recent' => 'Recent Run Sheets',
  'homecare.runsheet.index.items' => 'Items',
  'homecare.runsheet.review.title' => 'HomeCare Run Sheet — Review Adjustments',
  'homecare.runsheet.review.download' => 'Download Run Sheet (CSV)',
  'homecare.runsheet.review.upload.label' => 'Upload the scanned/photographed run sheet',
  'homecare.runsheet.review.upload.button' => 'Upload & Read',
  'homecare.runsheet.review.upload.invalid' => 'Choose an image file (JPEG, PNG, GIF, or WebP) to upload.',
  'homecare.runsheet.review.upload.done' => 'Scan uploaded and read — review the detected adjustments below.',
  'homecare.runsheet.review.upload.not.configured' => 'The vision API key is not configured yet — ask an administrator to set it in Settings before uploading a scan.',
  'homecare.runsheet.review.upload.api.failed' => 'The vision read failed — check the Anthropic account\'s API key and billing balance in Settings, then try again. The scan file was saved; this run sheet can be retried.',
  'homecare.runsheet.review.description' => 'Only invoices where the scanned run sheet\'s hand-written annotations differ from what was printed are listed here — confirm each one before it is applied back onto the invoice list.',
  'homecare.runsheet.review.no.changes' => 'No changes were detected on this run sheet — nothing to review.',
  'homecare.runsheet.review.accept' => 'Accept',
  'homecare.runsheet.review.invoice' => 'Invoice',
  'homecare.runsheet.review.client' => 'Client',
  'homecare.runsheet.review.expected.worker' => 'Expected Worker',
  'homecare.runsheet.review.detected.worker' => 'Detected Worker',
  'homecare.runsheet.review.completed' => 'Completed',
  'homecare.runsheet.review.reason' => 'Reason',
  'homecare.runsheet.review.save' => 'Save Adjustments',
  'homecare.runsheet.review.saved' => 'Adjustments saved.',
  'homecare.runsheet.review.status' => 'Status',
  'homecare.runsheet.review.apply' => 'Apply & Mark Run Sent',
  'homecare.runsheet.review.apply.description' => 'Writes every accepted adjustment above onto its invoice, then marks every invoice in this run as sent so it appears on the customer\'s side. This cannot be undone from this screen.',
  'homecare.runsheet.review.apply.not.ready' => 'This run sheet cannot be applied right now — it may already have been applied, or the scan hasn\'t been read yet.',
  'homecare.runsheet.review.applied' => 'Run sheet applied — invoices updated and the run marked sent.',
  'homecare.visit.log.title' => 'HomeCare QR Scan Log',
  'homecare.visit.log.description' => 'Every homecare-cleaning QR scan attempt and its outcome, for staff visibility only — the customer-facing scan result page is deliberately generic and never shows this level of detail.',
  'homecare.visit.log.visited.at' => 'Visited',
  'homecare.visit.log.outcome' => 'Outcome',
  'homecare.visit.log.invoice' => 'Invoice',
  'homecare.visit.log.reason' => 'Reason (staff only)',
  'homecare.visit.log.sent.status' => 'Sent Status',
  'homecare.visit.log.sent.status.tooltip' => 'HomeCare auto-invoices are always created with status \'Sent\', regardless of the \'Mark invoice as sent when copying an invoice\' setting — that setting only applies to other invoice-copying tools. Tap/click to open it.',
  'homecare.column.workflow.type' => 'Workflow Type',
  'homecare.column.pdf.email' => 'PDF / Email Actions',
  'homecare.column.year.month' => 'Year-Month',
  'homecare.column.quick.pay' => 'Quick Pay',
  'homecare.column.client.active' => 'Client Active',
  'homecare.column.delivery.add' => 'Add Delivery',
  'homecare.offline.title' => 'My Offline Invoices',
  'homecare.offline.download.button' => '📥 Download for Offline',
  'homecare.offline.view.button' => '📱 View Offline Copy',
  'homecare.offline.download.success' => 'Downloaded %s invoice(s) for offline use.',
  'homecare.offline.download.failed' => 'Unable to download invoices for offline use — please try again while connected.',
  'homecare.offline.empty' => 'No invoices downloaded yet. Connect to the internet and tap "Download for Offline" from your invoice list first.',
  'homecare.offline.downloaded.at' => 'Downloaded',
  'homecare.offline.install.ios.message' => 'For offline access that survives more than a few days without a visit, tap Share, then "Add to Home Screen".',
  'homecare.offline.install.generic.message' => 'Install this app for offline access that survives longer than a few days.',
  'homecare.offline.install.button' => '📲 Install app',
  'do.not.send' => 'Do Not Send',
  'do.not.send.not.set' => 'Not set',
  'do.not.send.reason.property_inaccessible' => 'Property inaccessible',
  'do.not.send.reason.job_incomplete' => 'Job not completed',
  'do.not.send.reason.customer_dispute' => 'Customer dispute',
  'do.not.send.reason.damage_occurred' => 'Damage occurred',
  'do.not.send.reason.safety_concern' => 'Safety concern',
  'do.not.send.reason.other' => 'Other',
  'do.not.send.flashSet' => 'Do Not Send flag set — this invoice cannot be marked sent until it is cleared.',
  'do.not.send.flashCleared' => 'Do Not Send flag cleared.',
  'do.not.send.blocksEmail' => 'This invoice is flagged Do Not Send and cannot be emailed to the customer.',
  'do.not.send.blocksBulkSent' => 'invoice(s) not marked sent — Do Not Send flag set or the job is not completed.',
  'print' => 'Print',
  'print.qr.code' => 'Print QR Code',
  'qr.code.instructions' => 'Stick this to your window. Scan it whenever you receive a completed  home care service through your door to request your next invoice which you can then pay immediately according to your chosen payment method. This helps use with our bank reconciliations. Thank-you.',
  'homecare.scan.title' => 'Home Care',
  'homecare.scan.thanks' => 'Thanks — your invoice has been generated and is ready to view in your account.',
  'homecare.scan.not.eligible' => 'No new invoice is needed right now. If you think this is a mistake, please contact us.',
  'homecare.scan.confirm.question' => 'Our records show a cleaning visit for your home. Has it been cleaned?',
  'homecare.scan.confirm.visit.date' => 'Visit date',
  'homecare.scan.confirm.button' => 'Yes, it has been cleaned',
  'homecare.scan.confirmed' => 'Thank you. Your cleaning is confirmed and your invoice is now ready to view in your account.',
  'allocation.assign.sides' => 'Allocate',
  'allocation.tip.assign.sides' => 'Tap to show or hide the crew buttons for the sides nobody has yet',
  'allocation.carded' => 'Card left at the house',
  'allocation.card.button' => 'Card left',
  'allocation.card.recorded' => 'Card recorded.',
  'allocation.card.not.possible' => 'A card can only be recorded on a side that is waiting or done.',
  'allocation.tip.button.carded' => 'Tap once you have left the card at the house: it is the evidence the house was cleaned',
  'allocation.confirmed.by.scan' => 'Confirmed by the customer (QR scan)',
  'homecare.scan.contact.us' => 'We could not process this scan. Please contact us directly.',
  'homecare.signup.title' => 'Home Care Signup',
  'homecare.signup.payment.will.pay.today' => 'I will pay today',
  'homecare.signup.payment.have.paid.cash' => 'I have already paid cash',
  'homecare.signup.category.new.area' => 'My area is not listed — this is a new area',
  'homecare.signup.street.name' => 'Street name',
  'homecare.signup.confirmed.paid' =>
    'Thanks — your account is set up and your first invoice is marked paid. Your QR code is ready below: stick it somewhere visible and scan it after every future visit to request your next invoice automatically.',
  'homecare.signup.confirmed.unpaid' =>
    'Thanks — your account is set up and your first invoice has been sent. Your QR code is ready below to print now, but automatic scan-to-invoice will only start working once that invoice is marked paid.',
  'homecare.signup.confirmed.house.taken' => 'This house is already registered to another account, so your account has not been activated. Please contact us and we will sort it out.',
  'homecare.signup.confirmed.expired' =>
    'This confirmation link has expired or already been used. Please sign up again.',
  'homecare.signup.confirmed.setup.incomplete' =>
    'We could not finish setting up your account. Please contact us directly.',
  'window.cleaning.preset' => 'Set up as a home-services business',
  'window.cleaning.preset.tip' =>
    'Hides the Webshop, status links and general Signup (HomeCare Signup and Login stay), hides Quote, SalesOrder, Tasks, Projects and Peppol, and adds a product for each service ticked above.',
  'window.cleaning.preset.applied' =>
    'Home-services setup applied: %d settings set, %d runs and %d streets created.',
  'window.cleaning.preset.no.product' =>
    'The service products could not be added to Product: add a tax rate and a unit first, then apply the setup again.',
  'window.cleaning.preset.seo' =>
    'The company SEO description now names the services you offer. Edit it under Company if you prefer your own wording.',
  'business.type' => 'Business type',
  'business.type.standard' => 'Standard (all menus)',
  'business.type.window.cleaning' => 'Window cleaning / home services (hides Quote, Sales Order, Tasks,'
    . ' Projects and Peppol)',
  'services.offered' => 'Services offered',
  'homecare.signup.service' => 'Service',
  'homecare.signup.service.prompt' => 'Choose a service',
  'homecare.signup.service.required' => 'Please choose a service.',
  'homecare.signup.address.unknown' => 'We could not find that street and house number among the houses we serve. Please check the spelling and the area, or contact us.',
  'homecare.signup.confirmed.address.unknown' => 'We could not find your street and house number among the houses we serve, so your account has not been activated. Please contact us and we will sort it out.',
  'service.window.cleaning' => 'Window Cleaning',
  'service.bin.cleaning' => 'Bin Cleaning',
  'service.furniture.uplift' => 'Furniture Uplift',
  'service.clothing.uplift' => 'Clothing Uplift',
  'service.rubbish.uplift' => 'Rubbish Uplift',
  'service.pavement.cleaning' => 'Pavement Cleaning',
  'service.fence.painting' => 'Fence Painting',
  'service.hedge.cutting' => 'Hedge Cutting',
  'service.grass.mowing' => 'Grass Mowing',
  'service.tree.trimming' => 'Tree Trimming',
  'service.gutter.cleaning' => 'Gutter Cleaning',
  'service.house.painting' => 'House Painting',
  'windowcleaning.home.title' => 'Window cleaning',
  'windowcleaning.home.lead' =>
    'Regular window cleaning for your home, on a round that comes past your street.',
  'windowcleaning.home.lead.services' =>
    'Services for your home, on a round that comes past your street.',
  'windowcleaning.home.services.heading' => 'Services we offer',
  'windowcleaning.home.areas.heading' => 'Areas we cover',
  'windowcleaning.home.areas.note' =>
    'Online Invoice Payment: You can request that our signup link for online invoice payment'
    . ' be made available on this site by contacting us via the contact form web address below.',
  'windowcleaning.home.how.heading' => 'How it works',
  'windowcleaning.home.step1' => 'Sign up with your address.',
  'windowcleaning.home.step2' => 'We visit on your street\'s round and send your invoice.',
  'windowcleaning.home.step3' => 'After each visit, scan your QR code to request your next invoice.',
  'windowcleaning.home.contact.heading' => 'Contact us',
  'windowcleaning.home.contact.email' => 'Email',
  'windowcleaning.home.contact.web' => 'Web',
  'windowcleaning.home.contact.whatsapp' => 'WhatsApp',

  'homecare.invite.title' => 'Invitations',
  'homecare.invite.new' => 'New invitation',
  'homecare.invite.open' => 'Open',
  'homecare.invite.choose.street' => 'Choose the street',
  'homecare.invite.choose.house' => 'Choose the house',
  'homecare.invite.house.free' => 'free',
  'homecare.invite.house.invited' => 'invited',
  'homecare.invite.house.customer' => 'customer',
  'homecare.invite.house.known' => 'on the run list',
  'homecare.invite.house.several' => 'ask the office',
  'homecare.invite.client.name' => 'First name',
  'homecare.invite.client.surname' => 'Surname',
  'homecare.invite.mobile' => 'WhatsApp mobile number',
  'homecare.invite.relative.name' => 'Relative (optional)',
  'homecare.invite.relative.mobile' => 'Relative\'s mobile (optional)',
  'homecare.invite.price' => 'Price per clean',
  'homecare.invite.payment' => 'Payment',
  'homecare.invite.payment.will.pay.today' => 'Will pay today',
  'homecare.invite.payment.have.paid.cash' => 'Has paid cash',
  'homecare.invite.create' => 'Create invitation',
  'homecare.invite.status.open' => 'Waiting for the customer',
  'homecare.invite.status.confirmed' => 'Confirmed',
  'homecare.invite.status.cancelled' => 'Cancelled',
  'homecare.invite.status.expired' => 'Expired',
  'homecare.invite.link.once' => 'Send this link on WhatsApp. It is shown only now; use Send a new link to get another.',
  'homecare.invite.in.person' => 'Customer confirms on this phone',
  'homecare.invite.renew' => 'Send a new link',
  'homecare.invite.cancel' => 'Cancel invitation',
  'homecare.invite.confirm.title' => 'Confirm your address',
  'homecare.invite.confirm.question' => 'Is this your house?',
  'homecare.invite.confirm.yes' => 'Yes, this is my house',
  'homecare.invite.result.confirmed' => 'Thank you. You are all set.',
  'homecare.invite.result.already.confirmed' => 'This has already been confirmed. Thank you.',
  'homecare.invite.result.expired' => 'This link has run out. Please ask for a new one.',
  'homecare.invite.result.cancelled' => 'This link is no longer in use.',
  'homecare.invite.result.not.found' => 'This link was not found.',
  'homecare.invite.result.house.taken' => 'We could not finish this. The office will be in touch.',
  'homecare.invite.refused.name.missing' => 'Enter the first name and surname.',
  'homecare.invite.refused.mobile.invalid' => 'The mobile number does not look right.',
  'homecare.invite.refused.relative.mobile.invalid' => 'The relative\'s mobile number does not look right.',
  'homecare.invite.refused.price.not.allowed' => 'Choose a price from the list.',
  'homecare.invite.refused.payment.option.not.allowed' => 'Choose how they will pay.',
  'homecare.invite.refused.dwelling.not.found' => 'That house was not found.',
  'homecare.invite.refused.house.has.several.clients' => 'This house has more than one customer. Ask the office.',
  'homecare.invite.refused.already.invited' => 'This house already has an invitation waiting.',
  'homecare.invite.refused.already.confirmed' => 'This house already has a confirmed customer.',

  'homecare.invite.whatsapp.send' => 'Send on WhatsApp',
  'homecare.invite.whatsapp.sent' => 'Sent on WhatsApp.',
  'homecare.invite.whatsapp.failed' => 'WhatsApp did not send it.',
  'homecare.invite.whatsapp.no.link' => 'The link is only available right after it is made. Use Send a new link, then send it.',
  'homecare.invite.whatsapp.sent.at' => 'Sent on WhatsApp:',
  'whatsapp.business.cloud.api.invite.template.name' => 'Invitation template name (HomeCare). Body: {{1}} first name, {{2}} link',

  'homecare.invite.sms.send' => 'Send as a text message',
  'homecare.invite.sms.sent' => 'Sent as a text message.',
  'homecare.invite.sms.failed' => 'The text message did not send.',
  'homecare.invite.sms.sent.at' => 'Sent as a text message:',
  'homecare.invite.sms.body' => 'Hello {name}, please tap this link to confirm your address for the window cleaning: {link}',
  'sms.settings.enable' => 'Enable SMS (Twilio)',
  'sms.settings.account.sid' => 'Twilio Account SID',
  'sms.settings.auth.token' => 'Twilio Auth Token',
  'sms.settings.from' => 'Send from (a Twilio number, or a sender name where allowed)',

  'homecare.invite.relative.question' => 'Is this your house? May we also send copies of your invoices to {name}?',
  'homecare.invite.relative.yes' => 'Yes, this is my house, and copy my relative',
  'homecare.invite.relative.no' => 'Yes, this is my house, but only me',

  'homecare.invite.relative.pending' => 'relative - copies only if the customer agrees',
  'homecare.invite.relative.shared' => 'the customer agreed to copies',
  'homecare.invite.relative.not.shared' => 'the customer chose no copies',

  'homecare.invite.invoice.open' => 'Open the first invoice',
  'homecare.invite.invoice.missing' => 'No invoice has been made for this customer yet.',
  'homecare.invite.invoice.raise' => 'Make the first invoice',
  'homecare.invite.invoice.raised' => 'The first invoice was made.',
  'homecare.invite.invoice.not.raised' => 'The invoice could not be made. Check the default invoice group, tax rate and unit.',

  'homecare.invite.nav' => 'Invite a customer',

  'homecare.invite.invoice.send' => 'Send the invoice on WhatsApp',
  'homecare.invite.invoice.send.with.copy' => 'Send the invoice on WhatsApp, with a copy to the relative',
  'homecare.invite.invoice.send.customer' => 'The invoice was sent on WhatsApp.',
  'homecare.invite.invoice.send.both' => 'The invoice was sent on WhatsApp, with a copy to the relative.',
  'homecare.invite.invoice.send.failed' => 'WhatsApp did not send it.',
  'homecare.invite.invoice.sent.at' => 'Invoice sent on WhatsApp:',
  'homecare.invite.invoice.copy.sent.at' => 'Copy sent to the relative:',
  'whatsapp.business.cloud.api.invoice.template.name' => 'Invoice template name (HomeCare). Body: {{1}} first name, {{2}} link',
  'whatsapp.business.cloud.api.invoice.copy.template.name' => 'Relative copy template name (HomeCare). Body: {{1}} relative, {{2}} customer first name, {{3}} link',
  'security' => 'Security',
  'security.locales.title' => 'Languages in the web address',
  'security.locales.description' => 'A crawler that follows the language dropdown reaches every page once for each language, and every visit is logged. These two switches limit that. Both are off until you choose.',
  'security.locale.links.nofollow' => 'Tell crawlers not to follow the language links (rel="nofollow")',
  'security.restrict.locales' => 'Serve only the ticked languages (English is always served)',
  'security.enabled.locales' => 'Languages served',
  'security.enabled.locales.description' => 'Used only when the switch above is Yes. With nothing ticked, every language is served.',
  'peppol.readiness' => 'Peppol readiness',
  'peppol.readiness.intro' => 'What the Peppol document of this invoice needs. Each missing item links to where it is entered.',
  'peppol.readiness.ok' => 'Ready: the invoice has everything the Peppol document needs.',
  'peppol.readiness.problems' => 'Not ready: {count} item(s) are missing.',
  'peppol.readiness.fix' => 'Fix',
  'peppol.readiness.client' => 'The invoice has a client',
  'peppol.readiness.currency' => 'Peppol document currency is set (Settings, Peppol)',
  'peppol.readiness.postal.address' => 'The client has a postal address',
  'peppol.readiness.client.peppol' => 'The client has Peppol details',
  'peppol.readiness.delivery.location' => 'The invoice has a delivery location with a global location number',
  'peppol.readiness.buyer.reference' => 'A buyer reference: the invoice contact person or the client\'s Peppol buyer reference',
  'peppol.readiness.note' => 'The invoice has a note',
  'peppol.readiness.po.number' => 'A purchase order number: on the sales order, or on the invoice when it has none',
  'peppol.readiness.items' => 'The invoice has items',
  'peppol.readiness.allowance.tax' => 'Document allowance or charge has a tax rate with a Peppol tax category code and a percent',
  'peppol.readiness.item' => 'Item has what Peppol needs',
  'peppol.readiness.item.product' => 'Item is linked to a product',
  'peppol.readiness.item.unit' => 'Item\'s product has a Peppol unit',
  'peppol.readiness.item.classification' => 'Item\'s product has an item classification (code and list)',
  'peppol.readiness.item.tax' => 'Item\'s tax rate has a Peppol tax category code and a percent',
  'peppol.readiness.item.po' => 'Item\'s sales order item has its purchase order item and line numbers',
  'home.schematron.status' => 'Peppol Schematron status ➡️',
  'menu.schematron.status' => 'Peppol Schematron Status',
  'schematron.status.title' => 'Peppol Schematron Status',
  'schematron.status.intro' => 'The Peppol BIS Billing 3.0 rules an invoice is checked against before it is sent (when pre-send validation is switched on in the Peppol settings), and the latest release Peppol has published.',
  'schematron.status.rules' => 'Validation rules (Schematron)',
  'schematron.status.rules.intro' => 'The Peppol BIS Billing 3.0 rules an invoice is checked against before it is sent, when pre-send validation is switched on. Updated from the official OpenPeppol release.',
  'schematron.status.unrecorded' => 'Rules version not recorded.',
  'schematron.status.release.line' => 'Release {release}, last updated {date}',
  'schematron.status.newer' => 'Is a newer release available?',
  'schematron.status.current' => 'Up to date',
  'schematron.status.behind' => 'A newer release is available',
  'schematron.status.unknown' => 'Could not be checked',
  'schematron.status.source' => 'Source',
  'schematron.status.release' => 'Release',
  'schematron.status.date' => 'Date',
  'schematron.status.installed' => 'Installed in this application',
  'schematron.status.published' => 'Latest published by Peppol (GitHub)',
  'schematron.status.checked' => 'Checked against GitHub on {date}.',
  'schematron.status.not.checked'
    => 'No release information is available. An administrator can run:'
    . ' php yii peppol/schematron-refresh --force',
  'menu.php.status' => 'PHP Status',
  'home.php.status' => 'PHP status ➡️',
  'php.status.title' => 'PHP Status',
  'php.status.intro' => 'The PHP this application runs on, whether that PHP still receives fixes, and the PHP extensions the application needs.',
  'php.status.verdict.current' => 'Up to date',
  'php.status.verdict.current.help' => 'This PHP is supported and is the newest release of its branch.',
  'php.status.verdict.patch' => 'A newer release is available',
  'php.status.verdict.patch.help' => 'A newer release of this PHP branch has been published. Update to it: it carries fixes, often for security.',
  'php.status.verdict.security-only' => 'Security fixes only',
  'php.status.verdict.security-only.help' => 'This PHP branch only receives security fixes now. Plan the move to a newer branch.',
  'php.status.verdict.end-of-life' => 'End of life',
  'php.status.verdict.end-of-life.help' => 'This PHP branch no longer receives any fixes, not even for security. Update PHP now.',
  'php.status.verdict.below-minimum' => 'Too old for this application',
  'php.status.verdict.below-minimum.help' => 'This application needs a newer PHP than the one installed. Update PHP before using it.',
  'php.status.verdict.unknown' => 'Could not be checked',
  'php.status.verdict.unknown.help' => 'php.net has not been asked yet, or could not be reached, so only the minimum version is checked.',
  'php.status.installed' => 'Installed PHP',
  'php.status.required' => 'Required by this application',
  'php.status.latest.patch' => 'Newest release of this branch',
  'php.status.newest.branch' => 'Newest PHP branch',
  'php.status.active.end' => 'Bug fixes until',
  'php.status.security.end' => 'Security fixes until',
  'php.status.checked' => 'Checked against php.net on {date}. The answer is kept for a day.',
  'php.status.not.checked' => 'php.net has not been asked yet. An administrator opening this page, or the console command php/check --refresh, asks it.',
  'php.status.extensions' => 'PHP extensions',
  'php.status.extension' => 'Extension',
  'php.status.extension.state' => 'State',
  'php.status.extension.loaded' => 'Loaded',
  'php.status.extension.missing' => 'Missing: required',
  'php.status.extension.optional' => 'Not loaded (optional, for developers)',
  'php.status.guide' => 'How to update PHP: Settings > System Updates, or docs/PHP_UPDATE_GUIDE.md.',
  'php.banner.extensions' => 'A PHP extension this application needs is not loaded. See the PHP status page.',
  'php.banner.below-minimum' => 'The installed PHP is too old for this application. See the PHP status page.',
  'php.banner.end-of-life' => 'The installed PHP no longer receives any fixes. Update PHP: see the PHP status page.',
  'php.banner.patch' => 'A newer release of the installed PHP is available. See the PHP status page.',
  'php.banner.link' => 'PHP status',
];
