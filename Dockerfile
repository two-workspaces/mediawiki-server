# The official MediaWiki image (PHP 8.3, Apache), pinned to a release of the long-term support
# branch 1.47, which gets security fixes until November 2029. The wrapper adds what Railway
# needs: the wiki is installed before the site opens and the web installer is gone; database
# updates and the job queue run by themselves; uploads live on a volume and are served only to
# those who may read them; Apache trusts Railway's edge and is sized from the plan's memory;
# and a page says what to fix instead of a crash loop.
FROM mediawiki:1.47.1

COPY railway/db.php railway/notice.php /usr/local/share/railway/
COPY railway/php.ini /usr/local/etc/php/conf.d/zz-railway.ini
COPY railway/apache.conf /etc/apache2/conf-enabled/zz-railway.conf
COPY railway/site.conf /etc/apache2/sites-available/000-default.conf
COPY railway/LocalSettings.php railway/health.php railway/wiki-icon.svg /var/www/html/
COPY --chmod=0755 railway/railway-notice railway/railway-entrypoint /usr/local/bin/

# Code belongs to root: the web server can write only its cache. ImageMagick gets limits that
# fit a small service and goes to disk above them. The interface texts are prepared for
# English. The build stops when a new version lacks something the wrapper calls.
RUN set -eux; \
	a2enmod remoteip headers >/dev/null; \
	rm -rf /var/www/html/mw-config /var/www/html/images; \
	chown root:root /var/www/html; \
	chmod 0755 /var/www/html; \
	sed -i -E 's/(name="memory" value=)"[^"]*"/\1"96MiB"/; s/(name="map" value=)"[^"]*"/\1"128MiB"/' /etc/ImageMagick-7/policy.xml; \
	sed -i 's#</policymap>#  <policy domain="resource" name="thread" value="2"/>\n</policymap>#' /etc/ImageMagick-7/policy.xml; \
	grep -q '"memory" value="96MiB"' /etc/ImageMagick-7/policy.xml; \
	cd /var/www/html; \
	for f in /usr/local/share/railway/*.php LocalSettings.php health.php; do php -l "$f"; done; \
	bash -n /usr/local/bin/railway-entrypoint; \
	for s in installPreConfigured createAndPromote update runJobs rebuildLocalisationCache invalidateUserSessions getConfiguration; do test -f "maintenance/$s.php"; done; \
	install -d -o www-data -g www-data cache cache/l10n; \
	SECRET_KEY=build DATABASE_HOST=none DATABASE_NAME=none DATABASE_USER=none setpriv --reuid=www-data --regid=www-data --init-groups php maintenance/run.php rebuildLocalisationCache --lang en; \
	ls -la cache cache/l10n; \
	apache2ctl configtest

ENTRYPOINT ["railway-entrypoint"]
CMD []
STOPSIGNAL SIGTERM
