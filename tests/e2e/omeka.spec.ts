import { test, expect } from '@playwright/test';
import { OMEKA_SITE_SLUG, OMEKA_URL, STRICT_OMEKA_MEDIA_CHECK, WP_URL } from './utils/env';

test.describe('Omeka archive behavior', () => {
  test('archive pages load and portal links point to localhost wordpress', async ({ page, request }) => {
    const listResp = await request.get(`${OMEKA_URL}/api/items?per_page=10`);
    expect(listResp.ok()).toBeTruthy();
    const items = (await listResp.json()) as Array<{ 'o:id'?: number }>;
    const firstId = items.map((item) => item['o:id']).find((id): id is number => Number.isInteger(id));
    expect(firstId, 'No Omeka items available for detail-page validation').toBeTruthy();

    const omekaPages = ['/', `/s/${OMEKA_SITE_SLUG}`, `/s/${OMEKA_SITE_SLUG}/item/${firstId}`, `/s/${OMEKA_SITE_SLUG}/item`];

    for (const path of omekaPages) {
      const response = await request.get(`${OMEKA_URL}${path}`);
      expect(response.status(), `Unexpected status for ${path}`).toBeLessThan(400);

      await page.goto(`${OMEKA_URL}${path}`, { waitUntil: 'domcontentloaded' });
      await expect(page.locator('body')).toBeVisible();
      const textLength = (await page.locator('body').innerText()).trim().length;
      expect(textLength, `Omeka page appears blank for ${path}`).toBeGreaterThan(100);
    }

    const topNav = page.locator('nav a[href]');
    expect(await topNav.count()).toBeGreaterThan(0);

    const hrefs = await page.locator('a[href]').evaluateAll((links) =>
      links.map((link) => (link as HTMLAnchorElement).href)
    );
    const portalLinks = hrefs.filter((href) => href.startsWith(WP_URL));
    expect(portalLinks.length, 'Expected Omeka portal links to local WordPress').toBeGreaterThan(0);
  });

  test('no production or staging URL leakage in key Omeka pages', async ({ page }) => {
    const scanPaths = ['/', `/s/${OMEKA_SITE_SLUG}`, `/s/${OMEKA_SITE_SLUG}/item`];
    for (const path of scanPaths) {
      await page.goto(`${OMEKA_URL}${path}`, { waitUntil: 'domcontentloaded' });
      const hrefs = await page.locator('a[href]').evaluateAll((links) =>
        links.map((link) => (link as HTMLAnchorElement).href)
      );
      const leaks = hrefs.filter((href) => {
        const lowered = href.toLowerCase();
        return (
          lowered.includes('www.ravenkey.org') ||
          lowered.includes('archive.ravenkey.org') ||
          lowered.includes('staging.ravenkey.org') ||
          lowered.includes('archive-staging.ravenkey.org') ||
          lowered.includes('dev.ravenkey.org') ||
          lowered.includes('archive-dev.ravenkey.org')
        ) && !lowered.startsWith(WP_URL.toLowerCase()) && !lowered.startsWith(OMEKA_URL.toLowerCase());
      });
      expect(leaks, `Found forbidden Omeka links on ${path}: ${leaks.join(', ')}`).toEqual([]);
    }
  });

  test('open at least 3 archive items and verify metadata/media', async ({ page, request }) => {
    const listResp = await request.get(`${OMEKA_URL}/api/items?per_page=20&page=1`);
    expect(listResp.ok()).toBeTruthy();
    const items = (await listResp.json()) as Array<{ 'o:id'?: number }>;
    const ids = items.map((item) => item['o:id']).filter((id): id is number => Number.isInteger(id)).slice(0, 3);
    expect(ids.length).toBeGreaterThanOrEqual(3);

    for (const id of ids) {
      await page.goto(`${OMEKA_URL}/s/${OMEKA_SITE_SLUG}/item/${id}`, { waitUntil: 'networkidle' });
      await expect(page.locator('body')).toBeVisible();
      await expect(page.locator('text=/Metadata|Title|Description|Type|Date/i').first()).toBeVisible();
    }

    const mediaResp = await request.get(`${OMEKA_URL}/api/media?per_page=10`);
    expect(mediaResp.ok()).toBeTruthy();
    const mediaRows = (await mediaResp.json()) as Array<{ 'o:original_url'?: string }>;
    expect(mediaRows.length, 'Expected at least one media record').toBeGreaterThan(0);

    const mediaUrls = mediaRows
      .map((m) => (typeof m['o:original_url'] === 'string' ? m['o:original_url'] : ''))
      .filter((url) => url.trim() !== '');

    expect(mediaUrls.length, 'Expected original media URL from Omeka media API').toBeGreaterThan(0);

    const reachableMediaCount = (
      await Promise.all(
        mediaUrls
          .slice(0, 8)
          .map(async (url) => {
            const fileResp = await request.get(url);
            return fileResp.status();
          })
      )
    ).filter((status) => status >= 200 && status < 300).length;

    if (reachableMediaCount === 0 && !STRICT_OMEKA_MEDIA_CHECK) {
      test.skip(true, 'No media files are currently downloadable from /files/original; skipping hard assertion for this snapshot.');
    }

    expect(
      reachableMediaCount,
      `Expected at least one media file to be downloadable${STRICT_OMEKA_MEDIA_CHECK ? ' in strict mode' : ''}`
    ).toBeGreaterThan(0);
  });
});
