Hostinger 403 fix for the existing wijha.codeyla.com subdomain

Upload these two files into /public_html/wijha/:
  .htaccess
  index.php

Before uploading, save a copy of the current /public_html/wijha/.htaccess.
Overwrite that file with the included .htaccess and add the included index.php.

Do not replace or move /public_html/wijha/public/.htaccess or public/index.php.
The subdomain can remain mapped to /public_html/wijha; these files route public
requests and assets through the Laravel public directory while blocking access
to Laravel source folders and environment/configuration files.
