# YSE Trim Address Formatters

## Introduction

This module adds two formatters for address fields. They leave out the parts of
an address that local readers do not need.

**Trim by Postcode** is for a campus or another small area, where space is
short and the street is enough:

- An address in the home country with one of the chosen postcodes shows only
  its first address line, such as *100 Main St*.
- Other addresses are shown in full, because the same street name may exist in
  the next town. The country is left out if it is the home country.

**Trim Homecountry off of Addresses** shows addresses in full, without the
country if it is one of the home countries.

Both formatters:

- show the address lines, city, state and postcode, but not names, the
  organization or the third address line
- change the first letter of each word in the first address line and the city
  to a capital, so *100 main st* becomes *100 Main St*

With *Trim by Postcode*, an address with a chosen postcode but no first address
line shows nothing.

## Requirements

- Drupal 11.5 or later
- PHP 8.3 or later
- [Address](https://www.drupal.org/project/address) 2

Sites on Drupal 10 should stay on version 1.4.

## Installation

Install as you would any custom Drupal module. If this repository is listed in
your project's `composer.json`:

```bash
composer require slattery/yse_address_formatter:^3.0
drush pm:install yse_address_formatter
```

### Updating from version 1

Existing displays keep the old home country and postcodes, which are now the
default settings. The output changes in these ways:

- Addresses in countries such as France, Brazil and China no longer crash the
  page.
- *Trim by Postcode* also trims ZIP+4 codes, such as 06511-1234. It no longer
  trims addresses in other countries that have the same postcode.
- Only the first letter of each word is changed. *2nd* and *IBM* used to become
  *2Nd* and *Ibm*. Text entered in capitals now stays in capitals.
- Missing parts no longer leave extra commas.

If your theme overrides one of the templates, compare it with the new version.
Copies of the old templates keep working, but have the old capitals and commas.
The variable `locality` is now always text, so `locality.code` no longer works.

## Configuration

On the *Manage display* page, choose one of the formatters for an address
field. Click the gear icon to change its settings:

| Formatter | Setting | Default |
|---|---|---|
| Trim by Postcode | Home country | United States |
| Trim by Postcode | Postcodes | 06510, 06511, 06515, 06519 |
| Trim Homecountry off of Addresses | Home countries | United States |

With the core Help module installed, see also
`/admin/help/topic/yse_address_formatter.trim`.

To change the HTML, override `address-trim-by-postcode.html.twig` or
`address-trim-by-homecountry.html.twig` in your theme.

## Maintainers

- [slattery](https://github.com/slattery)
