import { defineConfig, devices } from '@playwright/test';
import dotenv from 'dotenv';

dotenv.config({ path: process.env.RAVENKEY_ENV_FILE || '.env.dev' });

const wordpressUrl = process.env.WORDPRESS_PUBLIC_URL || 'http://localhost:8090';
const omekaUrl = process.env.OMEKA_PUBLIC_URL || 'http://localhost:8091';

export default defineConfig({
  testDir: './tests/e2e',
  fullyParallel: false,
  timeout: 60000,
  expect: {
    timeout: 15000,
  },
  reporter: [['list'], ['html', { open: 'never', outputFolder: 'test-results/playwright-report' }]],
  use: {
    baseURL: wordpressUrl,
    headless: true,
    trace: 'on-first-retry',
    screenshot: 'only-on-failure',
    video: 'retain-on-failure',
  },
  projects: [
    {
      name: 'chromium',
      use: { ...devices['Desktop Chrome'] },
    },
  ],
  metadata: {
    wordpressUrl,
    omekaUrl,
  },
  outputDir: 'test-results/playwright',
});
