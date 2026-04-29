import { test, expect } from '@playwright/test';
import { OMEKA_SITE_SLUG, OMEKA_URL, WP_URL } from './utils/env';

const stagingWp = 'https://staging.ravenkey.org';
const stagingOmeka = 'https://archive-staging.ravenkey.org';
const remoteParityEnabled = process.env.RK_ENABLE_REMOTE_PARITY === '1';

test.describe('WordPress ↔ Archive integration and staging parity checks', () => {
  test('wordpress archive to omeka flow works without API errors', async ({ page, request }) => {
    await page.goto(`${WP_URL}/archive/`, { waitUntil: 'networkidle' });
    await expect(page.locator('text=/cURL error|Archive API request failed|Fatal error/i')).toHaveCount(0);

    const browseAllLink = page.getByRole('link', { name: /browse all archive/i }).first();
    if (await browseAllLink.count()) {
      await browseAllLink.click();
      await page.waitForLoadState('networkidle');
    } else {
      await page.goto(`${WP_URL}/archive/`, { waitUntil: 'networkidle' });
    }

    await expect(page.locator('text=/cURL error|Archive API request failed|Fatal error/i')).toHaveCount(0);
    await expect(page.locator('.rab-card, article').first()).toBeVisible();

    const portalItemLink = page.locator(`a[href*="/archive-item/?id="], a[href*="/archive-item-set/?id="], a[href*="/s/${OMEKA_SITE_SLUG}/item/"]`).first();
    if (await portalItemLink.count()) {
      await portalItemLink.click();
      await page.waitForLoadState('networkidle');
    } else {
      const itemResp = await request.get(`${OMEKA_URL}/api/items?per_page=1`);
      expect(itemResp.ok()).toBeTruthy();
      const items = (await itemResp.json()) as Array<{ 'o:id'?: number }>;
      const firstId = items[0]?.['o:id'];
      expect(firstId, 'No Archive item ID available for direct portal detail navigation').toBeTruthy();
      await page.goto(`${WP_URL}/archive-item/?id=${firstId}`, { waitUntil: 'networkidle' });
    }
    await expect(page.locator('text=/Back to Archive Items|Portal|Archive/i').first()).toBeVisible();
  });

  test('omeka portal link returns to localhost wordpress', async ({ page }) => {
    await page.goto(`${OMEKA_URL}/s/${OMEKA_SITE_SLUG}`, { waitUntil: 'domcontentloaded' });

    const portalLinks = page.locator(`a[href^="${WP_URL}"]`);
    const count = await portalLinks.count();
    expect(count, 'Expected at least one Archive portal link to localhost WordPress').toBeGreaterThan(0);

    await portalLinks.first().click();
    await page.waitForLoadState('networkidle');
    expect(page.url().startsWith(WP_URL)).toBeTruthy();
  });

  test('login and gate endpoints do not loop', async ({ request }) => {
    const wpLogin = await request.get(`${WP_URL}/beta-login/?redirect_to=${encodeURIComponent(`${WP_URL}/`)}`);
    expect(wpLogin.status()).toBeLessThan(500);

    const omekaLogin = await request.get(`${OMEKA_URL}/login`);
    expect(omekaLogin.status()).toBeLessThan(500);

    const wpHead = await request.fetch(`${WP_URL}/`, { maxRedirects: 5 });
    expect(wpHead.status()).toBeLessThan(500);

    const omekaHead = await request.fetch(`${OMEKA_URL}/s/${OMEKA_SITE_SLUG}`, { maxRedirects: 5 });
    expect(omekaHead.status()).toBeLessThan(500);
  });

  test('staging parity: key link markers exist in both staging and local', async ({ request }) => {
    test.skip(!remoteParityEnabled, 'Remote parity checks are disabled by default for local/offline regression runs.');
    const targets = [
      { local: `${WP_URL}/`, staging: `${stagingWp}/beta-login/` },
      { local: `${WP_URL}/archive/`, staging: `${stagingWp}/beta-login/` },
      { local: `${OMEKA_URL}/s/${OMEKA_SITE_SLUG}`, staging: `${stagingOmeka}/login` },
    ];

    for (const target of targets) {
      const [localRes, stagingRes] = await Promise.all([request.get(target.local), request.get(target.staging)]);
      expect(localRes.status()).toBeLessThan(500);
      expect(stagingRes.status()).toBeLessThan(500);

      const localHtml = await localRes.text();
      const stagingHtml = await stagingRes.text();

      const sharedMarkers = ['RavenKey LLC', 'archive', 'contact'];
      for (const marker of sharedMarkers) {
        const localHas = localHtml.toLowerCase().includes(marker);
        const stagingHas = stagingHtml.toLowerCase().includes(marker);
        if (stagingHas) {
          expect(localHas, `Expected local page to include marker from staging: ${marker}`).toBeTruthy();
        }
      }
    }
  });
});
