# Family list: why a header click did not sort, and the fix

January 2027 (PRs #236 and #239).

## Symptom

On `family/index`, clicking the Street Order header did not sort the list. The
rows stayed grouped by run and area and only the street order inside each
group changed.

## Cause

The list opens with this sort (`FamilyController::DEFAULT_SORT`):

```
category_primary_id,category_secondary_id,street_sort_order,id
```

The grid runs with `multiSort(true)`. Its header links change the clicked
column **in place** inside the sort already in force, so a click on Street
Order only gave `...,-street_sort_order,id`. Street order stayed the third
key, behind run and area.

Two places decide the sort, and both had to be fixed:

1. The controller reads `?sort=` and sorts the paginator.
2. The grid reads `?sort=` again from the URL and applies it to the data
   reader it renders. This second read undid any change made in the
   controller.

## The fix

### 1. Controller: `FamilyController::index`

```php
$q = $request->getQueryParams();
$asked = isset($q['sort']) ? (string) $q['sort'] : '';
$sortString = FamilySortRequest::normalise($asked, self::DEFAULT_SORT);
$sort = Sort::only(self::SORTABLE)->withOrderString($sortString);
```

### 2. The rule: `App\Invoice\Family\FamilySortRequest::normalise()`

Finds the one column a click changed and moves it to the front, the rest of
the default sort breaking ties.

| Request | Result |
|---------|--------|
| no sort, or the default | the default |
| one column changed, and not first | that column first (default direction), then the default |
| the column flipped while first | kept as asked |
| a column dropped from the default (third click) | the default again |
| an explicit single-column sort such as `?sort=-family_name` | kept as asked |
| several changes at once (hand-edited URL) | kept as asked |

So: first click sorts the whole list by that column, the second flips it, the
third returns to the default grouping.

### 3. Grid: `App\Invoice\Family\FamilySortParameterProvider`

A decorator of the grid's `UrlParameterProvider`. For the `sort` query
parameter it returns the settled sort (`$sortString`) instead of the raw URL
value, so the grid cannot undo step 2. Every other parameter comes from the
inner provider. `FamilyListWidget::sortAwareProvider()` wires it in:

```php
->urlParameterProvider($this->sortAwareProvider())
```

## Things to know

- The address bar still shows the raw click URL (for example
  `...,-street_sort_order,id`). The page is right; the URL is only what the
  header link produced.
- Street Order numbers are only meaningful inside one run. To follow a run in
  route order, pick the run in the Category Primary filter, then click Street
  Order.
- A push to a server is not enough to test this: the fix only works once the
  server has pulled it (`git pull`, `php yii cache/clear`,
  `rc-service apache2 restart`).

## Tests

- `Tests/Testo/Invoice/Family/FamilySortRequestTest.php`
- `Tests/Testo/Invoice/Family/FamilySortParameterProviderTest.php`
