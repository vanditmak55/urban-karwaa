# Make /sitemap.xml serve sitemap.php

## IIS / Plesk Windows (web.config)

Add inside `<system.webServer><rewrite><rules>`. `.htaccess` is ignored on IIS.

```xml
<rule name="Sitemap" stopProcessing="true">
  <match url="^sitemap\.xml$" />
  <action type="Rewrite" url="sitemap.php" />
</rule>
```

## Apache (.htaccess)

```apache
RewriteEngine On
RewriteRule ^sitemap\.xml$ sitemap.php [L]
```

A broken `web.config` takes the whole site down with a 500 error. Keep the server backup ready and
check the home page immediately after uploading.
