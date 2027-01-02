# Emailing the day's run sheet

Every night at 02:00 the run sheet PDF of the run scheduled for that day is
emailed, using an email template for the sender, subject and body, and the
template's BCC field for the recipients.

```
php yii homecare/email-run-sheet
```

What it does:

1. Looks up the run scheduled for today in the run calendar (Copy Invoice /
   HomeCare schedule). No run today: it says so and exits normally, nothing is
   sent.
2. Builds the same PDF as the PDF button on **Family → Street order** for that
   run (every area of the run, in street order, with the route legs).
3. Sends it with the email template titled **Run sheet**. The message is
   addressed to the template's from address, and every address in the BCC field
   is a blind copy, so the recipients do not see each other.
4. Writes a marker file, so running it again the same day for the same run does
   not send a second email. If sending fails, no marker is written and the
   next run tries again. The PDF file is deleted after sending.

## 1. Create the template (once per site)

**Email templates → Add** (the invoice template form; the type it shows does not
matter here). Fill in:

- **Title**: exactly `Run sheet` (or use another title and pass `--template`).
- **From name** and **From email**: the sender. The from email must be a real
  address, and is also the address the message is sent *to*, so the sender gets
  a copy.
- **Subject** and **Body**: written as for any email. Two placeholders are
  replaced: `{run}` (the name of the run) and `{date}` (for example
  `Tuesday 5 January 2027`).
- **BCC**: the recipients, separated by commas, semicolons or new lines.
  Anything that is not an email address is ignored.

The PDF is attached by the command; the PDF template field is not used.

## 2. Try it without sending

```
php yii homecare/email-run-sheet --date=2027-01-05 --dry-run
```

`--date` is any day that has a run (default today). `--dry-run` builds the PDF in
`runtime/run-sheet-email/` and reports the path, but sends nothing and writes no
marker. Open the file, check it, then delete it: it lists real streets and
dwellings.

Then send one for real to yourself, by putting only your own address in the BCC
field first:

```
php yii homecare/email-run-sheet --date=2027-01-05
```

The answer is one line: `sent`, `no-run`, `already-sent`, `no-template`,
`no-sender`, `no-recipients` or `failed`, with the reason. `no-run` and
`already-sent` are not errors. To send the same day again, delete its file in
`runtime/run-sheet-email/` (`<date>-<run id>.sent`).

## 3. Schedule it

As in [BACKUP_CRON_JANUARY_2027.md](BACKUP_CRON_JANUARY_2027.md), run as the user
Apache runs as, in its crontab (`crontab -u apache -e`):

```
0 2 * * * cd /var/www/invoice && php yii homecare/email-run-sheet >> runtime/logs/run-sheet-email.log 2>&1
```

The time is the server's time, and "today" is the server's date. The run is read
at 02:00, so changes to the calendar or the street order after that are not in
that day's email.

## Things to know

- **Who sees what.** The PDF lists customer streets and dwellings. Everyone in
  the BCC field receives it, so keep that list to the people who need it.
- **Mail must already work.** The command uses the mailer configured in `.env`
  (the same one as the invoice emails). Test the mail settings first.
- **After deploying**, run `composer install` (it rebuilds the configuration
  merge plan the new command needs) and `php yii cache/clear`.
