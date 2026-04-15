import { test, expect } from '@playwright/test';
import { OMEKA_SITE_SLUG, OMEKA_URL, WP_URL } from './utils/env';

const requiredPortalPaths = [
  '/',
  '/about/',
  '/villages/',
  '/archive/',
  '/contact/',
  '/funding-partnerships/',
  '/privacy/',
  '/terms/',
  '/accessibility/',
  '/cultural-use-policy/',
];

test.describe('WordPress portal UX and URL integrity', () => {
  test('portal pages render visible content', async ({ page, request }) => {
    for (const path of requiredPortalPaths) {
      const response = await request.get(`${WP_URL}${path}`);
      expect(response.ok(), `HTTP check failed for ${path}`).toBeTruthy();

      await page.goto(`${WP_URL}${path}`, { waitUntil: 'domcontentloaded' });
      await expect(page.locator('body')).toBeVisible();
      const textLength = (await page.locator('body').innerText()).trim().length;
      expect(textLength, `Page appears blank for ${path}`).toBeGreaterThan(120);
      await expect(page.locator('text=/cURL error|Archive API request failed|Fatal error/i')).toHaveCount(0);
    }
  });

  test('main menu navigation and archive integration works', async ({ page, request }) => {
    await page.goto(`${WP_URL}/`, { waitUntil: 'networkidle' });

    const candidateLabels = ['Villages', 'Collections', 'Archive', 'Submit', 'Contact'];
    for (const label of candidateLabels) {
      const links = page.getByRole('link', { name: new RegExp(label, 'i') });
      if (await links.count()) {
        const link = links.first();
        const href = await link.getAttribute('href');
        expect(href, `${label} link has no href`).toBeTruthy();
        await link.click();
        await page.waitForLoadState('domcontentloaded');
        await expect(page.locator('body')).toBeVisible();
        const textLength = (await page.locator('body').innerText()).trim().length;
        expect(textLength, `${label} route appears blank`).toBeGreaterThan(120);
        await page.goto(`${WP_URL}/`, { waitUntil: 'networkidle' });
      }
    }

    await page.goto(`${WP_URL}/archive/`, { waitUntil: 'networkidle' });
    await expect(page.locator('text=/cURL error|Archive API request failed/i')).toHaveCount(0);
    await expect(page.locator('.rab-card, .archive-card, article').first()).toBeVisible();

    const itemLink = page.locator(`a[href*="/archive-item/?id="], a[href*="/archive-item-set/?id="], a[href*="/s/${OMEKA_SITE_SLUG}/item/"]`).first();
    if (await itemLink.count()) {
      await itemLink.click();
      await page.waitForLoadState('networkidle');
    } else {
      const itemResp = await request.get(`${OMEKA_URL}/api/items?per_page=1`);
      expect(itemResp.ok()).toBeTruthy();
      const items = (await itemResp.json()) as Array<{ 'o:id'?: number }>;
      const firstId = items[0]?.['o:id'];
      expect(firstId, 'No Omeka item ID available for direct portal detail navigation').toBeTruthy();
      await page.goto(`${WP_URL}/archive-item/?id=${firstId}`, { waitUntil: 'networkidle' });
    }

    const omekaOrPortal = page.url();
    expect(
      omekaOrPortal.startsWith(`${WP_URL}/archive-item/`) ||
      omekaOrPortal.startsWith(`${WP_URL}/archive-item-set/`) ||
      omekaOrPortal.startsWith(`${OMEKA_URL}/s/${OMEKA_SITE_SLUG}/item/`)
    ).toBeTruthy();
  });

  test('no production/staging/dev-host links leak into portal html', async ({ page }) => {
    for (const path of requiredPortalPaths) {
      await page.goto(`${WP_URL}${path}`, { waitUntil: 'domcontentloaded' });
      const hrefs = await page.locator('a[href]').evaluateAll((links) =>
        links.map((link) => (link as HTMLAnchorElement).href)
      );

      const forbidden = hrefs.filter((href) => href && !href.startsWith('javascript:'));
      const leaks = forbidden.filter((href) => {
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

      expect(leaks, `Found forbidden links on ${path}: ${leaks.join(', ')}`).toEqual([]);
    }
  });
});
