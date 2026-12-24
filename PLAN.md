# PLAN: Drupal 11 / PHP 8.4 upgrade for `yse_address_formatter`

> Generated 2026-12-24 from the scans in the workspace's `INPROGRESS/scans/yse_address_formatter/` (phpstan level 2 + deprecations, phpcs Drupal/DrupalPractice/PHPCompatibility, rector dry-run, PHP 8.4 lint, Composer resolution and a Kernel install/uninstall smoke test on Drupal 11.5.1; 10.6.24 results are kept for reference only). **Target: Drupal `^11.5` only, released as `v3.0.0`.** This file is a plan only. No code was changed. Overall programme: `INPROGRESS/D11 UPGRADE TRACKER.md`.

## 1. Summary

- **What it does:** Provides trimmed formatter for address field.
- **Size:** ~585 lines of PHP (excluding tests) → **M**
- **Risk:** Medium
- **Execution wave:** Wave 2 (small, core-only)

## 2. Current state

| Item | Value |
|---|---|
| `core_version_requirement` | `^8 || ^9 || ^10` |
| info.yml `version:` | `v1.4.3` (becomes `v3.0.0`) |
| Latest git tag | `v1.4.3` |
| composer.json `require` | `{}` |
| info.yml dependencies | `address:address` |
| Composer resolve on D11.5 | resolves |
| Composer resolve on D10.6 (reference only) | resolves |
| Install smoke `yse_address_formatter` D11.5 / D10.6 (reference) | **pass** / pass |
| Uncommitted in working tree | none (ignoring `.DS_Store`) |

## 3. Target

- `core_version_requirement: ^11.5`
- PHP 8.3 and 8.4: no deprecations under `php -l` / PHPCompatibility `testVersion 8.3-`
- phpstan level 2 with deprecation rules: **0 errors** (other than justified ignores)
- phpcs `Drupal,DrupalPractice`: **0 errors**; remaining warnings listed and justified
- info.yml `version: v3.0.0`; released as tag `v3.0.0`
- Installs and uninstalls cleanly on D11.5; existing tests pass
- Drupal 10 is **out of scope**: no `DeprecationHelper` BC wrappers; call the D11 APIs directly
- Hooks may stay procedural; converting to `#[Hook]` classes is optional and not required for 3.0.0

## 4. Blockers

- None found. All dependencies resolve on D11.5, and the module installs on it.

## 5. Required changes

### 5.1 `info.yml` and `composer.json`

- [ ] `core_version_requirement: ^11.5`
- [ ] `version: v3.0.0` (set by hand; replaces the tagbump step)
- [ ] composer.json `require`: `"drupal/core": "^11.5"`; `"drupal/address": "^2"  (resolved 2.0.6)`; `"php": ">=8.3"`
- [ ] composer.json currently has an empty `require`, so add the entries above (the type stays `drupal-custom-module`).

### 5.2 Deprecations (Drupal core / contrib)

phpstan reports no deprecated API usage.

### 5.3 PHP 8.4

No PHP 8.4 deprecations found by `php -l` (8.4.29), phpstan or PHPCompatibility.

### 5.4 Repo-specific fixes (manual)

- [ ] No deprecations. Two `LICENSE` files (`LICENSE` and `LICENSE.txt`); keep one. phpcs 16 errors (long-array syntax, unused uses).

### 5.5 Other phpstan findings

Total **2** at level 2: 0 deprecation, 0 PHP 8.4, 0 unknown class/function or wrong arg count, 0 type-narrowing (undefined method/property on an interface, possibly undefined variable), 2 DI style (`\Drupal` in classes, `new static`), 0 other.

- [ ] Fix type-narrowing findings with `instanceof` guards or `@var` tags; don't widen signatures.
- [ ] DI-style findings (`\Drupal` calls in classes, `new static()`): inject services where cheap, otherwise accept and list in `phpstan.neon` ignoreErrors with a reason.

### 5.6 Coding standards (phpcs)

**16 errors, 6 warnings**; phpcbf can fix **16** automatically. Top sniffs:

| Count | Sniff |
|---:|---|
| 5 | `Drupal.Files.TxtFileLineLength.TooLong` |
| 4 | `Drupal.Commenting.InlineComment.NotCapital` |
| 4 | `Drupal.Commenting.InlineComment.InvalidEndChar` |
| 2 | `SlevomatCodingStandard.Namespaces.UnusedUses.UnusedUse` |
| 2 | `Generic.Arrays.DisallowLongArraySyntax.Found` |
| 2 | `Drupal.Commenting.InlineComment.NoSpaceBefore` |
| 1 | `Squiz.WhiteSpace.FunctionSpacing.After` |
| 1 | `Drupal.InfoFiles.AutoAddedKeys.Version` |
| 1 | `Drupal.Files.EndFileNewline.NoneFound` |

- [ ] Run `phpcbf` first, then fix the rest by hand.
- [ ] `Drupal.InfoFiles.AutoAddedKeys.Version` (if reported) is an **accepted exception**: the `version:` key is kept on purpose (`v3.0.0` now; `tagbump.sh` uses it for later patch releases).
- [ ] `Drupal.Files.TxtFileLineLength` hits in `.md` files are low priority; wrap README/docs at 80 chars when convenient.

### 5.7 Rector (dry run)

No changes proposed.

## 6. Verification

Run from the harness root (`~/d11-harness`); the shared configs live in the workspace's `INPROGRESS/qa/`.

```bash
/workspace/INPROGRESS/qa/scan.sh yse_address_formatter     # re-runs lint, phpstan, phpcs, rector into INPROGRESS/scans/yse_address_formatter/
/opt/qa/stan/vendor/bin/phpstan analyse -c /workspace/INPROGRESS/qa/phpstan.neon --autoload-file vendor/autoload.php web/modules/custom/yse_address_formatter
/opt/qa/coder/vendor/bin/phpcs --standard=/workspace/INPROGRESS/qa/phpcs.xml /workspace/yse_address_formatter
SMOKE_MODULES=yse_address_formatter vendor/bin/phpunit -c phpunit.xml web/modules/smoke_harness/tests
```

- [ ] phpstan: 0 errors; phpcs: 0 errors; `php -l` clean on 8.4
- [ ] Composer resolves `slattery/yse_address_formatter:dev-d11` in the D11 harness
- [ ] Smoke install/uninstall passes on D11.5
- [ ] Manual check: Assign the trimmed address formatter to an address field and confirm output.

Harness caveat: the container's SQLite is 3.40.1, below D11's 3.45 minimum, so the D11 harness has a **harness-only** patch to `SQLITE_MINIMUM_VERSION`. Do the final manual check on a real D11 site (MySQL/MariaDB).

## 7. Release

1. Do the code changes above on this `d11` branch (this PLAN.md is its first commit), including `version: v3.0.0` in info.yml.
2. From the host: `git push -u origin d11`, open a PR against `main`, review, and merge.
3. **Do not run `tagbump.sh` for this release** (it only bumps the patch number). Tag by hand on `main` after the merge: `git tag -a v3.0.0 -m "version v3.0.0: Drupal ^11.5" && git push origin v3.0.0`.
4. `tagbump.sh` resumes for later fixes (`v3.0.0` → `v3.0.1`, …). Sites still on Drupal 10 must stay on the v1.4.3 line.
