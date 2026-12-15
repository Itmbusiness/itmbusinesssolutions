# ITM service launch operations

## 1. Publish the offer

The migrations add the public registration-only and existing-company offers to the flagship catalogue. Review the scope and prices in **Admin → Packages** before traffic is sent to the launch pages. Registration is US$150, the flagship is US$1,450 in year one and US$1,260 at renewal, and the annual-only offer is US$1,260. A one-time package displays no annual renewal amount. The launch scope assumes a small non-VAT company with no staff, an appointed secretary and a registered address. Confirm statutory disbursements and applicable VAT before issuing a written quote.

## 2. Issue the quote and activate the company

1. Ask the client to verify their account email. In **Admin → Leads** open their enquiry. Enter the itemised scope, initial total, annual renewal if applicable and validity date. The client receives an email and can review or accept the latest version in their workspace. Issuing a revision supersedes the previous open version. An accepted version stays on record. Use a new enquiry for a new proposal after acceptance.
2. In **Admin → Compliance**, add the company under the verified client's email. Activate the package once its written quote has been accepted. Enter the original enquiry reference to use the online acceptance and prices. If the client accepted offline, record the agreed prices and retain the written acceptance through ITM's existing document-handling process.
3. Enter each obligation and reporting period with its confirmed due date and any earlier records deadline. Amend dates as needed and enter the filed date and client-safe reference when filing is complete. Clients see only their own active companies. Independent consultant accounts cannot access these engagements.

## 3. Operate reminders and renewals

The Laravel scheduler runs `compliance:send-reminders` daily at **08:00 Africa/Harare**. The command checks the verified recipient and active engagement, reminds clients about deadlines in the next seven days, and gives up to 30 days' notice of a renewal. It records each sent notice per date and skips completed filings. Review the command output and application logs when a mail delivery attempt fails. A renewal notice is a reminder for staff and client to confirm the next term. Record an updated date once that term is agreed.

Production needs the existing Laravel scheduler cron, queue worker and transactional mail configured. Follow [the deployment runbook](deployment-cpanel.md) for the target paths and backup procedure. Use the targeted migrations. A full content reseed is unnecessary.

## 4. Open consultation booking

The public booking page starts with a free 15-minute introductory call, a US$35 30-minute consultation and a US$70 60-minute planning session. Prices and descriptions are editable in **Admin → Consultations**. Add real times there to make them bookable. Times are entered and displayed in Zimbabwe time. The calendar accepts one start on each hour because sessions can last up to 60 minutes.

A request holds its time and saves the advertised price. Set the location or meeting instructions when confirming. Cancelling a future request releases its time. For a paid session, confirm the payment arrangements through ITM's existing channels. These releases use staff confirmation. Merchant checkout and external calendar synchronisation require separate integration and configuration.
