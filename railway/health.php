<?php
// The health check. The entrypoint creates the file once MediaWiki itself has shown a page.
// It doesn't ask the database: Railway restarts a service that stops answering, and restarting
// MediaWiki doesn't bring a database back.
header('Content-Type: text/plain');
header('Cache-Control: no-store');
if (!is_file('/run/railway/ready')) {
    http_response_code(503);
    exit("starting\n");
}
echo "ok\n";
