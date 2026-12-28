# Run text to SQL: loading a run document into HomeCare

`php yii homecare/run-to-sql` reads the text of a run document and prints the
SQL that creates its streets and dwellings. The command itself **never writes
a file**: the text goes in on standard input and the SQL is printed on screen.
Keep it that way. Paste the text rather than reading it from a file. If you do
use a file (`< run.txt`), it stays on the machine until you delete it, so keep
it outside the repository and remove it afterwards.

All street names, postcodes, tags and notes below are invented examples.

## The model: file, area, run, street

| In the document | In the application | Example |
|-----------------|--------------------|---------|
| The whole file (one day's work) | Category primary (the **area**) | `Sample Day` |
| The postcode sector of a street | Category secondary (the **run**) | `ZZ1 2` |
| A street | Family | `Sample Way` |
| A house number | Dwelling | `14` |

- One file is one area, and one area is one scheduled day.
- A run is named after the postcode sector of its streets (`ZZ1 2` from
  `ZZ1 2AA`). Run names are **not** unique: two areas can both have a run
  called `ZZ1 2`.
- A street can exist once per area, with its own dwellings, so the same street
  can be cleaned on two different days.
- A street with no postcode is placed between the streets around it in the
  file: it takes the sector of the street before it, or of the street after it
  when it is the first.

## The steps

**Before you start:** Settings, HomeCare, must have *auto invoicing* enabled
(`homecare_auto_invoice_enabled` set to `1`). Without it the street list has no
**Generate dwellings** button and the action refuses the request (step 7).

1. **Update** the install that will run the command (`git pull`, then
   `composer install --no-dev --prefer-dist --optimize-autoloader
   --no-interaction`, then `php yii cache/clear`).
2. **Copy the text** of the run document (select all, copy). Do not save it to
   a file in the repository.
3. **Run the command** (see the examples below) and paste the text when it is
   waiting for input. On Linux press `Ctrl-D` to finish; on Windows PowerShell
   pipe the clipboard instead: `Get-Clipboard -Raw | php yii ...`. The
   examples show the pasted form first; the `< run.txt` form is only for a file
   you keep outside the repository.
4. **Read the warnings** printed on standard error (a count that does not
   match, one street name under two sectors, a street with no houses).
5. **Read the SQL** before running it. Check the street names, the area name
   and that no person's name remains in the notes.
6. **Run STEP 1** in `mysql`. It creates the area and runs if they are not
   there, creates the streets with their house numbers (the comma list), and
   marks contracted streets. Nothing is deleted.
7. **In the application**, open the street list, tick the listed streets and
   choose **Generate**, then **Generate dwellings**.
8. **Run STEP 2** in `mysql`. It adds the notes, switches off cancelled or
   "do not clean" houses, and marks the houses of contracted streets.
9. **Check the counts.** The query at the end of STEP 2 counts **every**
   dwelling in the database, so it only matches the run text on an empty one.
   Use this one, limited to the area, instead:

   ```sql
   SELECT COUNT(*) dwellings, SUM(d.contracted) contracted,
          SUM(d.active = 0) inactive
   FROM dwelling d
   JOIN family f ON f.id = d.family_id
   JOIN category_primary cp ON cp.id = f.category_primary_id
   WHERE cp.name = 'Sample Day';
   ```

   Compare it with the run text: the houses listed, the houses in contracted
   streets, and the cancelled houses.

Running a step again is safe: a house number already in the comma list is not
added twice, and a note already on a dwelling is not repeated.

## The command

Pasted input (type the command, press Enter, paste the text, then `Ctrl-D`):

```
php yii homecare/run-to-sql --sector-area="Sample Day" \
    --tags="TAGA,TAGB" --contracted-tags="TAGB" \
    --alias="SAMPLE WY=Sample Way" --redact="Pat,Alex"
```

Or from a file kept outside the repository, which you then delete:

```
php yii homecare/run-to-sql --sector-area="Sample Day" ... < ~/run.txt
```

### Switches

| Switch | Required | What it does |
|--------|----------|--------------|
| `--sector-area` | **Yes** | The name of the area (the file, one day). It is created if missing, spelled as typed. An existing area is found by the database's collation: on the default `utf8mb4_unicode_ci` setup `Sample Day` and `sample day` are the **same** area, so the second reuses the first and adds to its streets. To keep two areas apart, name them differently by more than case. Every SQL match is limited to this area, so other days are never touched. |
| `--tags` | No | Comma list of words a street heading may end with, for example a code for who cleans it. A tag is not part of the street name. Type it in any case, but it must be in capitals in the document (see rule 3 below). Defaults to the setting below. |
| `--contracted-tags` | No | Comma list of tags that mark a street as **contracted**: a street (and so every house on it) that is being cleaned on this day's run but **belongs to another company**. The street and its houses are loaded as normal and are then marked Contracted, so you can tell them from your own. These tags count as heading tags as well. |
| `--alias` | No | A **correction list for street names**. See "In plain words" below. Written as `as written=real name` pairs, comma separated. The left side is matched without regard to case. |
| `--redact` | No | A **list of words to blank out of the notes**, such as a person's first name. See "In plain words" below. Whole words only, any case. |
| `--run` | No | One run name for every new street, instead of the postcode sector. |
| `--run-for` | No | `sector or district:run` pairs, for example `ZZ1 2:North,ZZ2:South`. A sector beats a district, and either beats `--run`. |

### In plain words

**`--alias`: "when the document says this, I mean that".** People type street
names short, in capitals, or misspelt, and the tool copies the name exactly as
written. If the document says `SAMPLE WY` but the street is really `Sample Way`,
the street would be created as `Sample Wy`, and later runs or the Generate
steps would not find it. An alias tells the tool the real name before it writes
any SQL: `--alias="SAMPLE WY=Sample Way"`. Left of the `=` is what the document
says, right of it is the name you want in the database. Only list the streets
that are wrong; correct ones need nothing.

**`--contracted-tags`: "this street is cleaned today, but it is not ours".**
Some streets in a day's run belong to another company, and the document marks
them with a code at the end of the heading (a tag). Naming that code here makes
the tool mark the street, and all its houses, as **Contracted**. They stay in
the day's run so the work is planned, but you can tell them apart from your own
customers. `--tags` lists any other codes that may end a heading and are simply
ignored for naming.

**`--redact`: "never store this word".** Notes sometimes name a person ("ask
Pat, she is in"). Notes are stored and shown to cleaners, so the names of
people should not go into the database. Every word listed in `--redact` is
removed from every note before the SQL is written: `--redact="Pat,Alex"` turns
"ask Pat, she is in" into "ask , she is in" (spaces are tidied, the leftover comma is not). It
matches whole words in any case, so `Pat` does not touch `Patio`. Read the
notes in the SQL afterwards, because only the words you list are removed, and a
name you missed will still be there.

Quote any value that holds a space. Separate pairs and words with commas.
Spaces around the commas are fine.

**Which run does a street get?** `--run-for` (sector, then district), then
`--run`, then the street's own postcode sector.

**Tags can also be kept as settings** (Settings, HomeCare, "Run import heading
tags"). The switches `--tags` and `--contracted-tags` win when given, otherwise
the settings are used. The same two settings drive the web import.

### Reading the output

- **Standard output** is the SQL: STEP 1 (streets), a pause where you use the
  application, then STEP 2 (notes and flags).
- **Standard error** holds the warnings, so you can send the SQL to a viewer
  without them if you wish.

## The required format of the text

The reader copes with a document as people keep it, not a tidy format, but it
relies on these rules.

1. **The first non-blank line is the title.** It is not used for anything but
   the report.
2. **A street heading** is a line that does not start with a digit and is in
   **capitals**. It must also say it is a street, by having at least one of:
   - a **postcode** (`ZZ1 2AA`), after which the rest of the line is ignored;
   - a **house count in brackets**, `(12)`, which is checked against the
     houses found and warned about if they differ;
   - the word `CONTINUES`;
   - a **street word** (ROAD, STREET, AVENUE, CLOSE, WAY, RISE, GARDENS, ...);
   - or a short name (two words at most) that **ends in a heading tag**.

   A heading in mixed case is accepted only when a postcode follows it.
3. **A tag** counts only as the **last word** of the heading (it may be followed
   by `CONTINUES`). **Case:** what you type after `--tags` or
   `--contracted-tags` can be in any case (`taga`, `TaGa` and `TAGA` are the
   same), because it is turned to capitals. The tag **in the document must be
   in capitals** (`TAGA`). A tag written `Taga` or `taga` is not recognised: the
   street is not marked contracted, and the tag stays in the street's name. If
   your document mixes cases, correct the tags in the text before pasting it. Anything from the word `CARD` or `CARDS` onwards is
   instruction text and is cut.
4. **A house line** starts with the house number, one to four digits and an
   optional letter, then the note: `14 gate sticks`, `14A`, `7 fronts only`.
   Two special forms are read as a house with that note: `CANCELLED 12` and
   `DO NOT CLEAN 12`.
5. **A street can come back** later in the file, or as `NAME CONTINUES`. The
   houses join the first stretch of that street, and a house number given
   twice is kept once with its notes joined.
6. **Cancelled houses.** A house whose note contains *cancel* or *do not
   clean* is switched off (`active = 0`) in STEP 2.
7. **Blank lines and rules** (a line of only dots, dashes or similar) are
   ignored, and non-breaking and other invisible spaces are treated as blanks.
8. **Lines before the first street** are instructions and are not houses.
9. **A street with no houses** is left out (add shops or one-off jobs by hand).

### A worked example

Text pasted in (all invented):

```
SAMPLE DAY RUN 2027

ORCHARD CLOSE ZZ1 2AA (3) TAGA
2 gate sticks
4 CANCELLED
6 fronts only

MEADOW RISE TAGB
1
3 new owners, ask first

SAMPLE WY ZZ1 3BB
9
11 leave in June
```

Command:

```
php yii homecare/run-to-sql --sector-area="Sample Day" \
    --tags="TAGA" --contracted-tags="TAGB" \
    --alias="SAMPLE WY=Sample Way"
```

(paste the text above, then press `Ctrl-D`)

What it does:

- `Orchard Close` gets run `ZZ1 2`, houses 2, 4 and 6; the count `(3)` matches
  so there is no warning; house 4 is switched off in STEP 2.
- `Meadow Rise` has no postcode, so it takes `ZZ1 2` from the street before
  it. It is **contracted** because `TAGB` is a contracted tag, so houses 1 and
  3 are marked contracted in STEP 2.
- `SAMPLE WY` becomes `Sample Way` by the alias, in run `ZZ1 3`, houses 9
  and 11.

## Before you run the SQL

- It creates the area under the name you typed, and runs that do not exist.
- STEP 1 only adds missing house numbers to a street already in this area. It
  never removes one.
- Do the steps in order. STEP 2 finds no dwellings until the generator has
  made them.
- A street already in **another** area is not changed: this area gets its own
  copy.

## Data protection

Real run documents hold customers' addresses and notes. Do not save them, or the
SQL made from them, in the repository or in any folder that is committed. Tests
and examples use invented data only. Use `--redact` for first names in notes.
