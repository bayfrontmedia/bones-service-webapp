# Web app service: Filters

The following [filters](https://github.com/bayfrontmedia/bones/blob/master/docs/services/filters.md) are added by this
service:

- `webapp.response.body`: Filters the response sent with the [respond](controllers.md#respond) method.
- `webapp.response.data`: Filters the data array sent to the Veil file with the [respond](controllers.md#respond)
  method.

## Filter subscribers

| Subscription (method)                   | Filter                 | Priority |
|-----------------------------------------|------------------------|----------|
| [addLocaleToRoutes](#addlocaletoroutes) | `router.route_prefix`  | 10       |
| [addTagRoute](#addtagroute)             | `webapp.response.body` | 10       |
| [addTagSay](#addtagsay)                 | `webapp.response.body` | 10       |
| [setWebAppData](#setwebappdata)         | `webapp.response.data` | 99       |

## addLocaleToRoutes

**Description:**

Add locale to route prefix if enabled.

The locale is added when the `webapp.locale.enabled` and `webapp.locale.routes.redirect` [config values](setup.md#configuration)
are `true`. A valid locale in the URL request path takes precedence over the locale cookie.

**Parameters:**

- `$prefix` (string)

**Returns:**

- (string)

## addTagRoute

**Description:**

Add support for the `@route:` template tag which returns the URL of any named route.

The route name may contain word characters, with periods only between them.
If the named route does not exist, the tag is replaced with the route name.

**Parameters:**

- `$body` (string)

**Returns:**

- (string)

## addTagSay

**Description:**

Add support for the `@say:` template tag which returns the translation of a given string.

The string may contain word characters, with periods only between them.
If no string translation exists, the tag is replaced with the string.

**Parameters:**

- `$body` (string)

**Returns:**

- (string)

## setWebAppData

**Description:**

Set web app data for use in Veil templates.

- `webapp.locale.current`
- `webapp.locale.valid`
- `webapp.public`: `webapp.public` config array

**Parameters:**

- `$data` (array)

**Returns:**

- (array)