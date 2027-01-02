# Street View links

Links to Google Street View, so a worker can see a pull point or the start of a
street before driving there. They are **links only**: no image is fetched or
stored, so there is no Google key, no billing and no copy of Google's content.
They are also general on purpose: a pull point's saved meeting point, or a
street's postcode, never a customer's own address.

## Where the links are

- **Pull points.** Beside the pull point's postcode in the run grids, an eye icon
  opens Street View at the pull point's saved GPS position (the reading taken
  from an admin's phone at the meeting point). A pull point with no saved
  position shows no eye: the postcode link beside it is all there is to offer.
- **Street order page** (Family → Street order). An eye icon beside each street
  opens Street View at the street's coordinates. A street with no coordinates
  yet gets a Google Maps search for its postcode instead, where the yellow
  person can be dragged onto the road.

Google's Street View link needs coordinates: there is no official link that takes
a postcode. Hence the command below.

## Giving streets their coordinates

Streets have a postcode but no position. Once per install:

```
php yii homecare/fill-street-coordinates --dry-run
php yii homecare/fill-street-coordinates
```

It looks each street's postcode up in postcodes.io and saves the coordinates of
the postcode on the street. It says how many streets it checked and filled, and
lists the postcodes it could not find (mistyped, or new). `--dry-run` saves
nothing. Streets that already have coordinates are skipped; `--force` redoes all
of them. Run it again after adding streets or changing postcodes.

A postcode covers a handful of houses, so the link opens near the **middle of the
postcode**, which is near the street start but not exactly at it. A street whose
postcode changes along the road has none saved and shows no coordinates.

Only postcodes are sent to postcodes.io (open UK postcode data, no key, no
account). No customer name or address is sent.

## The two postcode addresses in Settings

Settings → **Location** has two separate boxes. They are different things:

- **Post Code Finder**: a page for *people* to look a postcode up (Royal Mail
  Find a postcode by default). It is linked from the Post Code label on the
  forms.
- **Postcodes.io address**: the bulk lookup the command above *calls*. Default
  `https://api.postcodes.io/postcodes`. It must start with `https://`. Leave it as
  it is unless you run your own copy.

## Deploying

The streets table gains two columns (`latitude`, `longitude`), so each site needs
the schema sync once: `php bin/sync-schema.php` (or the manual `BUILD_DATABASE`
steps in [CHANGE_LOG_SETUP_JANUARY_2027.md](CHANGE_LOG_SETUP_JANUARY_2027.md)),
then restart Apache. An existing site also needs the new default: the settings
box shows the default until it is saved once, and the command uses the default
while none is saved, so nothing else has to be done. Then run the fill command.
