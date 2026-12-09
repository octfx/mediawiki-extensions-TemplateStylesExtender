# TemplateStylesExtender

Widens the CSS that [Extension:TemplateStyles](https://www.mediawiki.org/wiki/Extension:TemplateStyles)
accepts on a wiki.

**Writing CSS on a wiki that has this installed?**
See [docs/css-support.md](docs/css-support.md) for what you can now write.

## Requirements

- MediaWiki 1.43.9 or later
- Extension:TemplateStyles

## Installation

Download the zip file from the [latest release](https://github.com/octfx/mediawiki-extensions-TemplateStylesExtender/releases/latest) page.

Extract the folder to `extensions/TemplateStylesExtender`, then add to `LocalSettings.php`:
```php
wfLoadExtension( 'TemplateStyles' );
wfLoadExtension( 'TemplateStylesExtender' );
```

## Configuration

TemplateStyles still controls scoping. By default, it scopes selectors to `.mw-parser-output`.
It also checks URLs against `$wgTemplateStylesAllowedUrls` unless you opt out for custom properties.

| Configuration | Description | Default |
| - | - | - |
| `$wgTemplateStylesExtenderCustomPropertiesDeclaration` | Allow CSS custom properties (`--*`) to be declared. | `true` |
| `$wgTemplateStylesExtenderExtendCustomPropertiesValues` | Allow `var()` in properties whose own grammar has no slot for it. | `true` |
| `$wgTemplateStylesExtenderRequireFontFamilyPrefix` | Require `@font-face` family names to start with `TemplateStyles`. TemplateStyles enforces this itself; installing this extension lifts it until you set this to `true`. `@font-face` is not scoped to `.mw-parser-output`, so a family declared on a TemplateStyles page applies to the whole rendered page, including skin chrome. | `false` |
| `$wgTemplateStylesExtenderAllowExternalResourcesInCustomProperties` | Allow `url()`, `image-set()` and the other external-resource functions inside custom property (`--*`) values. Those URLs are then no longer checked against `$wgTemplateStylesAllowedUrls`; enable it only where an enforced Content-Security-Policy restricts these fetches to trusted hosts. | `false` |

`$wgTemplateStylesDisallowedProperties` and `$wgTemplateStylesDisallowedAtRules` still apply,
including to the properties this extension adds, so either list can narrow the grammar back
per property or per at-rule.

Nothing here narrows it wholesale; removing the extension is that lever. It needs no database
change, and neither does turning a setting off: pages already rendered keep their CSS until
they are re-parsed, and a stylesheet page that used the widened CSS still renders with the
refused rules dropped. It cannot be saved again until they are removed.

## Upgrade from 3.1 or earlier

TemplateStyles now ignores `wrapclass` and uses its normal scoping. If you enabled unscoping:

1. Remove `$wgTemplateStylesExtenderEnableUnscopingSupport` and
   `$wgTemplateStylesExtenderUnscopingPermission` from `LocalSettings.php`.
2. Remove `wrapclass` from affected tags when you next edit them.
3. Move CSS that needs to reach outside page content to `MediaWiki:Common.css` or your skin's
   site stylesheet.
4. Change `$wgRenderHashAppend` to invalidate cached parser output and site notices.
5. Purge any separate page caches.

## Contributing

Issues and pull requests go to
[the repository](https://github.com/octfx/mediawiki-extensions-TemplateStylesExtender).

## License

GPL-2.0-or-later. See [COPYING](COPYING).
